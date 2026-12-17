<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProvisionMkm02120SsoAdmin extends Migration
{
    public function up()
    {
        $tenant = strtolower(trim((string) config('services.azure.tenant')));
        if (!Str::isUuid($tenant)) {
            throw new RuntimeException('Set a valid AZURE_AD_TENANT_ID and clear the configuration cache before migrating the SSO Admin account.');
        }

        DB::transaction(function () use ($tenant) {
            $email = 'mkm02120@ptmkm.co.id';
            $user = DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();

            if ($user && filled($user->sso_tenant_id) && strtolower($user->sso_tenant_id) !== $tenant) {
                throw new RuntimeException('The requested Admin account belongs to a different Azure tenant. Verify AZURE_AD_TENANT_ID before migrating.');
            }
            if ($user && filled($user->sso_object_id) && blank($user->sso_tenant_id)) {
                throw new RuntimeException('The requested Admin account has an incomplete SSO identity. Verify its tenant before migrating.');
            }

            $attributes = [
                'role' => 'Admin',
                'is_active' => true,
                'sso_tenant_id' => $tenant,
                'sso_link_pending' => !$user || blank($user->sso_object_id),
                'updated_at' => now(),
            ];
            if ($user) {
                // Preserve the existing password, directory identity, username and profile.
                DB::table('users')->where('id', $user->id)->update($attributes);
                return;
            }

            $username = 'mkm02120';
            if (DB::table('users')->where('username', $username)->exists()) {
                $username = DB::table('users')->where('username', $email)->exists() ? (string) Str::uuid() : $email;
            }
            DB::table('users')->insert(array_merge($attributes, [
                'name' => $email,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'login_counter' => 0,
                'created_at' => now(),
            ]));
        });
    }

    public function down()
    {
        // Preserve the Admin account and its identity/history on rollback.
    }
}
