# Admin commerce verification (2026-11-28)

## Automated

| Suite | Result |
|-------|--------|
| `admin/php bin/phpunit` | **27/27**, green |
| `backend/php bin/phpunit` | 38/38, green |
| `frontend/npm run build` | green |

Shared database: `postgresql://eneba_user:***@127.0.0.1:5432/eneba`

### Admin coverage highlights

- CMS: navigation reorder + shell revision bump, catalog product CRUD, media reference guard, R2 settings, RBAC (SEO vs super-admin, content manager blocked from commerce inventory).
- Commerce: encrypted key import, stock counts, offer `in_stock` sync, orders/buyers screens (`OrderAdminLifecycleTest`: cancel pending, remove order), `ROLE_ADMIN` on commerce routes.

### Config fixes in this pass

- `admin/config/services.yaml`: `KEY_ENCRYPTION_SECRET` default under `parameters`.
- `admin/.env.test`: `KEY_ENCRYPTION_SECRET` aligned with backend.
- `admin/tests/Support/AdminDatabasePreparer.php`: reset `setting` JSON to `SettingDefaults` on `force` (test isolation).
- `backend/tests/Support/TestEncryption.php`: seed inventory using the same secret as the test kernel.
- `admin/config/packages/security.yaml`: raised login throttle in `test` env (suite performs many sign-ins).

## Manual smoke (admin)

1. `cd admin && php -S 127.0.0.1:8081 -t public`
2. Sign in as a user with `ROLE_ADMIN` or `ROLE_SUPER_ADMIN`.
3. **Commerce → Inventory**: open an offer, paste keys (one per line), import; confirm stock summary and list index.
4. **Catalog → Offers**: confirm stock column and link to key import.
5. **Commerce → Orders**: cancel pending orders (releases reserved keys) or remove orders (purge record; returns allocated keys to stock).
6. **Commerce → Buyers**: list loads.
7. **Navigation / Footer / Homepage**: save changes; confirm `storefront_shell_cache.revision` increases (Navigation reorder test asserts API revision).

## Operational notes

- Never expose decrypted keys in admin UI or APIs.
- `KEY_ENCRYPTION_SECRET` must match between `admin` and `backend` for fulfillment after admin import.
- No seed data: products, offers, and keys are managed via admin.