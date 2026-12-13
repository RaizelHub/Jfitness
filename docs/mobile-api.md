# JFitness Mobile REST API v1

The API serves the member application through Laravel and Supabase PostgreSQL. The Inertia admin dashboard uses web session authentication. Members authenticate in the Android app. Web password recovery stays public. Mobile requests use Sanctum bearer tokens with endpoint-specific permissions. [Laravel Sanctum](https://laravel.com/docs/13.x/sanctum)

## Base URL

| Environment                                 | Base URL                                                                                          |
| ------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| Local API client                            | `http://127.0.0.1:8000/api/v1`                                                                    |
| Android emulator                            | `http://10.0.2.2:8000/api/v1` when it runs on the Laravel host                                    |
| Physical Android device on the same network | `http://<development-computer-LAN-IP>:8000/api/v1`, for example `http://192.168.1.50:8000/api/v1` |
| Production                                  | `https://<approved-jfitness-host>/api/v1`. The actual production hostname is pending.             |

For a physical-device test, use a disposable development database and synthetic accounts. On Windows, find the IPv4 address of the active network adapter with `ipconfig`. Run `php artisan serve --host=0.0.0.0 --port=8000` and open the corresponding HTTP URL on the device. Both devices need the same trusted development network, with the port reachable through the Windows firewall. Use an HTTPS development endpoint when the Android debug build requires it. Keep production cleartext HTTP disabled. [Disposable PostgreSQL setup](DATABASE.md#disposable-postgresql-tests)

For deployment, set `APP_ENV=production`, `APP_DEBUG=false` and the approved HTTPS `APP_URL`. If a reverse proxy terminates TLS, configure `TRUSTED_PROXY_ADDRESSES` with its specific addresses or CIDR ranges and configure it to replace incoming forwarded headers. Apply the additive Sanctum migration with the schema owner. Verify that the Laravel runtime role can access the token table and sequence and that Data API roles have no access before serving the new version. Keep API tokens and raw request bodies out of access and application logs. Keep the Resend worker processing `email-auth` and `email` using the existing Resend setup. [Database access runbook](DATABASE.md#schema-ownership-and-access) [Resend worker setup](RESEND.md#queue-status-and-password-reset)

## Authentication

Use `Accept: application/json` and `Content-Type: application/json` on JSON requests. Send authenticated requests with `Authorization: Bearer <token>`.

| Method and path              | Token        | Request and success                                                                                                                                                                                                                                                           |
| ---------------------------- | ------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `POST /auth/register`        | None         | `name`, `email`, `password`, `password_confirmation`. Returns the same `202` for a new or existing address. A new account queues an initial verification email.                                                                                                               |
| `POST /auth/login`           | None         | `email`, `password`, `device_name` (up to 100 characters). Returns `200` with a token and its scope indicated by `verification_required`. For accounts with enrolled two-factor authentication, repeat with either a six-digit `two_factor_code` string or a `recovery_code`. |
| `POST /auth/verify-email`    | Verification | `code` as a six-digit string, including any leading zero. Returns `200`. Sign in again for full access.                                                                                                                                                                       |
| `POST /auth/resend-otp`      | Verification | Empty body. Returns `202` when a code is requested.                                                                                                                                                                                                                           |
| `POST /auth/forgot-password` | None         | `email`. Returns a generic `202`. The existing delivery configuration sends the password reset link to an eligible member.                                                                                                                                                    |
| `POST /auth/reset-password`  | None         | `email`, `token` from the email link, `password`, `password_confirmation`. Returns `204`. The existing hosted reset page can also consume the link.                                                                                                                           |
| `POST /auth/logout`          | Either       | Empty body. Returns `204` and revokes the bearer used for this request.                                                                                                                                                                                                       |
| `GET /auth/me`               | Member       | Returns the verified member's own profile.                                                                                                                                                                                                                                    |

Use the shared Laravel password rules. Account creation and reset accept passwords of at most 72 bytes. The login and registration endpoints are rate limited by IP and normalized email. Verification codes expire after 10 minutes, allow five attempts per code, and are consumed once. Resending has the existing 60-second cooldown and account limit.

A verification token expires after **10 minutes** and cannot open member modules. Successful verification revokes verification tokens. A member token expires after **30 days**. At expiry, sign in again. Logout revokes one token. A password reset revokes all of the account's mobile tokens, and email, password, role and authenticator changes revoke existing tokens. Archived members cannot use the API. Administrator accounts are restricted to the existing web flows.

Example login request and response:

```http
POST /api/v1/auth/login HTTP/1.1
Content-Type: application/json
Accept: application/json

{"email":"member@example.test","password":"synthetic-password","device_name":"Android test device"}
```

```json
{
    "data": {
        "token": "<returned-once>",
        "token_type": "Bearer",
        "expires_at": "2027-01-12T12:00:00.000000Z",
        "verification_required": false
    }
}
```

## Member endpoints

All routes in this table require a verified member bearer. Paths are relative to `/api/v1`. Identifiers in braces are numeric.

| Method and path                              | Result                                                                                                               |
| -------------------------------------------- | -------------------------------------------------------------------------------------------------------------------- |
| `GET /profile`                               | Name, email, membership number and verification status for the current account.                                      |
| `GET /dashboard`                             | Own profile, membership, prepaid balance, bookings, visits and payment summaries.                                    |
| `GET /gym-rates`                             | Official advertised rates and real active rate categories, including approval for the requesting member.             |
| `GET /offerings`                             | Current published, bookable membership offerings and day passes. Paginated.                                          |
| `GET /offerings/{offering}`                  | Offering, eligible price options, renewal eligibility and pending-request state.                                     |
| `POST /offerings/{offering}/requests`        | Start a purchase or renewal from an eligible price option. Returns `201`.                                            |
| `GET /membership`                            | Membership status, current confirmed membership and active confirmed passes.                                         |
| `GET /membership/history`                    | Confirmed membership and day pass history. Paginated.                                                                |
| `GET /membership/requests`                   | Own purchase requests and totals, including existing prepaid requests awaiting payment. Paginated.                   |
| `GET /qr-card`                               | Member and membership state plus a relative `image_path` when the card is available.                                 |
| `GET /qr-card/image`                         | Private `image/svg+xml` response for the current member. Send the bearer with the image request.                     |
| `GET /visits`                                | Own gym visits, paginated with business date and check-in time.                                                      |
| `GET /visits/recent`                         | Latest five own visits for brief card-history refresh.                                                               |
| `GET /payment-methods`                       | Active methods that members can use, their instructions and evidence requirements.                                   |
| `GET /payments`                              | Own payment history. Paginated.                                                                                      |
| `GET /payments/{payment}`                    | Own payment, its current status and receipt link if available.                                                       |
| `POST /purchases/{purchase}/payments`        | Submit payment and any required proof. Returns `201` with status `pending`.                                          |
| `GET /receipts`                              | Own confirmed receipts. Paginated.                                                                                   |
| `GET /receipts/{receipt}`                    | Own receipt, amount, business date and saved terms.                                                                  |
| `GET /training/sessions?kind=group`          | Upcoming open sessions. `kind` may also be `personal` or omitted. Paginated.                                         |
| `GET /training/sessions/{session}`           | Available session and the member's existing reservation if present.                                                  |
| `POST /training/sessions/{session}/bookings` | Reserve an eligible session. Returns `201` for a new reservation and `200` when the same reservation already exists. |
| `GET /training/bookings`                     | Own bookings and related attendance results. Paginated.                                                              |
| `GET /training/bookings/{booking}`           | Own booking status and current cancellation eligibility.                                                             |
| `POST /training/bookings/{booking}/cancel`   | Request cancellation under the existing policy. Returns the current booking.                                         |
| `GET /training/attendance`                   | Own bookings with recorded attendance. Paginated.                                                                    |
| `GET /training/prepaid-balances`             | Own balances, validity, granted, remaining, held and unreserved credits. Paginated.                                  |

Consult the prices returned by the offering endpoint before creating a purchase. The advertised rates are ₱200 Yearly Membership, ₱500 Monthly, ₱600 Non-Member, 1st and 2nd payment, ₱60 Regular Session, ₱50 College and ₱40 High School. The poster wording remains intact. Purchases and renewals use the database quote and existing eligibility rules. Send centavos as integers. Server timestamps are UTC, and calendar business dates follow Asia/Manila.

Dashboard and membership term summaries return `remaining_days` as the remaining duration rounded up to whole 24-hour days. It is zero at expiry and null before a term starts. The app displays a reminder at seven days or fewer and keeps the account and renewal screens available after expiration. The dashboard total `prepaid_sessions_remaining` sums active packages. Reserved sessions continue to count until attendance is confirmed. `upcoming_bookings` includes up to three upcoming, uncancelled reservations and contains only the booked session's ID, title and start time. Dashboard `pending_request` and list entries from `/membership/requests` expose each request's `latest_payment_status`. The dashboard's `latest_payment` summarizes the account's most recent payment. There is no announcements endpoint.

```json
{
    "price_option": "base",
    "expected_price_cents": 50000,
    "purpose": "purchase"
}
```

`price_option` is `base`, `rate:<id>`, or `promotion:<id>` from the offering response. Set `purpose` to `renewal` only when eligible. Refresh the quote when the server rejects a stale price. Payment confirmation and attendance remain web-admin actions. A reservation holds a qualifying credit and does not authorize gym entry. The server deducts that credit only after valid attendance and exactly once.

The Android training screens display upcoming sessions and remaining spots, member-owned bookings, cancellation eligibility, staff-recorded attendance, and prepaid balances. The client submits reservations and cancellations through the routes above. It does not display coach information. A reserved booking never grants entry; the admin scanner and attendance action remain separate.

## Payment evidence

Send `POST /purchases/{purchase}/payments` as `multipart/form-data` with `payment_method_id`, `reference` when required, and `evidence` when required. For a method without proof, use JSON or multipart with the applicable fields. Reference values can contain up to 100 characters using letters, digits, spaces, underscores, periods, slashes or hyphens. Start with a letter or digit. The Laravel upload rules accept JPEG, PNG and WebP images up to 5 MiB and 6000 × 6000 pixels. The web server, PHP and any proxy must allow the multipart overhead above 5 MiB. The response includes an evidence flag. Files stay in the private evidence disk.

The Android purchase flow starts from the offering's server quote and submits a purchase or renewal request before opening payment submission. It lists active non-cash payment methods and previews proof before upload. Submitted payments remain pending until staff review; confirmed or rejected status and any rejection reason come from the payment resource. A rejected payment can be resubmitted when the request remains payable. The client does not calculate totals or confirm payments.

Receipt endpoints return the saved receipt snapshot to its owner. The Android receipt screen creates a PDF from those returned values and opens the native share sheet so the member can save or share a copy. The API receipt remains the authoritative record.

```powershell
curl.exe -X POST "$api/purchases/123/payments" -H "Authorization: Bearer $token" -H "Accept: application/json" -F "payment_method_id=2" -F "reference=DEMO123" -F "evidence=@synthetic-proof.png"
```

## Responses and integration

Successful JSON responses have a `data` property. Paginated endpoints provide `data`, `links` and `meta`. Use `page` and `per_page`, which defaults to 15 and accepts 1 through 50. A `204` has no body. The QR image is a separate SVG endpoint.

```json
{
    "code": "validation_failed",
    "message": "Check the submitted fields.",
    "errors": {
        "evidence": ["Attach payment evidence."]
    }
}
```

| HTTP status | Code or meaning                                                                                    |
| ----------- | -------------------------------------------------------------------------------------------------- |
| `401`       | `unauthenticated` or `invalid_credentials`. Handle token expiry by signing in again.               |
| `403`       | `forbidden`, `verification_required` or `verification_unavailable`.                                |
| `404`       | `not_found` for absent or non-visible resources.                                                   |
| `405`       | `method_not_allowed`.                                                                              |
| `413`       | `payload_too_large` when Laravel receives an oversized upload. A proxy may respond before Laravel. |
| `422`       | `validation_failed`, `two_factor_required`, `invalid_verification_code`, or `invalid_reset_token`. |
| `426`       | `https_required` on an insecure production request.                                                |
| `429`       | `rate_limited` or `verification_unavailable`. Honor the `Retry-After` header when present.         |
| `5xx`       | `server_error`.                                                                                    |

The Android client stores verification and member tokens separately in Expo SecureStore. It checks the active member token with `GET /auth/me` at startup and handles expiry or revocation through unauthorized API responses. It clears private data on logout and account changes. The QR card retains its last image in process memory for up to 15 minutes after network loss. This cached card does not authorize entry. Laravel checks the credential and current entitlement during admin check-in. The API sends QR SVG with `Cache-Control: private, no-store`. The HTTPS email link uses the Laravel reset page as a fallback. Android can take over when the same HTTPS origin is verified for the signed app. [Mobile setup](../mobile/README.md)

The [Postman collection](mobile-api.postman_collection.json) groups the endpoints. Set its base URL and supply synthetic fixture IDs and local tokens through a private Postman environment. Select a local synthetic image when running the multipart request. Test tokens and OTPs belong in local tooling only.
