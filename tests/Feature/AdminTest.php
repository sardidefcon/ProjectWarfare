<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use OGame\Enums\Climate;
use OGame\Enums\ClimateEffect;
use OGame\Services\ClimateService;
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
     * Current values of the settings form, as a browser would submit them.
     *
     * @return array<string, string>
     */
    private function settingsForm(): array
    {
        $values = [];
        $document = new DOMDocument();
        @$document->loadHTML((string)$this->get('/admin/server-settings')->getContent());
        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//input[@type="text" and @name]') ?: [] as $input) {
            if ($input instanceof DOMElement) {
                $values[$input->getAttribute('name')] = $input->getAttribute('value');
            }
        }
        foreach ($xpath->query('//select[@name]/option[@selected]') ?: [] as $option) {
            if ($option instanceof DOMElement && $option->parentNode instanceof DOMElement) {
                $values[$option->parentNode->getAttribute('name')] = $option->getAttribute('value');
            }
        }

        return $values;
    }
}
