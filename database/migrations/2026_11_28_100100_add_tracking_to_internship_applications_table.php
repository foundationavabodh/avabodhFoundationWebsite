<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_applications', function (Blueprint $table) {
            // Owner of this application on the applicant login. Nullable: older rows
            // are linked by the backfill migration, and a submission whose email
            // already belongs to an account with a different mobile number is kept
            // unlinked (see Applicant::forNewApplication()).
            $table->foreignId('applicant_id')
                ->nullable()
                ->after('internship_id')
                ->constrained('applicants')
                ->nullOnDelete();

            // When the status last changed -- shown to the applicant as "last updated".
            $table->timestamp('status_updated_at')->nullable()->after('status');

            // Applicant-visible message from the administration. The existing `notes`
            // column stays admin-only.
            $table->text('applicant_remarks')->nullable()->after('notes');

            // Interview details (all shown to the applicant).
            $table->dateTime('interview_at')->nullable();
            $table->string('interview_mode', 20)->nullable();
            $table->text('interview_details')->nullable();

            $table->date('joining_date')->nullable();
            $table->date('completion_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('internship_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('applicant_id');
            $table->dropColumn([
                'status_updated_at',
                'applicant_remarks',
                'interview_at',
                'interview_mode',
                'interview_details',
                'joining_date',
                'completion_date',
            ]);
        });
    }
};
