<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('invoice_number', 40);
            $table->char('billing_month', 7)->nullable(); // YYYY-MM; NULL হলে একই student-এর একাধিক invoice চলবে
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0); // cached = allocation যোগফল
            $table->decimal('due_amount', 12, 2); // cached = total - paid
            $table->string('status', 32)->default('unpaid')->index();
            $table->text('notes')->nullable();
            $table->string('generated_by', 32)->default('manual');
            $table->timestamps();
            $table->softDeletes(); // no hard delete নীতি: cancel status + soft delete (ERD 75)
            $table->unique(['institute_id', 'invoice_number']);
            $table->unique(['institute_id', 'student_id', 'billing_month']); // এক মাসে একটাই monthly invoice
            $table->unique(['institute_id', 'id']);
            $table->index(['institute_id', 'status', 'due_date']);
            $table->index(['institute_id', 'branch_id', 'status']);
            $table->index(['institute_id', 'student_id', 'status']);
            $table->foreign(['institute_id', 'student_id'])->references(['institute_id', 'id'])->on('students')->cascadeOnDelete();
            $table->foreign(['institute_id', 'branch_id'])->references(['institute_id', 'id'])->on('branches')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_invoices');
    }
};
