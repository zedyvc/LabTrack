<?php

namespace App\Http\Controllers;

use App\Support\Dashboard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** "Account Settings" modal and dashboard layout: every user may update their own. */
class AccountController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('account', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'] ?? null;
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->must_change_password = false;
        }
        $user->save();

        return back()->with('success', 'Your account settings were saved.');
    }

    /**
     * Saves which dashboard widgets are shown and their order, for this user only.
     * Body: {"order": [...], "hidden": [...]} or {"reset": true}.
     */
    public function dashboardPrefs(Request $request)
    {
        $user = $request->user();
        $allowed = Dashboard::available($user);

        if ($request->boolean('reset')) {
            $user->forceFill(['dashboard_prefs' => null])->save();

            return response()->json(['ok' => true, 'layout' => Dashboard::layout($user)]);
        }

        $data = $request->validate([
            'order' => ['required', 'array', 'max:'.count(Dashboard::WIDGETS)],
            'order.*' => ['string', 'distinct', Rule::in($allowed)],
            'hidden' => ['present', 'array', 'max:'.count(Dashboard::WIDGETS)],
            'hidden.*' => ['string', 'distinct', Rule::in($allowed)],
        ], [
            'order.*.in' => 'Unknown dashboard widget.',
            'hidden.*.in' => 'Unknown dashboard widget.',
        ]);

        $user->forceFill(['dashboard_prefs' => ['order' => array_values($data['order']), 'hidden' => array_values($data['hidden'])]])->save();

        return response()->json(['ok' => true, 'layout' => Dashboard::layout($user)]);
    }
}
