<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppConfig;
use App\Services\WaSendPilotService;
use App\Support\WhatsAppTemplates;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WhatsAppConfigController extends Controller
{
    public function index()
    {
        $config = WhatsAppConfig::query()->first();
        $groups = WhatsAppTemplates::groups();

        return view('admin.whatsapp.index', compact('config', 'groups'));
    }

    public function update(Request $request)
    {
        $keys = WhatsAppTemplates::keys();

        $data = $request->validate([
            'mode' => ['required', Rule::in([WhatsAppConfig::MODE_OFFICIAL, WhatsAppConfig::MODE_UNOFFICIAL])],
            'api_key' => ['nullable', 'string', 'max:1000'],
            'instance_id' => ['nullable', 'string', 'max:64'],
            'language' => ['nullable', 'string', 'max:16', 'regex:/^[a-z]{2}(_[A-Z]{2})?$/'],
            'templates' => ['nullable', 'array'],
            'templates.*' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'],
            'messages' => ['nullable', 'array'],
            'messages.*' => ['nullable', 'boolean'],
        ], [
            'language.regex' => __('Language looks like en_US or bn.'),
            'templates.*.regex' => __('Template names use lowercase letters, numbers and underscores only.'),
        ]);

        $config = WhatsAppConfig::query()->first() ?? new WhatsAppConfig;

        // Keep the saved key when the field is left blank (it is never echoed back in full).
        $apiKey = trim((string) ($data['api_key'] ?? ''));

        $config->fill([
            'status' => true,
            'mode' => $data['mode'],
            'api_key' => $apiKey !== '' ? $apiKey : $config->api_key,
            'instance_id' => trim((string) ($data['instance_id'] ?? '')) ?: null,
            'language' => ($data['language'] ?? null) ?: 'en_US',
            'templates' => collect($data['templates'] ?? [])
                ->only($keys)
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->all(),
            // Only the customer messages have a switch. The form posts every one (a hidden 0 backs
            // each checkbox); anything not posted keeps its current value.
            'enabled_messages' => collect(WhatsAppTemplates::toggleable())
                ->mapWithKeys(fn ($kind) => [$kind => (bool) data_get($data, "messages.$kind", $config->messageEnabled($kind))])
                ->all(),
        ])->save();

        return to_route('admin.whatsapp.index')->withSuccess(__('WhatsApp configuration updated successfully'));
    }

    /** Calls GET /subscription so the admin can see the key and plan work. */
    public function check()
    {
        $config = WhatsAppConfig::query()->first();
        $service = new WaSendPilotService($config);
        $plan = $service->subscription();

        if ($plan === null) {
            return back()->with('wa_check', [
                'ok' => false,
                'message' => __('Could not connect: :reason', ['reason' => $service->lastError]),
            ]);
        }

        return back()->with('wa_check', [
            'ok' => true,
            'message' => __('Connected. Plan: :plan, status: :status, :days days remaining.', [
                'plan' => $plan['plan'] ?? '-',
                'status' => $plan['status'] ?? '-',
                'days' => $plan['days_remaining'] ?? '-',
            ]),
        ]);
    }
}
