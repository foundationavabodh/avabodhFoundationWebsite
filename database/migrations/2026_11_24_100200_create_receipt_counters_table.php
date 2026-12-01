<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per financial year ("2026-27") holding the last receipt number issued,
     * so numbers like AVB/2026-27/0001 are sequential across every campaign.
     */
    public function up(): void
    {
        Schema::create('receipt_counters', function (Blueprint $table) {
            $table->string('financial_year', 7)->primary();
            $table->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_counters');
    }
};
