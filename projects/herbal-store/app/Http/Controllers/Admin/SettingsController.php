<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'alertEmailMissing' => Setting::adminNotificationEmail() === null,
            'lowStockThreshold' => Setting::lowStockThreshold(),
            'storyNote' => Setting::get('story_note', ''),
            'timezone' => config('app.timezone'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:100000'],
            'free_delivery_threshold' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'store_contact_email' => ['nullable', 'email', 'max:150'],
            'store_phone' => ['nullable', 'string', 'max:40'],
            'store_whatsapp' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]+$/'],
            'store_address' => ['nullable', 'string', 'max:300'],
            'store_hours' => ['nullable', 'string', 'max:200'],
            'delivery_areas' => ['nullable', 'string', 'max:500'],
            'admin_notification_email' => ['nullable', 'email', 'max:150'],
            'story_note' => ['nullable', 'string', 'max:3000'],
        ], [
            'store_whatsapp.regex' => 'Enter a WhatsApp number using digits, spaces, +, -, or parentheses.',
        ]);

        $values = ['delivery_fee' => (int) $validated['delivery_fee']];

        if (array_key_exists('free_delivery_threshold', $validated)) {
            $values['free_delivery_threshold'] = (int) ($validated['free_delivery_threshold'] ?? 0);
        }
        if (array_key_exists('low_stock_threshold', $validated)) {
            $values['low_stock_threshold'] = (int) ($validated['low_stock_threshold'] ?? Setting::LOW_STOCK_DEFAULT);
        }
        foreach (Setting::CONTACT_KEYS as $key) {
            if (array_key_exists($key, $validated)) {
                $values[$key] = filled($validated[$key]) ? trim((string) $validated[$key]) : null;
            }
        }

        if (array_key_exists('story_note', $validated)) {
            $values['story_note'] = filled($validated['story_note']) ? trim((string) $validated['story_note']) : null;
        }

        DB::transaction(function () use ($values): void {
            $changed = [];
            foreach ($values as $key => $value) {
                $value = $value === null ? null : (string) $value;
                if (Setting::get($key) !== $value) {
                    $changed[] = $key;
                    Setting::set($key, $value);
                }
            }

            // Keys only: the values include contact details.
            if ($changed !== []) {
                AuditLog::record('settings.updated', null, 'Store settings', ['keys' => $changed]);
            }
        });

        return redirect()->route('admin.settings.edit')->with('status', 'Store settings updated.');
    }
}
