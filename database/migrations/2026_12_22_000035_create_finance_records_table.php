<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('finance_records', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('finance_category_id');
   $t->string('type', 16)->index(); // income | expense, mirrors category type
   $t->decimal('amount', 12, 2); $t->date('record_date')->index();
   $t->string('method', 32)->nullable(); // cash | bkash | nagad | bank
   $t->string('paid_to_source', 150)->nullable(); // paid to (expense) / received from (income)
   $t->text('note')->nullable();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id', 'id']);
   $t->index(['institute_id', 'type', 'record_date']);
   $t->foreign(['institute_id', 'finance_category_id'])->references(['institute_id', 'id'])->on('finance_categories')->restrictOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('finance_records'); }
};
