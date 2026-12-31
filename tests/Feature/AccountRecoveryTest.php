<?php

namespace Tests\Feature;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use OGame\Models\User;
use OGame\Notifications\ConfirmEmail;
use OGame\Notifications\ResetPassword;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

/**
 * What players do with their account by email: recover it and confirm their address. Also how many
 * accounts can be created from one place.
 */
class AccountRecoveryTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function user(): User
    {
        return User::findOrFail($this->currentUserId);
    }

    /**
     * @param array<string, int> $settings
     */
    private function configure(array $settings): void
    {
        foreach ($settings as $key => $value) {
            resolve(SettingsService::class)->set($key, $value);
        }
    }

    private function register(string $email, string $address = '203.0.113.7'): void
    {
        auth()->logout();
        $this->withServerVariables(['REMOTE_ADDR' => $address])
            ->from('/login')->post('/register', ['_token' => csrf_token(), 'email' => $email, 'password' => 'password123']);
    }

    /**
     * Test that a forgotten password is changed with the link of the email, only once.
     */
    public function testForgottenPassword(): void
    {
        $user = $this->user();
        auth()->logout();

        $this->get('/login')->assertOk()->assertSee(route('password.request'));
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['_token' => csrf_token(), 'email' => strtoupper($user->email)])->assertSessionHas('status', __('passwords.sent'));

        $token = '';
        Notification::assertSentTo($user, function (ResetPassword $mail) use (&$token, $user): bool {
            $token = $mail->token;

            /** @var MailMessage $message */
            $message = $mail->toMail($user);

            return $message->viewData['url'] === route('password.reset', ['token' => $token, 'email' => $user->email]);
        });

        $this->get("/reset-password/{$token}?email={$user->email}")->assertOk()->assertSee($token)->assertSee($user->email);
        $answer = ['_token' => csrf_token(), 'token' => $token, 'email' => $user->email, 'password' => 'another-password'];
        $this->post('/reset-password', [...$answer, 'password' => 'short'])->assertSessionHasErrors('password');
        $this->post('/reset-password', $answer)->assertRedirect('/login')->assertSessionHas('status', __('passwords.reset'));

        $this->assertTrue(Hash::check('another-password', $this->user()->password));
        $this->assertTrue($this->user()->hasVerifiedEmail());
        $this->post('/reset-password', [...$answer, 'password' => 'a-third-password'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('another-password', $this->user()->password));
    }

    /**
     * Test that nobody can find out which addresses have an account, or ask for emails without end.
     */
    public function testForgottenPasswordTellsNothing(): void
    {
        auth()->logout();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/forgot-password', ['_token' => csrf_token(), 'email' => 'nobody@example.com'])
                ->assertSessionHas('status', __('passwords.sent'))->assertSessionHasNoErrors();
        }
        $this->from('/forgot-password')->post('/forgot-password', ['_token' => csrf_token(), 'email' => 'nobody@example.com'])
            ->assertRedirect('/forgot-password')->assertSessionHasErrors('email');

        Notification::assertNothingSent();
        $this->assertFalse(Password::broker()->getRepository()->recentlyCreatedToken(new User(['email' => 'nobody@example.com'])));
    }

    /**
     * Test that an account plays for some hours and then has to confirm its address.
     */
    public function testConfirmingTheAddress(): void
    {
        $this->configure(['confirm_email' => 1, 'confirm_email_hours' => 24]);
        $this->register('new@example.com');
        $user = User::where('email', 'new@example.com')->firstOrFail();
        Notification::assertSentToTimes($user, ConfirmEmail::class);

        $this->actingAs($user);
        $this->assertSame((int)$user->created_at?->timestamp + 86400, $this->interfaceState($this->get('/resources'))['player']['confirmEmailBy']);
        $this->get('/email/verify')->assertOk()->assertSee('new@example.com');

        $this->travel(25)->hours();
        $this->get('/resources')->assertRedirect('/email/verify');
        $this->getJson('/ajax/interface')->assertRedirect('/email/verify');
        $this->post('/email/verification-notification', ['_token' => csrf_token()])->assertRedirect();
        Notification::assertSentToTimes($user, ConfirmEmail::class, 2);

        $url = Notification::sent($user, ConfirmEmail::class)->last()->toMail($user)->viewData['url'];
        $this->get($url . 'x')->assertForbidden();
        $this->get($url)->assertRedirect();
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->actingAs($user);
        $this->assertNull($this->interfaceState($this->get('/resources'))['player']['confirmEmailBy']);
    }

    /**
     * Test that a wrong address can be corrected with the password, but not once it is confirmed.
     */
    public function testCorrectingTheAddress(): void
    {
        $this->configure(['confirm_email' => 1]);
        $this->register('wrnog@example.com');
        $user = User::where('email', 'wrnog@example.com')->firstOrFail();
        $this->actingAs($user);

        $change = fn (string $email, string $password) => $this->post('/email/change', ['_token' => csrf_token(), 'email' => $email, 'password' => $password]);
        $change('right@example.com', 'nonsense')->assertSessionHasErrors('password');
        $change($this->user()->email, 'password123')->assertSessionHasErrors('email');
        $change('right@example.com', 'password123')->assertRedirect('/email/verify')->assertSessionHasNoErrors();
        $this->assertSame('right@example.com', $user->refresh()->email);
        Notification::assertSentToTimes($user, ConfirmEmail::class, 2);

        $user->markEmailAsVerified();
        $change('third@example.com', 'password123')->assertForbidden();
    }

    /**
     * Test that normal servers and administrators are not asked for anything.
     */
    public function testNothingToConfirm(): void
    {
        $this->configure(['confirm_email' => 0]);
        $this->register('other@example.com');
        Notification::assertNothingSent();

        $user = $this->user();
        $user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($user)->travel(30)->days();
        $this->get('/resources')->assertOk();

        $this->configure(['confirm_email' => 1]);
        $this->get('/resources')->assertRedirect('/email/verify');
        $user->assignRole('admin');
        $this->get('/resources')->assertOk();
    }

    /**
     * Test that only some accounts a day can be created from the same connection.
     */
    public function testLimitOfRegistrations(): void
    {
        $this->configure(['registrations_per_address' => 2]);

        $this->register('one@example.com');
        $this->register('two@example.com');
        $this->register('three@example.com');
        $this->assertSame(['203.0.113.7', '203.0.113.7'], User::whereIn('email', ['one@example.com', 'two@example.com', 'three@example.com'])->pluck('register_ip')->all());

        // The same home has many addresses with IPv6.
        $this->register('four@example.com', '2001:db8:1:1::1');
        $this->register('five@example.com', '2001:db8:1:1::2');
        $this->register('six@example.com', '2001:db8:1:1::3');
        $this->register('seven@example.com', '2001:db8:1:2::1');
        $this->assertSame([true, false, true], array_map(fn (string $name): bool => User::where('email', "{$name}@example.com")->exists(), ['five', 'six', 'seven']));

        $this->travel(25)->hours();
        $this->register('three@example.com');
        $this->assertTrue(User::where('email', 'three@example.com')->exists());
    }
}
