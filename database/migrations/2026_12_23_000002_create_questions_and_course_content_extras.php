<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('chapter')->nullable();
            $t->string('type')->default('mcq'); // mcq | written | creative
            $t->text('question');
            $t->string('option_a')->nullable();
            $t->string('option_b')->nullable();
            $t->string('option_c')->nullable();
            $t->string('option_d')->nullable();
            $t->string('correct_answer')->nullable(); // a|b|c|d for MCQ, model answer text otherwise
            $t->decimal('marks', 6, 2)->default(1);
            $t->string('difficulty')->default('medium'); // easy | medium | hard
            $t->string('status')->default('active');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::table('course_contents', function (Blueprint $t) {
            $t->foreignId('subject_id')->nullable()->after('batch_id')->constrained()->nullOnDelete();
            $t->string('file_path')->nullable()->after('link');
        });
    }

    public function down(): void
    {
        Schema::table('course_contents', function (Blueprint $t) {
            $t->dropConstrainedForeignId('subject_id');
            $t->dropColumn('file_path');
        });
        Schema::dropIfExists('questions');
    }
};
