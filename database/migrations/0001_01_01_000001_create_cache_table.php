<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/migrations/0001_01_01_000001_create_cache_table.php
 * AI Contribution: 0% AI / 100% Laravel Framework
 * This is an unmodified default file from the Laravel 13 / Breeze skeleton. No AI-generated
 * and no independent changes were made to it; it is kept as shipped by the framework.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
