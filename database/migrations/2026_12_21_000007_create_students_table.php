<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // student panel login (পরে)
            $table->unsignedBigInteger('branch_id'); // home branch
            $table->string('student_code', 40);
            $table->string('name_en', 150);
            $table->string('name_bn', 150)->nullable();
            $table->string('gender', 32)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('religion', 50)->nullable();
            $table->string('blood_group', 32)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp_phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('present_address')->nullable();
            $table->text('permanent_address')->nullable();
            $table->string('previous_school', 200)->nullable();
            $table->string('photo_path')->nullable();
            $table->date('admission_date');
            $table->string('admission_type', 32)->default('regular');
            $table->string('referred_by', 150)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('deactivated_at')->nullable();
            $table->text('deactivation_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'student_code']);
            $table->unique(['institute_id', 'user_id']);
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'branch_id', 'status']);
            $table->index(['institute_id', 'phone']);
            $table->index(['institute_id', 'name_en']);
            $table->foreign(['institute_id', 'branch_id'])->references(['institute_id', 'id'])->on('branches')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
