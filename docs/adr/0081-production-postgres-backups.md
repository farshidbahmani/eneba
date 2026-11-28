# Production PostgreSQL backups

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Containerized Postgres on VPS ADR-0068; secrets ADR-0047; env layout ADR-0080; encrypted keys in DB ADR-0036.

**Decision — policy:** **B2** — **automated daily** PostgreSQL backups on the **production VPS** (MVP demo).

---

## Requirements

- **Host-level** **cron job** or **systemd timer** runs **`pg_dump`** against the **production** database.
- Backup files stored on a **persistent host directory** **outside** the PostgreSQL container filesystem.
- Backups **must not** depend on the **database container lifecycle** (survive container recreate).
- **Consistent, timestamped** backup file naming convention (exact pattern **OPEN**).
- **Failed** backup runs must be **detectable** and **must not** silently **overwrite** the last **successful** backup.
- **Do not** store database credentials directly in **scripts** or **commit** them to the repository (read from host env or secure inject — ADR-0080).

**Decision — documentation:**

- Document **backup command**, **scheduling mechanism**, and **backup location** (e.g. `docs/operations/` path **OPEN**).

**OUT of scope for this ADR (OPEN):**

- **Retention** policy (how many daily copies kept)
- **Backup encryption** at rest
- **Off-VPS** replication or object-store copies
- **Restore** procedure and validation drills
- **RTO / RPO** targets

**Related:** [ADR-0068](./0068-production-vps-compose-deployment.md), [ADR-0080](./0080-environment-files-layout.md).

**OPEN:**

- `pg_dump` format (custom `-Fc` vs plain SQL)
- Whether dump runs via `docker compose exec` vs `pg_dump` on host network to exposed internal port (**must not** expose Postgres publicly — ADR-0068)
- Alerting on failure (email, log-only)
- Backup permissions and ownership on host path
- Interaction with migration deploy (ADR-0070) during dump window

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Daily automated | Protects demo/prod data beyond disposable seed |
| Host path outside container | Aligns with volume independence |
| Credentials not in repo | Operator must configure host env securely |
| Retention OPEN | Disk growth unmanaged until decided |