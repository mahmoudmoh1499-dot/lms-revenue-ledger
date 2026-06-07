# Instructor Revenue Ledger

Career 180 hiring quest submission — the money core for an LMS that allocates subscription revenue to instructors and pays them out safely at scale.

## Stack

- Laravel 11 on **PHP 8.4** (via Sail — avoids PHP 8.5 PDO deprecation noise with Laravel 11)
- Filament v3 (read-only instructor dashboard)
- Pest
- MySQL + Redis (via Laravel Sail)
- Append-only ledger with idempotent payouts

## Quick start

```bash
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed
./vendor/bin/sail artisan make:filament-user
```

If Sail reports **permission denied** on `storage/logs` or Pest cache, run once:

```bash
./vendor/bin/sail root-shell -c 'chown -R sail:sail storage bootstrap/cache vendor/pestphp/pest/.temp'
```

Filament admin: `http://localhost/admin`

## Run tests

```bash
./vendor/bin/sail artisan test
```

Tests use an in-memory SQLite database.

## Payout demo

```bash
./vendor/bin/sail artisan payouts:run
./vendor/bin/sail artisan queue:work --once
```

Re-running `payouts:run` does not double-pay instructors because allocations are settled at most once (enforced by DB constraints and application logic).

## Key commands

| Command | Purpose |
|---------|---------|
| `payouts:run` | Create a payout batch and queue per-instructor settlement jobs |
| `db:seed` | Seed demo instructors, subscription, and allocations |

## Assumptions

See [docs/ASSUMPTIONS.md](docs/ASSUMPTIONS.md) for business rules (platform cut, split logic, refunds, remainder handling).

## Architecture

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## AI usage

See [docs/AI_USAGE.md](docs/AI_USAGE.md).

## Project structure

```
app/
  Actions/          # AllocateSubscriptionPayment, ProcessRefund, SettleInstructorPayout
  Services/         # InstructorBalanceService, MockPaymentProvider
  Jobs/             # ProcessInstructorPayoutJob, CheckProviderTransactionStatusJob
  Filament/         # Read-only instructor balance + payout history
database/migrations # Ledger schema with idempotency constraints
tests/              # Pest unit + feature tests for money correctness
```
