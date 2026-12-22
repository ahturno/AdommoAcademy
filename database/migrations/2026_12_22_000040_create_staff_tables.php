<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('staff', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->uuid('uuid')->unique();
   $t->string('name',150); $t->string('phone',30)->nullable(); $t->string('email',150)->nullable();
   $t->string('designation',100)->nullable(); $t->decimal('salary',12,2)->default(0);
   $t->date('joining_date')->nullable(); $t->string('status',32)->default('active')->index();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
  });
  Schema::create('staff_attendance', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('staff_id'); $t->date('date');
   $t->string('status',32)->default('present')->index(); $t->text('note')->nullable();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->unique(['institute_id','staff_id','date']);
   $t->foreign(['institute_id','staff_id'])->references(['institute_id','id'])->on('staff')->cascadeOnDelete();
  });
 }
 public function down(): void {
  Schema::dropIfExists('staff_attendance'); Schema::dropIfExists('staff');
 }
};
