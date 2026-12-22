<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('name', 150);
            $table->string('code', 30);
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->boolean('is_main')->default(false);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'code']);
            $table->unique(['institute_id', 'id']); // composite tenant FK-র জন্য (ERD D2)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
