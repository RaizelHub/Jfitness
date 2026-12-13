# JFitness Android member app

This Expo Router app is the Phase 06D foundation for JFitness. It includes the native splash, welcome and account layouts, a protected member dashboard layout, and a typed connection to the Phase 06C Laravel API. Account forms are editable for layout review. Their submit actions are disabled until Phase 06E connects them to Laravel.

## Local setup

Run these commands from the repository root.

```powershell
Set-Location mobile
npm ci
Copy-Item .env.example .env.local
npm run android
```

Use an Android emulator or a device with USB debugging enabled. The Android command builds and installs the local development client. Use `npm start -- --dev-client` for subsequent Metro sessions. `npm run web` opens a guest-only development preview in a browser. Native secure authentication is available on Android when the account flow is connected.

The app uses stable Expo SDK 58, React Native 0.88, and NativeWind 4. NativeWind has its own Tailwind 3 configuration and lockfile in this directory. The site continues to use its existing Tailwind version. [Expo SDK 58](https://expo.dev/changelog/sdk-58) [NativeWind installation](https://www.nativewind.dev/docs/getting-started/installation)

| Connection                                     | `EXPO_PUBLIC_API_URL`                              |
| ---------------------------------------------- | -------------------------------------------------- |
| Android emulator                               | `http://10.0.2.2:8000/api/v1`                      |
| Physical Android device on the development LAN | `http://<development-computer-LAN-IP>:8000/api/v1` |
| Standalone app                                 | `https://<approved-jfitness-host>/api/v1`          |

Development HTTP on Android requires `JFITNESS_ALLOW_ANDROID_HTTP=1` when the native development client is built. Bind Laravel to the LAN only with a disposable database and synthetic accounts. The production client accepts HTTPS addresses ending in `/api/v1`. Expo embeds `EXPO_PUBLIC_*` variables in the JavaScript bundle. They are for public configuration, including the API URL. Keep database, Resend, EAS and Android signing credentials out of public configuration. [Laravel API contract](../docs/mobile-api.md)

## App structure

- `src/app/(auth)` contains the welcome, sign-in, registration, verification, and password recovery layouts. `src/app/(member)` contains the guarded dashboard.
- `src/lib/api.ts` handles the JSON envelope, bearer headers, timeouts and Laravel errors. `src/lib/secure-tokens.ts` stores member and verification leases separately using Expo SecureStore on Android.
- `src/stores/session.ts` holds only session status and the verified member profile in memory. At startup a saved member token is checked with `GET /auth/me` through TanStack Query. An expired or rejected token cannot open member routes. Phase 06D does not issue tokens or send account requests from the forms.
- `assets/brand` contains copies of the official site assets so the build can bundle them independently. The gym photography is illustrative. Barlow Condensed is bundled with its Open Font License in `assets/fonts`.
- Expo Camera is configured without microphone recording. The app does not request camera access during startup.

## Standalone Android APK

The configured package is `com.jfitnessgym.mobile`. Confirm availability in the owner's publishing account before Play Store registration. The app icon uses the official padded mark for both the launcher and adaptive foreground. The native splash uses the full official logo on its original black field.

Link the project to the authorized Expo account, configure Android signing there, and set `EXPO_PUBLIC_API_URL` in the EAS production environment. Run EAS commands from `mobile/`.

```powershell
npx eas-cli init
npx eas-cli build --platform android --profile development
npx eas-cli build --platform android --profile standalone
```

The development profile includes a development client and uses Metro. The standalone profile produces an installable release APK with its JavaScript and assets bundled. Verify it by installing the APK on Android and opening it with Metro stopped. [Expo APK build profiles](https://docs.expo.dev/build-reference/apk/)

## Checks

```powershell
npm run check:deps
npx expo-doctor
npm run typecheck
npm run lint
npx expo export --platform android
```

Run the web and Laravel checks from the repository root. At the Phase 06D preflight all 145 Laravel tests passed on disposable PostgreSQL, including the Phase 06C API tests. Production still needs its approved HTTPS API hostname and the Sanctum migration on Supabase. The local preflight used the disposable database.
