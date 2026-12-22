<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('fee_invoice_id');
            $table->unsignedBigInteger('fee_category_id');
            $table->string('description', 255)->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->timestamps();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'fee_invoice_id']);
            $table->foreign(['institute_id', 'fee_invoice_id'])->references(['institute_id', 'id'])->on('fee_invoices')->cascadeOnDelete();
            $table->foreign(['institute_id', 'fee_category_id'])->references(['institute_id', 'id'])->on('fee_categories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_invoice_items');
    }
};
