<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Inner-form fields observed in the CoachingSheba audit (own implementation). */
return new class extends Migration
{
    private array $columns = [
        'students' => ['father_name', 'mother_name', 'nationality', 'birth_certificate_no', 'nid_number'],
        'guardians' => ['nid_number'],
        'homework_tasks' => ['attachment_path'],
        'teachers' => ['nid_number', 'blood_group', 'emergency_contact', 'photo_path', 'bank_account'],
        'staff' => ['name_bn', 'gender', 'nid_number', 'blood_group', 'emergency_contact', 'photo_path'],
        'institutes' => ['website', 'eiin', 'principal_name', 'motto'],
        'exams' => ['venue'],
        'notices' => ['send_sms'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($table, $columns) {
                foreach ($columns as $column) {
                    if (! Schema::hasColumn($table, $column)) {
                        $column === 'send_sms'
                            ? $t->boolean($column)->default(false)
                            : $t->string($column, $column === 'attachment_path' || $column === 'photo_path' ? 255 : 150)->nullable();
                    }
                }
            });
        }
        if (! Schema::hasColumn('staff', 'date_of_birth')) {
            Schema::table('staff', fn (Blueprint $t) => $t->date('date_of_birth')->nullable());
        }
        if (! Schema::hasColumn('staff', 'address')) {
            Schema::table('staff', fn (Blueprint $t) => $t->text('address')->nullable());
        }
        if (! Schema::hasColumn('institutes', 'established_year')) {
            Schema::table('institutes', fn (Blueprint $t) => $t->unsignedSmallInteger('established_year')->nullable());
        }
        if (! Schema::hasColumn('exam_papers', 'start_time')) {
            Schema::table('exam_papers', fn (Blueprint $t) => $t->time('start_time')->nullable());
        }
    }

    public function down(): void
    {
        foreach ($this->columns as $table => $columns) {
            $existing = array_filter($columns, fn ($c) => Schema::hasColumn($table, $c));
            if ($existing) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn(array_values($existing)));
            }
        }
        foreach (['staff' => ['date_of_birth', 'address'], 'institutes' => ['established_year'], 'exam_papers' => ['start_time']] as $table => $columns) {
            $existing = array_filter($columns, fn ($c) => Schema::hasColumn($table, $c));
            if ($existing) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn(array_values($existing)));
            }
        }
    }
};
