# JFitness Android member app

The JFitness Android app uses the Laravel API for member registration, sign-in, email verification and password recovery. The protected dashboard displays the verified member’s name and membership number. Web management is for gym administrators, and the public website retains password recovery.

## Local setup

Run these commands from the repository root.

```powershell
Set-Location mobile
npm ci
Copy-Item .env.example .env.local
npm run android
```

Use an Android emulator or a device with USB debugging enabled. The Android command builds and installs the local development client. Use `npm start -- --dev-client` for subsequent Metro sessions. `npm run web` opens a guest-only development preview in a browser. Member registration and sign-in require an Android installation with Expo SecureStore.

The app uses stable Expo SDK 58, React Native 0.88, and NativeWind 4. NativeWind has its own Tailwind 3 configuration and lockfile in this directory. The site continues to use its existing Tailwind version. [Expo SDK 58](https://expo.dev/changelog/sdk-58) [NativeWind installation](https://www.nativewind.dev/docs/getting-started/installation)

| Connection                                     | `EXPO_PUBLIC_API_URL`                              |
| ---------------------------------------------- | -------------------------------------------------- |
| Android emulator                               | `http://10.0.2.2:8000/api/v1`                      |
| Physical Android device on the development LAN | `http://<development-computer-LAN-IP>:8000/api/v1` |
| Standalone app                                 | `https://<approved-jfitness-host>/api/v1`          |

Development HTTP on Android requires `JFITNESS_ALLOW_ANDROID_HTTP=1` when the native development client is built. Bind Laravel to the LAN only with a disposable database and synthetic accounts. The production client accepts HTTPS addresses ending in `/api/v1`. Expo embeds `EXPO_PUBLIC_*` variables in the JavaScript bundle. They are for public configuration, including the API URL. Keep database, Resend, EAS and Android signing credentials out of public configuration. [Laravel API contract](../docs/mobile-api.md)

For a USB device or an emulator using ADB reverse, bind Laravel to loopback, run `adb reverse tcp:8000 tcp:8000`, and set `EXPO_PUBLIC_API_URL=http://127.0.0.1:8000/api/v1` in the development client.

## App structure

- `src/app/(auth)` contains the guest screens. `src/app/(verification)` requires a verification token and `src/app/(member)` requires a verified member token.
- `src/lib/api.ts` handles the JSON envelope, bearer headers, timeouts and Laravel errors. `src/lib/secure-tokens.ts` stores member and verification leases separately using Expo SecureStore on Android.
- `src/stores/session.ts` keeps session state and the verified profile in memory. Startup and foreground checks use `GET /auth/me`. A rejected or expired token closes protected routes. Logout clears SecureStore and the private Query cache, then requests server revocation.
- `assets/brand` contains copies of the official site assets so the build can bundle them independently. The gym photography is illustrative. Barlow Condensed is bundled with its Open Font License in `assets/fonts`.
- Expo Camera is configured without microphone recording. The app does not request camera access during startup.

## Account verification and recovery

Registration returns a generic success message. Sign in to obtain a verification token and open the OTP screen. Paste or enter the six-digit code from Resend. Codes last ten minutes. The resend timer follows the 60-second server cooldown and honors the API’s `Retry-After` header when throttled. Verification revokes pending grants and queues a single welcome email. Sign in again to obtain a verified member token.

The password broker mails an HTTPS URL at `/reset-password/{token}?email=…`. It opens the Laravel public reset form when Android App Links are unavailable. For a signed APK, configure Laravel’s `APP_URL` and the app’s `EXPO_PUBLIC_API_URL` on the same HTTPS origin. Publish `/.well-known/assetlinks.json` on that host for package `com.jfitnessgym.mobile` using the actual APK signing certificate’s SHA-256 fingerprint. The app accepts recovery credentials only from that HTTPS origin and keeps them in memory. Custom-scheme links cannot supply recovery credentials. [Android App Links](https://docs.expo.dev/linking/android-app-links/)

Run the Laravel `email-auth` queue worker in an environment configured to deliver account email. Resend’s `onboarding@resend.dev` sender can deliver only to the Resend account owner. Verify a sending domain before delivering to members. [Resend setup](../docs/RESEND.md)

## Dashboard and membership

The dashboard shows the current term, remaining days and prepaid sessions, recent check-ins, upcoming bookings, and payment status from Laravel. Pull down to refresh on the dashboard, membership, or offering screens. The app also refreshes visible member queries on foregrounding. Workouts and Scan to Learn are marked Coming Soon.

Payments and training are available from the dashboard. Offering requests use Laravel's quote; payment submission shows the server amount, payment method instructions, optional reference, and an image preview before uploading proof to private storage. Payments stay pending for gym staff review. Confirmed receipt details can be viewed and exported as a PDF through the Android share sheet. Training displays upcoming available sessions, member bookings, cancellation state, attendance history, and server-reported prepaid credit balances. Only staff-confirmed attendance deducts an eligible session, once; reservations never authorize gym entry.

The QR membership card displays the opaque code rendered by Laravel and the member's own visit history. The last card remains in process memory for up to 15 minutes after network loss. It never verifies entry. Staff scan the code in the admin dashboard, where Laravel checks account and entitlement eligibility and records the visit. Full-screen presentation raises Android app-window brightness and restores it on close or backgrounding.

Membership shows current validity, term and pass history, official rates, approved discount categories, and published offerings. Choose a server-quoted price to create a purchase request. Where Laravel allows renewal, choose the request type as well. An expired membership can still be renewed when eligible. Created requests appear in the membership request list and await payment. Payment confirmation and membership activation remain admin actions. The mobile payment submission interface is scheduled for Phase 06F.3.

The Phase 06F.1 Android emulator opened an active membership, submitted a renewal at the Laravel quote, displayed the pending request at a compact resolution, refreshed to an expired term, and recovered from an interrupted API connection. The smoke test used synthetic records on disposable PostgreSQL.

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

Run the web and Laravel checks from the repository root. Run the authentication suite against disposable loopback PostgreSQL with fake email delivery. Production still needs its approved HTTPS API hostname and the Sanctum migration on Supabase. The local preflight used the disposable database.

Phase 06E passed 146 Laravel tests with 1,629 assertions on disposable PostgreSQL, plus Pint, PHPStan, web build and type checks, Expo Doctor (20 checks), Expo dependency compatibility, mobile TypeScript and lint, and the Android bundle export. The Android emulator connected to Laravel through ADB and verified member sign-in, profile retrieval, restart persistence, logout with server revocation, and OTP routing and resend cooldown for unverified members. A physical Android device, live Resend delivery, and signed Android App Links were unavailable for end-to-end verification.
