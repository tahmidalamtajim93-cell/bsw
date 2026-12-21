<?php
declare(strict_types=1);

/**
 * Admin modules. Each field: [label, type, options]
 * types: text textarea tel email number money date datetime select ref bool image doc url
 * options: req, list (show in table), opts (select), ref [table, column], min, max, public (file visibility)
 */
function modules(): array
{
    $status = ['upcoming', 'ongoing', 'completed', 'cancelled'];
    $req = ['req' => true, 'list' => true];
    $list = ['list' => true];
    return [
        'members' => ['Members', 'members', ['editor'], [
            'membership_no' => ['Membership No (auto on approval)', 'text', $list],
            'name' => ['Full name', 'text', $req],
            'father_name' => ["Father's name", 'text'],
            'phone' => ['Phone', 'tel', $req],
            'email' => ['Email (needed for member login)', 'email'],
            'address' => ['Address', 'textarea'],
            'date_of_birth' => ['Date of birth', 'date'],
            'blood_group' => ['Blood group', 'select', ['opts' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']]],
            'position' => ['Position in organization', 'text', $list],
            'photo_id' => ['Photo', 'image'],
            'status' => ['Status', 'select', ['opts' => ['pending', 'active', 'inactive', 'rejected']] + $req],
            'joined_on' => ['Joined on', 'date'],
        ], 'People'],
        'member_documents' => ['Member documents', 'member_documents', ['editor'], [
            'member_id' => ['Member', 'ref', ['ref' => ['members', 'name']] + $req],
            'title' => ['Title', 'text', $req],
            'file_id' => ['File (image or PDF, private)', 'doc', $list],
        ], 'People'],
        'sports_categories' => ['Sports categories', 'sports_categories', ['editor'], [
            'name' => ['Name', 'text', $req], 'description' => ['Description', 'textarea', $list],
        ], 'Sports'],
        'tournaments' => ['Tournaments', 'tournaments', ['editor'], [
            'name' => ['Name', 'text', $req],
            'category_id' => ['Sport', 'ref', ['ref' => ['sports_categories', 'name']] + $list],
            'venue' => ['Venue', 'text'],
            'start_date' => ['Start date', 'date', $list], 'end_date' => ['End date', 'date'],
            'win_points' => ['Points for a win', 'number', ['req' => true, 'default' => 3, 'max' => 100]],
            'draw_points' => ['Points for a draw', 'number', ['req' => true, 'default' => 1, 'max' => 100]],
            'status' => ['Status', 'select', ['opts' => $status] + $req],
            'description' => ['Description', 'textarea'],
        ], 'Sports'],
        'teams' => ['Teams', 'teams', ['editor'], [
            'name' => ['Team name', 'text', $req],
            'category_id' => ['Sport', 'ref', ['ref' => ['sports_categories', 'name']] + $list],
            'captain' => ['Captain', 'text', $list],
            'logo_id' => ['Logo', 'image', ['public' => true]],
        ], 'Sports'],
        'players' => ['Players', 'players', ['editor'], [
            'name' => ['Player name', 'text', $req],
            'team_id' => ['Team', 'ref', ['ref' => ['teams', 'name']] + $list],
            'member_id' => ['Linked member (optional)', 'ref', ['ref' => ['members', 'name']]],
            'jersey_no' => ['Jersey number', 'number', $list + ['max' => 999]],
            'playing_role' => ['Playing role', 'text', $list],
        ], 'Sports'],
        'matches' => ['Fixtures & results', 'matches', ['editor'], [
            'tournament_id' => ['Tournament', 'ref', ['ref' => ['tournaments', 'name']] + $req],
            'home_team_id' => ['Home team', 'ref', ['ref' => ['teams', 'name']] + $req],
            'away_team_id' => ['Away team', 'ref', ['ref' => ['teams', 'name']] + $req],
            'match_at' => ['Date & time', 'datetime', $list],
            'venue' => ['Venue', 'text'],
            'home_score' => ['Home score', 'number', $list],
            'away_score' => ['Away score', 'number', $list],
            'status' => ['Status', 'select', ['opts' => ['scheduled', 'completed', 'cancelled']] + $req],
        ], 'Sports'],
        'events' => ['Events', 'events', ['editor'], [
            'title' => ['Title', 'text', $req],
            'event_date' => ['Date & time', 'datetime', $req],
            'location' => ['Location', 'text', $list],
            'description' => ['Description', 'textarea'],
            'status' => ['Status', 'select', ['opts' => $status] + $req],
            'registration_open' => ['Registration open', 'bool', $list],
            'cover_id' => ['Cover photo', 'image', ['public' => true]],
        ], 'Activities'],
        'event_registrations' => ['Event registrations', 'event_registrations', ['editor'], [
            'event_id' => ['Event', 'ref', ['ref' => ['events', 'title']] + $req],
            'name' => ['Name', 'text', $req], 'phone' => ['Phone', 'tel', $req],
            'note' => ['Note', 'textarea'],
            'status' => ['Status', 'select', ['opts' => ['pending', 'confirmed', 'cancelled']] + $req],
        ], 'Activities'],
        'notices' => ['Notices & news', 'notices', ['editor'], [
            'title' => ['Title', 'text', $req],
            'body' => ['Body', 'textarea', ['req' => true]],
            'published_on' => ['Publication date (future = scheduled)', 'date', $req],
            'is_featured' => ['Featured', 'bool', $list],
            'is_published' => ['Published', 'bool', $list + ['default' => true]],
            'image_id' => ['Image', 'image', ['public' => true]],
        ], 'Activities'],
        'gallery' => ['Gallery & videos', 'gallery', ['editor'], [
            'title' => ['Title', 'text', $req],
            'album' => ['Album', 'text', $list],
            'event_id' => ['Event album', 'ref', ['ref' => ['events', 'title']] + $list],
            'image_id' => ['Image', 'image', ['public' => true, 'list' => true]],
            'video_url' => ['Video link (https)', 'url'],
            'is_published' => ['Published', 'bool', $list + ['default' => true]],
        ], 'Activities'],
        'documents' => ['Documents', 'documents', ['editor'], [
            'title' => ['Title', 'text', $req], 'file_id' => ['File (image or PDF, admin only)', 'doc', $list],
        ], 'Activities'],
        'donations' => ['Donations', 'donations', ['finance'], [
            'receipt_no' => ['Receipt No (auto)', 'text', $list],
            'donor_name' => ['Donor name', 'text', $req],
            'donor_phone' => ['Donor phone', 'tel'],
            'donor_address' => ['Donor address', 'textarea'],
            'category' => ['Category', 'select', ['opts' => ['General', 'Zakat', 'Sadaqah', 'Sports', 'Welfare', 'Eid', 'Other']] + $req],
            'amount' => ['Amount (BDT)', 'money', $req],
            'method' => ['Method', 'select', ['opts' => ['Cash', 'bKash', 'Nagad', 'Bank', 'Other']] + $req],
            'reference' => ['Transaction reference', 'text'],
            'donated_on' => ['Date', 'date', $req],
            'status' => ['Verification (only "verified" counts)', 'select', ['opts' => ['pending', 'verified', 'rejected']] + $req],
            'note' => ['Note', 'textarea'],
        ], 'Finance'],
        'income' => ['Other income', 'income', ['finance'], [
            'txn_date' => ['Date', 'date', $req],
            'category' => ['Category', 'select', ['opts' => ['Membership fee', 'Sponsorship', 'Event fee', 'Grant', 'Other']] + $req],
            'description' => ['Description (do not re-enter donations here)', 'textarea', $list],
            'amount' => ['Amount (BDT)', 'money', $req],
            'voucher_id' => ['Voucher (private)', 'doc'],
        ], 'Finance'],
        'expenses' => ['Expenses', 'expenses', ['finance'], [
            'txn_date' => ['Date', 'date', $req],
            'category' => ['Category', 'select', ['opts' => ['Sports', 'Event', 'Welfare', 'Office', 'Transport', 'Other']] + $req],
            'description' => ['Description', 'textarea', $list],
            'amount' => ['Amount (BDT)', 'money', $req],
            'voucher_id' => ['Voucher (private)', 'doc'],
        ], 'Finance'],
        'welfare_projects' => ['Welfare projects', 'welfare_projects', ['editor'], [
            'title' => ['Title', 'text', $req],
            'kind' => ['Type', 'select', ['opts' => ['Social welfare', 'Assistance programme']] + $req],
            'description' => ['Description', 'textarea'],
            'progress' => ['Progress %', 'number', ['req' => true, 'list' => true, 'default' => 0, 'max' => 100]],
            'status' => ['Status', 'select', ['opts' => $status] + $req],
            'start_date' => ['Start date', 'date'],
            'activity_report' => ['Activity report', 'textarea'],
            'report_file_id' => ['Report file (private)', 'doc'],
            'is_published' => ['Show on public site', 'bool', $list],
        ], 'Welfare'],
        'beneficiaries' => ['Beneficiaries (private)', 'beneficiaries', [], [
            'name' => ['Name', 'text', $req],
            'project_id' => ['Project', 'ref', ['ref' => ['welfare_projects', 'title']] + $list],
            'phone' => ['Phone', 'tel'], 'address' => ['Address', 'textarea'],
            'assistance' => ['Assistance given', 'textarea'],
            'amount' => ['Value (BDT)', 'money', $list + ['min' => 0]],
            'given_on' => ['Date', 'date', $list],
            'consent' => ['Consent to keep record', 'bool', $list],
        ], 'Welfare'],
    ];
}
