<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookings. Service name, length, add-ons and every amount are copied onto the booking
 * (snapshots), so later price changes never rewrite a booking. Money is in pesewas.
 *
 * booking_slots is the double-booking guarantee: a booking claims one row per 30-minute
 * block it covers, and UNIQUE(stylist_id, slot_at) stops two bookings holding the same block.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('stylist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();

            // What was booked (snapshots)
            $table->string('service_name');
            $table->string('length_key', 20);
            $table->string('length_label', 40);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('duration_min');

            // Where
            $table->string('mode', 12); // studio | house_call
            $table->string('address_line')->nullable();
            $table->string('address_area')->nullable();
            $table->string('access_notes')->nullable();

            // Who to contact
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone', 30);

            // Money (pesewas)
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('travel_fee')->default(0);
            $table->unsignedInteger('booking_fee');
            $table->unsignedInteger('total');
            $table->decimal('commission_rate', 5, 2);
            $table->unsignedInteger('commission_amount');
            $table->unsignedInteger('stylist_earnings');
            $table->string('payment_option', 10)->default('deposit'); // deposit | full
            $table->unsignedInteger('amount_due_now');
            $table->unsignedInteger('amount_paid')->default(0);
            $table->string('payment_status', 20)->default('unpaid')->index();

            // Life cycle
            $table->string('status', 20)->default('pending')->index();
            $table->string('cancel_reason')->nullable();
            $table->unsignedBigInteger('payout_id')->nullable()->index(); // FK added with payouts
            $table->timestamp('expires_at')->nullable(); // unpaid hold ends
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['stylist_id', 'starts_at']);
            $table->index(['customer_id', 'starts_at']);
        });

        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->timestamps();
        });

        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('stylist_id');
            $table->dateTime('slot_at');

            $table->unique(['stylist_id', 'slot_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('bookings');
    }
};
