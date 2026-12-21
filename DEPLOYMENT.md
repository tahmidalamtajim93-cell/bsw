# Deployment: Render (free) + Supabase (free)

## 1. Database (Supabase)
1. Open your project, then SQL Editor. Run `database/schema.sql`.
2. Edit `database/app_role.sql`, set a long random password, and run it.
3. Click **Connect** and copy the **Session pooler** connection string (Render cannot use the direct IPv6 address).
4. Build `DATABASE_URL`: user `bsw_app.<project-ref>`, the password from step 2, the pooler host, port `5432`,
   database `postgres`, ending `?sslmode=require`.
The `bsw` schema is not exposed by Supabase's public API. Keep it that way.

## 2. Code (GitHub)
Create an empty repository (private is fine) and upload the contents of this folder.

## 3. Web server (Render)
1. New > Web Service > choose the repository. Runtime **Docker**, plan **Free**, region **Singapore**.
2. Health check path: `/healthz`.
3. Environment variables: `DATABASE_URL` (step 1) and `SETUP_KEY` (16+ random characters).
4. Deploy, then visit `https://<name>.onrender.com/admin/setup`.

Never put passwords or keys in the repository or in a chat.

## Free plan limits
- Render free services sleep after about 15 minutes without visitors; the next visit takes up to a minute.
  On launch day, open the site a few minutes before announcing it.
- Sleeping or redeploying logs administrators out. No data is lost.
- Supabase free projects pause after a week without activity; restore them from the dashboard.
- Database size limit is 500 MB, so keep photos small (2 MB maximum each).
- Check both providers' current terms; free limits change.
