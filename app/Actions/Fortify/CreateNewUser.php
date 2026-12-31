<?php

namespace OGame\Actions\Fortify;

use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use OGame\Models\User;
use OGame\Services\InitialUserDataService;
use OGame\Services\RegistrationLimitService;
use RuntimeException;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private InitialUserDataService $initialUserDataService)
    {
    }

    /**
     * The first names to use when generating a unique username.
     *
     * @var array<string>
     */
    private array $firstNames = [
        "President", "Constable", "Commander", "Engineer", "Commodore",
        "Captain", "Technocrat", "Admiral", "Chief", "Navigator",
        "Mariner", "Pioneer", "Sentinel", "Vanguard", "Sovereign",
        "Sentry", "Guardian", "Maverick", "Strategist", "Tactician",
        "Centurion", "Pathfinder", "Voyager", "Explorer", "Ranger",
        "Nomad", "Scout", "Trailblazer", "Inventor", "Major",
        "Colonel", "Brigadier", "Lieutenant", "Sergeant", "Corporal",
        "Bosun", "Helmsman", "Gunner", "Marshal", "Warden",
        "Corsair", "Privateer", "Sapper", "Signaller", "Quartermaster",
        "Harpooner", "Ironclad", "Skipper", "Coxswain", "Envoy"
    ];

    /**
     * The last names to use when generating a unique username.
     *
     * @var array|string[]
     */
    private array $lastNames = [
        "Anchor", "Harbour", "Beacon", "Bastion", "Breaker",
        "Bulwark", "Cannon", "Capstan", "Cutlass", "Falcon",
        "Fathom", "Flint", "Forge", "Gale", "Granite",
        "Gunmetal", "Halyard", "Hammer", "Harpoon", "Hawk",
        "Helm", "Iron", "Keel", "Kestrel", "Lancer",
        "Lighthouse", "Longbow", "Mainsail", "Marlin", "Mistral",
        "Monsoon", "Narwhal", "North", "Osprey", "Outpost",
        "Petrel", "Pike", "Quarterdeck", "Rampart", "Reef",
        "Ridge", "Rudder", "Saber", "Salvo", "Sextant",
        "Shoal", "Sierra", "Sirocco", "Spear", "Squall",
        "Steel", "Stone", "Storm", "Strait", "Tempest",
        "Tide", "Torrent", "Trident", "Tundra", "Typhoon",
        "Valiant", "Viper", "Watch", "Wolf", "Zephyr"
    ];

    /**
     * Generate a random name based on the first and last name arrays.
     *
     * @return string
     */
    private function generateName(): string
    {
        $firstName = $this->firstNames[array_rand($this->firstNames)];
        $lastName = $this->lastNames[array_rand($this->lastNames)];
        return $firstName . ' ' . $lastName;
    }

    /**
     * Generate a unique username suffix based on the attempt number.
     *
     * @param int $attempt
     * @return int
     */
    private function getUniqueSuffix(int $attempt): int
    {
        return rand(100 * $attempt, 999 * $attempt);
    }

    /**
     * Generate a unique username that is not already in use.
     *
     * @return string
     */
    public function generateUniqueName(): string
    {
        $attempt = 0;
        do {
            // Generate a more unique name by adding digits or initials.
            $username = $this->generateName();
            if ($attempt >= 5) {
                // After 5 attempts, start adding numeric values to ensure uniqueness.
                $username .= $this->getUniqueSuffix($attempt);
            }
            $attempt++;
        } while (User::where('username', $username)->exists() && $attempt < 10);

        if ($attempt >= 10) {
            // As a last resort, append a large random number or a timestamp.
            $username .= '_' . time();
        }

        return $username;
    }

    /**
     * Validate and create a newly registered user.
     *
     * @param array<string, string> $input
     * @throws ValidationException
     * @throws Exception
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validateWithBag('register');

        $address = (string)request()->ip();
        if (resolve(RegistrationLimitService::class)->isReached($address)) {
            throw ValidationException::withMessages(['email' => __('t_external.register.too_many')])->errorBag('register');
        }

        // Add try/catch to retry creating user 5 times because exception could be triggered
        // if the username is already taken.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                /** @var User $user */
                $user = User::create([
                    'lang' => app()->getLocale(),
                    'username' => $this->generateUniqueName(),
                    'email' => $input['email'],
                    'password' => Hash::make($input['password']),
                ]);

                $user->register_ip = $address;
                $user->save();

                // Check if the user is the first registered user
                if (User::count() === 1) {
                    $user->assignRole('admin');
                    $user->username = 'Admin';
                    $user->save();
                }

                $this->initialUserDataService->createFor($user);

                return $user;
            } catch (UniqueConstraintViolationException) {
                // If the username is already taken, retry creating the user.
                continue;
            }
        }

        throw new RuntimeException('Failed to create a unique username after 5 attempts.');
    }
}
