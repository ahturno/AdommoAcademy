<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('batch_id');
            $table->unsignedBigInteger('subject_id')->nullable();
            // routine_period_id: routine module এলে যোগ হবে (ERD 46)
            $table->date('attendance_date');
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('taken_at')->nullable();
            $table->string('source', 32)->default('manual');
            $table->string('status', 32)->default('submitted')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'batch_id', 'subject_id', 'attendance_date']);
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'attendance_date', 'branch_id']);
            $table->foreign(['institute_id', 'branch_id'])->references(['institute_id', 'id'])->on('branches')->cascadeOnDelete();
            $table->foreign(['institute_id', 'batch_id'])->references(['institute_id', 'id'])->on('batches')->cascadeOnDelete();
            $table->foreign(['institute_id', 'subject_id'])->references(['institute_id', 'id'])->on('subjects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_sessions');
    }
};
