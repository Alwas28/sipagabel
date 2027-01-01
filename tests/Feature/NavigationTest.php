<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    private const RESEARCH_ROUTES = ['questionnaires.index', 'respondents.index', 'institutions.index', 'exports.index'];

    private const ADMIN_ROUTES = ['admin.users.index', 'admin.roles.index', 'admin.instruments.index', 'admin.activity-log.index'];

    public function test_admin_sees_and_opens_every_menu(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $dashboard = $this->get(route('dashboard'));

        foreach ([...self::RESEARCH_ROUTES, 'archive.index', ...self::ADMIN_ROUTES] as $route) {
            $dashboard->assertSee('href="'.route($route).'"', false);
            $this->get(route($route))->assertOk();
        }
    }

    public function test_researcher_sees_research_menus_but_not_admin_or_archive_menus(): void
    {
        $this->actingAs(User::factory()->create());
        $dashboard = $this->get(route('dashboard'));

        foreach (self::RESEARCH_ROUTES as $route) {
            $dashboard->assertSee('href="'.route($route).'"', false);
            $this->get(route($route))->assertOk();
        }

        foreach (['archive.index', ...self::ADMIN_ROUTES] as $route) {
            $dashboard->assertDontSee('href="'.route($route).'"', false);
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_researcher_with_archive_permission_can_open_the_archive(): void
    {
        $this->actingAs(User::factory()->create(['can_view_archive' => true]));

        $this->get(route('dashboard'))->assertSee('href="'.route('archive.index').'"', false);
        $this->get(route('archive.index'))->assertOk();
    }
}
