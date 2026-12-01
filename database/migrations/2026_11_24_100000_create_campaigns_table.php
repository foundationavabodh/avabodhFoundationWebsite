<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fundraising campaigns. Every money value is stored in paise (integers) so there
     * is no floating-point rounding anywhere in the donation maths.
     */
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title');
            $table->string('short_description', 500)->nullable();
            $table->longText('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->unsignedBigInteger('goal_amount_paise');
            // Only ever changed by DonationProcessor, inside a row-locked transaction,
            // after a payment is confirmed by the gateway.
            $table->unsignedBigInteger('raised_amount_paise')->default(0);
            $table->boolean('allow_overfunding')->default(false);
            $table->string('status', 20)->default('draft');
            $table->dateTime('end_date')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
