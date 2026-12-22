<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ledger (ERD 101): soft delete নেই। pending -> completed approval-এর জন্য updated_at আছে;
        // completed row আর বদলানো হয় না (সংশোধন = নতুন adjustment row)।
        Schema::create('sms_wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('sms_wallet_id');
            $table->string('type', 32)->index(); // purchase/bonus/usage/refund/adjustment/expired
            $table->integer('credits'); // যোগে positive, খরচে negative
            $table->integer('balance_after');
            $table->decimal('amount_paid', 12, 2)->nullable();
            $table->string('payment_method', 32)->nullable();
            $table->string('transaction_reference', 100)->nullable();
            $table->string('status', 32)->default('completed')->index(); // pending/completed/failed
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('related_sms_message_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'created_at']);
            $table->index(['institute_id', 'type', 'status']);
            $table->foreign(['institute_id', 'sms_wallet_id'])->references(['institute_id', 'id'])->on('sms_wallets')->cascadeOnDelete();
            $table->foreign(['institute_id', 'related_sms_message_id'])->references(['institute_id', 'id'])->on('sms_messages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_wallet_transactions');
    }
};
