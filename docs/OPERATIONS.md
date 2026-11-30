# Operations

## MySQL backups

The `scripts/backup-db.sh` script uses `mysqldump` and `gzip`. Run it on a Linux host with `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` exported. `BACKUP_DIR` is optional and defaults to `storage/backups`. The script creates owner-only archives; configure a separate retention policy for old backups. Back up uploaded media separately.

## Password reset mail

Password reset uses PHP's built-in `mail()` transport and the `MAIL_FROM` setting. Configure the PHP host's mail transport before exposing password recovery. The `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, and `MAIL_PASSWORD` example variables are not used by this transport.

## Scheduled publishing

Schedule `php scripts/publish-scheduled.php` to run regularly (for example, every five minutes). The command publishes only rows whose scheduled time has passed.
