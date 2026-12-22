<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('exam_categories', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->string('name',100); $t->string('slug',80); $t->text('description')->nullable();
   $t->smallInteger('sort_order')->default(0); $t->string('status',32)->default('active');
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','slug']); $t->unique(['institute_id','id']);
  });
  Schema::create('exams', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->uuid('uuid')->unique(); $t->unsignedBigInteger('exam_category_id')->nullable();
   $t->unsignedBigInteger('academic_session_id')->nullable(); $t->unsignedBigInteger('academic_class_id')->nullable();
   $t->string('name',200); $t->string('exam_type',32)->default('monthly');
   $t->string('format',32)->default('mixed'); $t->date('starts_on'); $t->date('ends_on')->nullable();
   $t->string('status',32)->default('draft')->index();
   $t->timestamp('result_published_at')->nullable(); $t->text('instructions')->nullable();
   $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->index(['institute_id','status','starts_on']);
   $t->foreign(['institute_id','exam_category_id'])->references(['institute_id','id'])->on('exam_categories')->nullOnDelete();
   $t->foreign(['institute_id','academic_session_id'])->references(['institute_id','id'])->on('academic_sessions')->nullOnDelete();
   $t->foreign(['institute_id','academic_class_id'])->references(['institute_id','id'])->on('academic_classes')->nullOnDelete();
  });
  Schema::create('exam_batches', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('exam_id'); $t->unsignedBigInteger('batch_id'); $t->timestamps();
   $t->unique(['institute_id','exam_id','batch_id']);
   $t->foreign(['institute_id','exam_id'])->references(['institute_id','id'])->on('exams')->cascadeOnDelete();
   $t->foreign(['institute_id','batch_id'])->references(['institute_id','id'])->on('batches')->cascadeOnDelete();
  });
  Schema::create('exam_papers', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('exam_id'); $t->unsignedBigInteger('subject_id');
   $t->date('exam_date')->nullable(); $t->smallInteger('duration_minutes')->nullable();
   $t->decimal('full_marks',8,2)->default(100); $t->decimal('pass_marks',8,2)->default(33);
   $t->decimal('mcq_full_marks',8,2)->default(0); $t->decimal('written_full_marks',8,2)->default(0);
   $t->string('status',32)->default('draft'); $t->timestamps(); $t->softDeletes();
   $t->unique(['institute_id','exam_id','subject_id']); $t->unique(['institute_id','id']);
   $t->foreign(['institute_id','exam_id'])->references(['institute_id','id'])->on('exams')->cascadeOnDelete();
   $t->foreign(['institute_id','subject_id'])->references(['institute_id','id'])->on('subjects')->cascadeOnDelete();
  });
  Schema::create('exam_marks', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('exam_paper_id'); $t->unsignedBigInteger('student_id');
   $t->unsignedBigInteger('batch_id')->nullable();
   $t->decimal('mcq_marks',8,2)->nullable(); $t->decimal('written_marks',8,2)->nullable();
   $t->decimal('total_marks',8,2)->nullable(); $t->string('grade',10)->nullable();
   $t->decimal('grade_point',4,2)->nullable(); $t->boolean('is_absent')->default(false);
   $t->string('remarks',255)->nullable();
   $t->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->unique(['institute_id','exam_paper_id','student_id']);
   $t->index(['institute_id','student_id']);
   $t->foreign(['institute_id','exam_paper_id'])->references(['institute_id','id'])->on('exam_papers')->cascadeOnDelete();
   $t->foreign(['institute_id','student_id'])->references(['institute_id','id'])->on('students')->cascadeOnDelete();
   $t->foreign(['institute_id','batch_id'])->references(['institute_id','id'])->on('batches')->nullOnDelete();
  });
 }
 public function down(): void {
  Schema::dropIfExists('exam_marks'); Schema::dropIfExists('exam_papers');
  Schema::dropIfExists('exam_batches'); Schema::dropIfExists('exams'); Schema::dropIfExists('exam_categories');
 }
};
