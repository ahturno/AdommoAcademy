<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 100);
            $table->string('type', 32)->default('cash')->index();
            $table->string('account_number', 50)->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('current_balance', 12, 2)->default(0); // cached, ledger থেকে হিসাব (ERD 72)
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'type', 'status']);
            $table->foreign(['institute_id', 'branch_id'])->references(['institute_id', 'id'])->on('branches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_accounts');
    }
};
