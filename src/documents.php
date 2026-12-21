<?php
declare(strict_types=1);

use Mpdf\Mpdf;

function pdf_engine(array $config = []): Mpdf
{
    $tmp = sys_get_temp_dir() . '/bsw-mpdf';
    if (!is_dir($tmp)) mkdir($tmp, 0700, true);
    return new Mpdf($config + [
        'tempDir' => $tmp, 'mode' => 'utf-8', 'format' => 'A4',
        'default_font' => 'freeserif', // includes Bengali glyphs
        'autoScriptToLang' => true, 'autoLangToFont' => true,
    ]);
}
function pdf_send(Mpdf $pdf, string $name): never
{
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Cache-Control: no-store');
    echo $pdf->Output('', 'S');
    exit;
}
const PDF_HEAD = '<div style="text-align:center;border-bottom:2px solid #0B7A4B;padding-bottom:8px"><div style="font-size:18pt;font-weight:bold;color:#10243A">BARAKAH SPORTS &amp; WELFARE</div><div style="color:#1769AA">Bir Ujjali, Kapasia, Gazipur, Bangladesh</div></div>';

/** The bold PDF font has no Bengali glyphs, so Bengali runs are set in regular weight. Input must already be escaped. */
function bn_safe(string $escaped): string { return preg_replace('/\p{Bengali}[\p{Bengali}\x{200C}\x{200D} ]*/u', '<span style="font-weight:normal">$0</span>', $escaped); }

function pdf_id_card(array $m): never
{
    if (!$m['membership_no'] || $m['status'] !== 'active') abort(422, 'ID cards are issued to active members only.');
    $pdf = pdf_engine(['format' => [86, 54], 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0]);
    $pdf->SetAutoPageBreak(false);
    $photo = '<div style="width:19mm;height:23mm;border:0.3mm solid #999;text-align:center;font-size:6pt;color:#777"><br><br><br>No photo</div>';
    if ($m['photo_id'] && ($f = row('SELECT data, mime FROM files WHERE id=?', [(int)$m['photo_id']]))) {
        $pdf->imageVars['photo'] = file_bytes($f['data']);
        $photo = '<img src="var:photo" style="width:19mm;height:23mm">';
    }
    $pdf->imageVars['logo'] = logo_png();
    $html = '<table style="width:86mm;background:#10243A;color:#fff;border-collapse:collapse"><tr><td style="width:12mm;padding:1.5mm 2mm"><img src="var:logo" style="width:9mm"></td><td style="padding:1.5mm 0"><div style="font-size:8.5pt;font-weight:bold">BARAKAH SPORTS &amp; WELFARE</div><div style="font-size:5.5pt">MEMBERSHIP CARD · Bir Ujjali, Kapasia, Gazipur</div></td></tr></table>
    <div style="height:1mm;background:#0B7A4B"></div>
    <table style="width:86mm;border-collapse:collapse"><tr><td style="width:23mm;padding:2.5mm 2mm;vertical-align:top">' . $photo . '</td>
    <td style="vertical-align:top;padding-top:2.5mm;font-size:6.5pt"><div style="font-size:9.5pt;font-weight:bold;color:#10243A">' . bn_safe(e($m['name'])) . '</div><div style="color:#0B7A4B;font-weight:bold">' . bn_safe(e($m['position'] ?: 'Member')) . '</div><br>ID: <b>' . e($m['membership_no']) . '</b><br>' . ($m['blood_group'] ? 'Blood group: <b>' . e($m['blood_group']) . '</b><br>' : '') . 'Phone: ' . e($m['phone']) . '</td>
    <td style="width:22mm;text-align:center;vertical-align:bottom;padding:2mm"><barcode code="' . e(base_url() . '/verify/' . $m['verify_token']) . '" type="QR" size="0.62" error="M" disableborder="1" /><div style="font-size:5pt">Scan to verify</div></td></tr></table>';
    $pdf->WriteHTML($html);
    pdf_send($pdf, $m['membership_no'] . '.pdf');
}
function logo_png(): string { return file_get_contents(__DIR__ . '/../public/assets/images/logo.png'); }

function pdf_receipt(int $id): never
{
    require_admin(['finance']);
    $d = row("SELECT * FROM donations WHERE id=? AND status='verified'", [$id]) ?? abort(404, 'Receipts exist only for verified donations.');
    $pdf = pdf_engine(['format' => 'A5']);
    $h = PDF_HEAD . '<h2 style="text-align:center">Donation Receipt / ' . bn_safe('দান রসিদ') . '</h2><table style="width:100%;border-collapse:collapse" border="1" cellpadding="7">';
    foreach (['Receipt No' => $d['receipt_no'], 'Date' => nice_date($d['donated_on']), 'Donor' => $d['donor_name'], 'Phone' => $d['donor_phone'], 'Category' => $d['category'], 'Method' => $d['method'], 'Reference' => $d['reference'], 'Amount' => 'BDT ' . number_format((float)$d['amount'], 2)] as $k => $v) $h .= '<tr><td width="35%"><b>' . $k . '</b></td><td>' . e($v) . '</td></tr>';
    $h .= '</table><p style="text-align:center">JazakAllahu Khairan for your support.</p><br><br><table width="100%"><tr><td>____________________<br>Received by</td><td style="text-align:right">____________________<br>Authorised signature</td></tr></table>';
    $pdf->WriteHTML($h);
    log_activity('receipt downloaded', (string)$d['receipt_no']);
    pdf_send($pdf, $d['receipt_no'] . '.pdf');
}

function report_period(): array
{
    $year = (int)query('year') ?: (int)date('Y');
    $year = max(2000, min(2100, $year));
    $month = max(0, min(12, (int)query('month')));
    if ($month) {
        $from = sprintf('%04d-%02d-01', $year, $month);
        return [$year, $month, $from, date('Y-m-t', strtotime($from)), date('F Y', strtotime($from))];
    }
    return [$year, 0, "$year-01-01", "$year-12-31", "Year $year"];
}

function statement_html(string $from, string $to, string $label): string
{
    $t = totals($from, $to);
    $before = totals('1900-01-01', date('Y-m-d', strtotime("$from -1 day")));
    $tx = rows("SELECT donated_on AS d, 'Donation' AS kind, category || ' - ' || donor_name AS info, amount AS money_in, NULL::numeric AS money_out FROM donations WHERE status='verified' AND donated_on BETWEEN ? AND ?
        UNION ALL SELECT txn_date, 'Income', category || COALESCE(' - ' || description,''), amount, NULL FROM income WHERE txn_date BETWEEN ? AND ?
        UNION ALL SELECT txn_date, 'Expense', category || COALESCE(' - ' || description,''), NULL, amount FROM expenses WHERE txn_date BETWEEN ? AND ?
        ORDER BY d", [$from, $to, $from, $to, $from, $to]);
    $n = fn($v) => $v === null ? '' : number_format((float)$v, 2);
    $h = '<h3>Financial statement: ' . e($label) . '</h3><table class="table table-bordered" style="width:100%;border-collapse:collapse" border="1" cellpadding="5"><tr><td>Opening balance</td><td align="right">' . $n($before['balance']) . '</td></tr><tr><td>Donations (verified)</td><td align="right">' . $n($t['donations']) . '</td></tr><tr><td>Other income</td><td align="right">' . $n($t['other']) . '</td></tr><tr><td>Expenses</td><td align="right">' . $n($t['expenses']) . '</td></tr><tr><td><b>Closing balance (BDT)</b></td><td align="right"><b>' . $n($before['balance'] + $t['balance']) . '</b></td></tr></table><br>';
    $h .= '<table class="table table-sm" style="width:100%;border-collapse:collapse" border="1" cellpadding="4"><thead><tr><th>Date</th><th>Type</th><th>Details</th><th>In</th><th>Out</th></tr></thead><tbody>';
    foreach ($tx as $r) $h .= '<tr><td>' . e(nice_date($r['d'])) . '</td><td>' . e($r['kind']) . '</td><td>' . e($r['info']) . '</td><td align="right">' . $n($r['money_in']) . '</td><td align="right">' . $n($r['money_out']) . '</td></tr>';
    if (!$tx) $h .= '<tr><td colspan="5" align="center">No transactions in this period.</td></tr>';
    return $h . '</tbody></table>';
}

function admin_reports(): void
{
    require_admin(['finance']);
    [$year, $month, $from, $to, $label] = report_period();
    if (query('pdf') === '1') {
        $pdf = pdf_engine(['margin_bottom' => 20]);
        $pdf->SetFooter('Generated ' . date('d M Y H:i') . '||Page {PAGENO} of {nbpg}');
        $pdf->WriteHTML(PDF_HEAD . statement_html($from, $to, $label));
        log_activity('report exported', $label);
        pdf_send($pdf, 'bsw-statement-' . $year . ($month ? sprintf('-%02d', $month) : '') . '.pdf');
    }
    $h = '<h1 class="h3 mb-3 no-print">Financial reports</h1><form class="row g-2 mb-3 no-print" method="get"><div class="col-auto"><select class="form-select" name="month" aria-label="Month"><option value="0">Whole year</option>';
    for ($i = 1; $i <= 12; $i++) $h .= '<option value="' . $i . '"' . ($i === $month ? ' selected' : '') . '>' . date('F', mktime(0, 0, 0, $i, 1)) . '</option>';
    $h .= '</select></div><div class="col-auto"><input class="form-control" type="number" name="year" value="' . $year . '" min="2000" max="2100" aria-label="Year"></div><div class="col-auto"><button class="btn btn-primary">Show</button></div><div class="col-auto"><a class="btn btn-outline-success" href="?' . e(http_build_query(['year' => $year, 'month' => $month, 'pdf' => 1])) . '">Download PDF</a></div><div class="col-auto"><button type="button" class="btn btn-outline-secondary" data-print>Print</button></div></form>';
    $cats = rows('SELECT category, sum(amount) AS total FROM donations WHERE status=\'verified\' AND donated_on BETWEEN ? AND ? GROUP BY category ORDER BY 2 DESC', [$from, $to]);
    $h .= '<div class="card card-body table-responsive">' . statement_html($from, $to, $label);
    if ($cats) { $h .= '<h3 class="h6 mt-3">Donations by category</h3><ul>'; foreach ($cats as $c) $h .= '<li>' . e($c['category']) . ': ' . e(money($c['total'])) . '</li>'; $h .= '</ul>'; }
    page('Reports', $h . '</div>', 'admin');
}
