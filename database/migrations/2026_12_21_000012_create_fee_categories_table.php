<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 80);
            $table->boolean('is_recurring')->default(false); // monthly tuition জাতীয়
            $table->smallInteger('sort_order')->default(0);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'slug']);
            $table->unique(['institute_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_categories');
    }
};
