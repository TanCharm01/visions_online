<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row each time the admin pays a stylist for a batch of completed bookings.
 * The bookings in the batch point back here through bookings.payout_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('booking_count');
            $table->unsignedInteger('gross');       // what the clients paid in total, cents
            $table->unsignedInteger('commission');  // platform commission + booking fees, cents
            $table->unsignedInteger('collected');   // balances the stylist took in person on the day, cents
            $table->integer('amount');              // what Visions sent the stylist, cents
            $table->timestamp('paid_at')->nullable(); // always set; nullable so MySQL doesn't auto-update it
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
