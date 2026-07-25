# CasaPro OS Production Runbook

Operating procedures for a production deployment. Pairs with docs/SECURITY.md (binding standard) and README.md (setup).

## 1. Processes to run

- **Web**: PHP-FPM behind nginx (or Octane for throughput). Not `artisan serve` (single-threaded, dev only).
- **Queue workers**: `php artisan queue:work --queue=default --tries=3 --max-time=3600` under a supervisor (systemd or Supervisor). Slow work (invoice generation, dunning drafts, AI batches, push fan-out, owner reports, notifications) is all queued. Scale workers with volume; run a dedicated worker for the `ai` queue if AI load is heavy.
- **Scheduler**: one cron entry drives every recurring job:
  ```
  * * * * * cd /path/to/casapro && php artisan schedule:run >> /dev/null 2>&1
  ```
  Registered jobs (verify with `php artisan schedule:list`): audit:anchor (daily 00:05 Lagos), approvals:nudge (hourly), badges:rotate-tokens (daily 01:00), wifi:rotation-reminders (daily 05:00), ai-dunning-drafts (daily 01:30), ai-anomaly-sentinel (daily 06:30), ai-owner-reports (monthly 1st 02:00), messaging retention purge, delivery custody sweep, delivery PII purge (180 days). All are timezone Africa/Lagos where time-of-day matters.
- **Realtime** (optional): `php artisan reverb:start` behind a websocket-capable proxy when `REALTIME_ENABLED=true`.

## 2. Webhooks

- Paystack: point the dashboard webhook at `https://{estate-host}/api/v1/payments/webhook`. The receiver verifies the HMAC-SHA512 signature, deduplicates by event id, and rejects stale timestamps. Set `PAYSTACK_WEBHOOK_SECRET` to the value from the Paystack dashboard.
- FCM: no inbound webhook; delivery is outbound. Token pruning is automatic on provider-invalid responses.

## 3. Audit table: append-only enforcement

`audit_logs` is a hash chain (each row carries sha256(previous_row_hash + payload); a daily anchor row is written by `audit:anchor`). Enforce append-only at the database by denying UPDATE and DELETE to the application user. Run once as an admin user, after creating the app user:

MySQL 8:
```sql
REVOKE UPDATE, DELETE ON casapro.audit_logs FROM 'casapro_app'@'%';
FLUSH PRIVILEGES;
```

MariaDB 10.4 (grant-level revoke behaves the same; if column-level was granted, revoke table-level then re-grant SELECT/INSERT):
```sql
REVOKE ALL PRIVILEGES ON casapro.audit_logs FROM 'casapro_app'@'%';
GRANT SELECT, INSERT ON casapro.audit_logs TO 'casapro_app'@'%';
FLUSH PRIVILEGES;
```

Verify chain integrity any time (and in monitoring): `php artisan audit:verify`. It exits non-zero and names the first broken row on tamper. Alert on non-zero.

## 4. APP_KEY rotation

`APP_KEY` encrypts the encrypted-cast fields (wifi passwords, TOTP secrets, ID numbers, bank account numbers, delivery access-code secrets, stayer secrets). Rotating it without re-encrypting will orphan that data. Procedure:

1. Put the app in maintenance mode: `php artisan down`.
2. Add the new key as `APP_PREVIOUS_KEYS` support: set the current key into `APP_PREVIOUS_KEYS`, generate a new `APP_KEY` (`php artisan key:generate --force`). Laravel decrypts with previous keys, encrypts with the new one.
3. Run the re-encryption command for each encrypted model (a maintenance script iterating the listed tables, re-saving each encrypted attribute), or accept lazy re-encryption on next write for low-sensitivity fields.
4. `php artisan up`. Remove the old key from `APP_PREVIOUS_KEYS` only after confirming all rows re-encrypted.

Never commit `APP_KEY`. `.env` is gitignored.

## 5. Backups and verification

- Nightly `mysqldump` (or managed snapshots) of the `casapro` database and the private storage disk (identity media, inspection photos, signed-media originals).
- A backup is not verified until it restores: monthly, restore the latest dump into a scratch database and run `php artisan migrate:status` plus `php artisan audit:verify` against it. Log the restore.
- Identity media is on a retention schedule (purged after verification per NDPR); ensure backups honor the same retention or are access-controlled equivalently.

## 6. FCM push smoke checklist (run once when real Firebase creds land)

Fake driver keeps CI green; this validates the real rail.

1. Set `PUSH_DRIVER=fcm` and `FIREBASE_CREDENTIALS` (see README Firebase prerequisites). Confirm `google-services.json` and `GoogleService-Info.plist` are in place.
2. Build the mobile app on a real device, log in as a seeded resident, accept the push pre-permission prompt (fires at first minted visitor code). Confirm the device row appears via `GET /me/devices`.
3. Trigger a gate arrival for that resident's unit (guard logs a delivery or visitor). Confirm the lock-screen push arrives, its body carries no balance/code/password/OTP (redaction rule), and tapping it deep-links to the right screen.
4. Verify quiet-hours: a non-urgent push during 22:00 to 07:00 Lagos holds and arrives in the morning summary; a food/perishable delivery bypasses quiet hours.
5. Check the HQ deliverability panel: sent, delivered, and any pruned tokens.

## 7. NDPR launch checklist

- Register with the NDPC as a data controller before go-live.
- Confirm the privacy notice page is published and consent records are captured at each collection point (identity capture, resident invitation).
- Data-subject flows live: `POST /me/data-export` (self-service export, step-up gated) and `POST /me/deletion-request` plus admin `POST /deletion-requests/{id}/anonymize` (estate_admin only, verified by the RbacMatrix test). Anonymization preserves ledger integrity by anonymizing the person, not deleting the money.
- Retention jobs scheduled: identity media purge after verification, delivery courier-PII purge at 180 days, messaging retention purge (default 24 months). Confirm each is in `schedule:list`.
- Breach response: on suspected breach, run `audit:verify`, snapshot logs, notify the NDPC within the statutory window, and follow the breach runbook in SECURITY.md.

## 8. Security posture (sales collateral, keep current)

The provable artifacts: docs/SECURITY.md (the standard), the passing authorization matrix (tests/Feature/RbacMatrixTest.php), the tenant-isolation sweep (100% of list endpoints), the audit hash chain with tamper detection, and the two-pass penetration report in docs/qa (SECURITY_REVIEW_P2.md, ISSUES.md). `composer audit` and `npm audit` are clean; larastan runs at level 5. Keep these green; they are the pitch to an estate exco or tower developer.
