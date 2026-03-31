<?php

namespace Tests\Unit\Policies;

use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_projects(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = Project::query()->create([
            'name' => 'Alpha',
            'status' => 'active',
            'created_by' => $owner->id,
        ]);

        $policy = new ProjectPolicy();

        $this->assertTrue($policy->create($admin));
        $this->assertTrue($policy->update($admin, $project));
        $this->assertTrue($policy->delete($admin, $project));
    }

    public function test_team_member_can_only_view_assigned_project(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_TEAM_MEMBER]);
        $project = Project::query()->create([
            'name' => 'Beta',
            'status' => 'active',
            'created_by' => $owner->id,
        ]);
        $project->users()->attach($member->id, [
            'id' => (string) fake()->uuid(),
            'assigned_by' => $owner->id,
        ]);

        $policy = new ProjectPolicy();

        $this->assertTrue($policy->view($member, $project));
        $this->assertFalse($policy->create($member));
        $this->assertFalse($policy->update($member, $project));
        $this->assertFalse($policy->delete($member, $project));
    }
}
