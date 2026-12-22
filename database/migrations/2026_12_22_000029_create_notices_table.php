<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('notices', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   $t->unsignedBigInteger('branch_id')->nullable(); $t->unsignedBigInteger('batch_id')->nullable();
   $t->string('title',200); $t->text('body');
   $t->string('audience',32)->default('all'); $t->string('status',32)->default('published')->index();
   $t->timestamp('published_at')->nullable(); $t->date('expires_on')->nullable();
   $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->foreign(['institute_id','branch_id'])->references(['institute_id','id'])->on('branches')->nullOnDelete();
   $t->foreign(['institute_id','batch_id'])->references(['institute_id','id'])->on('batches')->nullOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('notices'); }
};
