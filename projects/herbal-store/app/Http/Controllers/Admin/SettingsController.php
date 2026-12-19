<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'deliveryFee' => Setting::deliveryFee(),
            'freeDeliveryThreshold' => Setting::freeDeliveryThreshold(),
            'contact' => Setting::contact(),
            'adminNotificationEmail' => Setting::get('admin_notification_email', ''),
            'timezone' => config('app.timezone'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:100000'],
            'free_delivery_threshold' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'store_contact_email' => ['nullable', 'email', 'max:150'],
            'store_phone' => ['nullable', 'string', 'max:40'],
            'store_whatsapp' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]+$/'],
            'store_address' => ['nullable', 'string', 'max:300'],
            'store_hours' => ['nullable', 'string', 'max:200'],
            'delivery_areas' => ['nullable', 'string', 'max:500'],
            'admin_notification_email' => ['nullable', 'email', 'max:150'],
        ], [
            'store_whatsapp.regex' => 'Enter a WhatsApp number using digits, spaces, +, -, or parentheses.',
        ]);

        Setting::set('delivery_fee', (int) $validated['delivery_fee']);

        if (array_key_exists('free_delivery_threshold', $validated)) {
            Setting::set('free_delivery_threshold', (int) ($validated['free_delivery_threshold'] ?? 0));
        }

        foreach (Setting::CONTACT_KEYS as $key) {
            if (array_key_exists($key, $validated)) {
                Setting::set($key, filled($validated[$key]) ? trim((string) $validated[$key]) : null);
            }
        }

        return redirect()->route('admin.settings.edit')->with('status', 'Store settings updated.');
    }
}
