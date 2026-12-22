<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('homework_tasks', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('batch_id'); $t->unsignedBigInteger('subject_id');
   $t->string('title', 200); $t->text('description')->nullable();
   $t->string('type', 32)->default('homework')->index();
   $t->date('assigned_on'); $t->date('due_on')->nullable();
   $t->string('status', 32)->default('assigned')->index();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id', 'id']);
   $t->index(['institute_id', 'batch_id', 'due_on']);
   $t->foreign(['institute_id', 'batch_id'])->references(['institute_id', 'id'])->on('batches')->cascadeOnDelete();
   $t->foreign(['institute_id', 'subject_id'])->references(['institute_id', 'id'])->on('subjects')->cascadeOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('homework_tasks'); }
};
