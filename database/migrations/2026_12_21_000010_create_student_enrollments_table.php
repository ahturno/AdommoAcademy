<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('batch_id');
            $table->unsignedBigInteger('academic_session_id');
            $table->string('status', 32)->default('active')->index();
            $table->date('enrolled_on');
            $table->date('left_on')->nullable();
            $table->decimal('monthly_fee_amount', 12, 2)->nullable(); // student-ভেদে fee override
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->smallInteger('roll_number')->nullable();
            $table->text('transfer_reason')->nullable();
            $table->unsignedBigInteger('previous_enrollment_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'batch_id', 'status']);
            $table->index(['institute_id', 'student_id', 'status']);
            $table->foreign(['institute_id', 'student_id'])->references(['institute_id', 'id'])->on('students')->cascadeOnDelete();
            $table->foreign(['institute_id', 'batch_id'])->references(['institute_id', 'id'])->on('batches')->cascadeOnDelete();
            $table->foreign(['institute_id', 'academic_session_id'])->references(['institute_id', 'id'])->on('academic_sessions')->cascadeOnDelete();
            $table->foreign(['institute_id', 'previous_enrollment_id'])->references(['institute_id', 'id'])->on('student_enrollments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrollments');
    }
};
