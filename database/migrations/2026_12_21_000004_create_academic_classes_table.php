<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('name_bn', 100)->nullable();
            $table->smallInteger('level_order')->default(0);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'name']);
            $table->unique(['institute_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_classes');
    }
};
