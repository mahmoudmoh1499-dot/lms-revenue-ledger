# Business Assumptions

These decisions fill gaps intentionally left open by the challenge brief.

## Money representation

- All amounts are stored as **integer cents** (`BIGINT`) to avoid floating-point rounding errors.
- Display formatting happens only in the UI layer.

## Platform revenue share

- The platform keeps **30%** of each subscription payment.
- The remaining **70%** forms the **instructor pool** to be split among eligible instructors.
- The percentage is configurable via `config/revenue.php`.

## When instructor revenue is earned

- Revenue is recognized **immediately on successful subscription payment** (student pays the full term upfront on day one).
- Allocations are created in the same database transaction as payment recording.

## Which instructors receive a share

- A student subscription grants access to courses from multiple instructors.
- For allocation purposes, instructors are determined by **active enrollments** linked to the subscription at payment time.
- If a student has zero enrollments, the entire instructor pool is retained by the platform (no instructor allocations are created).

## Splitting the instructor pool

- The instructor pool is split **equally** among distinct enrolled instructors.
- **Remainder cents** (when the pool does not divide evenly) are assigned to the **platform**, not to instructors.
- Example: 700 cents across 3 instructors → 233 + 233 + 233 = 699; 1 cent remainder stays with the platform.

## Refunds

- Refunds are **proportional** to the unused portion of the subscription term.
- Clawbacks are recorded as **negative allocation rows** (append-only ledger); original allocations are never deleted.
- Clawback rows reference the original allocation via `claws_back_allocation_id`.
- Allocations already included in a **successful payout** are not clawed back automatically in v1; this is documented as a known limitation requiring manual recovery workflows in production.

## Payout eligibility

- An allocation is payable when:
  - `amount_cents > 0`
  - it is not fully clawed back
  - it has no linked `payout_line` from a successful payout
- Allocations linked to **pending** payouts are considered reserved and excluded from new payout selection.

## Payout frequency

- Payouts are triggered manually via `php artisan payouts:run` (simulating a scheduled job).
- Each run creates a new `payout_batch`; idempotency is enforced at the allocation level, not the batch level.

## External payment provider

- Each payout attempt creates a `provider_transaction` row before calling the provider.
- Unknown outcomes remain `pending` until a status check resolves them.
- Provider idempotency keys are derived from `payout_id` + attempt number.
