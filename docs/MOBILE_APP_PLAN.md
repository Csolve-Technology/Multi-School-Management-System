# Mobile app plan for the school management system

This plan makes the existing Laravel website usable as a phone app. The website, login, roles, and school data stay on the server. Phone users open the same pages they already use. A website update appears the next time the app is opened.

The reference is `docs/mobil-app.md`. That note describes thin phone wrappers around a live website: deploy the site first, serve a manifest, service worker, icons, and Digital Asset Links, then optionally build an Android APK. This plan adapts that sequence to this multi-school system.

Implementation starts only after this plan is accepted.

---

## 1. What the reference requires, and what this system already has

The reference says each live site must already serve:

| Reference requirement | This system today |
| --- | --- |
| Web app manifest with the site name and icons | `silviolleite/laravelpwa` is installed and `@laravelPWA` is on the admin header. The manifest uses `APP_NAME` (`InfixEdu`), not the current school name. |
| Service worker | `serviceworker.js` exists. It is registered only from the admin header. The registration scope is the script URL itself, so it does not control the site. The cache list points at unused default files, and the cache name changes on every install. |
| 192, 512, maskable, and Apple icons | Splash images exist under `public/images/icons/`. The manifest icon files (`icon-72x72.png` through `icon-512x512.png`) are missing. `asset_path()` returns a filesystem path, not a browser URL. |
| `/.well-known/assetlinks.json` | Not present. No Android package has been created. |
| HTTPS | Required on each live school and city host before install or an Android wrapper can succeed. |

Other existing pieces:

| Area | Current state |
| --- | --- |
| Login and public pages | Viewport tags exist. Manifest and service worker tags are missing, so the first screen staff open cannot be installed. |
| Responsive admin UI | Phone and tablet breakpoints exist, including the sidebar. Wide tables still need horizontal scroll. |
| Flutter API | `routes/api.php` already supports the commercial InfixEdu Flutter app: mobile login, permissions, attendance, fees, and FCM. The Flutter source is not in this repo. Using that path means building a separate application. |
| Android / iOS project | No `mobile/` folder, signing key, or Bubblewrap project. |
| Hosting | One codebase serves the city office and each school host. Tenancy is by hostname and `school_id`. |

The website is the base. The current PWA wiring is incomplete. The Flutter API stays unused for this plan.

---

## 2. Recommended approach

Follow the reference order, adapted to this system:

1. Make each live school and city host an installable website.
2. Let Android users install from Chrome, and let iPhone and iPad users use Safari → Share → Add to Home Screen.
3. Build an Android APK only if a direct APK or store listing is required.

Each live host is its own app, because each host already resolves to one tenant.

| Host | Installed name | Start page |
| --- | --- | --- |
| City office host | City Education Office name | `/login` on that host |
| School host | That school’s name | `/login` on that host |

A school install must not open the city office, and a city install must not open a school.

The first release does not need JDK, Node, or Bubblewrap. Those are only for the optional Android APK.

---

## 3. Step-by-step implementation

### Step 1. Deploy-ready website requirements

Before any phone install, each live host must serve:

- `/manifest.webmanifest` with that host’s name and icons
- `/sw.js`
- `/icons/icon-192.png`, `/icons/icon-512.png`, `/icons/icon-maskable-512.png`
- `/icons/apple-touch-icon.png`

`/.well-known/assetlinks.json` is added in the optional Android step, after a package name and signing fingerprint exist.

Icons are generated from the current school or office logo. If no usable logo exists, use the existing favicon. After a logo change, regenerate that host’s icons. Phones pick up the new icon on the next visit.

Manifest rules:

- `name` and `short_name` come from the current school or office.
- `start_url` is `/login`.
- `scope` is `/`.
- `display` is `standalone`.
- Icon URLs are public HTTP URLs.

Done when a school host returns its own name, and every icon URL returns HTTP 200.

### Step 2. Put install tags on the entry pages

Add the manifest, theme color, Apple tags, and service worker registration to:

- Admin layout
- Login pages
- Public homepage layout

Register `/sw.js` with scope `/`.

Done when the login page, before sign-in, links the manifest for that host.

### Step 3. Service worker and offline page

- Precache the offline page, manifest, and icons.
- Use the network first for page navigations.
- Cache versioned CSS, JS, and fonts.
- Do not cache logged-in HTML, student records, or API responses.
- Show an offline page when the network is unavailable.

Done when Chrome shows one service worker with scope `/`, and a refresh after login still loads live data.

### Step 4. Phone layout pass

Keep the existing pages. Check these at phone width:

- Login
- Dashboard and sidebar
- Student list and student profile
- Attendance
- Exam marks
- Fees
- Parent and student panels

Keep tables horizontally scrollable. Keep menu, search, and save controls easy to tap.

### Step 5. Phone install hint

On a phone browser, show a dismissible hint:

- Android: Install app
- iPhone and iPad: Share → Add to Home Screen

Hide the hint when the app is already running from the home screen. Keep it off desktop.

### Step 6. Deploy the website

Use the existing production path: `git pull` and `scripts/cpanel-deploy.sh`. Do not open `/install` and do not wipe data.

After deploy, open each host and confirm:

- `/manifest.webmanifest`
- `/sw.js`
- the four icon URLs
- the login page contains the manifest link

### Step 7. Install and check on a real phone

Android:

- Open the host in Chrome.
- Install the app, or add it to the home screen.
- Confirm the icon, login, one student search, one file or photo upload, and logout.

iPhone and iPad:

- Open the host in Safari.
- Share → Add to Home Screen.
- Confirm the same login, search, upload, and logout checks.

### Step 8. Optional Android APK

Do this only if Chrome install and Add to Home Screen are not enough.

The reference build needs JDK 17 and Node.js. Bubblewrap downloads the Android SDK on the first build.

Because this platform has many school hosts, do not hard-code one school URL into a single shared APK unless that APK is meant for one host only.

For each host that needs its own APK:

1. Create a signing key once and back up the keystore and properties file. Losing them means a new app id and a reinstall on every phone.
2. Put that key’s SHA-256 into the host deployment.
3. Serve `/.well-known/assetlinks.json` with the package name and SHA-256.
4. Build the signed APK so it opens that host over trusted HTTPS.
5. Increase the Android version code for each new APK.

A trusted HTTPS certificate is required. HTTP or an untrusted certificate will not complete the Android wrapper check.

Direct APK install does not need Google Play. App Store distribution stays optional and needs Apple signing.

### Step 9. Later updates

- Website change: deploy the server. Phones pick it up on the next open. No new APK.
- Icon, name, or Android wrapper change: regenerate website icons, and rebuild the APK only when the launcher icon or package baked into Android must change.

---

## 4. What changes in this codebase

| Area | Change |
| --- | --- |
| Manifest route | Return the current host’s name, `/login`, and icon URLs. |
| Icon generator | Create the reference icon sizes from the current logo, stored per school. |
| Login, admin, and public layouts | Add install tags and register `/sw.js` with scope `/`. |
| `public/sw.js` | New service worker. Stop registering the current `serviceworker.js` after the new one is live. |
| Offline page | Short branded offline message. |
| Install hint | Phone-only install instructions. |
| Optional `mobile/` folder | Signing and Bubblewrap files, only if Step 8 is approved. |
| Optional asset links route | Per-host package name and SHA-256, only for an APK host. |

No new student, fee, or exam tables are required. The Flutter API and FCM settings stay unchanged.

---

## 5. Performance and safety

- Static assets may be cached. Logged-in pages always come from the network.
- The service worker must not store student lists or login pages.
- Icon generation writes new files and does not replace uploaded school logos.
- Production deploys stay additive.

---

## 6. First release scope

Included:

- Installable website on each school and city host
- Home-screen install on Android and iPhone
- Phone checks for login, student search, upload, and logout

Left for later:

- Android APK, unless Step 8 is approved
- Google Play or App Store listing
- A separate Flutter or other native app
- Offline editing of student records
- Push notifications inside the installed web app

---

## 7. Acceptance checks

- A school login page can be installed, and the installed name matches that school.
- The city office host installs as the city office.
- Login, dashboard, student search, upload, and logout work inside the installed app.
- Offline shows the offline page. Online loads live data again.
- A website deploy is visible the next time the app is opened.
- Desktop use stays the same.

---

## 8. Order of work

1. Manifest, icons, and install tags.
2. Service worker and offline page.
3. Phone layout pass and install hint.
4. Live HTTPS deploy and phone install test.
5. Optional Android APK, only if still needed.
