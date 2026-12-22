<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('teacher_attendance', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('teacher_id'); $t->date('date');
   $t->string('status',32)->default('present')->index(); $t->text('note')->nullable();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->unique(['institute_id','teacher_id','date']);
   $t->foreign(['institute_id','teacher_id'])->references(['institute_id','id'])->on('teachers')->cascadeOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('teacher_attendance'); }
};
