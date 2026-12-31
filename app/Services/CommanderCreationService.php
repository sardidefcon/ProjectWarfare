<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use OGame\Enums\CharacterClass;

/**
 * The creation of a commander when a player arrives: name, portrait and class. It is only offered
 * once, and nobody has to finish it.
 */
class CommanderCreationService
{
    public function __construct(private PlayerService $player, private InterfaceStateService $interface, private StaffStateService $staff, private CharacterClassService $classes)
    {
    }

    /**
     * Whoever has already chosen a class somewhere else has nothing left to create.
     */
    public function isOpen(): bool
    {
        $user = $this->player->getUser();

        return !$user->commander_created && !$user->character_class_free_used;
    }

    /**
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        return [
            ...$this->interface->frame(),
            'creation' => [
                'avatars' => config('avatars'),
                'classes' => $this->staff->classes(),
                'nextCost' => CharacterClass::COLLECTOR->getChangeCost(),
                'gift' => config('story.enabled') ? config('story.end.class_change') : null,
            ],
        ];
    }

    /**
     * Saves the name and the portrait. This name does not count as the change of the week.
     *
     * @throws Exception
     */
    public function introduce(string $name, string $avatar): void
    {
        $this->check();
        $user = $this->player->getUser();

        // The name they were given is always fine, although it can be longer than those that can be written.
        if ($name !== $user->username) {
            $isOnlyCase = mb_strtolower($name) === mb_strtolower($user->username);
            $check = $this->player->isUsernameValid($name);
            if (mb_strlen($name) > 20 || (!$check['valid'] && !($isOnlyCase && $this->player->validateUsername($name)))) {
                throw new Exception($check['error'] ?? __('t_commander.too_long'));
            }
            $user->username = $name;
        }
        $user->avatar = $avatar;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw new Exception(__('Player name already in use or invalid.'));
        }
    }

    /**
     * Ends the creation, with a class or without it.
     *
     * @throws Exception
     */
    public function finish(CharacterClass|null $class): void
    {
        $this->check();
        $user = $this->player->getUser();
        if ($class !== null) {
            $this->classes->selectClass($user, $class);
        }
        $user->commander_created = true;
        $user->save();
    }

    /**
     * @throws Exception
     */
    private function check(): void
    {
        if (!$this->isOpen()) {
            throw new Exception(__('t_commander.closed'));
        }
    }
}
