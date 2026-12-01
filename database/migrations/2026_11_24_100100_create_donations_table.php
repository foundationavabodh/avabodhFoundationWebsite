<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            // Donations are financial records: a campaign that has any cannot be deleted.
            $table->foreignId('campaign_id')->constrained()->restrictOnDelete();
            $table->string('gateway_order_id', 100)->unique();
            $table->string('gateway_payment_id', 100)->nullable()->unique();
            $table->string('donor_name', 150);
            $table->string('donor_email', 150);
            $table->string('donor_phone', 20);
            $table->text('donor_address');
            $table->string('donor_pincode', 6);
            // PAN is stored encrypted (Laravel "encrypted" cast), hence TEXT, not VARCHAR(10).
            $table->text('donor_pan')->nullable();
            $table->boolean('needs_80g')->default(true);
            $table->boolean('indian_citizen_declared')->default(false);
            $table->unsignedBigInteger('amount_paise');
            $table->string('payment_mode', 50)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('receipt_number', 50)->nullable()->unique();
            // True for the donation that pushed a capped campaign past its goal (two
            // donors paying at the same moment); the surplus is handled per the T&C.
            $table->boolean('exceeded_cap')->default(false);
            $table->json('gateway_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
