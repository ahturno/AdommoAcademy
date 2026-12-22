<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('trigger_type', 32)->index();
            $table->text('body'); // {{student_name}} জাতীয় placeholder
            $table->string('language', 32)->default('bn');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'trigger_type', 'language']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_templates');
    }
};
