<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\IwsLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SsoAccessTest extends TestCase
{
    use RefreshDatabase;

    private $tenant = '11111111-1111-4111-8111-111111111111';
    private $objectId = '22222222-2222-4222-8222-222222222222';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.azure.enabled' => true, 'services.azure.tenant' => $this->tenant,
            'services.azure.client_id' => 'test-client', 'services.azure.client_secret' => 'test-secret',
            'services.azure.redirect' => 'http://localhost/mkm_e2e/public/auth/azure/callback',
            'services.azure.section_attribute' => 'onPremisesExtensionAttributes.extensionAttribute1']);
        Storage::fake('local');
    }

    private function fakeMicrosoft(): void
    {
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j6WQAAAAASUVORK5CYII=');
        Http::fake(function ($request) use ($image) {
            if (strpos($request->url(), '/token') !== false) {
                return Http::response(['access_token' => 'test-token']);
            }
            if (strpos($request->url(), '/photo/') !== false) {
                return Http::response($image, 200, ['Content-Type' => 'image/png']);
            }
            return Http::response(['id' => $this->objectId, 'userPrincipalName' => 'operator@example.test',
                'mail' => 'operator@example.test', 'displayName' => 'Operator Stamping', 'department' => 'Production',
                'jobTitle' => 'Operator', 'employeeId' => '12345', 'officeLocation' => 'Stamping',
                'mobilePhone' => '0812345', 'businessPhones' => ['021123'],
                'onPremisesExtensionAttributes' => ['extensionAttribute1' => 'Press'],
                'employeeOrgData' => ['division' => 'Manufacturing']]);
        });
    }

    private function completeSso()
    {
        return $this->withSession(['sso' => ['state' => 'valid-state', 'verifier' => 'test-verifier', 'started' => time()]])
            ->get('/auth/azure/callback?state=valid-state&code=test-code');
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['username' => 'test-user', 'role' => 'View', 'is_active' => true], $attributes));
    }

    public function test_root_starts_stateful_pkce_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame(session('sso.state'), $query['state']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame(config('services.azure.redirect'), $query['redirect_uri']);
    }

    public function test_sso_creates_view_and_syncs_profile_and_private_avatar(): void
    {
        $this->fakeMicrosoft();
        $this->completeSso()->assertRedirect(route('home'));
        $user = User::where('email', 'operator@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('View', $user->role);
        $this->assertSame('Operator Stamping', $user->name);
        $this->assertSame('operator@example.test', $user->username);
        $this->assertSame('Production', $user->department);
        $this->assertSame('Press', $user->section);
        $this->assertSame('12345', $user->employee_id);
        Storage::disk('local')->assertExists($user->avatar_path);
        $this->get('/profile/avatar')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringNotContainsString('test-token', $user->toJson());
    }

    public function test_state_mismatch_and_replayed_callback_do_not_contact_microsoft(): void
    {
        Http::fake();
        $this->withSession(['sso' => ['state' => 'correct', 'verifier' => 'x', 'started' => time()]])
            ->get('/auth/azure/callback?state=wrong&code=code')->assertRedirect(route('auth.contact-admin'));
        $this->get('/auth/azure/callback?state=correct&code=code')->assertRedirect(route('auth.contact-admin'));
        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_existing_sso_admin_retains_role_and_does_not_duplicate(): void
    {
        $user = $this->account(['email' => 'operator@example.test', 'role' => 'Admin', 'sso_tenant_id' => $this->tenant, 'sso_object_id' => $this->objectId]);
        $this->fakeMicrosoft();
        $this->completeSso()->assertRedirect(route('home'));
        $this->assertSame('Admin', $user->fresh()->role);
        $this->assertSame(1, User::where('email', 'operator@example.test')->count());
    }

    public function test_token_failure_is_diagnosed_without_logging_secrets_or_creating_accounts(): void
    {
        Log::spy();
        Http::fake(['*' => Http::response([
            'error' => 'invalid_client',
            'error_description' => 'Provider detail that must not be logged: test-secret test-code',
        ], 401)]);
        $this->completeSso()->assertRedirect(route('auth.contact-admin'));
        $this->assertSame(0, User::where('email', 'operator@example.test')->count());
        $this->assertGuest();
        Log::shouldHaveReceived('warning')->once()->with('SSO sign-in failed.', [
            'stage' => 'token_exchange',
            'exception_class' => \Illuminate\Http\Client\RequestException::class,
            'http_status' => 401,
            'provider_error' => 'invalid_client',
        ]);
    }

    public function test_email_match_does_not_automatically_inherit_admin(): void
    {
        $user = $this->account(['email' => 'operator@example.test', 'role' => 'Admin']);
        $this->fakeMicrosoft();
        $this->completeSso()->assertRedirect(route('auth.contact-admin'));
        $this->assertGuest();
        $this->assertNull($user->fresh()->sso_object_id);
    }

    public function test_explicit_admin_enrollment_can_bind_on_next_sso(): void
    {
        $this->artisan('sso:admin', ['email' => 'operator@example.test'])->assertExitCode(0);
        $this->fakeMicrosoft();
        $this->completeSso()->assertRedirect(route('home'));
        $this->assertSame('Admin', User::where('email', 'operator@example.test')->sole()->role);
        $this->assertFalse(User::where('email', 'operator@example.test')->sole()->sso_link_pending);
    }

    public function test_inactive_sso_account_is_rejected(): void
    {
        $this->account(['email' => 'operator@example.test', 'sso_tenant_id' => $this->tenant, 'sso_object_id' => $this->objectId, 'is_active' => false]);
        $this->fakeMicrosoft();
        $this->completeSso()->assertRedirect(route('auth.contact-admin'));
        $this->assertGuest();
    }

    public function test_view_is_blocked_from_all_admin_entry_points(): void
    {
        $this->actingAs($this->account());
        foreach (['/bom', '/bom/export', '/bom/template', '/iws/bom', '/user', '/api', '/data', '/L302', '/L305', '/L310', '/L306'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/bom/store', [])->assertForbidden();
        $this->post('/bom/upload', [])->assertForbidden();
        $this->post('/iws/bom', [])->assertForbidden();
        $this->patch('/user/1', ['role' => 'Admin', 'is_active' => 1])->assertForbidden();
    }

    public function test_engine_does_not_read_or_mutate_stamping_data(): void
    {
        $this->actingAs($this->account(['role' => 'Admin']));
        $order = [
            '_id' => 'engine-order', 'type' => 'inbound', 'status' => 'DONE',
            'location_id' => '652dd74278d3da5ab90e86f0', 'updated_at' => now()->toDateTimeString(),
            'item' => [['code' => 'ENGINE-EXAMPLE', 'qty' => 2, 'status' => 'done']],
        ];
        $stampingOrder = array_replace($order, [
            '_id' => 'stamping-order', 'location_id' => '6290b69a982d714b69635325',
            'item' => [['code' => 'STAMPING-EXAMPLE', 'qty' => 3, 'status' => 'done']],
        ]);
        $ledger = app(IwsLedger::class);
        $ledger->importOrders([$order, $stampingOrder]);
        $ledger->importOrders([$order]);
        DB::table('iws_stock_snapshots')->insert([
            'location_id'=>'652dd74278d3da5ab90e86f0','location'=>'L402','plant'=>'engine',
            'code'=>'ENGINE-EXAMPLE','goods_qty'=>7,'available_qty'=>6,'fetched_at'=>now(),
        ]);
        foreach (['/home', '/monitoring', '/iws', '/bom'] as $url) {
            $this->get($url.'?plant=engine')->assertOk()->assertSee('ENGINE-EXAMPLE')->assertDontSee('STAMPING-EXAMPLE');
        }
        $this->getJson('/home/data?plant=engine')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.stages.l402.entries.0.stock', 7)
            ->assertJsonPath('data.0.stages.l402.entries.0.received', 2)
            ->assertJsonPath('data.0.stages.l402.entries.0.beginning', null);
        $this->get('/home?plant=engine')->assertOk()->assertSee('Flow overview')->assertSee('Quick analysis')
            ->assertSee('Validation guide')->assertSee('L404')->assertSee('HARDENING');
        $this->get('/home?plant=stamping')->assertOk()->assertSee('Flow overview')->assertSee('Quick analysis')
            ->assertSee('Validation guide')->assertSee('L303')->assertSee('NOUBA L310')->assertSee('L305')->assertDontSee('ENGINE-EXAMPLE');
        $this->getJson('/home/data?plant=stamping&q=STAMPING-EXAMPLE')->assertOk()
            ->assertJsonPath('data.0.stages.l306.entries.0.received', 3)
            ->assertJsonPath('data.0.stages.l301.entries', []);
        $this->get('/bom-flow?plant=engine')->assertNotFound();
        $this->get('/iws?plant=stamping')->assertOk()->assertSee('STAMPING-EXAMPLE')->assertDontSee('ENGINE-EXAMPLE');
        $this->post('/iws/bom?plant=engine', [
            'input_code' => 'ENGINE-COMPONENT', 'output_code' => 'ENGINE-EXAMPLE', 'process' => 'L402',
            'input_qty' => 2, 'output_qty' => 1,
        ])->assertRedirect(route('iws.bom', ['plant' => 'engine']));
        $this->assertDatabaseHas('iws_bom_links', ['plant' => 'engine', 'input_code' => 'ENGINE-COMPONENT']);
        $this->get('/iws?plant=engine')->assertOk()->assertSee('ENGINE-COMPONENT')->assertSee('4.00');
        $this->get('/iws?plant=stamping')->assertOk()->assertDontSee('ENGINE-COMPONENT');
        $this->post('/bom/store?plant=engine')->assertStatus(409);
        $this->post('/bom/upload?plant=engine')->assertStatus(409);
        $this->get('/bom/export?plant=engine')->assertStatus(409);
        $this->get('/home?plant=unknown')->assertStatus(422);
    }

    public function test_view_menu_and_plant_switch_and_revoked_session(): void
    {
        $user = $this->account();
        $this->actingAs($user)->get('/home?plant=engine')->assertOk()->assertDontSee('Master BOM')->assertDontSee('Akses Pengguna');
        $this->post('/plant', ['plant' => 'engine'])->assertRedirect(route('home', ['plant' => 'engine']));
        $this->assertSame('engine', session('plant'));
        $user->update(['is_active' => false]);
        $this->get('/home')->assertRedirect(route('auth.contact-admin'));
        $this->assertGuest();
    }

    public function test_admin_can_manage_only_supported_roles(): void
    {
        $admin = $this->account(['role' => 'Admin']);
        $view = $this->account(['username' => 'viewer']);
        $this->actingAs($admin)->patch('/user/'.$view->id, ['role' => 'Admin', 'is_active' => 1])->assertRedirect();
        $this->assertSame('Admin', $view->fresh()->role);
        $this->patchJson('/user/'.$view->id, ['role' => 'IT', 'is_active' => 1])->assertUnprocessable();
        $this->patch('/user/'.$admin->id, ['role' => 'View', 'is_active' => 0])->assertSessionHasErrors('user');
        $this->assertSame('Admin', $admin->fresh()->role);
    }
}
