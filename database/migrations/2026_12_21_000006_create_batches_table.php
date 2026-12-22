<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('academic_session_id');
            $table->unsignedBigInteger('academic_class_id');
            // academic_group_id / room_id: group ও room module এলে যোগ হবে (ERD 31)
            $table->string('name', 150);
            $table->string('code', 30);
            $table->smallInteger('capacity')->default(10); // অদম্যর সিদ্ধান্ত: ~১০ জন flexible
            $table->boolean('allow_over_capacity')->default(true); // soft limit — warning, block নয়
            $table->boolean('waitlist_enabled')->default(true);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'code']);
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'branch_id', 'status']);
            $table->index(['institute_id', 'academic_class_id', 'academic_session_id']);
            // Composite tenant FK (ERD D2): অন্য institute-এর branch/session/class-এ batch বাঁধা যাবে না
            $table->foreign(['institute_id', 'branch_id'])->references(['institute_id', 'id'])->on('branches')->cascadeOnDelete();
            $table->foreign(['institute_id', 'academic_session_id'])->references(['institute_id', 'id'])->on('academic_sessions')->cascadeOnDelete();
            $table->foreign(['institute_id', 'academic_class_id'])->references(['institute_id', 'id'])->on('academic_classes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
