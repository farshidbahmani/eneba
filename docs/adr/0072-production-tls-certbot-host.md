# Production TLS: host Certbot and Nginx mounts

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Production VPS Nginx ADR-0068; Nginx image ADR-0069; HSTS prod-only ADR-0045; local dev HTTP only ADR-0066.

**Decision — approach:** **T1** — **Certbot on the VPS host**, **outside** all Docker images and containers.

**Decision — certificate authority and challenge:**

- **Let's Encrypt** with **HTTP-01** challenge on **port 80**.

**Decision — persistence:**

- Certificates and Certbot renewal configuration live in **persistent host directories** (not inside ephemeral containers).
- **Mount** required certificate paths **read-only** into the **Nginx** container (exact host paths and compose volume mappings **OPEN**).

**Decision — renewal:**

- **Automatic renewal** via **systemd timer** on the host.
- After successful renewal, **reload Nginx** (container or host-invoked reload **OPEN**) so renewed certs are picked up **without** rebuilding or replacing the Nginx image.

**Decision — HTTP / HTTPS behavior:**

- **HTTP remains available** for **ACME validation**.
- **Redirect normal HTTP traffic to HTTPS** for application routes (exact rules vs `.well-known/acme-challenge/` **OPEN** in Nginx config).

**Decision — HSTS:**

- **Enable HSTS only in production**, per **ADR-0045** (H1); **not** on local HTTP dev (ADR-0066).
- HSTS `max-age` / `includeSubDomains` — **OPEN** in ADR-0045.

**Related:** [ADR-0068](./0068-production-vps-compose-deployment.md), [ADR-0069](./0069-docker-images-ghcr-compose-layout.md), [ADR-0045](./0045-http-security-headers.md).

**OPEN:**

- Exact production **domain** name(s)
- **DNS** provider and A/AAAA records
- **`www`** redirect requirement (apex vs `www` canonical)
- Certificate mount paths in `docker-compose.prod.yml`
- Certbot deploy hook command (`docker compose exec` nginx reload vs signal)
- TLS cipher/protocol baseline in Nginx
- Staging certificates vs production LE rate limits
- Cloudflare or other proxy in front (ADR-0068) — incompatible with plain HTTP-01 unless DNS challenge adopted later

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Host Certbot | Nginx image stays minimal; host has extra moving part |
| HTTP-01 | Port 80 public; simple for single VPS |
| RO cert mounts | Safer container; renew happens on host |
| Reload not rebuild | Matches immutable image deploy ADR-0069 |