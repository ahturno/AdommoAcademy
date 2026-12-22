<?php

namespace Database\Seeders;

use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\AcademicSession;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Branch;
use App\Modules\Academic\Models\Subject;
use App\Modules\Fee\Services\FeeService;
use App\Modules\Platform\Models\Institute;
use App\Modules\Exam\Services\ExamService;
use App\Modules\Platform\Services\RbacService;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Database\Seeder;

/**
 * Adommo Academy demo/pilot data — idempotent, বারবার চালালেও duplicate হবে না।
 */
class AdommoAcademySeeder extends Seeder
{
    public function run(): void
    {
        $institute = Institute::updateOrCreate(
            ['slug' => 'adommo-academy'],
            [
                'name' => 'Adommo Academy',
                'legal_name' => 'অদম্য একাডেমি',
                'address' => 'রংপুর',
                'language' => 'bn',
                'currency_code' => 'BDT',
                'timezone' => 'Asia/Dhaka',
                'status' => 'active',
                'onboarded_at' => now(),
            ],
        );

        $branch = Branch::updateOrCreate(
            ['institute_id' => $institute->id, 'code' => 'RNG-MAIN'],
            ['name' => 'Rangpur Main Branch', 'address' => 'Rangpur', 'is_main' => true, 'status' => 'active'],
        );

        $session = AcademicSession::updateOrCreate(
            ['institute_id' => $institute->id, 'name' => '2027'],
            ['starts_on' => '2027-01-01', 'ends_on' => '2027-12-31', 'is_current' => true],
        );

        $classes = [];
        foreach ([6, 7, 8, 9, 10, 11, 12] as $level) {
            $classes[$level] = AcademicClass::updateOrCreate(
                ['institute_id' => $institute->id, 'name' => "Class {$level}"],
                ['name_bn' => "ক্লাস {$level}", 'level_order' => $level, 'status' => 'active'],
            );
        }

        foreach ([
            ['Bangla', 'বাংলা', 'BAN', 'language'],
            ['English', 'ইংরেজি', 'ENG', 'language'],
            ['Mathematics', 'গণিত', 'MAT', 'general'],
            ['Physics', 'পদার্থবিজ্ঞান', 'PHY', 'science'],
            ['Chemistry', 'রসায়ন', 'CHE', 'science'],
            ['Biology', 'জীববিজ্ঞান', 'BIO', 'science'],
            ['Higher Mathematics', 'উচ্চতর গণিত', 'HMAT', 'science'],
            ['ICT', 'তথ্য ও যোগাযোগ প্রযুক্তি', 'ICT', 'general'],
        ] as [$name, $nameBn, $code, $type]) {
            Subject::updateOrCreate(
                ['institute_id' => $institute->id, 'code' => $code],
                ['name' => $name, 'name_bn' => $nameBn, 'type' => $type, 'status' => 'active'],
            );
        }

        // Fee category + নগদ ক্যাশ account, SMS wallet + বাংলা template (idempotent)
        app(FeeService::class)->ensureDefaults($institute);
        app(SmsService::class)->ensureDefaults($institute);

        app(RbacService::class)->ensurePresets($institute);
        app(ExamService::class)->ensureCategories($institute);

        // Demo batch: SSC-27, capacity 10 soft limit (অদম্যর সিদ্ধান্ত)
        Batch::updateOrCreate(
            ['institute_id' => $institute->id, 'code' => 'SSC27-SCI-A'],
            [
                'branch_id' => $branch->id,
                'academic_session_id' => $session->id,
                'academic_class_id' => $classes[10]->id,
                'name' => 'SSC-27 Science Batch A',
                'capacity' => 10,
                'allow_over_capacity' => true,
                'waitlist_enabled' => true,
                'status' => 'active',
            ],
        );
    }
}
