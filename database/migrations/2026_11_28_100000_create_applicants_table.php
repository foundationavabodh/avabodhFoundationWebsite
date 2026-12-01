<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Internship applicant accounts. Deliberately a separate table from `users`
     * (which are the Filament admins): an applicant can never sign in to /admin,
     * and an admin account is never reachable through the applicant login.
     */
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            // Login username. Always stored lowercase (see Applicant::setEmailAttribute).
            $table->string('email')->unique();

            // The mobile number given at registration. Kept for display and for the
            // admin's "reset login" action; it is NOT what authenticates -- `password`
            // (a bcrypt hash) is.
            $table->string('phone', 30)->nullable();

            // Hashed. For the initial version this is a hash of the registered mobile
            // number; it is a normal Laravel password column, so a real password,
            // OTP or reset flow can replace that rule later without a schema change.
            $table->string('password');

            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicants');
    }
};
