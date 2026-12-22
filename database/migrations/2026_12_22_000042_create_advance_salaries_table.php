<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('advance_salaries', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
   // Polymorphic-ish: person_type is 'teacher' or 'staff', person_id points at that table.
   $t->string('person_type',32)->index(); $t->unsignedBigInteger('person_id')->index();
   $t->decimal('amount',12,2)->default(0); $t->char('month',7);
   $t->text('note')->nullable(); $t->string('status',32)->default('pending')->index();
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','id']);
   $t->index(['institute_id','person_type','person_id','month']);
  });
 }
 public function down(): void { Schema::dropIfExists('advance_salaries'); }
};
