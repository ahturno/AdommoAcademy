<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('online_admission_requests', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->uuid('uuid')->unique();
   $t->string('applicant_name',150); $t->string('phone',30)->nullable();
   $t->string('class_interest',100)->nullable(); $t->string('guardian_phone',30)->nullable();
   $t->string('status',32)->default('pending')->index(); $t->text('note')->nullable();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->index(['institute_id','status','created_at']);
  });
 }
 public function down(): void { Schema::dropIfExists('online_admission_requests'); }
};
