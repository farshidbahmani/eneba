# Storefront database-driven content

**Status:** `ready-for-human` — backend **AC-059–067** + frontend storefront **AC-068** implemented

## Frontend

- Vite React app in `frontend/` — shell + homepage only
- See `frontend/docs/AC-068-verification.md`

## Store catalog (F-STORE)

- Backend: `discovery_products_list`, `discovery_products_search`, `discovery_product_get`
- Frontend: `/products`, `/search`, `/products/:productId`
- Optional `collection` query on list API (homepage “See all” links)

## Next (deferred)

- Expand catalog seed toward 30 products (assignment scale)
- ~~Cart, checkout, auth UI~~ — cart/checkout/orders + Stripe PI/webhook implemented (buyer flow MVP)