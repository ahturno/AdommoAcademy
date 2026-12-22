<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('teachers', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->uuid('uuid')->unique();
   $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
   $t->unsignedBigInteger('branch_id')->nullable();
   $t->string('teacher_code',40); $t->string('name',150); $t->string('name_bn',150)->nullable();
   $t->string('phone',30)->nullable(); $t->string('email',150)->nullable();
   $t->string('gender',32)->nullable(); $t->date('date_of_birth')->nullable();
   $t->text('qualification')->nullable(); $t->string('designation',100)->nullable();
   $t->text('address')->nullable(); $t->date('joined_on')->nullable();
   $t->string('status',32)->default('active')->index();
   $t->timestamps(); $t->softDeletes();
   $t->unique(['institute_id','teacher_code']); $t->unique(['institute_id','id']);
   $t->foreign(['institute_id','branch_id'])->references(['institute_id','id'])->on('branches')->nullOnDelete();
  });
  Schema::create('teacher_assignments', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('teacher_id'); $t->unsignedBigInteger('batch_id'); $t->unsignedBigInteger('subject_id');
   $t->string('payment_type',32)->default('monthly_fixed'); $t->decimal('rate_amount',12,2)->default(0);
   $t->date('starts_on'); $t->date('ends_on')->nullable(); $t->string('status',32)->default('active');
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->unique(['institute_id','teacher_id','batch_id','subject_id','starts_on']);
   $t->foreign(['institute_id','teacher_id'])->references(['institute_id','id'])->on('teachers')->cascadeOnDelete();
   $t->foreign(['institute_id','batch_id'])->references(['institute_id','id'])->on('batches')->cascadeOnDelete();
   $t->foreign(['institute_id','subject_id'])->references(['institute_id','id'])->on('subjects')->cascadeOnDelete();
  });
  Schema::create('salary_records', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('teacher_id'); $t->char('salary_month',7);
   $t->decimal('base_amount',12,2)->default(0); $t->decimal('bonus_amount',12,2)->default(0);
   $t->decimal('deduction_amount',12,2)->default(0); $t->decimal('advance_amount',12,2)->default(0);
   $t->decimal('net_amount',12,2)->default(0); $t->decimal('paid_amount',12,2)->default(0);
   $t->string('status',32)->default('draft')->index(); $t->text('notes')->nullable();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->unique(['institute_id','teacher_id','salary_month']);
   $t->foreign(['institute_id','teacher_id'])->references(['institute_id','id'])->on('teachers')->cascadeOnDelete();
  });
  Schema::create('salary_payments', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('salary_record_id'); $t->decimal('amount',12,2);
   $t->string('method',32)->default('cash'); $t->string('reference',100)->nullable();
   $t->date('paid_on'); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
   $t->timestamps(); $t->unique(['institute_id','id']);
   $t->foreign(['institute_id','salary_record_id'])->references(['institute_id','id'])->on('salary_records')->cascadeOnDelete();
  });
 }
 public function down(): void {
  Schema::dropIfExists('salary_payments'); Schema::dropIfExists('salary_records');
  Schema::dropIfExists('teacher_assignments'); Schema::dropIfExists('teachers');
 }
};
