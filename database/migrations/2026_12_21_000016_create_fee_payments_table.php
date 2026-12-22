<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('payment_account_id');
            $table->string('receipt_number', 40);
            $table->decimal('amount', 12, 2);
            $table->string('method', 32)->default('cash');
            $table->string('transaction_reference', 100)->nullable();
            $table->date('paid_on');
            $table->string('status', 32)->default('completed')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('receipt_pdf_path')->nullable();
            $table->timestamps();
            $table->softDeletes(); // no hard delete — cancel/reverse (ERD 77)
            $table->unique(['institute_id', 'receipt_number']);
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'paid_on']);
            $table->index(['institute_id', 'student_id', 'paid_on']);
            $table->index(['institute_id', 'branch_id', 'paid_on']);
            $table->foreign(['institute_id', 'student_id'])->references(['institute_id', 'id'])->on('students')->cascadeOnDelete();
            $table->foreign(['institute_id', 'branch_id'])->references(['institute_id', 'id'])->on('branches')->cascadeOnDelete();
            $table->foreign(['institute_id', 'payment_account_id'])->references(['institute_id', 'id'])->on('payment_accounts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
    }
};
