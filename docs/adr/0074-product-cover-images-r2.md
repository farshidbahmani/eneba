# Product cover images: Cloudflare R2 hosting

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Cover variants and API fields ADR-0015; seed-only catalog ADR-0002; same-origin app ADR-0040; CSP ADR-0045; secrets ADR-0047; no upload UI in MVP.

**Decision — hosting (Option I3):**

- Store seeded product cover **files** in a **Cloudflare R2** bucket.
- Serve via **public HTTPS URLs**, preferably a **custom media domain** (exact domain/bucket **OPEN**).
- **PostgreSQL** catalog data stores **absolute HTTPS URLs** for thumbnail and full-cover variants (ADR-0015).

**Decision — delivery path:**

- Browsers load images **directly** from the R2 **public media endpoint** (or custom domain in front of R2).
- **Nginx must not** proxy or serve these product cover files.
- **No additional image-processing service** in MVP (derivatives produced in seed/import tooling **OPEN**).

**Decision — seeding:**

- **No image upload UI** (ADR-0002).
- Images uploaded via **one-off seed/import process** (script or manual R2 upload + fixture URLs — **OPEN**).

**Decision — secrets:**

- **R2 credentials** (API tokens, etc.) **outside** repository and **outside** Docker images (ADR-0047).
- **Public** image delivery MUST **not** expose storage credentials (use public bucket/custom domain pattern appropriate to R2).

**Related:** [ADR-0015](./0015-product-cover-images.md), [ADR-0045](./0045-http-security-headers.md) (CSP `img-src` allowlist **OPEN**).

**OPEN:**

- Exact bucket name, region, and public access configuration
- Custom media domain, DNS, and TLS on media host
- URL path conventions (`/products/{id}/thumb.webp` etc.)
- WebP/JPEG (or AVIF) **fallback** pipeline and optimization strategy
- Exact pixel dimensions and quality targets (ADR-0015)
- Whether seed script uses S3-compatible API from CI or operator workstation only
- Cache-Control headers on R2 objects
- Dev/local behavior: same public URLs vs local placeholder assets **OPEN**
- Order line snapshot thumb URLs: copy absolute URL at order time vs product id lookup **OPEN** (ADR-0032)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| R2 + public URLs | Offloads bytes from VPS; extra infra and CSP allowlist |
| Absolute URLs in DB | Simple API; URL changes need migration/fixtures |
| No Nginx media | Smaller Nginx image; cross-origin `img` (no cookies by default) |
| No processing service | Thumbnail/full must exist before seed references them |