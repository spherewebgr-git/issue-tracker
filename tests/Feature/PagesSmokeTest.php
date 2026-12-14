<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Platform;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        Platform::create(['name' => 'DUA', 'is_active' => true]);
        Category::create(['name' => 'Bug', 'is_active' => true]);

        // Home is the guest entry point (email step); login lives at /login.
        $this->get('/')->assertOk()->assertSee('Αποστολή συνδέσμου');
        $this->get('/login')->assertOk()->assertSee('Σύνδεση');
        $this->get('/forgot-password')->assertOk();
        $this->get('/track/resend')->assertOk();
        $this->get('/invitations/invalid-token')->assertNotFound();

        // The report form is never public without the signed link.
        $this->get('/report/new?email=citizen@example.test')->assertForbidden();
        $this->get('/report')->assertRedirect(route('login'));
    }

    public function test_signed_in_users_are_sent_from_home_to_the_queue(): void
    {
        $dev = User::factory()->create(['role' => UserRole::Developer, 'is_active' => true]);

        $this->actingAs($dev)->get('/')->assertRedirect(route('issues.index'));
    }

    public function test_admin_pages_render_for_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $team = Team::create(['name' => 'Developers']);
        $dev = User::factory()->create(['role' => UserRole::Developer, 'is_active' => true]);
        $dev->teams()->attach($team);
        Platform::create(['name' => 'DUA', 'is_active' => true]);
        Category::create(['name' => 'Bug', 'is_active' => true]);

        foreach ([
            'admin.users.index', 'admin.teams.index', 'admin.platforms.index',
            'admin.categories.index', 'admin.reports.index', 'issues.index', 'notifications.index',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }

        $this->actingAs($admin)->get(route('admin.reports.export', ['month' => now()->format('Y-m')]))->assertOk();
    }

    public function test_user_pages_render_for_developer(): void
    {
        $team = Team::create(['name' => 'Developers']);
        $dev = User::factory()->create(['role' => UserRole::Developer, 'is_active' => true]);
        $dev->teams()->attach($team);
        Platform::create(['name' => 'DUA', 'is_active' => true]);

        $this->actingAs($dev)->get(route('issues.index', ['view' => 'team']))->assertOk()->assertSee('Της ομάδας μου');
        $this->actingAs($dev)->get(route('issues.index', ['assigned' => 1]))->assertOk();
        $this->actingAs($dev)->get(route('report.create'))->assertOk();
        $this->actingAs($dev)->get(route('admin.users.index'))->assertForbidden();
    }
}
