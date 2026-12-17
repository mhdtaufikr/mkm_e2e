<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class EnrollSsoAdmin extends Command
{
    protected $signature = 'sso:admin {email : Microsoft user principal name}';
    protected $description = 'Enroll an active SSO administrator in the configured Microsoft tenant';

    public function handle()
    {
        $email = strtolower(trim($this->argument('email')));
        $tenant = strtolower((string) config('services.azure.tenant'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || !Str::isUuid($tenant)) {
            $this->error('A valid Microsoft email and configured Azure tenant are required.');
            return 1;
        }
        $user = User::firstOrNew(['email' => $email]);
        if ($user->sso_tenant_id && $user->sso_tenant_id !== $tenant) {
            $this->error('The account belongs to a different tenant.');
            return 1;
        }
        if (!$user->exists) {
            $user->name = $email;
            $user->username = User::where('username', $email)->exists() ? (string) Str::uuid() : $email;
            $user->password = bcrypt(Str::random(64));
        }
        $user->fill(['role' => 'Admin', 'is_active' => true, 'sso_tenant_id' => $tenant, 'sso_link_pending' => !$user->sso_object_id]);
        $user->save();
        $this->info('SSO Admin enrolled. Profile will sync at the next Microsoft sign-in.');
        return 0;
    }
}
