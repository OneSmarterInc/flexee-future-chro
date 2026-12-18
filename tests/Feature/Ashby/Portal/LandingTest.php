<?php

namespace Tests\Feature\Ashby\Portal;

use App\Ashby\Content\ContentPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The front door and the sign-in pages, in the portal's look, showing the product's own screens (15 Dec 2026).
 */
class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_front_door_shows_the_year_the_six_things_and_the_four_roles(): void
    {
        $common = app(ContentPack::class)->file('common');
        $page = $this->get('/')->assertOk()
            ->assertSee('data-test="landing-hero"', false)
            ->assertSee($common['welcome']['headline'])
            ->assertSee('data-test="landing-sign-in"', false)
            ->assertSee($common['welcome']['have_link'])
            ->assertSee($common['welcome']['closing'])
            ->assertSee('data-test="landing-shot"', false);
        foreach (['step-1', 'step-2', 'step-3', 'roles'] as $shot) {
            $this->assertFileExists(public_path("landing/{$shot}.png"));
        }
        $html = (string) $page->getContent();
        $this->assertSame(count($common['opening']['each']), substr_count($html, 'data-test="landing-step"'));
        $this->assertSame(count($common['opening']['why']), substr_count($html, 'data-test="landing-why-item"'));
        $this->assertSame(4, substr_count($html, 'data-test="landing-role"'));
        foreach ($common['seats'] as $seat) {
            $page->assertSee($seat);
        }
        // The front door names no future: those stay hidden until the replay.
        foreach (app(ContentPack::class)->file('faculty')['future']['names'] as $name) {
            $page->assertDontSee($name);
        }
    }

    public function test_signed_in_the_front_door_sends_you_on(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_STUDENT]))
            ->get('/')->assertOk()->assertSee('data-test="landing-go-on"', false)->assertDontSee('data-test="landing-have-link"', false);
    }

    public function test_every_sign_in_page_has_the_panel_beside_the_form(): void
    {
        foreach (['/login', '/forgot-password'] as $path) {
            $this->get($path)->assertOk()->assertSee('data-test="auth-panel"', false);
        }
        $this->get('/login')->assertSee('data-test="login-have-link"', false);
    }
}
