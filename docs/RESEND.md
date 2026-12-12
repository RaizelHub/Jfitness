# Resend authentication email

JFitness uses the official `resend/resend-php` SDK for its published verification and welcome templates. Copy the template ID or alias from Resend and set the following values in the untracked `.env`. Run `php artisan config:clear` after changing the settings. [Resend template sending](https://resend.com/docs/dashboard/templates/introduction) [Official PHP SDK](https://resend.com/php)

```dotenv
MAIL_MAILER=resend
MAIL_FROM_ADDRESS=onboarding@resend.dev
MAIL_FROM_NAME=JFitness
RESEND_API_KEY=
RESEND_TEMPLATE_VERIFICATION=
RESEND_TEMPLATE_WELCOME=
RESEND_WELCOME_REQUIRES_DASHBOARD_URL=false
```

| Published template             | Variables                                                        |
| ------------------------------ | ---------------------------------------------------------------- |
| `RESEND_TEMPLATE_VERIFICATION` | `MEMBER_NAME` string, `OTP_CODE` string, `EXPIRY_MINUTES` number |
| `RESEND_TEMPLATE_WELCOME`      | `MEMBER_NAME` string, `MEMBER_NUMBER` string                     |

Use the exact spelling and case shown. Set each template's subject in Resend. `OTP_CODE` must be a string to keep leading zeros. The expiration comes from the authentication service, which currently uses ten minutes. Members enter the code in JFitness. Laravel allows five attempts per code, limits verification to ten requests per minute, and applies a 60-second resend cooldown plus the hourly route limit. Successful verification consumes the code. The welcome listener runs after the verification transaction commits. A repeated submission after verification skips the welcome email. Delivery failure leaves the account verified.

If the published welcome template declares `DASHBOARD_URL` as a required string without a fallback, set `RESEND_WELCOME_REQUIRES_DASHBOARD_URL=true`. The app uses the server's `APP_URL` followed by the member dashboard route. Use HTTPS for a hosted app. Local and testing environments may use HTTP on loopback. The variable is omitted by default.

## Check the template contracts

```powershell
php artisan jfitness:email-test all --check
```

This reads the published status and variable metadata. A sending-only key may be denied access to the template metadata. In that case, confirm the published status, variable types and welcome link requirement in the Resend dashboard. Keep the runtime key limited to the access it needs for delivery. [Resend Get Template API](https://resend.com/docs/api-reference/templates/get-template)

## Send to a test inbox

```powershell
php artisan jfitness:email-test verification --to=EMAIL
php artisan jfitness:email-test welcome --to=EMAIL
php artisan jfitness:email-test all --to=EMAIL
```

Replace `EMAIL` with one explicit recipient. With `onboarding@resend.dev`, use the address registered to the Resend account. Verify a custom sending domain and update `MAIL_FROM_ADDRESS` before sending to other recipients. [Resend domains](https://resend.com/docs/dashboard/domains/introduction)

The command uses synthetic data in a local or isolated test environment. It reports API acceptance and the Resend email ID, or a redacted reason on failure. Check the Emails page in Resend for the delivery status. Automated tests replace the SDK HTTP transport and use isolated PostgreSQL.
