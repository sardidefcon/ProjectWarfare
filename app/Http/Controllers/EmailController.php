<?php

namespace OGame\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use OGame\Models\User;

/**
 * Corrects the email address of an account that is not confirmed yet.
 */
class EmailController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function change(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if($user->hasVerifiedEmail(), 403);

        $request->merge(['email' => Str::lower((string)$request->input('email'))]);
        $input = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'password' => ['required', 'string'],
        ]);
        if (!Hash::check($input['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => __('t_interface.account.wrong_password')]);
        }

        $user->forceFill(['email' => $input['email']])->save();
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('status', Fortify::VERIFICATION_LINK_SENT);
    }
}
