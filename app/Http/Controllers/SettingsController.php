<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('settings.index');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:50'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_decimals' => ['required', 'integer', 'min:0', 'max:4'],
            'timezone' => ['required', 'string', 'max:50'],
        ]);

        // In a real application or config persistence, we can store in app cache or database settings table
        session([
            'settings_app_name' => $validated['app_name'],
            'settings_currency' => $validated['currency'],
            'settings_currency_decimals' => $validated['currency_decimals'],
            'settings_timezone' => $validated['timezone'],
        ]);

        return redirect()->route('settings.index')->with('success', __('safi.settings_saved'));
    }
}
