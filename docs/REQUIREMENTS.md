# Requirements

JFitness Gym needs a shared record of memberships, visits, bookings, attendance and confirmed revenue. The system should make those records auditable and give members convenient access to their own account and services from a phone.

## Roles and functional scope

| Role       | Responsibilities and capabilities                                                                                                                                                                                                                                                                                                                             |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Gym Admin  | Manage members, plans, rates and promotions. Verify payments and activate or renew memberships. Scan membership QR codes and monitor visits. Manage coaches, class and personal training schedules, attendance and prepaid sessions. Reconcile daily sales, manage equipment and tutorials, handle maintenance and publish announcements and notifications.   |
| Gym Member | Register and verify contact information. Manage a profile, buy or renew memberships, submit payment evidence and view a digital membership card. Book classes or personal training, review session balances, attendance and receipts, browse exercise guides, use Scan to Learn and the Gym Visit Planner, report equipment issues and receive notifications. |

## Business rules

### Membership and payments

Gym Admin manually verifies receipt of the funds. A pending payment cannot activate a membership. Confirmation activates or renews the relevant membership as applicable. Retrying or concurrently submitting confirmation yields one receipt, one applicable renewal or activation, and one sale. Financial writes must use database transactions, uniqueness and other applicable database constraints. Use fixed-precision currency and keep payment evidence private.

### QR check-in

Each member has a unique personal QR identifier. An admin scans it using a compatible webcam or QR scanner. Laravel checks current eligibility, and authorized entry creates a gym visit. A locally displayed membership QR card still requires an online server decision for entry. Equipment QR identifiers and routes are separate. Hardware gate automation and Arduino, ESP32, Raspberry Pi and RFID integration are outside scope.

### Booking and sessions

Visits, bookings and attended sessions are separate records. Booking reserves a slot without deducting a prepaid session. Confirmed eligible attendance deducts exactly one session, including when requests repeat. Reserve slots atomically so concurrent bookings cannot exceed capacity.

Training packages are quoted and paid through the existing manual confirmation workflow. Approved rules must define eligible services, activation and expiration boundaries, and which reserved sessions may be cancelled or marked missed. Reserving a session holds one eligible credit for that reservation. The remaining prepaid balance changes when staff confirm attendance.

### Sales reporting

Calculate reports from confirmed payments. Count each payment once, reconcile totals with receipts, and include subtotals by service and payment method.

### Equipment, tutorials and maintenance

Give each equipment item a stable QR link that survives tutorial edits. Tutorials cover Beginner, Intermediate and Advanced levels and require review by authorized coaches. Members can report equipment issues. Admins track repairs and approve return to service.

### Gym Visit Planner

Aggregate authorized check-ins by weekday and hour. Show Quiet, Moderate or Busy only when there is enough data and apply client-approved thresholds. Show an insufficient-data state whenever there is too little history. Describe results as historical visit patterns.

## Non-functional requirements and limits

- Use a single-site Laravel application and shared database for both interfaces. Keep server-side validation and authorization authoritative.
- Provide accessible responsive controls, keyboard navigation and clear loading, empty, error and success states. Build the member app in React Native, Expo and TypeScript with Laravel REST endpoints. Limit the web dashboard to gym administrators and keep public password recovery available.
- Plan limited offline display for the member QR card. Exclude receipts and payment evidence from offline caches. Test camera access on physical devices in the appropriate secure context.
- Use synthetic records in development, private storage for evidence, verified backups for recovery and an isolated PostgreSQL database for automated tests.
- Phase 04 covers manual payment review, membership and day-pass fulfillment under an approved policy, and internal receipts. Phase 07 will cover daily sales reporting.

## Client decisions pending

- Obtain adviser confirmation for the manuscript change from XAMPP MariaDB to Supabase PostgreSQL and update the technology and deployment sections.
- Renewal and expiration timing, discounts, refund policy, and supported payment methods and verification evidence.
- Confirm the training package validity rule and session eligibility, the cancellation cutoff and staff exception procedure, how to handle a missed session or class cancellation, and the refund or reinstatement policy.
- Sales cutoff in Manila time, late confirmation and adjustments to closed periods.
- Planner sample size, lookback period and thresholds for Quiet, Moderate and Busy.
- Production email provider and sender for verification, and whether phone or SMS verification is required later.
- Actual membership prices and durations, exact renewal and expiration boundaries, and when a day pass begins and ends.
- Approved rate-category eligibility and supporting identification workflow, promotion stacking and restrictions, and entry privileges per offering.
- Approve each live payment channel, payee instructions, required evidence and which references are reliable and unique. Confirm the process for correcting a rejected payment that used a reserved reference.
- Approve the renewal, expiration, month-end and day-pass activation rules before turning on confirmation for live payments. Confirm the Manila business-date cutoff, late confirmations and refund policy.
- Approve QR entry privileges, allowed Manila windows, repeat check-in timing and the staff identity verification procedure before enabling live entry.
- The client reported adviser approval for future AI coaching and live posture detection. Confirm the AI Trainer scope and revised manuscript, including workout routines, exercise demonstrations, workout logging and progress analytics, before implementation.
