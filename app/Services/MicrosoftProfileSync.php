<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MicrosoftProfileSync
{
    public function sync(User $user, array $profile, string $token): void
    {
        $updates = ['profile_synced_at' => now()];
        $name = $profile['displayName'] ?? $user->name;
        if (is_string($name) && trim($name) !== '') {
            $updates['name'] = mb_substr(trim($name), 0, 255);
        }
        foreach (['jobTitle' => 'job_title', 'department' => 'department', 'employeeId' => 'employee_id', 'officeLocation' => 'office_location', 'mobilePhone' => 'mobile_phone'] as $source => $field) {
            if (array_key_exists($source, $profile) && (is_string($profile[$source]) || $profile[$source] === null)) {
                $updates[$field] = $profile[$source] === null ? null : mb_substr(trim($profile[$source]), 0, 255);
            }
        }
        if ($token) {
            try {
                $organization = Http::withToken($token)->acceptJson()->withOptions(['connect_timeout' => 3])->timeout(5)
                    ->withOptions(['allow_redirects' => false])
                    ->get('https://graph.microsoft.com/v1.0/me', ['$select' => 'id,employeeOrgData,onPremisesExtensionAttributes']);
                if ($organization->successful() && strtolower((string) $organization->json('id')) === strtolower((string) $user->sso_object_id)) {
                    $data = $organization->json();
                    $updates['organization_attributes'] = array_intersect_key($data, array_flip(['employeeOrgData', 'onPremisesExtensionAttributes']));
                    $mapping = config('services.azure.section_attribute');
                    if ($mapping) {
                        $section = data_get($data, $mapping);
                        $updates['section'] = is_string($section) && trim($section) !== '' ? mb_substr(trim($section), 0, 255) : null;
                        $updates['section_source'] = $updates['section'] ? 'microsoft' : null;
                    }
                }
            } catch (\Throwable $exception) {
                Log::notice('Microsoft organization request unavailable.', ['exception_class' => $exception::class]);
            }
        }
        $updates['business_phones'] = $profile['businessPhones'] ?? [];
        $previous = $user->avatar_path;
        if ($token) {
            try {
                $photo = Http::withToken($token)->withOptions(['connect_timeout' => 3])->timeout(5)->withOptions(['allow_redirects' => false])
                    ->get('https://graph.microsoft.com/v1.0/me/photo/$value');
                if ($photo->successful() && strlen($photo->body()) <= 5 * 1024 * 1024) {
                    $info = @getimagesizefromstring($photo->body());
                    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                    $extension = $extensions[$info['mime'] ?? ''] ?? null;
                    if ($extension) {
                        $path = 'avatars/'.$user->id.'/'.hash('sha256', $photo->body()).'.'.$extension;
                        if (Storage::disk('local')->put($path, $photo->body())) {
                            $updates['avatar_path'] = $path;
                        }
                    }
                }
            } catch (\Throwable $exception) {
                Log::notice('Microsoft photo request unavailable.', ['exception_class' => $exception::class]);
            }
        }
        // Profile fields do not change email, role, permissions, SSO identity, or password.
        $user->update($updates);
        if ($previous && $previous !== $user->avatar_path && strpos($previous, 'avatars/'.$user->id.'/') === 0) {
            Storage::disk('local')->delete($previous);
        }
    }
}
