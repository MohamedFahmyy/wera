<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneraleSetting;
use App\Support\Automations;
use Illuminate\Http\Request;

class AutomationSettingController extends Controller
{
    public function index()
    {
        return view('admin.automation-setting.index', [
            'groups' => Automations::groups(),
            'values' => Automations::values(),
            'texts' => Automations::texts(),
        ]);
    }

    public function update(Request $request)
    {
        $enabled = (array) $request->input('enabled', []);

        $rules = [];
        $names = [];
        foreach (Automations::values() as $key => $spec) {
            $rules["values.{$key}"] = "nullable|integer|min:{$spec['min']}|max:{$spec['max']}";
            $names["values.{$key}"] = __($spec['label']);
        }
        foreach (Automations::texts() as $key => $spec) {
            $rules["texts.{$key}"] = 'nullable|string|max:60';
            $names["texts.{$key}"] = __($spec['label']);
        }
        $validated = $request->validate($rules, [], $names);

        $settings = [];
        foreach (Automations::types() as $type) {
            $settings[$type] = array_key_exists($type, $enabled);
        }

        foreach (Automations::values() as $key => $spec) {
            $settings['values'][$key] = (int) ($validated['values'][$key] ?? $spec['default']);
        }
        foreach (Automations::texts() as $key => $spec) {
            $settings['texts'][$key] = trim((string) ($validated['texts'][$key] ?? '')) ?: $spec['default'];
        }

        // Saving the model clears the cached general settings, so the change applies at once.
        GeneraleSetting::first()?->update(['automation_settings' => $settings]);

        return back()->withSuccess(__('Automation settings updated successfully'));
    }
}
