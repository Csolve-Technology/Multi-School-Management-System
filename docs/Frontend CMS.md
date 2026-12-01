Permanent fix (now in the project)
Export page layouts to committed JSON: database/data/city_pagebuilder_pages.json
Sync on deploy via php artisan city:sync-pagebuilder-pages (added to scripts/cpanel-deploy.sh)
What to do now on live

cd /home/mmcityue/public_html
git pull
bash scripts/cpanel-deploy.sh "$(pwd)"
# or manually:
php artisan city:sync-pagebuilder-pages
php artisan cache:clear
php artisan view:clear
Going forward (after every Frontend CMS layout/content change locally)

php artisan city:export-pagebuilder-pages
git add database/data/city_pagebuilder_pages.json
git commit -m "Update Frontend CMS page layouts"
git push
# then pull + deploy on live
That keeps Home / About / Contact / Header / Footer / Login sections consistent on every update without editing the live pagebuilder by hand.

Login page UI (title, brand name, button labels, placeholders, optional logo) is editable under Frontend CMS → Login Content (`/login/build`).

