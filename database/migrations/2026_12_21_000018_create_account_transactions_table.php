<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only ledger (ERD 84): updated_at/deleted_at নেই, cancel হলে reversal row
        Schema::create('account_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('payment_account_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('direction', 32)->index(); // in / out
            $table->decimal('amount', 12, 2); // সবসময় positive, direction দিয়ে চিহ্ন
            $table->decimal('balance_after', 12, 2);
            $table->string('source_type', 80); // fee_payment / fee_payment_reversal / income / expense / ...
            $table->unsignedBigInteger('source_id');
            $table->date('transaction_date');
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'payment_account_id', 'transaction_date']);
            $table->index(['source_type', 'source_id']);
            $table->foreign(['institute_id', 'payment_account_id'])->references(['institute_id', 'id'])->on('payment_accounts')->cascadeOnDelete();
            $table->foreign(['institute_id', 'branch_id'])->references(['institute_id', 'id'])->on('branches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_transactions');
    }
};
