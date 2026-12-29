# Mobile apps for Efnan Business and AUR Trading PLC

Both phone apps are thin wrappers around the live website. The Next.js app and API stay on the server. Website updates appear the next time staff open the app.

| Company | Site | Android package | iPhone / iPad |
| --- | --- | --- | --- |
| Efnan Business PLC | `https://coffee.efnanbusinessplc.com` | `com.efnanbusiness.stock` | Safari → Share → Add to Home Screen |
| AUR Trading PLC | AUR production host | `com.aurtrading.stock` | Safari → Share → Add to Home Screen |

This machine needs JDK 17 (`keytool` and `java` on PATH) and Node.js to build the Android APK. Bubblewrap downloads the Android SDK on the first build.

## 1. Deploy the website first

Each live site must already serve:

- `/manifest.webmanifest` with that company's name and icons
- `/sw.js`
- `/icons/icon-192.png`, `/icons/icon-512.png`, `/icons/icon-maskable-512.png`
- `/icons/apple-touch-icon.png`
- `/.well-known/assetlinks.json` with that company's Android package and SHA-256 fingerprint

Icons are generated from the company's current logo. After a logo change, phones pick up the new icon on the next website visit. Rebuild the APK only when the launcher icon baked into Android must change.

## 2. Create each signing key once

```powershell
cd mobile
.\create-signing-key.ps1 -Company efnan
.\create-signing-key.ps1 -Company aur
```

Put each printed SHA-256 into the matching deployment:

- Efnan frontend: `MOBILE_ANDROID_SHA256`
- AUR frontend: `AUR_ANDROID_SHA256`

Then deploy the website again. Back up `android.keystore` and `keystore.properties` for each company. Losing them means a new app id and a reinstall on every phone.

## 3. Build Android

```powershell
cd mobile\android\efnan
npx @bubblewrap/cli build

cd ..\aur
npx @bubblewrap/cli build
```

The signed APK is written in that company folder. Increase `appVersionCode` in `twa-manifest.json` for each new APK.

AUR Android install and Digital Asset Links need a trusted HTTPS certificate on the AUR host. HTTP or an untrusted certificate will not complete the Android wrapper check.

## 4. Install for staff

Android: copy the company APK to the phone, allow install from that source, and open it. Chrome must be installed. Staff can also use Chrome → Install app after the website is deployed.

iPhone and iPad: follow `mobile/ios/README.md`.

First confirm login, one photo upload, and one report on a real device.

Google Play is optional. Direct APK install does not need Play. App Store distribution is optional and needs Apple developer signing.

## 5. Later updates

- Website or API change: deploy the server. Phones pick it up on the next open. No new APK.
- Icon, name, or Android SDK bump: increase `appVersionCode`, run `bubblewrap build` with the same keystore, and send the new APK.
