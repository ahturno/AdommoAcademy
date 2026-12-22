<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('batch_subjects', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->unique(['batch_id','subject_id']); $t->timestamps();
        });
        Schema::create('notice_categories', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->string('name'); $t->string('status')->default('active'); $t->timestamps(); $t->softDeletes();
        });
        if (!Schema::hasColumn('notices','notice_category_id')) {
            Schema::table('notices', fn (Blueprint $t) => $t->foreignId('notice_category_id')->nullable()->constrained()->nullOnDelete());
        }
        Schema::create('online_payment_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount',12,2); $t->string('method')->default('bkash');
            $t->string('transaction_id')->nullable(); $t->string('sender_phone')->nullable();
            $t->string('status')->default('pending'); $t->text('note')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('material_batches', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->foreignId('material_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $t->unique(['material_id','batch_id']); $t->timestamps();
        });
        Schema::create('material_purchases', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->foreignId('material_id')->constrained()->cascadeOnDelete();
            $t->integer('quantity'); $t->decimal('unit_price',12,2)->default(0);
            $t->date('purchased_on')->nullable(); $t->string('supplier')->nullable(); $t->timestamps();
        });
        Schema::create('institute_settings', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->string('key'); $t->text('value')->nullable();
            $t->unique(['institute_id','key']); $t->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action'); $t->text('description')->nullable(); $t->timestamps();
        });
        Schema::create('course_contents', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type'); $t->string('title'); $t->text('description')->nullable();
            $t->string('link')->nullable(); $t->dateTime('scheduled_at')->nullable();
            $t->string('status')->default('active'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('feedback_suggestions', function (Blueprint $t) {
            $t->id(); $t->foreignId('institute_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('subject'); $t->text('message'); $t->string('status')->default('open'); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['feedback_suggestions','course_contents','activity_logs','institute_settings','material_purchases','material_batches','online_payment_requests','notice_categories','batch_subjects'] as $table) Schema::dropIfExists($table);
    }
};
