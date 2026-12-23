<?php
namespace App\Models;
use App\Modules\Admission\Models\Student;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Role;
use App\Modules\Platform\Services\RbacService;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
#[Fillable(['institute_id','name','email','username','phone','password','status','must_change_password'])]
#[Hidden(['password','remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    // Optional authenticator-app two-step verification (secret + recovery
    // codes, encrypted casts from the traits). Off until the user sets it
    // up from their profile — login without MFA works as before.
    use HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;
    /** Student-only user admin panel-এ ঢুকবে না; role না থাকলে পুরনো pilot admin হিসেবে চলবে। */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->status !== null && $this->status !== 'active') return false;
        $slugs = $this->roles()->pluck('slug');
        if ($slugs->isEmpty()) return true;
        return $slugs->diff(['student','guardian'])->isNotEmpty();
    }
    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }
    public function roles(): BelongsToMany { return $this->belongsToMany(Role::class,'user_roles')->withPivot('institute_id')->withTimestamps(); }
    public function student(): HasOne { return $this->hasOne(Student::class); }
    public function hasPermission(string $key): bool { return app(RbacService::class)->hasPermission($this,$key); }
    public function hasRole(string $slug): bool { return app(RbacService::class)->hasRole($this,$slug); }
    protected function casts(): array
    {
        return ['email_verified_at'=>'datetime','password'=>'hashed','must_change_password'=>'boolean'];
    }
}
