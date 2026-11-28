# Migrations moved to `admin/`

All database DDL (catalog, storefront, CMS, admin) is applied from the **admin** application:

```bash
cd admin
php bin/console doctrine:migrations:migrate --no-interaction
```

History table: `doctrine_migration_versions_admin`.

The `backend/` app has **no** migrations and **no** data bootstrap commands. Load catalog, storefront, and inventory through the admin panel.