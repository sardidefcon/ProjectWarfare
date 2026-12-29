<?php

namespace Tests\Feature;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Testing\TestResponse;
use OGame\Http\Middleware\Locale;
use OGame\Models\User;
use Tests\IsolatedAccountTestCase;

/**
 * Verify language switching supports French and persists the selection.
 */
class LanguageSwitchTest extends IsolatedAccountTestCase
{
    /**
     * French must be registered as a supported application locale.
     */
    public function testFrenchIsSupportedLocale(): void
    {
        $this->assertContains('fr', Locale::SUPPORTED_LOCALES);
    }

    /**
     * Switching language updates session, user preference, and French translations.
     */
    public function testSwitchToFrenchPersistsPreference(): void
    {
        $response = $this->get(route('language.switch', ['lang' => 'fr']));
        $response->assertRedirect();

        $this->assertSame('fr', session('locale'));

        $user = User::findOrFail($this->currentUserId);
        $this->assertSame('fr', $user->lang);

        App::setLocale('fr');
        $this->assertSame('Se connecter', __('t_external.login.btn'));
        $this->assertSame('Vue générale', __('t_overview.overview'));
    }

    /**
     * Ingame layout hides the language switcher links unless they are enabled.
     */
    public function testIngameLayoutHidesSwitcherByDefault(): void
    {
        $response = $this->get('/overview');
        $response->assertStatus(200);
        $this->assertNotContains(route('language.switch', ['lang' => 'fr']), $this->menuItems($response)->pluck('url'));
    }

    /**
     * Ingame layout exposes a French language switcher link when enabled.
     */
    public function testIngameLayoutShowsFrenchSwitcher(): void
    {
        config(['app.language_switcher' => true]);

        $response = $this->get('/overview');
        $response->assertStatus(200);
        $this->assertSame(route('language.switch', ['lang' => 'fr']), $this->menuItems($response)->firstWhere('label', 'FR')['url'] ?? null);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function menuItems(TestResponse $response): Collection
    {
        /** @var array<int, array{items: array<int, array<string, mixed>>}> $menu */
        $menu = $this->interfaceSetup($response)['menu'];

        return collect($menu)->flatMap(fn (array $section): array => $section['items']);
    }
}
