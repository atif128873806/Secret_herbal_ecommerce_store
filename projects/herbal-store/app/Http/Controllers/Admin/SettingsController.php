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
            'timezone' => config('app.timezone'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        Setting::set('delivery_fee', (int) $validated['delivery_fee']);

        return redirect()->route('admin.settings.edit')->with('status', 'Delivery settings updated.');
    }
}
