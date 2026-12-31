<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use OGame\Enums\InstallationType;
use OGame\Models\Installation;
use OGame\Models\Planet;
use OGame\Models\PlayerSeason;
use OGame\Models\Setting;
use OGame\Models\User;
use OGame\Services\SeasonService;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

/**
 * The settings of special servers, such as the beta.
 */
class PresetTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['season.starts_at' => null]);
        Setting::whereLike('key', 'installation_regions_%')->delete();
        Setting::where('key', 'season_start')->delete();
        Installation::query()->delete();
        app()->forgetInstance(SettingsService::class);
    }

    /**
     * Test that a normal server keeps the normal season.
     */
    public function testNormalServer(): void
    {
        $settings = resolve(SettingsService::class);
        $this->assertSame([56, 600], [$settings->seasonDays(), $settings->seasonMeritsPerLevel()]);
        $this->assertSame([false, 0], [$settings->confirmEmailOn(), $settings->registrationsPerAddress()]);
    }

    /**
     * Test that the beta has its speed, its world, its season and enough Influence for the pass.
     */
    public function testBeta(): void
    {
        // Bases of the test account can be anywhere.
        foreach (Planet::where('galaxy', '>', 4)->orWhere('system', '>', 25)->get() as $index => $base) {
            $base->forceFill(['galaxy' => 2, 'system' => $index + 1])->save();
        }

        $this->assertSame(0, Artisan::call('ogamex:admin:preset', ['name' => 'beta', '--starts' => '2024-01-04']));

        $settings = resolve(SettingsService::class);
        $this->assertSame([5, 5, 5, 5, 5], [$settings->economySpeed(), $settings->researchSpeed(), $settings->fleetSpeedWar(), $settings->fleetSpeedHolding(), $settings->fleetSpeedPeaceful()]);
        $this->assertSame([4, 25], [$settings->numberOfGalaxies(), $settings->systemsPerGalaxy()]);
        foreach (InstallationType::cases() as $type) {
            $this->assertTrue(Installation::where('type', $type)->exists(), $type->value);
        }

        $seasons = resolve(SeasonService::class);
        $this->assertSame(['2024-01-04', '2024-01-18'], [Date::createFromTimestamp($seasons->startOf(1))->toDateString(), Date::createFromTimestamp($seasons->endOf(1))->toDateString()]);
        $this->assertSame([39, 40], array_map(fn (int $merits): int => $seasons->level(new PlayerSeason(['season' => 1, 'merits' => $merits])), [5999, 6000]));

        $player = User::factory()->create();
        $this->assertSame(50000, $player->refresh()->dark_matter);

        // Applying it again does not move the season.
        $this->assertSame(0, Artisan::call('ogamex:admin:preset', ['name' => 'beta']));
        $this->assertSame('2024-01-04', Date::createFromTimestamp($seasons->startOf(1))->toDateString());
    }

    /**
     * Test that nothing changes if there are bases that would be left outside the world.
     */
    public function testBasesOutside(): void
    {
        Planet::whereKey($this->currentPlanetId)->update(['system' => 80]);

        $this->assertSame(1, Artisan::call('ogamex:admin:preset', ['name' => 'beta']));
        $this->assertNotSame(4, resolve(SettingsService::class)->numberOfGalaxies());
        $this->assertSame(1, Artisan::call('ogamex:admin:preset', ['name' => 'nothing']));
    }
}
