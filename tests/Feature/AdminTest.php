<?php

namespace Tests\Feature;

use OGame\Enums\Climate;
use OGame\Enums\ClimateEffect;
use OGame\Services\AdminStateService;
use OGame\Services\ClimateService;
use OGame\Services\ObjectService;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

/**
 * Verify that the admin panel works as expected.
 */
class AdminTest extends IsolatedAccountTestCase
{
    /**
     * The paths that are only accessible by admins which will be tested.
     */
    private const ADMIN_PATHS = [
        '/admin/server-settings',
        '/admin/developer-shortcuts',
        '/admin/server-administration',
    ];

    /**
     * Verify that a normal user cannot access the admin panel.
     */
    public function testNormalUserAdminAccessDenied(): void
    {
        // Remove the admin role from the current user if it has it.
        $authUser = auth()->user();
        if ($authUser === null) {
            $this->fail('Not authenticated.');
        }
        $this->artisan('ogamex:admin:remove-role', ['username' => $authUser->username]);

        // Verify that on overview page the menu has no admin section.
        $response = $this->get('/overview');
        $response->assertDontSee('Server Administration');
        $response->assertDontSee('Server settings');

        // Verify that for all admin routes the user is redirected to the overview page
        foreach (self::ADMIN_PATHS as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/overview');
        }
    }

    /**
     * Verify that an admin user can access the admin panel.
     */
    public function testAdminUserAdminAccessGranted(): void
    {
        // Create a new user and assign the admin role
        $authUser = auth()->user();
        if ($authUser === null) {
            $this->fail('Not authenticated.');
        }
        $this->artisan('ogamex:admin:assign-role', ['username' => $authUser->username]);

        // Verify that on overview page the menu has the admin section.
        $response = $this->get('/overview');
        $response->assertSee('Server Administration');
        $response->assertSee('Server settings');

        // Verify that for all admin routes the user can access them with response 200.
        foreach (self::ADMIN_PATHS as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }
    }

    /**
     * The form of the settings page can be saved, including the world size and climates.
     */
    public function testAdminCanChangeWorldSizeAndClimates(): void
    {
        $this->artisan('ogamex:admin:assign-role', ['username' => $this->currentUsername]);
        $settings = resolve(SettingsService::class);
        $form = ['_token' => csrf_token(), ...$this->settingsForm()];
        $this->assertSame('30', $form['climate_arid_fuel']);

        $this->post('/admin/server-settings', [...$form, 'number_of_galaxies' => '12', 'systems_per_galaxy' => '150', 'climate_arid_fuel' => '45'])
            ->assertSessionHasNoErrors();
        $this->assertSame(12, $settings->numberOfGalaxies());
        $this->assertSame(150, $settings->systemsPerGalaxy());
        $this->assertSame(45, resolve(ClimateService::class)->percent(Climate::Arid, ClimateEffect::Fuel));

        // Not a multiple of the climate pattern, and smaller than the region of the current base.
        $this->post('/admin/server-settings', [...$form, 'number_of_galaxies' => '6', 'systems_per_galaxy' => '20'])
            ->assertSessionHasErrors(['number_of_galaxies', 'systems_per_galaxy']);
        $this->assertSame(12, $settings->numberOfGalaxies());
    }

    /**
     * Current values of the settings form, as the interface would send them.
     *
     * @return array<string, string>
     */
    private function settingsForm(): array
    {
        $fields = array_merge(...array_values($this->interfaceState($this->get('/admin/server-settings'))['admin']['sections']));

        return array_map(strval(...), array_column($fields, 'value', 'name'));
    }

    /**
     * What is saved shows up again, and what is not sent keeps its value.
     */
    public function testAdminCanChangeSettings(): void
    {
        $this->artisan('ogamex:admin:assign-role', ['username' => $this->currentUsername]);
        $settings = resolve(SettingsService::class);
        $speed = $settings->researchSpeed();

        $this->postJson('/admin/server-settings', ['universe_name' => 'North Sea', 'alliance_combat_system_on' => '0', 'hamill_probability' => '500'])
            ->assertOk()->assertJson(['success' => true, 'message' => 'Saved.']);

        $this->assertSame('North Sea', $settings->universeName());
        $this->assertSame(0, $settings->allianceCombatSystemOn());
        $this->assertSame(500, $settings->hamillManoeuvreChance());
        $this->assertSame($speed, $settings->researchSpeed());
        $this->assertSame('500', $this->settingsForm()['hamill_probability']);

        $this->postJson('/admin/server-settings', ['economy_speed' => '0', 'battle_engine' => 'other'])->assertJsonValidationErrors(['economy_speed', 'battle_engine']);
    }

    /**
     * Every page of the administration describes itself, and each of them is only for administrators.
     */
    public function testStateIsOnlyForAdmins(): void
    {
        $this->artisan('ogamex:admin:remove-role', ['username' => $this->currentUsername]);
        $this->getJson('/ajax/interface?page=admin&screen=server')->assertForbidden();

        $this->artisan('ogamex:admin:assign-role', ['username' => $this->currentUsername]);
        auth()->user()?->unsetRelation('roles');
        foreach (AdminStateService::SCREENS as $screen => $route) {
            $this->assertSame($screen, $this->interfaceState($this->get(route($route)))['admin']['screen']);
            $this->getJson("/ajax/interface?page=admin&screen={$screen}")->assertOk()->assertJsonPath('admin.screen', $screen);
        }
        $this->getJson('/ajax/interface?page=admin&screen=other')->assertForbidden();
    }

    /**
     * Shortcuts change the current base, and orders say what went wrong.
     */
    public function testShortcutsChangeTheBase(): void
    {
        $this->artisan('ogamex:admin:assign-role', ['username' => $this->currentUsername]);
        $unit = ObjectService::getUnitObjectByMachineName('light_fighter');
        $amountOf = fn (): int => array_column($this->interfaceState($this->get('/admin/developer-shortcuts'))['admin']['units'], 'amount', 'object')['light_fighter'];
        $before = $amountOf();

        $this->postJson('/admin/developer-shortcuts', ["unit_{$unit->id}" => 1, 'amount_of_units' => '7'])->assertJson(['success' => true]);
        $this->assertSame($before + 7, $amountOf());

        $this->postJson('/admin/developer-shortcuts/impersonate', ['username' => 'Nobody at all'])
            ->assertJson(['success' => false, 'message' => 'There is no player with that name.']);
    }
}
