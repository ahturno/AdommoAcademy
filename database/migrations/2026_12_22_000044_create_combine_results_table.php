<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('combine_results', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->string('name',200); $t->json('exam_ids')->nullable();
   $t->unsignedBigInteger('batch_id')->nullable();
   $t->string('status',32)->default('draft')->index();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->foreign(['institute_id','batch_id'])->references(['institute_id','id'])->on('batches')->nullOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('combine_results'); }
};
