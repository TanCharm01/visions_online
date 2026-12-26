<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Written by App\Support\DatabaseSecurityLog. No foreign key: entries outlive accounts.
        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->string('action', 100)->index();
            $table->string('outcome', 20)->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip', 45)->nullable();
            $table->longText('details'); // everything recorded, as JSON
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
    }
};
