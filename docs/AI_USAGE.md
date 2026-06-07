# AI Usage

## How AI was used

Cursor AI (Claude) was used as a pair-programming assistant throughout this quest. The workflow was:

1. Human-defined architecture and business assumptions first
2. AI scaffolded Laravel project structure, migrations, and boilerplate
3. Human reviewed and adjusted financial rules, idempotency constraints, and test scenarios
4. AI generated initial test cases and documentation drafts
5. Human validated correctness of money flows and failure handling logic

## Main prompts / workflows

- "How to start the Instructor Revenue Ledger quest" — produced phased implementation plan
- Implement plan end-to-end — bootstrap Sail, schema, allocation, payouts, mock provider, Pest tests, Filament
- Iterative fixes for Docker/Composer environment (Laravel 11 downgrade for Filament v3 compatibility)

## Generated vs manually designed

| Area | Ownership |
|------|-----------|
| Business assumptions (30% platform cut, equal split, remainder to platform) | **Manual** |
| Append-only ledger + derived balances | **Manual design**, AI-assisted implementation |
| DB unique constraints for idempotency | **Manual** — chosen as primary safety net |
| Mock provider timeout pattern | **Manual design** (pending + status check) |
| Filament read-only UI | AI scaffolded, human constrained to view-only |
| Pest tests for failure scenarios | Collaborative — scenarios specified manually, code AI-assisted |
| Documentation structure | AI draft, human edited for accuracy |

## Key engineering decisions (human)

1. **Integer cents** everywhere — no floats for money
2. **Remainder to platform** — avoids arbitrary instructor favoritism when splits don't divide evenly
3. **`payout_lines.revenue_allocation_id` UNIQUE** — hard guarantee against double payment even if jobs retry
4. **Failed payouts release lines** — instructors can be paid on the next run after provider failure
5. **Downgraded to Laravel 11** — required for Filament v3 per challenge spec

## What differentiates this solution

- Treats idempotency as a **database invariant**, not only application checks
- Separates **payout reservation** (pending lines) from **settlement** (succeeded lines) in balance math
- Documents ambiguous business rules explicitly instead of hiding defaults
- Tests focus on failure modes the challenge weights heavily (20% of score)

## Trade-offs intentionally chosen

- Equal instructor split (simple, auditable) over weighted attribution (more fair, more complex)
- Synchronous tests with forced provider outcomes vs random behavior in tests
- No full LMS UI — core money path only, as requested
- Clawback after payout not automated — documented limitation with production recommendation

## AI suggestions rejected

- Storing mutable `balance` column on instructors — rejected; derived balances are safer for audit
- Deleting allocation rows on refund — rejected; append-only ledger preferred
- Using Filament v4 on Laravel 13 — rejected; challenge requires Filament v3 on Laravel 11

## Review readiness

I can explain live:

- Why `payout_lines` unique constraint is the last line of defense
- How timeout-after-success avoids marking payouts failed prematurely
- How to change split strategy without breaking idempotency
