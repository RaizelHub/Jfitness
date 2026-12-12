# Resend transactional email

JFitness uses the official Resend PHP SDK with published templates. Keep credentials and template IDs in the untracked environment. The app accepts a template UUID, alias, or Resend dashboard template link. Run `php artisan config:clear` after changing the environment. [Resend templates](https://resend.com/docs/dashboard/templates/introduction)

## Configuration and event map

Use the [Resend dashboard migration guide](BRANDING.md#resend-dashboard-migration) when applying the official gym branding to the existing templates.

Set `MAIL_MAILER=resend`, `MAIL_FROM_NAME=JFitness`, `MAIL_FROM_ADDRESS`, and `RESEND_API_KEY`. Use the twelve template variables in `.env.example`. Keep the template subjects in Resend. Variable keys are case-sensitive. All values are strings except `EXPIRY_MINUTES` and `DAYS_REMAINING`, which are integers.

| Configuration suffix   | Dispatch source                                             | Variables                                                                                                                                                              |
| ---------------------- | ----------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `VERIFICATION`         | Registration or throttled resend                            | `MEMBER_NAME`, `OTP_CODE`, `EXPIRY_MINUTES`                                                                                                                            |
| `WELCOME`              | Committed member verification                               | `MEMBER_NAME`, `MEMBER_NUMBER`                                                                                                                                         |
| `PASSWORD_RESET`       | Laravel password broker                                     | `MEMBER_NAME`, `RESET_URL`, `EXPIRY_MINUTES`                                                                                                                           |
| `PAYMENT_CONFIRMED`    | Committed confirmation when selected                        | `MEMBER_NAME`, `AMOUNT_PAID`, `RECEIPT_NUMBER`, `MEMBER_NUMBER`, `SERVICE_NAME`, `PAYMENT_METHOD`, `CONFIRMED_AT`                                                      |
| `PAYMENT_REJECTED`     | Committed rejection                                         | `MEMBER_NAME`, `AMOUNT_SUBMITTED`, `TRANSACTION_REFERENCE`, `SERVICE_NAME`, `PAYMENT_METHOD`, `REJECTED_AT`, `REJECTION_REASON`                                        |
| `MEMBERSHIP_ACTIVATED` | Paid membership within its active period                    | `MEMBER_NAME`, `MEMBER_NUMBER`, `MEMBERSHIP_PLAN`, `START_DATE`, `END_DATE`                                                                                            |
| `MEMBERSHIP_EXPIRING`  | Prepared entry point with an approved lead time             | `MEMBER_NAME`, `MEMBER_NUMBER`, `MEMBERSHIP_PLAN`, `DAYS_REMAINING`, `EXPIRATION_DATE`                                                                                 |
| `MEMBERSHIP_EXPIRED`   | Prepared entry point after a membership ends                | `MEMBER_NAME`, `MEMBER_NUMBER`, `MEMBERSHIP_PLAN`, `EXPIRATION_DATE`                                                                                                   |
| `BOOKING_CONFIRMED`    | Committed reservation                                       | `MEMBER_NAME`, `SESSION_NAME`, `SESSION_MONTH`, `SESSION_DAY`, `SESSION_DATE`, `SESSION_TIME`, `BOOKING_REFERENCE`                                                     |
| `BOOKING_CANCELLED`    | Committed cancellation                                      | Booking confirmation variables plus `CANCELLATION_REASON`                                                                                                              |
| `SESSION_REMINDER`     | Prepared entry point for an upcoming reservation            | Booking confirmation variables plus `REMINDER_LABEL`                                                                                                                   |
| `DIGITAL_RECEIPT`      | Default acknowledgment after committed payment confirmation | `MEMBER_NAME`, `MEMBER_NUMBER`, `RECEIPT_NUMBER`, `TRANSACTION_REFERENCE`, `PAYMENT_METHOD`, `ISSUED_AT`, `SERVICE_NAME`, `SUBTOTAL`, `DISCOUNT_AMOUNT`, `AMOUNT_PAID` |

Set `RESEND_PAYMENT_NOTICE=payment-confirmed` to use the alternate acknowledgment. Both acknowledgment templates share the same event identity per payment. Receipts use the stored quote, confirmed amount and receipt snapshot. A quoted rate below the base amount is reflected as a discount. Blank references or cancellation reasons mean the original record did not contain those values. Booking emails omit coach names. Dates use Asia/Manila and amounts use exact centavos rendered as Philippine pesos.

OTP delivery stays synchronous. Codes preserve leading zeros and expire after ten minutes. The existing verification and resend limits still apply. Repeated successful submissions share one welcome event per member. If the published welcome template requires a string `DASHBOARD_URL` without a fallback, set `RESEND_WELCOME_REQUIRES_DASHBOARD_URL=true`. The link is built from the configured app URL.

Future-dated memberships wait for their start time. Continuous confirmed renewal coverage suppresses expiring and expired notices. The prepared service methods `membershipActivated`, `membershipExpiring`, `membershipExpired` and `sessionReminder` take business records and explicit timing inputs. A later phase will schedule these methods. Emails never create entitlements, count sales or change session balances.

## Queue, status and password reset

After applying the additive migration as the schema owner, run the existing database queue worker with priority for password recovery.

```powershell
php artisan queue:work database --queue=email-auth,email --timeout=20
```

Queue insertion and the delivery record share the Laravel database connection. Leave `DB_QUEUE_CONNECTION` unset so both use that connection. Jobs contain the delivery record ID. The record holds opaque event and provider IDs, state and attempt timestamps. Password reset tokens are encrypted separately in the delivery record and removed on provider acceptance or permanent failure. Workers recheck that the broker token is valid immediately before sending. OTP codes and email bodies stay out of delivery records. Temporary failures retry after 15, 60 and 240 seconds. Inspect exhausted infrastructure or provider attempts with `php artisan queue:failed`. Permanently rejected or stale notifications are visible as failed in the delivery ledger.

A Resend API response records `accepted`. Configure an HTTPS Resend webhook at `/webhooks/resend` for `email.delivered`, `email.bounced`, `email.failed` and `email.suppressed`, and set its signing secret in `RESEND_WEBHOOK_SECRET`. Signature-verified events update the ledger to `delivered` or `failed`. Accepted messages stay accepted until a delivery outcome is recorded. [Resend webhook signatures](https://resend.com/docs/dashboard/webhooks/verify-webhooks-requests)

Password recovery requires a trusted HTTPS `APP_URL` and a Resend-verified sender domain with click tracking disabled. Set `RESEND_PASSWORD_RESET_FROM_ADDRESS` if it differs from the default sender. Set `RESEND_PASSWORD_RESET_CLICK_TRACKING_DISABLED=true` only after checking the sending domain in Resend. Reset URLs use the Laravel web route and can later support verified mobile App Links or Universal Links. Laravel limits password recovery requests, gives the same valid-address response whether or not an account exists, and consumes each reset token after use. The reset page uses no-store and no-referrer headers. Configure deployment access logs to redact URLs under the reset-password path. [Resend domain tracking](https://resend.com/blog/introducing-custom-tracking-domain)

## Development verification

```powershell
php artisan jfitness:email-test all --dry-run
php artisan jfitness:email-test all --check
php artisan jfitness:email-test digital-receipt --to=EMAIL
php artisan jfitness:email-test all --to=EMAIL --confirm-all
```

Every lowercase hyphenated template name in the event map is accepted. The dry run validates local configuration and synthetic values without making an API request. The read-only check verifies published metadata and requires a key with metadata access. Use the dashboard to review published values if the sending key is denied. Resend's test sender `onboarding@resend.dev` is limited to the account owner's registered email. Verify a custom domain before sending elsewhere. Tests use mocked Resend requests and isolated PostgreSQL. [Resend Get Template API](https://resend.com/docs/api-reference/templates/get-template) [Resend domains](https://resend.com/docs/dashboard/domains/introduction)
