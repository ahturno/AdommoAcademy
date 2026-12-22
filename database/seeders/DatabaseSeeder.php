<?php
namespace Database\Seeders;
use App\Models\User;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Services\RbacService;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdommoAcademySeeder::class);
        $institute = Institute::where('slug','adommo-academy')->first();
        // Admin login: production-এ ADMIN_EMAIL/ADMIN_PASSWORD env থেকে (কোনো default password নয়)
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password) {
            $admin = User::updateOrCreate(['email'=>$email],
                ['institute_id'=>$institute?->id,'name'=>env('ADMIN_NAME','Institute Admin'),'password'=>$password,'status'=>'active']);
            if ($institute) app(RbacService::class)->assignRole($admin,'institute-admin',$institute);
        } elseif (app()->environment('local','testing')) {
            $admin = User::firstOrCreate(['email'=>'test@example.com'],
                ['institute_id'=>$institute?->id,'name'=>'Test User','password'=>'password','status'=>'active']);
            if ($institute) app(RbacService::class)->assignRole($admin,'institute-admin',$institute);
        }
    }
}
