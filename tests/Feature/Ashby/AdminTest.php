<?php

namespace Tests\Feature\Ashby;

use App\Models\Section;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_only_an_administrator_opens_the_admin_page(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertViewIs('ashby.faculty.admin');
        $this->actingAs(User::factory()->create(['role' => User::ROLE_FACULTY]))->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_an_instructor_cannot_do_any_of_the_administrator_actions(): void
    {
        $section = Section::query()->create(['name' => 'A class']);
        $other = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_FACULTY]));
        $this->post('/admin/logins', ['name' => 'X', 'email' => 'x@example.edu'])->assertForbidden();
        $this->post('/admin/classes', ['name' => 'X', 'format' => 'workshop', 'instructor_id' => $other->id])->assertForbidden();
        $this->post("/admin/classes/{$section->id}/lead", ['instructor_id' => $other->id])->assertForbidden();
        $this->post("/admin/classes/{$section->id}/co", ['instructor_id' => $other->id])->assertForbidden();
        $this->post("/admin/classes/{$section->id}/co/{$other->id}/remove")->assertForbidden();
        $this->post("/admin/classes/{$section->id}/delete")->assertForbidden();
        $this->post("/admin/classes/{$section->id}/archive")->assertForbidden();
        $this->post("/admin/classes/{$section->id}/purge", ['name' => 'A class'])->assertForbidden();
        $this->post('/admin/classes/due', ['ids' => [$section->id], 'action' => 'delete'])->assertForbidden();
        $this->get('/admin/instructors')->assertForbidden();
        $this->post("/admin/logins/{$other->id}/password")->assertForbidden();
        $this->assertSame(1, Section::query()->count());
    }

    public function test_a_new_instructor_login_shows_its_password_once_and_stores_only_the_hash(): void
    {
        $this->actingAs($this->admin())->post('/admin/logins', ['name' => 'Pat Lee', 'email' => 'Pat@Example.edu'])->assertSessionHasNoErrors()->assertSessionHas('notice', 'login_made');
        $this->get('/admin/instructors')->assertSee('Sign-in made.')->assertSee('Passwords, shown once')->assertPage(function (AssertableJson $p) {
            $p->has('passwords', 1)->where('passwords.0.email', 'pat@example.edu')->where('passwords.0.note', 'new');

            return $p;
        });
        $user = User::query()->where('email', 'pat@example.edu')->firstOrFail();
        $this->assertTrue($user->isFaculty());
        $this->get('/admin/instructors')->assertPage(fn (AssertableJson $p) => $p->where('passwords', null));
        $this->post('/admin/logins', ['name' => 'Again', 'email' => 'pat@example.edu'])->assertSessionHasErrors('admin');
    }

    public function test_a_class_is_made_with_its_lead_and_teams(): void
    {
        $lead = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($this->admin())->post('/admin/classes', ['name' => 'EMBA spring', 'format' => 'term', 'instructor_id' => $lead->id, 'teams' => 5, 'capacity' => 24, 'timezone' => 'Europe/London'])->assertSessionHasNoErrors()->assertSessionHas('notice', 'class_made');
        $section = Section::query()->firstOrFail();
        $this->assertSame('term', $section->format);
        $this->assertTrue($section->auto_run);
        $this->assertSame('Europe/London', $section->timezone);
        $this->assertSame(24, $section->capacity);
        $this->assertSame(5, $section->teams()->count());
        $this->assertSame($lead->id, $section->owner()?->id);
        $this->assertNull($section->future);
        $this->assertSame(2026, $section->open_through);
    }

    public function test_instructors_are_changed_added_and_taken_off(): void
    {
        $a = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $b = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $c = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($this->admin())->post('/admin/classes', ['name' => 'W', 'format' => 'workshop', 'instructor_id' => $a->id]);
        $section = Section::query()->firstOrFail();
        $this->post("/admin/classes/{$section->id}/co", ['instructor_id' => $b->id]);
        $this->post("/admin/classes/{$section->id}/lead", ['instructor_id' => $c->id]);
        $this->assertSame($c->id, $section->owner()?->id);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $section->staff()->wherePivot('role', 'co')->pluck('users.id')->all());
        $this->post("/admin/classes/{$section->id}/co/{$b->id}/remove");
        $this->assertFalse($section->isStaff($b));
        $this->assertTrue($section->isStaff($a));
        $this->actingAs($b)->get("/faculty/{$section->id}")->assertForbidden();
        $this->actingAs($a)->get("/faculty/{$section->id}")->assertOk();
    }

    public function test_a_class_is_deleted_only_before_2027_opens(): void
    {
        $admin = $this->admin();
        $lead = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($admin)->post('/admin/classes', ['name' => 'One', 'format' => 'workshop', 'instructor_id' => $lead->id, 'teams' => 2]);
        $this->post('/admin/classes', ['name' => 'Two', 'format' => 'workshop', 'instructor_id' => $lead->id]);
        [$one, $two] = Section::query()->orderBy('id')->get()->all();
        $two->update(['future' => 'rapid', 'open_through' => 2027]);
        $this->post("/admin/classes/{$one->id}/delete")->assertSessionHasNoErrors();
        $this->post("/admin/classes/{$two->id}/delete")->assertSessionHasErrors('admin');
        $this->assertSame([$two->id], Section::query()->pluck('id')->all());
    }

    public function test_an_administrator_always_starts_on_the_classes_page(): void
    {
        $admin = $this->admin();
        $section = Section::query()->create(['name' => 'Mine']);
        $section->staff()->attach($admin->id, ['role' => 'owner']);
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->get('/faculty')->assertRedirect('/admin');
        $this->actingAs(User::factory()->create(['role' => User::ROLE_FACULTY]))->get('/dashboard')->assertRedirect('/faculty/dashboard');
        // A participant lands on Home (Marketing portal pattern), which sends one with no team on to /play.
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/home');
    }

    public function test_the_command_makes_an_administrator_with_a_random_password(): void
    {
        $this->artisan('ashby:admin', ['--email' => 'Head@Example.edu'])->assertSuccessful();
        $user = User::query()->where('email', 'head@example.edu')->firstOrFail();
        $this->assertTrue($user->isAdmin());
        $this->assertFalse(Hash::check('password', $user->password));
        $this->artisan('ashby:admin', ['--email' => 'head@example.edu'])->assertFailed();
        $this->artisan('ashby:admin', ['--email' => 'not-an-email'])->assertFailed();
    }

    public function test_an_administrator_gives_an_instructor_a_new_password_once(): void
    {
        $admin = $this->admin();
        $teacher = User::factory()->create(['role' => User::ROLE_FACULTY, 'password' => Hash::make('old-password-1')]);
        $this->actingAs($admin)->from('/admin/instructors')->post("/admin/logins/{$teacher->id}/password")->assertRedirect('/admin/instructors');
        $this->assertFalse(Hash::check('old-password-1', (string) $teacher->fresh()?->password));
        $this->get('/admin/instructors')->assertOk()->assertSee('Passwords, shown once')->assertSee('Copy all, one person a line')->assertSee('Instructor')->assertSee('New password');
        $this->post("/admin/logins/{$admin->id}/password")->assertNotFound();
        $student = User::factory()->create();
        $this->post("/admin/logins/{$student->id}/password")->assertNotFound();
    }

    public function test_a_class_that_has_run_is_archived_and_leaves_every_list(): void
    {
        $admin = $this->admin();
        $lead = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($admin)->post('/admin/classes', ['name' => 'Old class', 'format' => 'term', 'instructor_id' => $lead->id])
            ->assertRedirect();
        $section = Section::query()->firstOrFail();
        $this->post("/admin/classes/{$section->id}/archive")->assertSessionHasErrors('admin');
        $section->update(['future' => 'rapid', 'open_through' => 2027]);
        $this->post("/admin/classes/{$section->id}/archive")->assertSessionHasNoErrors();
        $this->assertNotNull($section->fresh()?->archived_at);
        $this->get('/admin')->assertDontSee('Old class')->assertSee('Show archived classes (1)');
        $this->get('/admin?archived=1')->assertSee('Old class')->assertSee('Bring back');
        $this->actingAs($lead)->get('/faculty')->assertDontSee('Old class');
        $this->actingAs($lead)->get("/faculty/{$section->id}")->assertOk();
        $this->actingAs($admin)->post("/admin/classes/{$section->id}/archive", ['restore' => 1]);
        $this->assertNull($section->fresh()?->archived_at);
    }

    public function test_making_a_class_opens_it_and_the_top_bar_names_the_role(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/classes', ['name' => 'New one', 'format' => 'term', 'length' => 'full', 'instructor_id' => $admin->id])
            ->assertRedirect('/faculty/'.Section::query()->firstOrFail()->id);
        // Since the four steps (Marketing portal), the time zone is chosen on the new-class page.
        $this->get('/admin')->assertSee($admin->name.' · Administrator')->assertSee('href="/admin/classes/new"', false);
        $this->get('/admin/classes/new')->assertSee('New York (America)');
        $teacher = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($teacher)->get('/faculty')->assertSee($teacher->name.' · Instructor')->assertDontSee('href="/admin/instructors"', false);
    }

    public function test_an_archived_class_is_deleted_for_good_only_when_its_name_is_typed(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/classes', ['name' => 'Spring EMBA', 'format' => 'workshop', 'instructor_id' => $admin->id, 'teams' => 2]);
        $section = Section::query()->firstOrFail();
        $section->update(['future' => 'rapid', 'open_through' => 2027]);
        $this->post("/admin/classes/{$section->id}/purge", ['name' => 'Spring EMBA'])->assertSessionHasErrors('admin');
        $this->get('/admin')->assertSee('Archive Spring EMBA?')->assertSee('this page will ask you whether to delete it for good');
        $this->post("/admin/classes/{$section->id}/archive")->assertSessionHasNoErrors();
        $this->get('/admin?archived=1')->assertSee('Comes up for deletion on '.now()->addDays(90)->format('j M Y'))->assertSee('Delete Spring EMBA for good?')
            ->assertSee("/faculty/{$section->id}/export/gradebook.csv", false);
        $this->post("/admin/classes/{$section->id}/purge", ['name' => 'Spring'])->assertSessionHasErrors('admin');
        $this->assertNotNull($section->fresh());
        $this->post("/admin/classes/{$section->id}/purge", ['name' => ' Spring EMBA '])->assertSessionHasNoErrors()->assertSessionHas('notice', 'class_deleted');
        $this->assertNull($section->fresh());
        $this->assertSame(0, Team::query()->count());
        $this->assertNotNull($admin->fresh());
    }

    public function test_classes_archived_three_months_ago_pop_up_and_are_kept_or_deleted_on_a_click(): void
    {
        $admin = $this->admin();
        $old = Section::query()->create(['name' => 'Old one', 'open_through' => 2027]);
        $old->forceFill(['archived_at' => now()->subDays(91)])->save();
        $older = Section::query()->create(['name' => 'Older one', 'open_through' => 2027]);
        $older->forceFill(['archived_at' => now()->subDays(120)])->save();
        $recent = Section::query()->create(['name' => 'Recent one', 'open_through' => 2027]);
        $recent->forceFill(['archived_at' => now()->subDays(10)])->save();
        $this->actingAs($admin)->get('/admin')->assertSee('Archived classes ready to delete')->assertSee('Old one')->assertSee('Older one')->assertDontSee('Recent one');
        $this->post('/admin/classes/due', ['ids' => [$old->id, $recent->id], 'action' => 'keep'])->assertSessionHas('notice', 'class_kept');
        $this->assertTrue($old->fresh()?->archived_at?->isToday());
        $this->assertSame(10, (int) round($recent->fresh()?->archived_at?->diffInDays(now()) ?? 0));
        $this->post('/admin/classes/due', ['ids' => [$older->id, $recent->id], 'action' => 'delete'])->assertSessionHas('notice', 'class_deleted');
        $this->assertNull($older->fresh());
        $this->assertNotNull($recent->fresh());
        $this->get('/admin')->assertDontSee('Archived classes ready to delete');
        $this->post('/admin/classes/due', ['ids' => [$old->id], 'action' => 'drop'])->assertSessionHasErrors('action');
    }
}
