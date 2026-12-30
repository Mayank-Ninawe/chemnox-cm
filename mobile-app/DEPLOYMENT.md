# Chemnox Mobile Deployment

## Local laptop testing

Backend for laptop browser only:

```bash
cd "D:\Work\Hemant kute\chemnox app\Chemnox"
C:\xampp\php83\php.exe artisan serve --host=127.0.0.1 --port=8000
```

Backend for Android phone on the same Wi-Fi:

```bash
cd "D:\Work\Hemant kute\chemnox app\Chemnox"
C:\xampp\php83\php.exe artisan serve --host=0.0.0.0 --port=8000
```

Then use `http://YOUR-LAPTOP-LAN-IP:8000` as API Base URL in the app. Do not use `127.0.0.1` from a real Android device, because that points to the phone itself.

Frontend web:

```bash
cd "D:\Work\Hemant kute\chemnox app\Chemnox\mobile-app"
npm start -- --web --localhost --port 8083
```

Login:

- API Base URL: `http://127.0.0.1:8000`
- Email: `admin@chemnox.in`
- Password: `mnk..`

For Android testing without APK, install Expo Go on the phone and run:

```bash
cd "D:\Work\Hemant kute\chemnox app\Chemnox\mobile-app"
npm start -- --lan
```

## Server web deployment

1. Make sure the Laravel backend is live and API routes respond:

```bash
curl -i -X POST "https://YOUR-DOMAIN/YOUR-LARAVEL-PUBLIC-PATH/api/v1/auth/login" \
  -H "Accept: application/json" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  --data-urlencode "email=admin@chemnox.in" \
  --data-urlencode "password=wrong"
```

Expected response for a wrong password is JSON like:

```json
{"message":"Invalid credentials"}
```

2. Before exporting a production web build, set the public Expo API URL to the live Laravel public URL:

```bash
set EXPO_PUBLIC_API_BASE_URL=https://chemnox.in/new/public
```

PowerShell:

```powershell
$env:EXPO_PUBLIC_API_BASE_URL='https://chemnox.in/new/public'
```

3. Export web build and zip the `dist` contents:

```bash
cd mobile-app
npm install
npm run web:export
```

4. Upload the contents of `mobile-app/dist` to the desired public web folder.

If deploying at the domain root or a subdomain, the default Expo export paths work directly. If deploying under a subfolder, prefer a subdomain instead, or reconfigure the web public path before export.

## Laravel backend deployment checklist

1. Upload/pull the latest backend code on the server.
2. Use PHP 8.3 CLI when running Laravel commands:

```bash
/opt/alt/php83/usr/bin/php artisan --version
```

3. Install optimized dependencies from a machine with Composer and PHP 8.3, or on server if Composer can use `/opt/alt/php83/usr/bin/php`.
4. Update server `.env` for production database, mail, `APP_URL=https://chemnox.in/new/public`, and `APP_ENV=production`.
5. Run:

```bash
/opt/alt/php83/usr/bin/php artisan migrate --force
/opt/alt/php83/usr/bin/php artisan db:seed --force
/opt/alt/php83/usr/bin/php artisan optimize:clear
/opt/alt/php83/usr/bin/php artisan config:cache
/opt/alt/php83/usr/bin/php artisan route:cache
/opt/alt/php83/usr/bin/php artisan view:cache
```

6. Make sure `storage` and `bootstrap/cache` are writable.
7. Point the domain/subdomain document root to Laravel `public`.

## Before building

1. Ensure the API URL env is set:

PowerShell:
```powershell
$env:EXPO_PUBLIC_API_BASE_URL='https://chemnox.in/new/public'
```

CMD:
```cmd
set EXPO_PUBLIC_API_BASE_URL=https://chemnox.in/new/public
```

Or create/update `mobile-app/.env`:
```
EXPO_PUBLIC_API_BASE_URL=https://chemnox.in/new/public
```

2. Install dependencies:
```bash
cd mobile-app
npm install
```

3. Verify TypeScript:
```bash
npm run typecheck
```

## Android APK build with EAS cloud

Prerequisites:

```bash
npm install -g eas-cli
cd mobile-app
eas login
```

Build internal APK:

```bash
eas build -p android --profile preview
```

The `preview` profile in `eas.json` is configured to produce an `.apk` for direct Android testing.

EAS handles plugin configuration (camera, image-picker) automatically.

## Android APK local build

Prerequisites:

- JDK 17 installed and available as `java`
- Android Studio installed
- `ANDROID_HOME` set to the Android SDK path

Commands:

```bash
cd mobile-app
npx expo prebuild --platform android
cd android
.\gradlew assembleRelease
```

APK output:

```text
mobile-app/android/app/build/outputs/apk/release/app-release.apk
```

For a quick unsigned/debug test build:

```bash
.\gradlew assembleDebug
```

Debug APK output:

```text
mobile-app/android/app/build/outputs/apk/debug/app-debug.apk
```

## App features

| Screen | Features added |
|--------|----------------|
| Orders | Shop picker buttons, product picker buttons, create order form |
| Payments | Shop picker, order picker, ledger search by shop, payment mode selector |
| Expenses | Bill/proof image upload (camera + gallery), category selector |
| Products | Search by name/SKU, batch traceability view, GTIN scan lookup |
| Tasks | Proof image upload (camera + gallery), status transitions |
| Product Demo | Product picker, shop picker, farmer name, outcome dropdown, proof image |
| Visits | Shop & order selectors (existing) |
