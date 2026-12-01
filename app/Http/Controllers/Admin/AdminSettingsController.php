<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Models\AdminNotification;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.settings', [
            'administrator' => $request->user('admin'),
            'administrators' => Administrator::query()->orderBy('name')->paginate(15),
            'notifications' => AdminNotification::query()->latest()->take(10)->get(),
            'unreadNotificationsCount' => AdminNotification::query()->where('is_read', false)->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Administrator $administrator */
        $administrator = $request->user('admin');
        $data = $request->validateWithBag('profile', $this->profileRules($request, $administrator));

        $administrator->update(['name' => $data['name'], 'email' => $data['email']]);

        return redirect()->route('admin.settings')->with('status', 'Administrator profile updated.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('account', [
            ...$this->profileRules($request),
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->numbers()],
        ]);

        Administrator::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        return redirect()->route('admin.settings')->with('status', 'Administrator account created.');
    }

    /** @return array<string, array<int, mixed>> */
    private function profileRules(Request $request, ?Administrator $administrator = null): array
    {
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : $email]);
        $uniqueEmail = Rule::unique('administrator', 'email');
        if ($administrator) {
            $uniqueEmail->ignore($administrator);
        }

        $availableIdentifier = static function (string $attribute, string $value, Closure $fail) use ($administrator): void {
            $identifier = mb_strtolower($value);
            $admins = Administrator::query();
            if ($administrator) {
                $admins->whereKeyNot($administrator->getKey());
            }

            if ($admins->whereRaw('(LOWER(name) = ? OR LOWER(email) = ?)', [$identifier, $identifier])->exists()
                || User::query()->whereRaw('(LOWER(name) = ? OR LOWER(email) = ?)', [$identifier, $identifier])->exists()) {
                $fail('This sign-in identifier is already in use.');
            }
        };

        return [
            'name' => ['bail', 'required', 'string', 'max:255', $availableIdentifier],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', $uniqueEmail, $availableIdentifier],
            'current_password' => ['required', 'string', 'current_password:admin'],
        ];
    }
}
