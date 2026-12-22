<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->integer('balance_credits')->default(0); // cached, ledger থেকে হিসাব
            $table->integer('total_purchased_credits')->default(0);
            $table->integer('total_used_credits')->default(0);
            $table->integer('low_balance_threshold')->default(50);
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
            $table->unique(['institute_id']); // এক institute, এক wallet (ERD 100)
            $table->unique(['institute_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_wallets');
    }
};
