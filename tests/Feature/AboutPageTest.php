<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_renders_its_content_and_shared_blade_layout(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertViewIs('pages.about')
            ->assertSee('<title>About Us · SkillBridge</title>', false)
            ->assertSee('Good things grow when we share.')
            ->assertSee('A community, not a classroom.')
            ->assertSee('What you can do here')
            ->assertSee('Join SkillBridge');
    }

    public function test_about_callout_links_signed_in_visitors_to_listings(): void
    {
        $this->actingAs(User::factory()->create())->get('/about')
            ->assertOk()
            ->assertSee('Browse skills')
            ->assertSee(route('listings.browse'), false);
    }
}
