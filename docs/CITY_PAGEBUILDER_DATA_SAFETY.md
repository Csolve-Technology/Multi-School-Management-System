# Frontend CMS / pagebuilder data safety

## What went wrong

`scripts/cpanel-deploy.sh` used to run:

```bash
php artisan city:sync-pagebuilder-pages
```

That command **replaces** live `infixedu__pages.settings` (home, about, header, footer, contact layouts and CMS text/images) with whatever is in `database/data/city_pagebuilder_pages.json` (usually a **local demo export**).

So after `bash scripts/cpanel-deploy.sh "$(pwd)"` on the live server, production Frontend CMS content was overwritten with local JSON.

Separately, `php artisan migrate --force` may have run content-ish migrations (for example inserting **Dr. Bultosa** into `speech_sliders` and renumbering `display_order`). That does **not** wipe students/fees/users, but it does change speech/leadership rows.

---

## Immediate recovery (priority)

App-level pre-sync backups **did not exist** for the deploy that already ran. Restore from **host backups**.

### 1. Best: restore only the pagebuilder table (or rows)

In cPanel:

1. **JetBackup / Backup / Softaculous Backups** → pick a DB backup from **before** the bad deploy.
2. Prefer restoring **only** `infixedu__pages` (or the whole DB if that is the only option and you accept rolling back other post-backup writes).
3. After restore:

```bash
cd /path/to/app
php artisan cache:clear
php artisan view:clear
```

Hard-refresh the public site.

### 2. If you only have a full SQL dump

Import into a temporary database, export `infixedu__pages` for the public school, then replace those rows on production (phpMyAdmin or `mysql`).

### 3. Speech / leadership (Dr. Bultosa migration)

If production incorrectly gained a demo leader or reordered cards:

```bash
php artisan migrate:rollback --path=database/migrations/2026_03_29_214700_add_dr_bultosa_speech_slider.php --force
```

Or manually deactivate/delete that `speech_sliders` row and fix `display_order` in Admin → Speech Slider.

**Do not** roll back unrelated migrations that changed schema you still need.

### 4. What was NOT overwritten by the sync

Typical school records (students, parents, fees, attendance, users) live in other tables and were **not** replaced by the pagebuilder JSON sync. Focus recovery on Frontend CMS pages first.

---

## Going forward (deploy is production-safe)

`scripts/cpanel-deploy.sh` **no longer** syncs pagebuilder JSON by default.

| Action | Safe on live? |
|--------|----------------|
| `bash scripts/cpanel-deploy.sh` | Yes — migrate + caches only |
| `CITY_SYNC_PAGEBUILDER=1 bash scripts/cpanel-deploy.sh` | Only when you intentionally push layouts |
| `php artisan city:sync-pagebuilder-pages` | Blocked in `production` without `--force` |
| `php artisan city:sync-pagebuilder-pages --force` | Allowed; writes a backup under `storage/app/backups/pagebuilder/` first |
| `php artisan city:restore-pagebuilder-pages --latest` | Restores newest pre-sync backup |

### Push layouts the safe way

1. On **local**: edit pages → `php artisan city:export-pagebuilder-pages`
2. Review the JSON (no localhost image URLs if possible)
3. Commit / deploy **code only**
4. On **live**, only when ready:

```bash
php artisan city:sync-pagebuilder-pages --force
# if wrong:
php artisan city:restore-pagebuilder-pages --latest
```

### Keep production content out of git-driven overwrite

- Treat `infixedu__pages` as production data.
- Do not put demo CMS content into migrations.
- Prefer editing live Frontend CMS for content; use JSON sync only for controlled layout releases.
