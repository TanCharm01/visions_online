<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per payment attempt. Card details are never stored: with Stripe they go
 * straight to Stripe's hosted page, and the simulated gateway only checks them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 20);             // simulated | stripe
            $table->string('method', 20);              // card | cashapp
            $table->string('reference', 120)->unique(); // our reference, then the Stripe Checkout Session id
            $table->unsignedInteger('amount');         // cents
            $table->string('currency', 3);
            $table->string('status', 12)->default('pending')->index(); // pending | success | failed
            $table->json('gateway_payload')->nullable(); // what the gateway told us (no card data)
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
