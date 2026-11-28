# Product cover images (MVP)

**Status:** accepted (2026-11-25)

**Context:** Eneba-style store, homepage blocks, search, PDP, and cart need product artwork. Infrastructure not decided until Phase 5.

**Decision — one cover per product:**

- Each seeded **product** has **one** real, high-quality cover (same artwork source).
- Two **derived variants** from that source:
  - **Thumbnail** — optimized, smaller dimensions for product cards, search, catalog, homepage blocks, cart.
  - **Full-size cover** — higher resolution for the **PDP** only.
- Same artwork and **aspect ratio** across variants.
- Product stores **references/URLs** (or equivalent) for thumbnail and full image.

**Decision — delivery UX:**

- Grids and listings must **not** load full-size images.
- Prefer modern formats (**WebP** and/or **AVIF**) with sensible dimensions and compression; fallback strategy **OPEN** (e.g. WebP + JPEG).

**Decision — OUT of MVP:**

- Multi-image galleries per product.

**Hosting:** Cloudflare R2 public HTTPS URLs — [ADR-0074](./0074-product-cover-images-r2.md).

**OPEN:**

- Upload/seed pipeline details (one-off import per ADR-0074)
- Exact pixel dimensions and quality targets
- WebP/JPEG fallback strategy

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Two URLs per product | API product-card includes thumbnail; PDP includes full URL |
| Seed assets | Fixtures ship thumbnail + full paths or generation script |
| Cart/history | Thumbnail for line summaries on order list optional **OPEN** |
| Format negotiation | `Accept` or `<picture>` on frontend — **OPEN** in frontend design |