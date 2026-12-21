# Backup and restore
**Weekly, and before and after the launch:** Admin > Backup > Download. Keep two copies in private places:
the file holds personal data and password hashes.

**Restore** into a new, empty database:
```bash
psql "$OWNER_URL" -f database/schema.sql
DATABASE_URL="$OWNER_URL" php bin/restore.php bsw-backup-YYYY-MM-DD-HHMMSS.json.gz
```
Then run `database/app_role.sql` on the new database and update `DATABASE_URL` on Render.

Alternative: `pg_dump --schema=bsw -Fc "$OWNER_URL" > bsw.dump` and `pg_restore -d "$NEW_URL" bsw.dump`.
