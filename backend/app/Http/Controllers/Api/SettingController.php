<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all();
        return response()->json($settings);
    }

    /**
     * The handful of settings the SPA needs everywhere (every authenticated
     * user, not just admins): which currency money is displayed in, the KHR
     * exchange rate, the dorm name and the language.
     */
    public function appSettings()
    {
        $data = Cache::remember('dormpay_app_settings', 600, function () {
            $settings = Setting::whereIn('key', ['currency', 'khr_exchange_rate', 'dorm_name', 'language'])
                ->pluck('value', 'key');

            $currency = strtoupper((string) ($settings['currency'] ?? 'USD'));

            return [
                'currency' => in_array($currency, ['USD', 'KHR'], true) ? $currency : 'USD',
                'khr_exchange_rate' => (float) ($settings['khr_exchange_rate'] ?? 4100),
                'dorm_name' => $settings['dorm_name'] ?? 'GSCDorm Student Housing',
                'language' => $settings['language'] ?? 'en',
            ];
        });

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'key' => 'required|string|unique:settings',
            'value' => 'nullable|string',
            'group' => 'nullable|string',
        ]);

        $setting = Setting::create($request->all());
        Cache::forget('dormpay_app_settings');
        return response()->json($setting, 201);
    }

    public function update(Request $request, Setting $setting)
    {
        $request->validate([
            'value' => 'nullable|string',
            'group' => 'nullable|string',
        ]);

        $setting->update($request->all());
        Cache::forget('dormpay_app_settings');
        return response()->json($setting);
    }

    public function destroy(Setting $setting)
    {
        $setting->delete();
        Cache::forget('dormpay_app_settings');
        return response()->json(['message' => 'Setting deleted']);
    }
}