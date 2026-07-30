<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\PropertyManagerProvisioner;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private PropertyManagerProvisioner $propertyManagerProvisioner
    ) {}

    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $existingUser = User::where('email', $request->email)->first();

        if ($existingUser && ! $existingUser->hasVerifiedEmail()) {
            $existingUser->update([
                'name' => $request->name,
                'password' => Hash::make($request->password),
            ]);
            $user = $existingUser;
        } else {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);
        }

        $this->propertyManagerProvisioner->provisionForNewUser(
            $user,
            $request->validated('portfolio_nickname'),
            withLandlordRole: true,
        );

        event(new Registered($user));

        return redirect()->route('verification.notice')
            ->with('verification_email', $user->email);
    }
}
