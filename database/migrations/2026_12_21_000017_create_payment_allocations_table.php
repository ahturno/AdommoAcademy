<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('fee_payment_id');
            $table->unsignedBigInteger('fee_invoice_id');
            $table->decimal('allocated_amount', 12, 2);
            $table->timestamps();
            $table->unique(['institute_id', 'fee_payment_id', 'fee_invoice_id']);
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'fee_invoice_id']);
            $table->foreign(['institute_id', 'fee_payment_id'])->references(['institute_id', 'id'])->on('fee_payments')->cascadeOnDelete();
            $table->foreign(['institute_id', 'fee_invoice_id'])->references(['institute_id', 'id'])->on('fee_invoices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
    }
};
