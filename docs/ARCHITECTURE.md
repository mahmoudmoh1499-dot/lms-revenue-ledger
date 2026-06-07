# Architecture

## Domain model

Money flows through an append-only ledger:

1. **Subscription payment** — student pays full term upfront
2. **Revenue allocation** — platform cut applied; instructor pool split among enrolled instructors
3. **Payout** — unsettled positive allocations grouped per instructor
4. **Provider transaction** — external transfer with uncertain outcome handling

Balances are never stored as mutable columns. They are derived:

```
owed        = SUM(revenue_allocations.amount_cents) per instructor
paid        = SUM(payout_lines.amount_cents) where payout.status = succeeded
pending     = SUM(payout_lines.amount_cents) where payout is pending/processing
outstanding = owed - paid - pending
```

## Revenue allocation strategy

- Platform keeps 30% (configurable in `config/revenue.php`).
- Instructor pool split **equally** among distinct instructors enrolled on the subscription.
- Remainder cents stay with the platform (not allocated to instructors).
- Allocation is idempotent per `subscription_payments.idempotency_key`.

## Idempotency approach

| Layer | Mechanism |
|-------|-----------|
| Payment ingestion | `UNIQUE(subscription_payments.idempotency_key)` |
| Allocation | Return existing rows if payment already allocated |
| Payout per batch | `UNIQUE(payouts.idempotency_key)` where key = `batch:{id}:instructor:{id}` |
| Settlement | `UNIQUE(payout_lines.revenue_allocation_id)` — one allocation paid once |
| Provider call | `UNIQUE(provider_transactions.idempotency_key)` per attempt |
| Jobs | `ShouldBeUnique` on batch+instructor and provider status checks |

Re-running `payouts:run` creates a new batch, but only allocations without payout lines are eligible.

## Provider timeout handling

1. Create `provider_transactions` row as `pending` before calling provider.
2. On success → mark transaction and payout `succeeded`.
3. On permanent failure → mark failed, delete payout lines, mark payout failed (allocations become payable again).
4. On timeout-after-success → leave pending, dispatch `CheckProviderTransactionStatusJob`.
5. Status check resolves to succeeded exactly once; duplicate checks are safe.

The mock provider stores successful transfers in cache so status checks can confirm ambiguous calls.

## Refunds

Mid-term refunds create **negative clawback allocations** linked to original rows. Original allocations are never deleted.

Clawback amount is proportional to unused subscription time (basis points precision).

## Scaling considerations

- Indexed `revenue_allocations.instructor_id` and `subscription_payment_id`
- Payable allocation query uses `NOT EXISTS` against `payout_lines` — suitable for batch payout windows
- Payout command dispatches one job per instructor (horizontal scaling)
- At 500k subscriptions / tens of millions of rows: partition `revenue_allocations` by `created_at` or `instructor_id` in production

## Known limitations (v1)

- Equal split only (no weighting by course hours or popularity)
- Clawback after successful payout requires manual recovery (not automated)
- Mock provider uses cache, not a durable external store
- No plan-change / upgrade proration (see Senior Bonus below)

## Senior bonus — plan change mid-term (discussion only)

To upgrade partway through an annual plan fairly:

1. Compute unused value of current plan (prorated by remaining days).
2. Charge delta for new plan minus credit.
3. Claw back remaining instructor allocations from original payment (proportional).
4. Allocate new payment's instructor pool for the remaining term only.
5. Use separate idempotency keys per plan-change event.

This preserves ledger auditability without rewriting history.

## Failure scenarios covered by tests

- Payout command run twice
- Duplicate job execution / retry
- Provider timeout with delayed confirmation
- Duplicate success confirmation
- Refund clawback reducing outstanding balance
- Rounding remainder behavior
