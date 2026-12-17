<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddSsoProfileToUsers extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('sso_tenant_id')->nullable();
            $table->uuid('sso_object_id')->nullable();
            $table->boolean('sso_link_pending')->default(false);
            $table->unique(['sso_tenant_id', 'sso_object_id']);
            foreach (['department', 'section', 'section_source', 'job_title', 'employee_id', 'office_location', 'mobile_phone', 'avatar_path'] as $field) {
                $table->string($field)->nullable();
            }
            $table->json('organization_attributes')->nullable();
            $table->json('business_phones')->nullable();
            $table->timestamp('profile_synced_at')->nullable();
        });
        DB::table('users')->whereIn('role', ['IT', 'Admin', 'ADMIN', 'Super Admin'])->update(['role' => 'Admin']);
        DB::table('users')->whereNull('role')->orWhere('role', '!=', 'Admin')->update(['role' => 'View']);
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['sso_tenant_id', 'sso_object_id']);
            $table->dropColumn(['sso_tenant_id', 'sso_object_id', 'sso_link_pending', 'department', 'section', 'section_source', 'job_title', 'employee_id', 'office_location', 'mobile_phone', 'avatar_path', 'organization_attributes', 'business_phones', 'profile_synced_at']);
        });
    }
}
