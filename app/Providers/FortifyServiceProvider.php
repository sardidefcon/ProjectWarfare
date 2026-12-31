<?php

namespace OGame\Providers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;
use OGame\Actions\Fortify\CreateNewUser;
use OGame\Actions\Fortify\ResetUserPassword;
use OGame\Actions\Fortify\UpdateUserPassword;
use OGame\Actions\Fortify\UpdateUserProfileInformation;
use OGame\Models\User;
use OGame\Services\EmailConfirmationService;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The answer is the same whether the address has an account or not.
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, fn (): SuccessfulPasswordResetLinkRequestResponse => new SuccessfulPasswordResetLinkRequestResponse(Password::RESET_LINK_SENT));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        $this->limitForms();

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())) . '|' . $request->ip());

            return Limit::perMinute(20)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(20)->by($request->session()->get('login.id'));
        });

        Fortify::loginView(function () {
            return view('outgame.login');
        });

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->email)->first();

            if (!$user || $user->isSimulated() || !Hash::check($request->password, $user->password)) {
                return;
            }

            if ($user->isBanned()) {
                $ban   = $user->currentBan();
                $until = $ban?->banned_until
                    ? $ban->banned_until->format('Y-m-d H:i') . ' UTC'
                    : __('permanently');

                throw ValidationException::withMessages([
                    'email' => [__('Your account has been banned: :reason. Expires: :until.', ['reason' => $ban?->reason, 'until' => $until])],
                ]);
            }

            return $user;
        });

        // The form to create an account is on the same page.
        Fortify::registerView(fn (): View => view('outgame.login'));
        Fortify::requestPasswordResetLinkView(fn (): View => view('outgame.account', ['form' => 'forgot']));
        Fortify::resetPasswordView(fn (Request $request): View => view('outgame.account', [
            'form' => 'reset',
            'token' => $request->route('token'),
            'email' => $request->input('email'),
        ]));
        Fortify::verifyEmailView(function (Request $request): View {
            /** @var User $user */
            $user = $request->user();

            return view('outgame.account', [
                'form' => 'confirm',
                'email' => $user->email,
                'isOverdue' => resolve(EmailConfirmationService::class)->isOverdue($user),
            ]);
        });

        // Interface messages come after the next page has loaded.
        Event::listen(Verified::class, fn () => session()->flash('success', __('t_external.confirm.done')));
    }

    /**
     * Fortify has no limit of its own for these forms.
     */
    private function limitForms(): void
    {
        RateLimiter::for('accounts', function (Request $request): Limit {
            $form = (string)$request->route()?->getName();
            $attempts = ['password.email' => 5, 'password.update' => 10, 'register.store' => 10][$form] ?? null;
            if ($attempts === null) {
                return Limit::none();
            }

            return Limit::perMinute($attempts)
                ->by($form . '|' . $request->ip())
                ->response(fn (Request $request, array $headers): RedirectResponse => back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => __('auth.throttle', ['seconds' => $headers['Retry-After'] ?? 60])]));
        });
    }
}
