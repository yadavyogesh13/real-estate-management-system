<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AgentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_role_has_all_permissions_and_can_open_agent_management(): void
    {
        $adminRole = Role::create([
            'name' => 'Administrator',
            'slug' => 'admin',
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);

        $this->assertTrue($admin->hasPermission('property.delete'));
        $this->actingAs($admin)
            ->get(route('admin.agents.index'))
            ->assertOk()
            ->assertSee('Agents & Permissions');
    }

    public function test_agent_permissions_are_individual_and_action_access_includes_module_view(): void
    {
        $viewProperties = Permission::create([
            'name' => 'View Properties',
            'slug' => 'property.view',
            'module' => 'properties',
            'is_active' => true,
        ]);
        $createProperty = Permission::create([
            'name' => 'Create Property',
            'slug' => 'property.create',
            'module' => 'properties',
            'is_active' => true,
        ]);
        Permission::create([
            'name' => 'Manage Users',
            'slug' => 'user.manage',
            'module' => 'users',
            'is_active' => true,
        ]);

        $service = app(AgentService::class);
        $first = $service->create([
            'name' => 'Agent One',
            'email' => 'agent-one@example.test',
            'password' => 'StrongPassword1!',
            'permission_ids' => [$createProperty->id],
        ]);
        $second = $service->create([
            'name' => 'Agent Two',
            'email' => 'agent-two@example.test',
            'password' => 'StrongPassword2!',
            'permission_ids' => [$viewProperties->id],
        ]);

        $this->assertNotSame($first->role_id, $second->role_id);
        $this->assertTrue($first->hasPermission('property.create'));
        $this->assertTrue($first->hasPermission('property.view'));
        $this->assertFalse($first->hasPermission('user.manage'));
        $this->assertFalse($second->hasPermission('property.create'));
    }

    public function test_admin_can_create_agent_with_module_permissions(): void
    {
        $adminRole = Role::create([
            'name' => 'Administrator',
            'slug' => 'admin',
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);
        $permission = Permission::create([
            'name' => 'Create Property',
            'slug' => 'property.create',
            'module' => 'properties',
            'is_active' => true,
        ]);
        Permission::create([
            'name' => 'View Properties',
            'slug' => 'property.view',
            'module' => 'properties',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->postJson(
            route('admin.agents.store'),
            [
                'name' => 'New Agent',
                'email' => 'new-agent@example.test',
                'phone' => '5551234',
                'password' => 'SecureAgentPassword1!',
                'password_confirmation' => 'SecureAgentPassword1!',
                'permission_ids' => [$permission->id],
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('data.name', 'New Agent');

        $agent = User::where('email', 'new-agent@example.test')->firstOrFail();
        $this->assertTrue($agent->hasPermission('property.create'));
        $this->assertTrue($agent->hasPermission('property.view'));
    }

    public function test_newly_created_agent_is_available_for_contact_assignment(): void
    {
        $adminRole = Role::create([
            'name' => 'Administrator',
            'slug' => 'admin',
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);
        app(AgentService::class)->create([
            'name' => 'Contact Agent',
            'email' => 'contact-agent@example.test',
            'password' => 'SecureAgentPassword1!',
            'permission_ids' => [],
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.contact-messages.options'))
            ->assertOk()
            ->assertJsonPath('data.agents.0.email', 'contact-agent@example.test');
    }

    public function test_agent_can_access_assigned_module_without_dashboard_access(): void
    {
        $permission = Permission::create([
            'name' => 'View Properties',
            'slug' => 'property.view',
            'module' => 'properties',
            'is_active' => true,
        ]);
        $role = Role::create([
            'name' => 'Property Agent',
            'slug' => 'agent-test',
            'is_active' => true,
        ]);
        $role->permissions()->attach($permission);
        $agent = User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($agent)
            ->get(route('admin.properties.data'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($agent)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_deactivating_an_agent_revokes_its_api_tokens(): void
    {
        $permission = Permission::create([
            'name' => 'View Properties',
            'slug' => 'property.view',
            'module' => 'properties',
            'is_active' => true,
        ]);
        $role = Role::create([
            'name' => 'Property Agent',
            'slug' => 'agent-token-test',
            'is_active' => true,
        ]);
        $role->permissions()->attach($permission);
        $agent = User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);
        $token = $agent->createToken('test-token');

        app(AgentService::class)->setStatus($agent, 'inactive');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
        $this->assertFalse($agent->fresh()->hasAdminPanelAccess());
    }
}
