# City platform — performance & scaling

For ~10 schools on one city server.

## Database
- Composite indexes added by migration `2026_07_25_160300_add_city_school_performance_indexes`.
- City dashboard reads `school_daily_metrics` (nightly via `city:aggregate-metrics` at 01:15).
- Prefer InnoDB; size `innodb_buffer_pool_size` to hold working set.

## Application
- Enable PHP OPcache in production.
- Run a queue worker (`queue:work` is already scheduled every minute).
- Cache city dashboard aggregates; clear after `city:aggregate-metrics`.

## Backups
- Daily MySQL dump of the shared DB (all tenants).
- Store off-server.

## Scaling to multiple cities / regions
1. Nest organizations: Region → City → School (`organizations.parent_id`).
2. Assign city officers via `organization_user`; they only see `organization->allSchoolIds()`.
3. If one server saturates: add a read replica for reporting, or shard by `organization_id` later — application isolation remains `school_id` row-level tenancy (no rewrite).

## Ops commands
```bash
php artisan city:check-saas
php artisan city:configure-saas
php artisan city:onboard-school "School Name" schooldomain --email=admin@school.edu --password=secret --org=1
php artisan city:aggregate-metrics
php artisan db:seed --class=CityEducationOfficeSeeder
```
