<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('finance_categories', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->string('type', 16)->index(); // income | expense
   $t->string('name', 150);
   $t->string('status', 32)->default('active')->index(); $t->text('notes')->nullable();
   $t->timestamps(); $t->softDeletes();
   $t->unique(['institute_id', 'type', 'name']); $t->unique(['institute_id', 'id']);
  });
 }
 public function down(): void { Schema::dropIfExists('finance_categories'); }
};
