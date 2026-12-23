<?php
declare(strict_types=1);

function ref_options(array $ref): array
{
    [$table, $col] = $ref; // from module config only, never from user input
    return array_column(rows("SELECT id, $col AS label FROM $table ORDER BY $col LIMIT 2000"), 'label', 'id');
}

/** Converts one submitted value to a database value, or throws. */
function clean_value(string $label, string $type, array $o, string $raw): mixed
{
    if ($type === 'bool') return $raw === '1';
    if ($raw === '') {
        if (!empty($o['req'])) throw new InvalidArgumentException("$label is required.");
        return null;
    }
    $bad = fn() => throw new InvalidArgumentException("$label is not valid.");
    switch ($type) {
        case 'number':
            if (!ctype_digit($raw) || (int)$raw > ($o['max'] ?? 100000)) $bad();
            return (int)$raw;
        case 'money':
            if (!preg_match('/^\d{1,11}(\.\d{1,2})?$/', $raw) || (float)$raw < ($o['min'] ?? 0.01)) $bad();
            return $raw;
        case 'date':
        case 'datetime':
            $fmt = $type === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i';
            $d = DateTime::createFromFormat('!' . $fmt, $raw);
            if (!$d || $d->format($fmt) !== $raw) $bad();
            return $raw;
        case 'email':
            if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) $bad();
            return strtolower($raw);
        case 'tel':
            if (!preg_match('/^[0-9+\- ]{6,20}$/', $raw)) $bad();
            return $raw;
        case 'url':
            if (!filter_var($raw, FILTER_VALIDATE_URL) || !str_starts_with($raw, 'https://') || strlen($raw) > 400) $bad();
            return $raw;
        case 'select':
            if (!in_array($raw, $o['opts'], true)) $bad();
            return $raw;
        case 'ref':
            if (!ctype_digit($raw) || !val("SELECT 1 FROM {$o['ref'][0]} WHERE id=?", [(int)$raw])) $bad();
            return (int)$raw;
        default:
            if (mb_strlen($raw) > ($type === 'textarea' ? 20000 : 200)) throw new InvalidArgumentException("$label is too long.");
            return $raw;
    }
}

/** Insert or update. Returns the record id. */
function save_record(string $key, array $mod, ?array $existing): int
{
    [, $table, , $fields] = $mod;
    $data = [];
    $replaced = [];
    db()->beginTransaction();
    try {
        foreach ($fields as $name => $f) {
            [$label, $type] = $f;
            $o = $f[2] ?? [];
            if (in_array($name, ['receipt_no', 'membership_no'], true) && post($name) === '') continue;
            if ($type === 'image' || $type === 'doc') {
                $new = store_upload($name, $type === 'image', !empty($o['public']));
                if ($new || post("remove_$name") === '1') {
                    $data[$name] = $new;
                    if (!empty($existing[$name])) $replaced[] = (int)$existing[$name];
                }
                continue;
            }
            $data[$name] = clean_value($label, $type, $o, post($name));
        }
        if ($table === 'matches') {
            if ($data['home_team_id'] === $data['away_team_id']) throw new InvalidArgumentException('A team cannot play itself.');
            if ($data['status'] === 'completed' && ($data['home_score'] === null || $data['away_score'] === null)) throw new InvalidArgumentException('Enter both scores for a completed match.');
        }
        // NOT NULL columns with database defaults
        foreach (['joined_on'] as $c) if (array_key_exists($c, $data) && $data[$c] === null) unset($data[$c]);

        $cols = array_keys($data);
        if ($existing) {
            run("UPDATE $table SET " . implode(',', array_map(fn($c) => "$c=?", $cols)) . ' WHERE id=?', [...array_values($data), (int)$existing['id']]);
            $id = (int)$existing['id'];
        } else {
            $id = (int)val("INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ') RETURNING id', array_values($data));
        }
        if ($table === 'donations') run("UPDATE donations SET receipt_no = 'BSW-R-' || to_char(donated_on,'YYYY') || '-' || lpad(id::text,5,'0') WHERE id=? AND receipt_no IS NULL", [$id]);
        if ($table === 'members') assign_membership_no($id);
        foreach ($replaced as $fid) run('DELETE FROM files WHERE id=?', [$fid]);
        log_activity($existing ? 'update' : 'create', "$key #$id");
        db()->commit();
        return $id;
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
}
function assign_membership_no(int $id): void
{
    run("UPDATE members SET membership_no = 'BSW-' || to_char(COALESCE(joined_on,CURRENT_DATE),'YYYY') || '-' || lpad(id::text,4,'0') WHERE id=? AND status='active' AND membership_no IS NULL", [$id]);
}

function db_error_message(Throwable $ex): string
{
    if ($ex instanceof InvalidArgumentException) return $ex->getMessage();
    if ($ex instanceof PDOException) {
        return match ($ex->getCode()) {
            '23505' => 'A record with the same unique value (email, phone, number or name) already exists.',
            '23503' => 'This record is linked to other records and cannot be removed.',
            default => 'The database rejected this change. Check the values and try again.',
        };
    }
    error_log((string)$ex);
    return 'Unexpected error.';
}

function module_list(string $key, array $mod): void
{
    [$title, $table, , $fields] = $mod;
    $q = query('q');
    $where = [];
    $args = [];
    if ($q !== '') {
        $search = [];
        foreach ($fields as $n => $f) if (in_array($f[1], ['text', 'tel', 'email', 'textarea', 'select'], true)) { $search[] = "$n ILIKE ?"; $args[] = '%' . addcslashes($q, '%_\\') . '%'; }
        if ($search) $where[] = '(' . implode(' OR ', $search) . ')';
    }
    $filter = query('status');
    if ($filter !== '' && isset($fields['status']) && in_array($filter, $fields['status'][2]['opts'], true)) { $where[] = 'status=?'; $args[] = $filter; }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int)val("SELECT count(*) FROM $table$sqlWhere", $args);
    $pg = max(1, min((int)query('p') ?: 1, max(1, (int)ceil($total / 25))));
    $data = rows("SELECT * FROM $table$sqlWhere ORDER BY id DESC LIMIT 25 OFFSET " . (($pg - 1) * 25), $args);
    $cols = array_filter($fields, fn($f) => !empty($f[2]['list']));
    $refs = [];
    foreach ($cols as $n => $f) if ($f[1] === 'ref') $refs[$n] = ref_options($f[2]['ref']);

    $h = '<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">' . e($title) . ' <span class="badge text-bg-secondary">' . $total . '</span></h1><span class="no-print"><button type="button" class="btn btn-outline-secondary me-2" data-print><i class="bi bi-printer"></i> Print</button><a class="btn btn-primary" href="/admin/m/' . $key . '/new">+ Add new</a></span></div>';
    $h .= '<form class="row g-2 mb-3 no-print" method="get"><div class="col-sm"><input class="form-control" name="q" value="' . e($q) . '" placeholder="Search…" aria-label="Search"></div>';
    if (isset($fields['status'])) {
        $h .= '<div class="col-sm-3"><select class="form-select" name="status" aria-label="Status"><option value="">All statuses</option>';
        foreach ($fields['status'][2]['opts'] as $o) $h .= '<option' . ($o === $filter ? ' selected' : '') . '>' . e($o) . '</option>';
        $h .= '</select></div>';
    }
    $h .= '<div class="col-auto"><button class="btn btn-outline-primary">Filter</button></div></form>';
    $h .= '<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr>';
    foreach ($cols as $f) $h .= '<th>' . e(preg_replace('/ \(.*/', '', $f[0])) . '</th>';
    $h .= '<th class="text-end no-print">Actions</th></tr></thead><tbody>';
    foreach ($data as $r) {
        $h .= '<tr>';
        foreach ($cols as $n => $f) {
            $v = $r[$n];
            $h .= '<td>' . match ($f[1]) {
                'ref' => e($refs[$n][$v] ?? '—'),
                'bool' => $v ? 'Yes' : 'No',
                'money' => $v === null ? '—' : e(money($v)),
                'image', 'doc' => $v ? '<a href="/file/' . (int)$v . '" target="_blank">View</a>' : '—',
                'textarea' => e(mb_strimwidth((string)$v, 0, 60, '…')),
                'datetime' => $v ? e(date('d M Y, g:i A', strtotime($v))) : '—',
                default => e($v ?? '—'),
            } . '</td>';
        }
        $id = (int)$r['id'];
        $h .= '<td class="text-end text-nowrap no-print">';
        if ($key === 'members') {
            if ($r['status'] === 'pending') $h .= action_button("/admin/member-status/$id", 'Approve', 'success', ['status' => 'active']) . action_button("/admin/member-status/$id", 'Reject', 'warning', ['status' => 'rejected']);
            if ($r['status'] === 'active') $h .= '<a class="btn btn-sm btn-outline-success me-1" href="/admin/idcard/' . $id . '">ID card</a>';
            $h .= '<a class="btn btn-sm btn-outline-secondary me-1" href="/admin/member-login/' . $id . '"><i class="bi bi-key"></i> Login</a>';
        }
        if ($key === 'donations' && $r['status'] === 'verified') $h .= '<a class="btn btn-sm btn-outline-success me-1" href="/admin/receipt/' . $id . '">Receipt</a>';
        $h .= '<a class="btn btn-sm btn-outline-primary me-1" href="/admin/m/' . $key . '/' . $id . '">Edit</a>' . action_button("/admin/m/$key/$id/delete", 'Delete', 'danger', [], 'Delete this record permanently?') . '</td></tr>';
    }
    if (!$data) $h .= '<tr><td colspan="' . (count($cols) + 1) . '" class="text-center text-secondary py-4">No records yet.</td></tr>';
    $h .= '</tbody></table></div></div>';
    if ($total > 25) {
        $h .= '<nav class="mt-3 no-print"><ul class="pagination flex-wrap">';
        for ($i = 1; $i <= ceil($total / 25); $i++) $h .= '<li class="page-item' . ($i === $pg ? ' active' : '') . '"><a class="page-link" href="?' . e(http_build_query(['q' => $q, 'status' => $filter, 'p' => $i])) . '">' . $i . '</a></li>';
        $h .= '</ul></nav>';
    }
    page($title, $h, 'admin');
}

function action_button(string $url, string $label, string $style, array $fields = [], string $confirm = ''): string
{
    $h = '<form class="d-inline" method="post" action="' . e($url) . '"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<button class="btn btn-sm btn-outline-' . $style . ' me-1">' . e($label) . '</button></form>';
}

function module_form(string $key, array $mod, ?array $rec, array $old = [], string $error = ''): void
{
    [$title, , , $fields] = $mod;
    $h = '<a href="/admin/m/' . $key . '">&larr; ' . e($title) . '</a><h1 class="h3 my-3">' . ($rec ? 'Edit record' : 'New record') . '</h1>';
    if ($error) $h .= '<div class="alert alert-danger">' . e($error) . '</div>';
    $h .= '<form class="card card-body" method="post" enctype="multipart/form-data">' . csrf_field() . '<div class="row g-3">';
    foreach ($fields as $n => $f) {
        [$label, $type] = $f;
        $o = $f[2] ?? [];
        $v = $old[$n] ?? $rec[$n] ?? $o['default'] ?? (($rec === null && !empty($o['req']) && $type === 'date') ? date('Y-m-d') : '');
        $req = !empty($o['req']) ? ' required' : '';
        $id = "f_$n";
        $wide = $type === 'textarea' ? 'col-12' : 'col-md-6';
        $h .= "<div class=\"$wide\">";
        if ($type === 'bool') {
            $h .= '<div class="form-check form-switch mt-4"><input class="form-check-input" type="checkbox" id="' . $id . '" name="' . $n . '" value="1"' . ($v && $v !== 'f' ? ' checked' : '') . '><label class="form-check-label" for="' . $id . '">' . e($label) . '</label></div></div>';
            continue;
        }
        $h .= '<label class="form-label" for="' . $id . '">' . e($label) . ($req ? ' *' : '') . '</label>';
        $attr = 'class="form-control" id="' . $id . '" name="' . $n . '"';
        if ($type === 'textarea') $h .= "<textarea $attr rows=\"5\"$req>" . e($v) . '</textarea>';
        elseif ($type === 'select' || $type === 'ref') {
            $opts = $type === 'ref' ? ref_options($o['ref']) : array_combine($o['opts'], $o['opts']);
            $h .= '<select class="form-select" id="' . $id . '" name="' . $n . '"' . $req . '><option value="">— choose —</option>';
            foreach ($opts as $k => $lab) $h .= '<option value="' . e($k) . '"' . ((string)$k === (string)$v ? ' selected' : '') . '>' . e($lab) . '</option>';
            $h .= '</select>';
        } elseif ($type === 'image' || $type === 'doc') {
            $h .= "<input type=\"file\" $attr accept=\"" . ($type === 'image' ? 'image/jpeg,image/png,image/webp' : 'image/jpeg,image/png,image/webp,application/pdf') . '"><div class="form-text">Max 2 MB.</div>';
            if (!empty($rec[$n])) $h .= '<a href="/file/' . (int)$rec[$n] . '" target="_blank">Current file</a> &nbsp; <label><input type="checkbox" name="remove_' . $n . '" value="1"> remove</label>';
        } else {
            $itype = ['number' => 'number', 'money' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'email' => 'email', 'tel' => 'tel', 'url' => 'url'][$type] ?? 'text';
            if ($type === 'datetime' && $v) $v = date('Y-m-d\TH:i', strtotime((string)$v));
            $extra = $type === 'money' ? ' step="0.01" min="0"' : ($type === 'number' ? ' min="0"' : '');
            $h .= "<input type=\"$itype\" $attr value=\"" . e($v) . "\"$extra$req>";
        }
        $h .= '</div>';
    }
    $h .= '</div><div class="mt-4"><button class="btn btn-primary px-4">Save</button> <button type="button" class="btn btn-outline-secondary" data-print><i class="bi bi-printer"></i> Print</button> <a class="btn btn-link" href="/admin/m/' . $key . '">Cancel</a></div></form>';
    page($title, $h, 'admin');
}

function handle_module(string $key, ?string $sub, ?string $action): void
{
    $mods = modules();
    if (!isset($mods[$key])) abort(404);
    $mod = $mods[$key];
    require_admin($mod[2] ?: ['superadmin']);
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($sub === null) { module_list($key, $mod); return; }
    $rec = null;
    if ($sub !== 'new') {
        if (!ctype_digit($sub)) abort(404);
        $rec = row("SELECT * FROM {$mod[1]} WHERE id=?", [(int)$sub]);
        if (!$rec) abort(404);
    }
    if ($action === 'delete') {
        if (!$isPost || !$rec) abort(405);
        csrf_check();
        try {
            db()->beginTransaction();
            run("DELETE FROM {$mod[1]} WHERE id=?", [(int)$rec['id']]);
            foreach ($mod[3] as $n => $f) if (in_array($f[1], ['image', 'doc'], true) && !empty($rec[$n])) run('DELETE FROM files WHERE id=?', [(int)$rec[$n]]);
            log_activity('delete', "$key #{$rec['id']}");
            db()->commit();
            flash('Record deleted.');
        } catch (Throwable $ex) {
            db()->rollBack();
            flash(db_error_message($ex), 'danger');
        }
        redirect("/admin/m/$key");
    }
    if ($isPost) {
        csrf_check();
        try {
            save_record($key, $mod, $rec);
            flash('Saved.');
            redirect("/admin/m/$key");
        } catch (Throwable $ex) {
            http_response_code(422);
            $old = array_filter($_POST, 'is_string');
            module_form($key, $mod, $rec, $old, db_error_message($ex));
            return;
        }
    }
    module_form($key, $mod, $rec);
}
