# Test report — 21 December 2026
Environment: local PHP 8.3 development server and PostgreSQL 16. **Not yet tested on a live server.**

Result of `tests/e2e.py`: 107/107 passed

Also checked by hand: restore of a backup into an empty database; the limited database role can read data;
phone-width (390px) layout of six screens has no page-wide horizontal scroll; ID card and receipt PDFs viewed.

## Not tested
- Docker build and Apache configuration (no Docker service here)
- mPDF releases as installed by Composer (local runs used the current GitHub source)
- Supabase connection, Render hosting, HTTPS and secure cookies
- Scanning the QR code with a real phone
- Real iOS/Android devices and the dark theme

## Automated checks
```
PASS Coming Soon page
PASS Coming Soon leaks no committee names
PASS Bangla language
PASS Locked before launch: /join
PASS Locked before launch: /login
PASS Locked before launch: /account
PASS Locked before launch: /events
PASS Locked before launch: /notices
PASS Public POST blocked before launch
PASS Anonymous blocked: /admin
PASS Anonymous blocked: /admin/m/members
PASS Anonymous blocked: /admin/reports
PASS Anonymous blocked: /admin/backup
PASS Anonymous blocked: /admin/settings
PASS Anonymous blocked: /admin/users
PASS Anonymous blocked: /preview
PASS Anonymous blocked: /admin/idcard/1
PASS Anonymous blocked: /admin/receipt/1
PASS Source not served: /src/core.php
PASS Source not served: /database/schema.sql
PASS Source not served: /.env
PASS Source not served: /composer.json
PASS Setup rejects wrong key
PASS First admin created
PASS Setup disabled afterwards
PASS CSRF required
PASS Injection password rejected
PASS Admin login
PASS Create members
PASS Output escaped (XSS)
PASS Membership number assigned
PASS Member search
PASS Edit member
PASS Fake image upload rejected
PASS Create member_documents
PASS Create sports_categories
PASS Create tournaments
PASS Create teams
PASS Create teams
PASS Create players
PASS Team cannot play itself
PASS Create matches
PASS Create events
PASS Create event_registrations
PASS Create notices
PASS Create notices
PASS Create gallery
PASS Create documents
PASS Create donations
PASS Create donations
PASS Create income
PASS Create expenses
PASS Negative amount rejected
PASS Create welfare_projects
PASS Create beneficiaries
PASS Dashboard totals from database (verified only)
PASS Report page /admin/reports
PASS Report page /admin/reports?month=12
PASS PDF export: report
PASS PDF export: ID card
PASS PDF export: receipt
PASS Admin can open private file
PASS Private file hidden from public
PASS Public image hidden before launch
PASS Admin preview
PASS Future notice not shown
PASS Preview does not open site to others
PASS Editor denied: /admin/m/donations
PASS Editor denied: /admin/reports
PASS Editor denied: /admin/settings
PASS Editor denied: /admin/users
PASS Editor denied: /admin/backup
PASS Editor denied: /admin/m/beneficiaries
PASS Editor denied: /admin/receipt/1
PASS Editor allowed: members
PASS Editor dashboard hides money
PASS Backup download
PASS Launch needs correct password
PASS Launch switch ON
PASS Public homepage after launch
PASS Public page /notices
PASS Public page /notices/1
PASS Public page /events
PASS Public page /events/1
PASS Public page /sports
PASS Public page /sports/1
PASS Public page /welfare
PASS Public page /gallery
PASS Public page /join
PASS Public page /login
PASS Standings computed
PASS Beneficiaries never public
PASS Public image visible after launch
PASS Private file still hidden
PASS Public event registration
PASS Membership application
PASS Pending member cannot log in
PASS Approved member logs in
PASS Member downloads ID card
PASS Member cannot reach admin
PASS QR verification page
PASS Delete notice
PASS Deleted notice image removed
PASS Re-lock site
PASS Locked again for members
PASS Login rate limiting
PASS Logout
```
