<?php

namespace Tests\Feature\Ashby\Portal;

use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The administrator's figures at a glance and making a class in four steps (Marketing Strategy portal, December 2026).
 */
class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_shows_the_figures_and_every_class(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Section::query()->create(['name' => 'No lead yet', 'timezone' => 'UTC']);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('data-test="admin-dashboard"', false)
            ->assertSee('data-test="dash-class"', false)
            ->assertSee('No lead yet has no lead instructor.')
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-test="nav-dashboard"', false);
        // Classes is for managing them, so the figures live on the dashboard only.
        $this->get('/admin')->assertOk()->assertDontSee('data-test="admin-dashboard"', false);
        $this->get('/admin/archived')->assertOk()->assertDontSee('data-test="admin-dashboard"', false);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_FACULTY]))->get('/admin/dashboard')->assertForbidden();
    }

    public function test_a_class_is_made_in_four_steps(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $lead = User::factory()->create(['role' => User::ROLE_FACULTY, 'name' => 'Lena Lead']);
        $this->actingAs($admin)->get('/admin/classes/new')->assertOk()->assertSee('data-test="admin-steps"', false)->assertSee('Step 1 of 4');
        $this->post('/admin/classes', ['name' => 'Spring EMBA', 'format' => 'term', 'length' => 'slice', 'instructor_id' => $admin->id, 'timezone' => 'Europe/London', 'steps' => 1])
            ->assertRedirect('/admin/classes/'.Section::query()->firstOrFail()->id.'/calendar');
        $id = Section::query()->firstOrFail()->id;
        $this->get("/admin/classes/{$id}/calendar")->assertOk()->assertSee('Step 2 of 4')->assertSee('action="/faculty/'.$id.'/calendar"', false);
        $this->from("/admin/classes/{$id}/calendar")->post("/faculty/{$id}/calendar/fill", ['first' => '2027-03-02T09:00'])->assertRedirect("/admin/classes/{$id}/calendar");
        $this->get("/admin/classes/{$id}/instructors")->assertOk()->assertSee('Step 3 of 4');
        $this->from("/admin/classes/{$id}/instructors")->post("/admin/classes/{$id}/lead", ['instructor_id' => $lead->id])->assertRedirect("/admin/classes/{$id}/instructors");
        $this->get("/admin/classes/{$id}/ready")->assertOk()->assertSee('Step 4 of 4')->assertSee('Lena Lead')->assertSee('3 of 3 years have times.')->assertSee('href="/faculty/'.$id.'"', false);
    }

    public function test_only_administrators_open_the_steps(): void
    {
        $section = Section::query()->create(['name' => 'X', 'timezone' => 'UTC']);
        $teacher = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($teacher)->get('/admin/classes/new')->assertForbidden();
        $this->get("/admin/classes/{$section->id}/ready")->assertForbidden();
    }
}
