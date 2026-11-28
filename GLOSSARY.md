# Marketplace

Eneba-inspired digital marketplace: visitors browse catalog data managed in admin, compare seller offers on a product, purchase while signed in, and receive digital keys.

## Language

**Product**:
One purchasable edition or variant (e.g. a specific game title, platform, and region). Carries **Platform**, **Region**, and other catalog attributes. One product page shows many offers for that exact variant. A different platform or region is a different product.
_Avoid_: SKU (unless referring to inventory), listing (when meaning seller-specific), generic “game” spanning all editions

**Platform**:
Where or how the digital good is redeemed (e.g. Steam, PlayStation, Xbox). Fixed on the product, not on individual offers.
_Avoid_: Store (UI sense), device

**Region**:
Geographic or activation restriction for the product (e.g. EU, GLOBAL). Fixed on the product. Another region is another product.
_Avoid_: Country (unless that is the canonical activation term), locale

**Offer**:
A seller’s priced availability for one product: **seller**, **price**, and **stock** (count of unallocated digital keys). Buyers compare offers on the product page.
_Avoid_: Listing, deal (homepage marketing sense)

**Listing price**:
The catalog’s display and sort price for a product: the lowest price among **eligible** offers (typically in-stock). Used for store filters and price sort, not necessarily the offer the buyer will choose on the product page.
_Avoid_: From price, was price

**Reference price**:
Optional suggested/compare-at amount on the product (`referencePriceCents`). Used only for **verifiable discount** display when it exceeds listing price. Not used for checkout.
_Avoid_: MSRP (unless configured that way), strike price without reference data

**Deal**:
A product **featured** on the Deals homepage block via `isDeal` or curated collection rules. Not the same as having a computed discount; see ADR-0014.
_Avoid_: Sale (unless UI label), promotion

**Sales count**:
Popularity integer on a product (`sales_count`) for Best Sellers homepage ordering. Not derived from live orders in MVP unless later wired.
_Avoid_: Units sold, revenue

**Edition**:
The combination of product identity attributes (title + platform + region and similar) that defines a single product row. Not a separate purchasable layer below product.
_Avoid_: SKU, bundle (unless we add bundles later)

**Publisher**:
Company that published the game; product-level display field on PDP.
_Avoid_: Seller (marketplace seller is different)

**Developer**:
Studio that developed the game; optional product-level field when set on the product.
_Avoid_: Publisher

**Seller**:
A marketplace participant who provides offers. Represented in data only; **not** a sign-in role in assignment scope.
_Avoid_: Vendor, merchant (unless user prefers later)

**Game key**:
The deliverable activation code for a game product (PC or console). MVP catalog sells game keys only; one key per purchased unit.
_Avoid_: Code, serial (UI shorthand OK)

**Digital key**:
The stored secret inventory unit tied to an offer (in MVP, always a game key).
_Avoid_: License file, voucher

**Category**:
A browsing dimension for products (MVP: genre such as Action or RPG). Category is a product-level attribute, not per offer.
_Avoid_: Tag (unless we unify later), collection

**Homepage block**:
A server-driven section on the landing page (banner, best sellers, deals, category shortcuts in MVP). Each block type is loaded from its own API or query source.
_Avoid_: Widget (UI OK), section (UI OK)

**Search**:
Finding products by name via PostgreSQL trigram similarity; results ranked and returned as store product cards.
_Avoid_: Full-text search engine (out of MVP scope)

**Product type**:
Discriminator for what kind of digital good a product is (MVP value: game key). Future types may be added without implementing their rules now.
_Avoid_: SKU type, item class

**Cover image**:
The product’s artwork. MVP provides thumbnail (listings) and full-size (PDP) URLs from one source image.
_Avoid_: Banner (homepage), screenshot gallery

**Buyer**:
A registered user with email/password credentials. Can log in, reset password, check out, and view order history. Guests may browse but not complete purchase.
_Avoid_: Customer, user (too generic in UI copy)

**Account**:
The buyer’s identity record (email, password hash). MVP has no email-verified flag for checkout gating.
_Avoid_: User profile (unless profile features added)

**Cart**:
A collection of cart lines. May exist for a **guest** (session or browser identity) or a **buyer** (account). Checkout uses the buyer’s cart after authentication.
_Avoid_: Basket (acceptable in UI)

**Cart line**:
One offer in the shopping cart with a quantity from 1 to 5, bounded by that offer’s available stock. Price and seller come from the offer; platform and region come from the offer’s product. May be marked unavailable or requiring quantity adjustment when stock drops (ADR-0035).
_Avoid_: Cart item (acceptable in UI), line item (prefer in order context)

**Guest**:
A visitor who is not signed in. May browse the catalog and use a guest cart; cannot complete checkout or view order history.
_Avoid_: Anonymous user (technical only)

**Order**:
A buyer’s purchase record from checkout, with lines, totals, statuses, and allocated keys when fulfilled.
_Avoid_: Transaction, payment (payment is one aspect of an order)

**Inventory conflict**:
Order status when payment succeeded but required keys could not be fulfilled (e.g. late payment after reservation expiry). Triggers automatic full refund and no key delivery (ADR-0021).
_Avoid_: Out of stock (use before order creation)

**Payment failed**:
Terminal order status after server-verified payment failure; reserved keys released (ADR-0026).
_Avoid_: Failed (generic)

**Cancelled**:
Terminal order status after confirmed payment cancellation before successful capture; reserved keys released (ADR-0026).
_Avoid_: Canceled order (US spelling in code OK)

**Expired**:
Terminal order status when reservation TTL elapsed while still pending payment; keys released; distinct from cancelled (ADR-0029).
_Avoid_: Timeout (UI copy OK)

**Pending payment**:
Intermediate order status after create; keys reserved but not delivered until terminal success (ADR-0028).
_Avoid_: Awaiting payment (UI label OK)

**Fulfilled**:
Terminal success status after verified payment and key allocation; keys visible on order detail only (ADR-0027).
_Avoid_: Completed, delivered

**Fulfillment failed**:
Payment succeeded but allocation could not complete; no keys; full refund (ADR-0027). Not the same as inventory conflict.
_Avoid_: Failed delivery

**Order history**:
The signed-in buyer’s list of past orders (summary only). Full line and key data appear on **order detail** only.
_Avoid_: Purchases page (UI label OK)

**Order line**:
A purchased offer line on an order with snapshotted catalog fields, unit price, quantity, and allocated keys when fulfilled (ADR-0032).
_Avoid_: Cart line

**Payment**:
Buyer settlement via Stripe Test Mode. Authoritative outcome comes from **server-verified** Payment Intent state and **webhooks**, not from the client alone.
_Avoid_: Checkout (the flow), charge (Stripe term OK in integration docs)

**Checkout review**:
Read-only server step returning current prices, stock, and totals before the buyer confirms and an order is created. Does not reserve keys (ADR-0024).
_Avoid_: Quote (unless UI copy)

**Money**:
Amounts in **EUR** as **integer minor units** (cents). Used for offers, cart, orders, and Payment Intents.
_Avoid_: Float price, dollar

**Stock**:
Sellable capacity for an offer: keys neither allocated nor actively reserved (exact counting **OPEN** until key binding decided).
_Avoid_: Inventory (acceptable as technical term), quantity on hand without allocation state

**Reservation**:
Temporary hold of key quantity (and possibly specific keys) for an order in `pending_payment`, expiring after **20 minutes**. Released on failure, cancel, or expiry.
_Avoid_: Hold (UI), lock (implementation)

**Allocation**:
Permanent assignment of specific digital keys to an order line after **server-verified payment success**.
_Avoid_: Delivery (buyer-visible step may follow), sale

**Key state**:
Lifecycle of a digital key row: `available` → `reserved` (order hold) → `allocated` (sold). See ADR-0020.
_Avoid_: Status (order status is separate)