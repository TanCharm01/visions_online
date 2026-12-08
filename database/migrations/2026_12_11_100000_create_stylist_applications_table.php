<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Become a stylist" applications. A logged-in customer applies; the admin approves
 * (which creates her stylist page and upgrades her account) or rejects.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stylist_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('business_name');
            $table->string('owner_name');
            $table->string('email');
            $table->string('phone', 40);
            $table->json('categories');
            $table->boolean('offers_studio')->default(false);
            $table->boolean('offers_house_call')->default(false);
            $table->string('area');
            $table->text('bio')->nullable();
            $table->string('status', 12)->default('pending')->index(); // pending | approved | rejected
            $table->string('decision_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('stylist_id')->nullable()->constrained()->nullOnDelete(); // set on approval
            $table->timestamps();
        });

        Schema::create('application_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('stylist_applications')->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_photos');
        Schema::dropIfExists('stylist_applications');
    }
};
