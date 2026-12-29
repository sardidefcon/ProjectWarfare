<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use OGame\Models\User;
use Tests\IsolatedAccountTestCase;

/**
 * What the player can change about their account.
 */
class OptionsTest extends IsolatedAccountTestCase
{
    /**
     * The page tells the current settings.
     */
    public function testPage(): void
    {
        $this->user()->forceFill(['espionage_probes_amount' => 15])->save();

        $account = $this->interfaceState($this->get('/options')->assertOk())['account'];

        $this->assertSame($this->user()->username, $account['name']);
        $this->assertSame(15, $account['drones']);
        $this->assertNull($account['nameFrom']);
        $this->assertFalse($account['vacation']['active']);
    }

    /**
     * The number of drones can be set and left to the game again.
     */
    public function testDrones(): void
    {
        $this->assertNull($this->user()->espionage_probes_amount);

        $this->postJson('/options/drones', ['amount' => '10'])->assertOk()->assertJsonPath('success', true);
        $this->assertSame(10, $this->user()->espionage_probes_amount);

        $this->postJson('/options/drones', ['amount' => '0'])->assertUnprocessable();
        $this->assertSame(10, $this->user()->espionage_probes_amount);

        $this->postJson('/options/drones', ['amount' => ''])->assertOk()->assertJsonPath('success', true);
        $this->assertNull($this->user()->espionage_probes_amount);
    }

    /**
     * A new name needs the password and has to wait a week for the next one.
     */
    public function testName(): void
    {
        $this->user()->forceFill(['password' => Hash::make('old-password')])->save();
        $name = 'Admiral ' . random_int(1000, 999999);

        $this->postJson('/options/name', ['name' => $name, 'password' => 'wrong'])->assertOk()->assertJsonPath('success', false);
        $this->assertNotSame($name, $this->user()->username);

        $this->postJson('/options/name', ['name' => $name, 'password' => 'old-password'])->assertOk()->assertJsonPath('success', true);
        $this->assertSame($name, $this->user()->username);

        $this->postJson('/options/name', ['name' => 'Another Name', 'password' => 'old-password'])->assertOk()->assertJsonPath('success', false);
        $this->assertSame($name, $this->user()->username);
    }

    /**
     * A new password needs the current one and has to be written twice.
     */
    public function testPassword(): void
    {
        $this->user()->forceFill(['password' => Hash::make('old-password')])->save();
        $input = ['current' => 'old-password', 'password' => 'new-password', 'repeated' => 'new-password'];

        $this->postJson('/options/password', [...$input, 'current' => 'wrong'])->assertOk()->assertJsonPath('success', false);
        $this->postJson('/options/password', [...$input, 'repeated' => 'different'])->assertOk()->assertJsonPath('success', false);
        $this->postJson('/options/password', [...$input, 'password' => 'short', 'repeated' => 'short'])->assertUnprocessable();
        $this->assertTrue(Hash::check('old-password', $this->user()->password));

        $this->postJson('/options/password', $input)->assertOk()->assertJsonPath('success', true);
        $this->assertTrue(Hash::check('new-password', $this->user()->password));
    }

    private function user(): User
    {
        return User::findOrFail($this->currentUserId);
    }
}
