<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('academic_groups', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('academic_class_id')->nullable();
   $t->string('name', 150); $t->string('code', 30)->nullable();
   $t->string('status', 32)->default('active')->index(); $t->text('notes')->nullable();
   $t->timestamps(); $t->softDeletes();
   $t->unique(['institute_id', 'code']); $t->unique(['institute_id', 'id']);
   $t->foreign(['institute_id', 'academic_class_id'])->references(['institute_id', 'id'])->on('academic_classes')->nullOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('academic_groups'); }
};
