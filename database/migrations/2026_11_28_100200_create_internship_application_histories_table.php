<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit trail: one row each time an application is submitted or its status /
     * applicant-visible remarks change. Shown to admins as a read-only
     * "Application History" table on the application's edit page.
     */
    public function up(): void
    {
        // A previous run that failed on the long foreign-key name below leaves the
        // bare table behind (MySQL DDL is not transactional) -- clear it so this
        // migration can be re-run.
        Schema::dropIfExists('internship_application_histories');

        Schema::create('internship_application_histories', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('internship_application_id');

            // Explicit short name: the auto-generated one
            // ("internship_application_histories_internship_application_id_foreign")
            // is 65 characters and MySQL's limit is 64.
            $table->foreign('internship_application_id', 'iah_application_fk')
                ->references('id')
                ->on('internship_applications')
                ->cascadeOnDelete();

            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);

            // Snapshot of the applicant-visible remarks at that moment.
            $table->text('remarks')->nullable();

            // Which admin made the change (null for the initial submission).
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['internship_application_id', 'created_at'], 'iah_application_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internship_application_histories');
    }
};
