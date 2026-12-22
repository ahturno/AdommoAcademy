<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('leads', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->string('name', 150); $t->string('phone', 30)->index();
   $t->string('class_interest', 80)->nullable(); $t->string('source', 80)->nullable();
   $t->string('status', 32)->default('new')->index();
   $t->date('follow_up_on')->nullable(); $t->text('note')->nullable();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id', 'id']);
   $t->index(['institute_id', 'status', 'follow_up_on']);
  });
 }
 public function down(): void { Schema::dropIfExists('leads'); }
};
