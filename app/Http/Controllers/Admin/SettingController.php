<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settings, protected AuditLogger $audit) {}

    public function edit(): View
    {
        return view('admin.settings', ['thresholds' => $this->settings->delayThresholds()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'low' => ['required', 'integer', 'min:1', 'max:720'],
            'medium' => ['required', 'integer', 'gt:low', 'max:2160'],
            'group' => ['required', 'integer', 'min:1', 'max:2160'],
        ]);

        $old = $this->settings->delayThresholds();
        $keys = [
            'low' => SettingService::KEY_LOW,
            'medium' => SettingService::KEY_MEDIUM,
            'group' => SettingService::KEY_GROUP,
        ];

        foreach ($keys as $field => $key) {
            $this->settings->set($key, $data[$field], $request->user());
        }

        $this->audit->log(
            'settings.updated',
            Setting::firstWhere('key', SettingService::KEY_GROUP),
            'Delay thresholds changed.',
            $old,
            ['low' => (int) $data['low'], 'medium' => (int) $data['medium'], 'group' => (int) $data['group']],
        );

        return redirect()->route('admin.settings.edit')
            ->with('status', 'Thresholds saved. Run "php artisan shipments:refresh-eta" (or wait for the hourly job) to re-evaluate existing shipments.');
    }
}
