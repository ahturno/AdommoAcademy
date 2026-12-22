<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only log (ERD 103): soft delete নেই; status বদলের জন্য updated_at আছে
        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('sms_campaign_id')->nullable();
            $table->unsignedBigInteger('sms_template_id')->nullable();
            $table->string('trigger_type', 32)->default('manual')->index();
            $table->string('recipient_name', 150)->nullable();
            $table->string('recipient_phone', 30);
            $table->string('recipient_type', 32)->default('guardian');
            $table->unsignedBigInteger('student_id')->nullable();
            $table->unsignedBigInteger('guardian_id')->nullable();
            $table->text('message_body');
            $table->smallInteger('character_count')->default(0);
            $table->smallInteger('segment_count')->default(1);
            $table->integer('credits_charged')->default(1);
            $table->string('provider_key', 50)->nullable(); // log = gateway ছাড়া queue/log mode
            $table->string('provider_message_id', 100)->nullable();
            $table->string('status', 32)->default('queued')->index();
            $table->text('failure_reason')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('related_type', 80)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamps();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'status', 'queued_at']);
            $table->index(['institute_id', 'recipient_phone']);
            $table->index(['institute_id', 'trigger_type', 'queued_at']);
            $table->index(['related_type', 'related_id']);
            $table->foreign(['institute_id', 'sms_campaign_id'])->references(['institute_id', 'id'])->on('sms_campaigns')->nullOnDelete();
            $table->foreign(['institute_id', 'sms_template_id'])->references(['institute_id', 'id'])->on('sms_templates')->nullOnDelete();
            $table->foreign(['institute_id', 'student_id'])->references(['institute_id', 'id'])->on('students')->nullOnDelete();
            $table->foreign(['institute_id', 'guardian_id'])->references(['institute_id', 'id'])->on('guardians')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
    }
};
