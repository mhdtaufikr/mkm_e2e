<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MicrosoftProfileSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    public static function configured(): bool
    {
        return config('services.azure.enabled') && Str::isUuid((string) config('services.azure.tenant'))
            && filled(config('services.azure.client_id')) && filled(config('services.azure.client_secret'))
            && filled(config('services.azure.redirect'));
    }

    public function redirect(Request $request)
    {
        if ($request->user()) {
            return redirect()->route('home');
        }
        if (!static::configured()) {
            return $this->failure($request, 'Konfigurasi SSO belum lengkap. Hubungi Administrator / IT.');
        }
        $state = Str::random(64);
        $verifier = Str::random(96);
        $request->session()->put('sso', ['state' => $state, 'verifier' => $verifier, 'started' => time()]);
        return redirect()->away($this->endpoint('authorize').'?'.http_build_query([
            'client_id' => config('services.azure.client_id'),
            'response_type' => 'code', 'response_mode' => 'query',
            'redirect_uri' => config('services.azure.redirect'),
            'scope' => 'openid profile email User.Read', 'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]));
    }

    public function callback(Request $request, MicrosoftProfileSync $profiles)
    {
        $flow = $request->session()->pull('sso');
        if (!static::configured() || !is_array($flow) || !is_string($request->query('state'))
            || !hash_equals($flow['state'], $request->query('state')) || time() - $flow['started'] > 600
            || !is_string($request->query('code')) || $request->has('error')) {
            return $this->failure($request, 'SSO gagal atau sesi kedaluwarsa. Hubungi Administrator / IT.');
        }
        $stage = 'token_exchange';
        $reason = null;
        try {
            $token = Http::asForm()->withOptions(['connect_timeout' => 5])->timeout(15)->withOptions(['allow_redirects' => false])
                ->post($this->endpoint('token'), [
                    'client_id' => config('services.azure.client_id'), 'client_secret' => config('services.azure.client_secret'),
                    'grant_type' => 'authorization_code', 'code' => $request->query('code'),
                    'redirect_uri' => config('services.azure.redirect'), 'code_verifier' => $flow['verifier'],
                ])->throw()->json('access_token');
            if (!is_string($token) || $token === '') {
                throw new \UnexpectedValueException('Missing token');
            }
            $stage = 'graph_identity';
            $identity = Http::withToken($token)->acceptJson()->withOptions(['connect_timeout' => 5])->timeout(15)
                ->withOptions(['allow_redirects' => false])->get('https://graph.microsoft.com/v1.0/me', [
                    '$select' => 'id,displayName,userPrincipalName,mail,jobTitle,department,employeeId,officeLocation,mobilePhone,businessPhones',
                ])->throw()->json();
            $objectId = strtolower((string) ($identity['id'] ?? ''));
            $principal = strtolower(trim((string) ($identity['userPrincipalName'] ?? '')));
            $tenant = strtolower(config('services.azure.tenant'));
            if (!Str::isUuid($objectId) || !filter_var($principal, FILTER_VALIDATE_EMAIL) || strlen($principal) > 255) {
                $reason = 'invalid_directory_identity';
                throw new \UnexpectedValueException('Invalid directory identity');
            }
            $stage = 'account_provision';
            $user = DB::transaction(function () use ($tenant, $objectId, $principal, &$reason) {
                $user = User::where('sso_tenant_id', $tenant)->where('sso_object_id', $objectId)->lockForUpdate()->first();
                if ($user) {
                    return $user;
                }
                // Existing privileged accounts need explicit enrollment; email matching alone never grants access.
                $candidate = User::where('email', $principal)->lockForUpdate()->first();
                if ($candidate) {
                    if (!$candidate->sso_link_pending || $candidate->sso_object_id || $candidate->sso_tenant_id !== $tenant) {
                        $reason = 'existing_account_not_enrolled';
                        throw new \UnexpectedValueException('Account requires explicit SSO enrollment');
                    }
                    $candidate->update(['sso_object_id' => $objectId, 'sso_link_pending' => false]);
                    return $candidate;
                }
                $username = $principal;
                if (User::where('username', $username)->exists()) {
                    $username = $objectId;
                }
                return User::create([
                    'sso_tenant_id' => $tenant, 'sso_object_id' => $objectId,
                    'email' => $principal, 'username' => $username, 'name' => $principal,
                    'password' => bcrypt(Str::random(64)), 'role' => 'View', 'is_active' => true,
                    'login_counter' => 0,
                ]);
            });
            if (!$user->is_active) {
                return $this->failure($request, 'Akun tidak aktif. Hubungi Administrator / IT.');
            }
            $stage = 'profile_sync';
            $profiles->sync($user, $identity, $token);
            $stage = 'session_login';
            Auth::login($user);
            $request->session()->regenerate();
            $user->update(['last_login' => now(), 'login_counter' => (int) $user->login_counter + 1]);
            // Views always land on a permitted page, even if a protected admin URL initiated sign-in.
            $request->session()->forget('url.intended');
            return redirect()->route('home');
        } catch (\Throwable $exception) {
            // Provider messages, SQL, tokens, authorization codes and profile values must never be logged.
            $context = ['stage' => $stage, 'exception_class' => get_class($exception)];
            if ($reason) {
                $context['reason'] = $reason;
            }
            if ($exception instanceof \Illuminate\Http\Client\RequestException) {
                $context['http_status'] = $exception->response->status();
                $providerError = $exception->response->json('error.code') ?? $exception->response->json('error');
                if (is_string($providerError) && preg_match('/^[A-Za-z0-9_.-]{1,100}$/', $providerError)) {
                    $context['provider_error'] = $providerError;
                }
            }
            if ($exception instanceof \Illuminate\Database\QueryException) {
                $context['sql_state'] = $exception->errorInfo[0] ?? null;
                $context['database_error_code'] = $exception->errorInfo[1] ?? null;
            }
            Log::warning('SSO sign-in failed.', $context);
            return $this->failure($request, 'SSO gagal. Hubungi Administrator / IT untuk pemeriksaan akun dan konfigurasi.');
        }
    }

    public function avatar(Request $request)
    {
        $path = $request->user()->avatar_path;
        abort_unless($path && strpos($path, 'avatars/'.$request->user()->id.'/') === 0 && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->away('https://login.microsoftonline.com/'.config('services.azure.tenant').'/oauth2/v2.0/logout?'.http_build_query(['post_logout_redirect_uri' => url('/')]));
    }

    private function endpoint(string $action): string
    {
        return 'https://login.microsoftonline.com/'.config('services.azure.tenant').'/oauth2/v2.0/'.$action;
    }

    private function failure(Request $request, string $message)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('auth.contact-admin')->withErrors(['sso' => $message]);
    }
}
