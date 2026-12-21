# Admin guide
Log in at `/admin/login`.

**Roles** — Super admin: everything. Editor: members, sports, events, news, gallery, welfare.
Finance: donations, income, expenses, reports. Only super admins see beneficiaries, settings, users and backups.

**Members** — Add them yourself, or approve applications after launch. A membership number is assigned on approval.
Use **ID card** to download the PDF; its QR code opens a verification page showing only name, number and status.

**Sports** — Create in this order: category, teams, tournament, players, fixtures. Set a match to `completed`
with both scores and the points table updates itself.

**Events / news / gallery** — Turn on "Registration open" to accept sign-ups after launch. A notice with a
future date stays hidden until that date.

**Donations** — Only `verified` donations count. Check bKash/Nagad money in your own account first, then verify.
There is no online payment. Do not enter a donation a second time under Other income.

**Reports** — Choose month or year, then Download PDF or Print.

**Launch** — `Launch & settings`: edit announcement and launch date; use **Preview public site** to check;
on the night, type your password and press **Launch public website**.

**Forgotten password** — A super admin can add a replacement account and disable the old one. If the only super
admin is locked out, the database owner must set a new `password_hash` (made with PHP's `password_hash`) in Supabase.
