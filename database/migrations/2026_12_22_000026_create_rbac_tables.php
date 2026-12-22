<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users', function (Blueprint $t) {
   $t->foreignId('institute_id')->nullable()->constrained('institutes')->nullOnDelete();
   $t->string('username',80)->nullable(); $t->string('phone',30)->nullable();
   $t->string('status',32)->default('active')->index();
   $t->boolean('must_change_password')->default(false);
   $t->unique(['institute_id','username']); $t->unique(['institute_id','phone']);
  });
  Schema::create('permissions', function (Blueprint $t) {
   $t->id(); $t->string('key',100)->unique(); $t->string('module',50);
   $t->string('name',150); $t->text('description')->nullable(); $t->timestamps();
  });
  Schema::create('roles', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->nullable()->constrained('institutes')->cascadeOnDelete();
   $t->string('name',100); $t->string('slug',80); $t->text('description')->nullable();
   $t->boolean('is_system')->default(false); $t->boolean('is_active')->default(true);
   $t->timestamps(); $t->softDeletes(); $t->unique(['institute_id','slug']); $t->unique(['institute_id','id']);
  });
  Schema::create('role_permissions', function (Blueprint $t) {
   $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
   $t->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
   $t->primary(['role_id','permission_id']);
  });
  Schema::create('user_roles', function (Blueprint $t) {
   $t->id(); $t->foreignId('institute_id')->nullable()->constrained('institutes')->cascadeOnDelete();
   $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
   $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
   $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
   $t->timestamps(); $t->unique(['institute_id','user_id','role_id']);
  });
 }
 public function down(): void {
  Schema::dropIfExists('user_roles'); Schema::dropIfExists('role_permissions');
  Schema::dropIfExists('roles'); Schema::dropIfExists('permissions');
  Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['institute_id','username','phone','status','must_change_password']));
 }
};
