<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instructors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('external_payout_account_id')->unique();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->unsignedBigInteger('price_cents');
            $table->unsignedInteger('duration_days');
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });

        Schema::create('subscription_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instructor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['subscription_id', 'instructor_id']);
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->timestamp('paid_at');
            $table->string('idempotency_key')->unique();
            $table->timestamps();

            $table->index('subscription_id');
        });

        Schema::create('revenue_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('amount_cents');
            $table->string('type')->default('allocation');
            $table->foreignId('claws_back_allocation_id')->nullable()->constrained('revenue_allocations')->nullOnDelete();
            $table->timestamps();

            $table->index(['instructor_id', 'amount_cents']);
            $table->index('subscription_payment_id');
        });

        Schema::create('payout_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('run_id')->unique();
            $table->string('status')->default('running');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instructor_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('status')->default('pending');
            $table->string('idempotency_key')->unique();
            $table->timestamps();

            $table->index(['instructor_id', 'status']);
        });

        Schema::create('payout_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('revenue_allocation_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->timestamps();

            $table->unique('revenue_allocation_id');
        });

        Schema::create('provider_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key')->unique();
            $table->string('external_ref')->nullable()->unique();
            $table->string('status')->default('pending');
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['payout_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_transactions');
        Schema::dropIfExists('payout_lines');
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('payout_batches');
        Schema::dropIfExists('revenue_allocations');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_enrollments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('students');
        Schema::dropIfExists('instructors');
    }
};
