<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('material_distributions', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('material_id'); $t->unsignedBigInteger('student_id');
   $t->integer('quantity')->default(1); $t->decimal('unit_price', 12, 2)->nullable();
   $t->date('distributed_on'); $t->text('note')->nullable();
   // No soft deletes: deleting a distribution restores material stock (model event).
   $t->timestamps(); $t->unique(['institute_id', 'id']);
   $t->index(['institute_id', 'student_id', 'distributed_on']);
   $t->foreign(['institute_id', 'material_id'])->references(['institute_id', 'id'])->on('materials')->cascadeOnDelete();
   $t->foreign(['institute_id', 'student_id'])->references(['institute_id', 'id'])->on('students')->cascadeOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('material_distributions'); }
};
