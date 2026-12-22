<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('attendance_session_id');
            $table->unsignedBigInteger('student_id');
            $table->string('status', 32)->default('present')->index();
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->timestamp('absent_sms_sent_at')->nullable(); // duplicate absent SMS আটকায় (ERD 47)
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'attendance_session_id', 'student_id']);
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'student_id', 'status']);
            $table->foreign(['institute_id', 'attendance_session_id'])->references(['institute_id', 'id'])->on('attendance_sessions')->cascadeOnDelete();
            $table->foreign(['institute_id', 'student_id'])->references(['institute_id', 'id'])->on('students')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
