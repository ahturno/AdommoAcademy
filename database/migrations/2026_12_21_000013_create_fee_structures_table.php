<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('fee_category_id');
            $table->unsignedBigInteger('academic_class_id')->nullable();
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('billing_cycle', 32)->default('monthly');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'fee_category_id', 'status']);
            $table->foreign(['institute_id', 'fee_category_id'])->references(['institute_id', 'id'])->on('fee_categories')->cascadeOnDelete();
            $table->foreign(['institute_id', 'academic_class_id'])->references(['institute_id', 'id'])->on('academic_classes')->nullOnDelete();
            $table->foreign(['institute_id', 'batch_id'])->references(['institute_id', 'id'])->on('batches')->nullOnDelete();
            $table->foreign(['institute_id', 'academic_session_id'])->references(['institute_id', 'id'])->on('academic_sessions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_structures');
    }
};
