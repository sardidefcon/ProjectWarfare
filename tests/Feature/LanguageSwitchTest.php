<?php

namespace Tests\Feature;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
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
     * The menu only offers the languages that are up to date, unless the others are enabled.
     */
    public function testMenuOffersCurrentLanguages(): void
    {
        $response = $this->get('/overview');
        $response->assertStatus(200);
        $urls = $this->menuItems($response)->pluck('url');
        $this->assertContains(route('language.switch', ['lang' => 'en']), $urls);
        $this->assertContains(route('language.switch', ['lang' => 'es']), $urls);
        $this->assertNotContains(route('language.switch', ['lang' => 'fr']), $urls);
    }

    /**
     * Ingame layout exposes a French language switcher link when enabled.
     */
    public function testIngameLayoutShowsFrenchSwitcher(): void
    {
        config(['app.language_switcher' => true]);

        $response = $this->get('/overview');
        $response->assertStatus(200);
        $this->assertSame(route('language.switch', ['lang' => 'fr']), $this->menuItems($response)->firstWhere('label', 'Français')['url'] ?? null);
    }

    /**
     * The interface and the answers of the game rules are in the language of the player.
     */
    public function testPlayerReadsSpanish(): void
    {
        $this->get(route('language.switch', ['lang' => 'es']));

        $response = $this->get('/overview');
        $response->assertSee('<html lang="es">', false);
        $this->assertContains('Clasificación', $this->menuItems($response)->pluck('label'));

        $this->post('/alliance/leave')->assertJson(['success' => false, 'message' => 'No estás en ninguna alianza']);
        $this->postJson(route('fleet.templates.store'), ['template_name' => ''])->assertJson(['message' => 'La formación necesita un nombre.']);
    }

    /**
     * Visitors read the language of their browser, and English if it is not offered.
     */
    public function testVisitorsReadTheLanguageOfTheirBrowser(): void
    {
        Auth::logout();
        session()->flush();

        $this->get('/login', ['Accept-Language' => 'es-ES,es;q=0.9'])->assertSee('Contraseña');
        $this->app->setLocale('en');
        $this->get('/login', ['Accept-Language' => 'de-DE,de;q=0.9'])->assertSee('Password');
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
