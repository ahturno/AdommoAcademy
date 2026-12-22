<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('class_routines', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('batch_id'); $t->unsignedBigInteger('subject_id');
   $t->unsignedBigInteger('teacher_id')->nullable();
   $t->string('day_of_week', 16)->index(); $t->time('start_time'); $t->time('end_time');
   $t->string('room', 60)->nullable();
   $t->string('status', 32)->default('active')->index(); $t->text('notes')->nullable();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id', 'id']);
   $t->index(['institute_id', 'batch_id', 'day_of_week', 'start_time']);
   $t->foreign(['institute_id', 'batch_id'])->references(['institute_id', 'id'])->on('batches')->cascadeOnDelete();
   $t->foreign(['institute_id', 'subject_id'])->references(['institute_id', 'id'])->on('subjects')->cascadeOnDelete();
   $t->foreign(['institute_id', 'teacher_id'])->references(['institute_id', 'id'])->on('teachers')->nullOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('class_routines'); }
};
