# Backup and recovery

## PostgreSQL (catalog, orders, buyers, CMS, encrypted keys)

**Scope:** Single shared database (`eneba` / production name). All marketplace DDL and data live here (ADR-0203).

### Backup

- **Logical dumps (recommended):** `pg_dump -Fc -h HOST -U USER -d eneba -f eneba-$(date +%Y%m%d).dump`
- **Frequency:** At least daily for production; before every schema migration.
- **Retention:** 30-day rolling + monthly archives.
- **Encryption at rest:** Store dump files encrypted (S3 SSE, vault, or disk encryption).

### Restore drill

1. Create empty database: `createdb eneba_restore_test`
2. `pg_restore -h HOST -U USER -d eneba_restore_test eneba-YYYYMMDD.dump`
3. Point a staging backend at `eneba_restore_test` and run smoke: health, shell, one order read.

### Point-in-time recovery

Enable WAL archiving on managed Postgres (RDS, Cloud SQL, etc.) for PITR beyond nightly dumps.

## Digital inventory (encrypted keys)

- Keys are **only** stored as ciphertext in `inventory_digital_key` (AES-256-GCM, `KEY_ENCRYPTION_SECRET`).
- **Backup `KEY_ENCRYPTION_SECRET` separately** from database dumps (secret manager). Restoring DB without the secret makes keys unrecoverable.
- **Operational export:** Admin UI does not export plaintext keys. For disaster recovery, maintain encrypted offline escrow only if business policy requires it (out of scope for app code).

## Redis (optional storefront shell cache)

- **Safe to lose:** Redis holds `cache.storefront_shell` only; rebuild from Postgres via shell provider.
- No backup required; set `REDIS_URL` and tolerate cold cache after restore.

## R2 / media objects

- Backup bucket via Cloudflare R2 replication or periodic object sync.
- `cms_media_asset` rows reference `storage_key`; restore DB and bucket together.