# Backup and restore

## How it works

- A backup runs every night at 2:00 (clinic time zone). **Backups > Back up now** makes one immediately.
- Each file holds all clinic data, including the logo, taken at a single moment. It is encrypted and tamper-evident.
- A file opens only with the same `APP_KEY`. **Without that key a backup is useless**, so keep the key separately from the files.
- Files older than the retention period (30 days by default, **Clinic settings**) are deleted. The newest is always kept.
- The Backups page turns amber if there has been no backup for 26 hours.

## Keep a copy off the server

This step is yours to set up. A backup on the same server is lost with the server. Either download a file weekly from the Backups page to an encrypted drive, or copy the files daily to storage with another provider:

```bash
docker compose cp app:/app/storage/app/private/backups ./offsite
```

Then sync `./offsite` with a tool such as `rclone` from the host's crontab.

To write straight to S3-compatible storage instead, run `composer require league/flysystem-aws-s3-v3`, set `BACKUP_DISK=s3` and the `AWS_*` values, and rebuild. With Docker, also add those variables to `environment` in `compose.yaml`. Use a private bucket.

## Restore on screen

**Backups > Restore** beside a stored file, or **Restore from a file** for a downloaded one. Type `RESTORE` and your password.

All current data is replaced. Before that, the whole file is verified and a safety backup of the present data is made; if anything fails, nothing changes. Everyone is signed out, and passwords return to those in the backup.

## Restore from the command line

Copy the file in, check it, then restore it.

```bash
docker compose cp ./backup.dcmsbak app:/tmp/backup.dcmsbak
```

```bash
docker compose exec app php artisan clinic:restore /tmp/backup.dcmsbak --check
```

```bash
docker compose exec app php artisan clinic:restore /tmp/backup.dcmsbak
```

## Move to a new server, or recover from a lost one

1. Deploy the **same version** of the application ([Deployment](DEPLOYMENT.md)) with the **original `APP_KEY`** in `.env`. The database password can be new.
2. Restore the newest file from the command line. No administrator account is needed first; the accounts come from the backup.
3. Sign in and check a recent patient, invoice and prescription.
4. Then upgrade the application if you need to.

The database type may differ: a MariaDB backup restores into PostgreSQL and the reverse.

## Practise

Every three months, restore the latest file on a spare machine. A backup that has never been restored is not proven. With nightly backups, a total loss can cost up to one day of entries.
