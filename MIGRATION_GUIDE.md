# Database Migration Guide for Multi-Tenant Deployment

## Overview

This system uses PostgreSQL schema-based multi-tenancy via the `stancl/tenancy` package. Each tenant (biller) has their own PostgreSQL schema (e.g., `t_bahirdar_water`) for complete data isolation.

## Schema Structure

- **Public Schema**: Contains system-wide tables (users, billers, permissions, cache, jobs)
- **Tenant Schemas**: Each biller has their own schema (prefixed with `t_`) containing tenant-specific data
- **Migration Directories**:
  - `database/migrations/system/` - Migrations for public schema only
  - `database/migrations/tenant/` - Migrations for tenant schemas only

## Critical Rules

### ❌ NEVER DO:
- **NEVER** run `php artisan migrate` with `--path=database/migrations/tenant` - this creates tenant tables in public schema
- **NEVER** run `php artisan migrate` without specifying the system path - this may run all migrations in public schema
- **NEVER** manually create tenant tables in public schema

### ✅ ALWAYS DO:
- **ALWAYS** use schema-aware migration commands (see below)
- **ALWAYS** verify schema isolation after migrations
- **ALWAYS** use the proper migration paths for each schema type

## Deployment Commands

### Fresh Deployment (Empty Database)

```bash
# 1. Run system migrations in public schema
php artisan migrate --path=database/migrations/system --force

# 2. Create billers (this will trigger tenant schema creation)
php artisan db:seed --class=RoleSeeder
php artisan db:seed --class=PermissionSeeder
# Create your billers via admin panel or seeders

# 3. Run tenant migrations for all billers
php artisan tenants:migrate --force

# OR use the all-in-one schema-aware command:
php artisan app:migrate-with-schema --fresh --seed
```

### Updating Existing Deployment

```bash
# 1. Run new system migrations
php artisan migrate --path=database/migrations/system --force

# 2. Run new tenant migrations for all billers
php artisan tenants:migrate --force

# OR use the schema-aware command:
php artisan app:migrate-with-schema
```

### Single Tenant Migration

```bash
# Migrate a specific tenant
php artisan tenants:migrate --tenants=biller_code --force
```

## Schema-Aware Commands

The system provides custom commands to prevent schema contamination:

### `app:migrate-with-schema`
- Safely runs migrations with proper schema context
- Automatically handles system vs tenant migration separation
- Use this for all deployments

```bash
# Fresh deployment with seeding
php artisan app:migrate-with-schema --fresh --seed

# Regular deployment
php artisan app:migrate-with-schema
```

### `tenants:migrate`
- Runs tenant migrations in proper tenant schemas
- Automatically switches to each tenant's schema
- Use this for tenant-specific updates

```bash
# Migrate all tenants
php artisan tenants:migrate --force

# Migrate specific tenant
php artisan tenants:migrate --tenants=BAHIRDAR_WATER --force
```

## Verification

After running migrations, verify schema isolation:

```bash
# Check public schema tables (should only have system tables)
php artisan tinker
>>> DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");

# Check tenant schema tables (should have tenant-specific tables)
php artisan tinker
>>> DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 't_bahirdar_water' ORDER BY tablename");
```

Expected public schema tables:
- `migrations`
- `users` 
- `billers`
- `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`
- `cache`, `cache_locks`
- `jobs`, `job_batches`, `failed_jobs`
- `personal_access_tokens`
- `tenants`, `domains`

Expected tenant schema tables:
- `migrations`
- `customers`
- `bills`
- `payments`
- `receipts`
- `meter_readings`
- `inventory_categories`, `inventory_items`, `inventory_serials`, `inventory_stock_movements`
- `ledger_entries`
- `misc_charges`
- `telebirr_callbacks`
- `audit_logs`, `audit_log_views`, `saved_audit_filters`, `audit_alerts`
- `journal_entries`
- `biller_settings`

## Troubleshooting

### Issue: Tenant tables appear in public schema

**Cause**: Running `php artisan migrate --path=database/migrations/tenant` without proper schema context

**Fix**: 
```bash
# Drop the duplicate tables from public schema
php artisan migrate --path=database/migrations/system/2026_06_06_000000_cleanup_public_schema_remove_duplicate_tenant_tables.php

# Re-run tenant migrations properly
php artisan tenants:migrate --force
```

### Issue: Migrations fail with "schema does not exist"

**Cause**: Tenant schema not created before running tenant migrations

**Fix**:
```bash
# Provision the tenant first
php artisan tenant:provision BILLER_CODE

# Then run migrations
php artisan tenants:migrate --tenants=BILLER_CODE --force
```

### Issue: Foreign key constraints during cleanup

**Cause**: Tables have dependencies that need to be dropped in order

**Fix**: The cleanup migration uses `CASCADE` to handle dependencies automatically

## Migration File Creation

When creating new migrations:

### System Tables (Public Schema)
```bash
php artisan make:migration create_system_table --path=database/migrations/system
```

### Tenant Tables (Tenant Schemas)
```bash
php artisan make:migration create_tenant_table --path=database/migrations/tenant
```

## Safety Checks

Before deploying to production:

1. **Backup database**: Always create a backup before running migrations
2. **Test locally**: Run migrations on a local copy first
3. **Verify schema isolation**: Check that no tenant tables exist in public schema
4. **Run tests**: Execute test suite to ensure no breaking changes
5. **Monitor logs**: Check Laravel logs for any migration errors

## Rollback Procedure

If migrations need to be rolled back:

```bash
# Rollback system migrations
php artisan migrate:rollback --path=database/migrations/system

# Rollback tenant migrations
php artisan tenants:migrate-rollback

# OR use schema-aware rollback
php artisan app:migrate-with-schema --rollback
```

## Important Notes

- The cleanup migration `2026_06_06_000000_cleanup_public_schema_remove_duplicate_tenant_tables.php` runs automatically with system migrations to prevent schema contamination
- Never skip this cleanup migration - it's a safety measure
- The system uses PostgreSQL schemas, not separate databases, for tenant isolation
- Each tenant's schema name is `t_` followed by the biller_code slug
