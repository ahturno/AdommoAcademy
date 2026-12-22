<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('guardian_id');
            $table->string('relation', 50)->default('guardian');
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_emergency_contact')->default(false);
            $table->boolean('receives_sms')->default(true);
            $table->timestamps();
            $table->unique(['institute_id', 'student_id', 'guardian_id']);
            $table->foreign(['institute_id', 'student_id'])->references(['institute_id', 'id'])->on('students')->cascadeOnDelete();
            $table->foreign(['institute_id', 'guardian_id'])->references(['institute_id', 'id'])->on('guardians')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
    }
};
