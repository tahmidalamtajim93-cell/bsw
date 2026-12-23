#!/usr/bin/env python3
"""End-to-end tests against a running app with an EMPTY database. Never run against production.
Usage: BASE=http://127.0.0.1:8080 SETUP_KEY=... python3 tests/e2e.py"""
import os, re, sys, io, gzip, json, base64, datetime, requests

BASE = os.environ.get('BASE', 'http://127.0.0.1:8080')
if not re.match(r'http://(127\.0\.0\.1|localhost)', BASE): sys.exit('Local only: this creates test data.')
KEY = os.environ['SETUP_KEY']
TODAY = datetime.date.today().isoformat()
PNG = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
results = []
def check(name, cond, extra=''):
    results.append((name, bool(cond))); print(('PASS ' if cond else 'FAIL ') + name + ('' if cond else f'  {extra}'))

def token(s, path):
    m = re.search(r'name="_csrf" value="([0-9a-f]+)"', s.get(BASE + path).text); return m.group(1) if m else ''
def post(s, path, data, form=None, **kw):
    data = dict(data); data['_csrf'] = token(s, form or path)
    return s.post(BASE + path, data=data, **kw)

anon, admin = requests.Session(), requests.Session()
r = anon.get(BASE + '/'); check('Coming Soon page', 'Something meaningful is coming' in r.text and 'Eid-ul-Fitr' in r.text)
check('Coming Soon leaks no committee names', not any(n in r.text for n in ['Tahmid', 'Limon', 'Rakib']))
check('Bangla language', 'অর্থবহ' in anon.get(BASE + '/?lang=bn').text); anon.get(BASE + '/?lang=en')
for p in ['/join', '/login', '/account', '/events', '/notices']:
    r = anon.get(BASE + p, allow_redirects=False); check(f'Locked before launch: {p}', r.status_code == 303 and r.headers['Location'] == '/')
check('Public POST blocked before launch', anon.post(BASE + '/join', data={}).status_code == 403)
for p in ['/admin', '/admin/m/members', '/admin/reports', '/admin/backup', '/admin/settings', '/admin/users', '/preview', '/admin/idcard/1', '/admin/receipt/1']:
    r = anon.get(BASE + p, allow_redirects=False); check(f'Anonymous blocked: {p}', r.status_code == 303 and r.headers['Location'] == '/admin/login')
for p in ['/src/core.php', '/database/schema.sql', '/.env', '/composer.json']:
    r = anon.get(BASE + p, allow_redirects=False); check(f'Source not served: {p}', 'declare(strict' not in r.text and 'CREATE TABLE' not in r.text and '"require"' not in r.text)

r = post(admin, '/admin/setup', {'setup_key': 'wrong', 'name': 'x', 'email': 'a@x.org', 'password': 'Passw0rd-long'}); check('Setup rejects wrong key', 'Setup key is wrong' in r.text)
r = post(admin, '/admin/setup', {'setup_key': KEY, 'name': 'Tester', 'email': 'admin@test.local', 'password': 'Passw0rd-long'}); check('First admin created', 'Administrator created' in r.text, r.text[:300])
check('Setup disabled afterwards', anon.get(BASE + '/admin/setup').status_code == 404)
check('CSRF required', anon.post(BASE + '/admin/login', data={'email': 'admin@test.local', 'password': 'Passw0rd-long'}).status_code == 419)
r = post(admin, '/admin/login', {'email': 'admin@test.local', 'password': "' OR 1=1 --"}); check('Injection password rejected', 'incorrect' in r.text)
r = post(admin, '/admin/login', {'email': 'admin@test.local', 'password': 'Passw0rd-long'}); check('Admin login', 'Welcome, Tester' in r.text, r.text[:300])

def add(module, data, files=None):
    r = post(admin, f'/admin/m/{module}/new', data, files=files)
    ok = r.status_code == 200 and 'Saved.' in r.text
    m = re.search(r'alert-danger">([^<]+)', r.text)
    check(f'Create {module}', ok, f'{r.status_code} {m.group(1) if m else r.text[:200]}')
    ids = re.findall(rf'/admin/m/{module}/(\d+)"', r.text); return max(map(int, ids)) if ids else 0

xss = '<script>alert(1)</script>'
mem = add('members', {'name': 'করিম ' + xss, 'phone': '01700000000', 'email': 'm@test.local', 'status': 'active', 'joined_on': TODAY, 'blood_group': 'O+'}, {'photo_id': ('p.png', PNG, 'image/png')})
lst = admin.get(BASE + '/admin/m/members').text
check('Output escaped (XSS)', xss not in lst and '&lt;script&gt;' in lst)
check('Membership number assigned', re.search(r'BSW-\d{4}-\d{4}', lst))
check('Member search', 'BSW-' in admin.get(BASE + '/admin/m/members?q=01700').text and 'No records yet' in admin.get(BASE + '/admin/m/members?q=zzzz&status=active').text)
r = post(admin, f'/admin/m/members/{mem}', {'name': 'Karim Uddin', 'phone': '01700000000', 'email': 'm@test.local', 'status': 'active', 'joined_on': TODAY}); check('Edit member', 'Saved.' in r.text and 'Karim Uddin' in r.text)
r = post(admin, '/admin/m/members/new', {'name': 'x', 'phone': '01700000001', 'status': 'active'}, files={'photo_id': ('evil.png', b'<?php system("id");', 'image/png')}); check('Fake image upload rejected', r.status_code == 422 and 'Only JPG' in r.text)
add('member_documents', {'member_id': mem, 'title': 'NID'}, {'file_id': ('d.pdf', b'%PDF-1.4\n%%EOF', 'application/pdf')})
cat = add('sports_categories', {'name': 'Football'})
tour = add('tournaments', {'name': 'Eid Cup', 'category_id': cat, 'win_points': 3, 'draw_points': 1, 'status': 'upcoming', 'start_date': TODAY})
t1 = add('teams', {'name': 'Green Stars', 'category_id': cat}); t2 = add('teams', {'name': 'Blue Riders', 'category_id': cat})
add('players', {'name': 'Player One', 'team_id': t1, 'jersey_no': 10})
r = post(admin, '/admin/m/matches/new', {'tournament_id': tour, 'home_team_id': t1, 'away_team_id': t1, 'status': 'scheduled'}); check('Team cannot play itself', 'cannot play itself' in r.text)
add('matches', {'tournament_id': tour, 'home_team_id': t1, 'away_team_id': t2, 'status': 'completed', 'home_score': 2, 'away_score': 0, 'match_at': TODAY + 'T15:00'})
ev = add('events', {'title': 'Iftar Gathering', 'event_date': '2027-02-20T17:00', 'location': 'Bir Ujjali', 'status': 'upcoming', 'registration_open': '1'}, {'cover_id': ('c.png', PNG, 'image/png')})
add('event_registrations', {'event_id': ev, 'name': 'Guest', 'phone': '01800000000', 'status': 'pending'})
note = add('notices', {'title': 'First Notice', 'body': 'Hello', 'published_on': TODAY, 'is_published': '1'}, {'image_id': ('n.png', PNG, 'image/png')})
add('notices', {'title': 'Future Secret', 'body': 'later', 'published_on': '2099-01-01', 'is_published': '1'})
add('gallery', {'title': 'Photo', 'event_id': ev, 'is_published': '1'}, {'image_id': ('g.png', PNG, 'image/png')})
add('documents', {'title': 'Constitution'}, {'file_id': ('c.pdf', b'%PDF-1.4\n%%EOF', 'application/pdf')})
don = add('donations', {'donor_name': 'আব্দুল্লাহ', 'amount': '1000.50', 'category': 'Sports', 'method': 'Cash', 'donated_on': TODAY, 'status': 'verified'})
add('donations', {'donor_name': 'Pending Person', 'amount': '999', 'category': 'General', 'method': 'bKash', 'donated_on': TODAY, 'status': 'pending'})
add('income', {'category': 'Membership fee', 'amount': '500', 'txn_date': TODAY})
add('expenses', {'category': 'Sports', 'amount': '300.25', 'txn_date': TODAY})
r = post(admin, '/admin/m/expenses/new', {'category': 'Sports', 'amount': '-5', 'txn_date': TODAY}); check('Negative amount rejected', r.status_code == 422)
proj = add('welfare_projects', {'title': 'Winter Blankets', 'kind': 'Social welfare', 'progress': 40, 'status': 'ongoing', 'is_published': '1'})
add('beneficiaries', {'name': 'Private Beneficiary', 'project_id': proj, 'consent': '1'})

d = admin.get(BASE + '/admin').text
check('Dashboard totals from database (verified only)', '৳1,500.50' in d and '৳300.25' in d and '৳1,200.25' in d)
for p in ['/admin/reports', f'/admin/reports?month={datetime.date.today().month}']:
    check(f'Report page {p}', '1,200.25' in admin.get(BASE + p).text)
def is_pdf(r): return r.status_code == 200 and r.content[:4] == b'%PDF'
for name, p in [('report', '/admin/reports?pdf=1'), ('ID card', f'/admin/idcard/{mem}'), ('receipt', f'/admin/receipt/{don}')]:
    r = admin.get(BASE + p); check(f'PDF export: {name}', is_pdf(r), r.text[:200])
    open(os.environ.get('OUT', '.') + f'/{name.replace(" ", "_")}.pdf', 'wb').write(r.content)
fid = re.search(r'/file/(\d+)', admin.get(BASE + '/admin/m/members').text)
docid = re.search(r'/file/(\d+)', admin.get(BASE + '/admin/m/member_documents').text).group(1)
check('Admin can open private file', admin.get(BASE + f'/file/{docid}').status_code == 200)
check('Private file hidden from public', anon.get(BASE + f'/file/{docid}').status_code == 404)
imgid = re.search(r'/file/(\d+)', admin.get(BASE + f'/admin/m/notices/{note}').text).group(1)
check('Public image hidden before launch', anon.get(BASE + f'/file/{imgid}').status_code == 404)

r = admin.get(BASE + '/preview'); check('Admin preview', 'Admin preview' in r.text and 'First Notice' in r.text)
check('Future notice not shown', 'Future Secret' not in r.text)
check('Preview does not open site to others', 'Something meaningful' in anon.get(BASE + '/').text)

# roles
post(admin, '/admin/users', {'action': 'create', 'name': 'Ed', 'email': 'ed@test.local', 'password': 'Editor-pass-1', 'role': 'editor'})
ed = requests.Session(); post(ed, '/admin/login', {'email': 'ed@test.local', 'password': 'Editor-pass-1'})
for p in ['/admin/m/donations', '/admin/reports', '/admin/settings', '/admin/users', '/admin/backup', '/admin/m/beneficiaries', f'/admin/receipt/{don}']:
    check(f'Editor denied: {p}', ed.get(BASE + p).status_code == 403)
check('Editor allowed: members', ed.get(BASE + '/admin/m/members').status_code == 200)
check('Editor dashboard hides money', '৳' not in ed.get(BASE + '/admin').text)

r = post(admin, '/admin/backup', {'action': 'download'}); b = json.loads(gzip.decompress(r.content)); check('Backup download', b['tables']['members'] and b['tables']['files'])
open(os.environ.get('OUT', '.') + '/backup.json.gz', 'wb').write(r.content)

r = post(admin, '/admin/backup', {'action': 'save'}); check('Save backup online', 'Backup saved online' in r.text)
dl = re.search(r'/admin/backup\?dl=(\d+)', r.text); check('Online backup downloadable', dl and json.loads(gzip.decompress(admin.get(BASE + '/admin/backup?dl=' + dl.group(1)).content))['app'] == 'bsw')
r = post(admin, '/admin/settings', {'action': 'launch', 'password': 'nope'}); check('Launch needs correct password', 'not changed' in r.text)
r = post(admin, '/admin/settings', {'action': 'launch', 'password': 'Passw0rd-long'}); check('Launch switch ON', 'now LIVE' in r.text)
r = anon.get(BASE + '/'); check('Public homepage after launch', 'Become a member' in r.text and 'First Notice' in r.text)
for p in ['/notices', f'/notices/{note}', '/events', f'/events/{ev}', '/sports', f'/sports/{tour}', '/welfare', '/gallery', '/join', '/login']:
    check(f'Public page {p}', anon.get(BASE + p).status_code == 200)
check('Standings computed', re.search(r'Green Stars</td><td>1</td><td>1</td><td>0</td><td>0</td><td>2</td><td><strong>3', anon.get(BASE + f'/sports/{tour}').text))
check('Beneficiaries never public', 'Private Beneficiary' not in anon.get(BASE + '/welfare').text)
check('Public image visible after launch', anon.get(BASE + f'/file/{imgid}').status_code == 200)
check('Private file still hidden', anon.get(BASE + f'/file/{docid}').status_code == 404)
r = post(anon, f'/events/{ev}', {'name': 'Public', 'phone': '01900000000'}); check('Public event registration', 'Registration received' in r.text)
r = post(anon, '/join', {'name': 'New Person', 'phone': '01600000000', 'email': 'new@test.local', 'password': 'Member-pass-1'}); check('Membership application', 'Application received' in r.text)
m = requests.Session(); r = post(m, '/login', {'email': 'new@test.local', 'password': 'Member-pass-1'}); check('Pending member cannot log in', 'Login failed' in r.text)
pend = re.search(r'/admin/member-status/(\d+)', admin.get(BASE + '/admin/m/members?status=pending').text).group(1)
post(admin, f'/admin/member-status/{pend}', {'status': 'active'}, form='/admin/m/members')
r = post(m, '/login', {'email': 'new@test.local', 'password': 'Member-pass-1'}); check('Approved member logs in', 'Member ID' in r.text)
check('Member downloads ID card', is_pdf(m.get(BASE + '/account?card=1')))
check('Member cannot reach admin', m.get(BASE + '/admin', allow_redirects=False).status_code == 303)
db_token = [x for x in json.loads(gzip.decompress(post(admin, '/admin/backup', {'action': 'download'}).content))['tables']['members'] if x['id'] == mem][0]['verify_token']
r = anon.get(BASE + f'/verify/{db_token}'); check('QR verification page', 'Valid active member' in r.text and '01700000000' not in r.text)

r = admin.get(BASE + f'/verify/{db_token}'); check('Mark button hidden until attendance starts', 'Mark present' not in r.text)
post(admin, '/admin/attendance', {'action': 'start', 'event_id': ev})
r = admin.get(BASE + f'/verify/{db_token}'); check('Admin scan shows Mark present', 'Mark present' in r.text)
check('Public scan has no Mark present', 'Mark present' not in anon.get(BASE + f'/verify/{db_token}').text)
r = post(admin, '/admin/attendance-mark', {'token': db_token}, form=f'/verify/{db_token}'); check('Attendance marked', 'marked present' in r.text and 'Present since' in r.text, r.text[:200])
r = post(admin, '/admin/attendance-mark', {'token': db_token}, form='/admin/attendance?x=1'); check('Duplicate scan is harmless', 'already marked' in r.text)
check('Attendance list shows member', 'Karim Uddin' in admin.get(BASE + '/admin/attendance').text)
check('Only one attendance row', admin.get(BASE + '/admin/attendance').text.count('Remove') >= 1 and admin.get(BASE + '/admin/attendance').text.count('<td>1</td>') == 1)
check('Public cannot mark attendance', anon.post(BASE + '/admin/attendance-mark', data={'token': db_token}, allow_redirects=False).status_code in (303, 419))
r = post(admin, f'/admin/member-login/{mem}', {'username': 'ab', 'password': 'Valid-pass-123'}); check('Short username rejected', 'Username:' in r.text)
r = post(admin, f'/admin/member-login/{mem}', {'username': 'karim01', 'password': 'Valid-pass-123'}); check('Admin sets member login', 'Login saved' in r.text, r.text[:200])
r = post(admin, f'/admin/member-login/{pend}', {'username': 'KARIM01', 'password': 'Other-pass-123'}); check('Duplicate username rejected', 'already taken' in r.text)
m2 = requests.Session(); r = post(m2, '/login', {'email': 'karim01', 'password': 'Valid-pass-123'}); check('Member logs in with admin-given username', 'Member ID' in r.text and 'Karim Uddin' in r.text, r.text[:200])
check('Member username login is case-insensitive', 'Member ID' in post(requests.Session(), '/login', {'email': 'KARIM01', 'password': 'Valid-pass-123'}).text)
check('Wrong member password refused', 'Login failed' in post(requests.Session(), '/login', {'email': 'karim01', 'password': 'wrong-pass-123'}).text)
r = post(m2, '/account', {'current': 'Valid-pass-123', 'new': 'Changed-pass-456'}); check('Member changes own password', 'Password changed' in r.text, r.text[:200])
check('Old password stops working', 'Login failed' in post(requests.Session(), '/login', {'email': 'karim01', 'password': 'Valid-pass-123'}).text)
check('New password works', 'Member ID' in post(requests.Session(), '/login', {'email': 'karim01', 'password': 'Changed-pass-456'}).text)
check('Editor cannot give login pages to anonymous', anon.get(BASE + f'/admin/member-login/{mem}', allow_redirects=False).status_code == 303)
post(admin, f'/admin/member-login/{mem}', {'action': 'remove'}); check('Removed login cannot log in', 'Login failed' in post(requests.Session(), '/login', {'email': 'karim01', 'password': 'Changed-pass-456'}).text)
post(admin, f'/admin/m/notices/{note}/delete', {}, form='/admin/m/notices'); check('Delete notice', anon.get(BASE + f'/notices/{note}').status_code == 404)
check('Deleted notice image removed', admin.get(BASE + f'/file/{imgid}').status_code == 404)
post(admin, '/admin/settings', {'action': 'unlaunch', 'password': 'Passw0rd-long'}); check('Re-lock site', 'Something meaningful' in anon.get(BASE + '/').text)
check('Locked again for members', m.get(BASE + '/account', allow_redirects=False).status_code == 303)

bf = requests.Session()
codes = [post(bf, '/admin/login', {'email': 'ed@test.local', 'password': 'bad'}).status_code for _ in range(7)]
check('Login rate limiting', codes[-1] == 429, codes)
post(admin, '/logout', {}, form='/admin'); check('Logout', admin.get(BASE + '/admin', allow_redirects=False).status_code == 303)

ok = sum(c for _, c in results); print(f'\n{ok}/{len(results)} passed')
json.dump(results, open(os.environ.get('OUT', '.') + '/results.json', 'w'))
sys.exit(0 if ok == len(results) else 1)
