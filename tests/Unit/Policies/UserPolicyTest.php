<?php

namespace Tests\Unit\Policies;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_users(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $targetUser = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);
        $policy = new UserPolicy();

        $this->assertTrue($policy->viewAny($superAdmin));
        $this->assertTrue($policy->create($superAdmin));
        $this->assertTrue($policy->delete($superAdmin, $targetUser));
    }

    public function test_admin_cannot_manage_other_users_but_can_view_self(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $targetUser = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);
        $policy = new UserPolicy();

        $this->assertFalse($policy->viewAny($admin));
        $this->assertFalse($policy->create($admin));
        $this->assertFalse($policy->delete($admin, $targetUser));
        $this->assertTrue($policy->view($admin, $admin));
    }
}
