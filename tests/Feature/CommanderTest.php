<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Actions\Fortify\CreateNewUser;
use OGame\Enums\CharacterClass;
use OGame\Models\StoryStep;
use OGame\Models\User;
use OGame\Services\CharacterClassService;
use OGame\Services\InitialUserDataService;
use OGame\Services\StoryService;
use Tests\IsolatedAccountTestCase;

/**
 * The creation of a commander, their portrait and the change of class that the campaign gives.
 */
class CommanderTest extends IsolatedAccountTestCase
{
    /**
     * Test that a new player creates a commander with a name, a portrait and a class.
     */
    public function testCreation(): void
    {
        $page = $this->interfaceState($this->get('/commander')->assertOk());
        $this->assertSame(['commander', null], [$page['player']['look']['avatar'], $page['player']['class']]);
        $this->assertCount(7, $page['creation']['avatars']);
        $this->assertCount(3, $page['creation']['classes']);

        $name = 'Kestrel ' . random_int(1000, 999999);
        $this->postJson('/commander', ['name' => " {$name} ", 'avatar' => 'aviator'])->assertOk();
        $this->assertSame([$name, 'aviator', null], [$this->user()->username, $this->user()->avatar, $this->user()->username_updated_at]);

        // Until the end, the player can go back and change it.
        $this->postJson('/commander', ['name' => $name, 'avatar' => 'radar'])->assertOk();
        $this->postJson('/commander/finish', ['class' => CharacterClass::GENERAL->value])->assertOk();
        $this->assertSame(['radar', CharacterClass::GENERAL->value, true], [$this->user()->avatar, $this->user()->character_class, $this->user()->commander_created]);
        $this->assertSame(500000, resolve(CharacterClassService::class)->getChangeCost($this->user()));

        // It is only offered once.
        $this->get('/commander')->assertRedirect('/overview');
        $this->postJson('/commander', ['name' => 'Another Name', 'avatar' => 'captain'])->assertStatus(400);
        $this->postJson('/commander/finish', ['class' => CharacterClass::COLLECTOR->value])->assertStatus(400);
        $this->assertSame([$name, CharacterClass::GENERAL->value], [$this->user()->username, $this->user()->character_class]);
    }

    /**
     * Test that names that are not valid or that belong to somebody else stay out.
     */
    public function testNames(): void
    {
        $taken = User::where('id', '!=', $this->currentUserId)->value('username');
        foreach ([$taken, 'ab', '1234', 'Name with more than twenty letters', '<b>Name</b>'] as $name) {
            $this->postJson('/commander', ['name' => $name, 'avatar' => 'captain'])->assertStatus(400);
        }
        $this->postJson('/commander', ['name' => 'Fine Name', 'avatar' => 'nobody'])->assertUnprocessable();
        $this->assertSame([$this->currentUsername, 'commander'], [$this->user()->username, $this->user()->avatar]);

        // The one that they were given is fine, however long it is.
        $this->user(['username' => 'Quartermaster Lighthouse ' . $this->currentUserId]);
        $this->postJson('/commander', ['name' => $this->user()->username, 'avatar' => 'captain'])->assertOk();
    }

    /**
     * Test that two players who are given the same name at once can both register.
     */
    public function testRepeatedDefaultName(): void
    {
        $names = [$this->currentUsername, 'Bosun Reef ' . random_int(1000, 999999)];
        $register = new class (resolve(InitialUserDataService::class), $names) extends CreateNewUser {
            /**
             * @param array<int, string> $names
             */
            public function __construct(InitialUserDataService $initialUserDataService, private array $names)
            {
                parent::__construct($initialUserDataService);
            }

            public function generateUniqueName(): string
            {
                return (string)array_shift($this->names);
            }
        };

        $user = $register->create(['email' => uniqid() . '@test.example.com', 'password' => 'a-password', 'password_confirmation' => 'a-password']);
        $this->assertSame($names[1], $user->username);
        $this->assertSame('commander', $user->refresh()->avatar);
    }

    /**
     * Test that the class can wait, and that its first choice is still free then.
     */
    public function testWithoutClass(): void
    {
        $this->postJson('/commander/finish', ['class' => ''])->assertOk();
        $this->assertSame([null, true], [$this->user()->character_class, $this->user()->commander_created]);

        $this->get('/characterclass')->assertOk();
        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::COLLECTOR->value])->assertOk();
        $this->assertSame(CharacterClass::COLLECTOR->value, $this->user()->character_class);
    }

    /**
     * Test that the creation is the first page of a new player, only once and not for those who were already here.
     */
    public function testFirstPage(): void
    {
        // The first page is only decided outside of the tests.
        app()->detectEnvironment(fn (): string => 'local');

        $this->user(['first_login' => true]);
        $this->get('/resources')->assertRedirect('/commander');
        $this->actingAs($this->user());
        $this->get('/resources')->assertOk();

        $this->user(['first_login' => true, 'commander_created' => true]);
        $this->get('/resources')->assertOk();

        $this->user(['first_login' => true, 'commander_created' => false]);
        $this->get('/commander')->assertOk();
        $this->actingAs($this->user());
        $this->get('/resources')->assertOk();
    }

    /**
     * Test that the portrait can be changed later.
     */
    public function testPortrait(): void
    {
        $this->postJson('/options/look', ['kind' => 'avatar', 'name' => 'veteran'])->assertOk()->assertJsonPath('success', true);
        $this->assertSame('veteran', $this->interfaceState($this->get('/options'))['player']['look']['avatar']);
        $this->postJson('/options/look', ['kind' => 'avatar', 'name' => '../veteran'])->assertJsonPath('success', false);
    }

    /**
     * Test that the end of the campaign gives one free change of class, for a week.
     */
    public function testFreeChange(): void
    {
        config(['story.enabled' => true]);
        $this->user(['character_class' => CharacterClass::COLLECTOR->value, 'character_class_free_used' => true]);
        $this->assertSame(500000, $this->cost());

        $story = resolve(StoryService::class);
        StoryStep::insert(array_map(fn (string $step): array => ['user_id' => $this->currentUserId, 'step' => $step, 'done_at' => 1, 'rewarded' => true], [...array_keys($story->objectives()), ...array_map(fn (int|string $chapter): string => "chapter-{$chapter}", array_keys(config('story.chapters')))]));
        $this->get('/resources')->assertOk();
        // The week starts when the player collects the reward.
        $this->assertDatabaseHas('users', ['id' => $this->currentUserId, 'class_change_until' => null]);
        $this->postJson('/rewards/claim', ['step' => 'end'])->assertOk();
        $until = $this->user()->class_change_until;
        $this->assertNotNull($until);
        $this->assertEqualsWithDelta(7 * 86400, (int)$until->timestamp - (int)Date::now()->timestamp, 5);

        $this->actingAs($this->user());
        $state = $this->interfaceState($this->get('/characterclass'));
        $this->assertSame([0, (int)$until->timestamp], [$state['staff']['cost'], $state['player']['classChangeUntil']]);

        // Only once.
        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])->assertOk();
        $this->assertSame(CharacterClass::GENERAL->value, $this->user()->character_class);
        $this->assertNull($this->user()->class_change_until);
        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::DISCOVERER->value])->assertStatus(400);

        // And not after a week.
        $this->user(['class_change_until' => Date::now()->addDays(7)]);
        $this->assertSame(0, $this->cost());
        $this->travel(8)->days();
        $this->assertSame(500000, $this->cost());
        $this->assertNull($this->interfaceState($this->get('/resources'))['player']['classChangeUntil']);
    }

    /**
     * Test that the first choice of a class does not use up the free change.
     */
    public function testFirstChoiceKeepsTheFreeChange(): void
    {
        $this->user(['class_change_until' => Date::now()->addDays(7)]);
        $this->postJson('/characterclass/select', ['characterClassId' => CharacterClass::GENERAL->value])->assertOk();
        $this->assertSame(0, $this->cost());
    }

    private function cost(): int
    {
        return resolve(CharacterClassService::class)->getChangeCost($this->user());
    }

    /**
     * The player as they are now, after changing something about them.
     *
     * @param array<string, mixed> $changes
     */
    private function user(array $changes = []): User
    {
        $user = User::findOrFail($this->currentUserId);
        if ($changes !== []) {
            $user->forceFill($changes)->save();
            $this->actingAs($user);
        }

        return $user;
    }
}
