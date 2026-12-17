<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestedAdminMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration()
    {
        require_once database_path('migrations/2026_12_17_000004_provision_mkm02120_sso_admin.php');
        return new \ProvisionMkm02120SsoAdmin;
    }

    public function test_admin_is_created_and_repeat_migration_preserves_existing_identity_and_profile(): void
    {
        $user = User::where('email', 'mkm02120@ptmkm.co.id')->sole();
        $this->assertSame('Admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->sso_link_pending);
        $id = $user->id;
        $password = $user->password;
        $objectId = '22222222-2222-4222-8222-222222222222';
        $user->update(['role' => 'View', 'is_active' => false, 'sso_object_id' => $objectId,
            'name' => 'Muhammad Taufik', 'department' => 'ME-Engine']);

        $this->migration()->up();
        $user->refresh();
        $this->assertSame($id, $user->id);
        $this->assertSame('Admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->sso_link_pending);
        $this->assertSame($objectId, $user->sso_object_id);
        $this->assertSame($password, $user->password);
        $this->assertSame('Muhammad Taufik', $user->name);
        $this->assertSame('ME-Engine', $user->department);
        $this->assertSame(1, User::where('email', $user->email)->count());
        $this->migration()->down();
        $this->assertNotNull($user->fresh());
    }

    public function test_migration_rejects_a_tenant_mismatch_without_changing_access(): void
    {
        $user = User::where('email', 'mkm02120@ptmkm.co.id')->sole();
        $user->update(['role' => 'View', 'is_active' => false]);
        config(['services.azure.tenant' => '33333333-3333-4333-8333-333333333333']);
        try {
            $this->migration()->up();
            $this->fail('A different tenant must not replace an enrolled identity.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('different Azure tenant', $exception->getMessage());
        }
        $this->assertSame('View', $user->fresh()->role);
        $this->assertFalse($user->fresh()->is_active);
    }
}
