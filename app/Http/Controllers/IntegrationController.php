<?php

namespace App\Http\Controllers;

use App\Models\Integration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    public function index(): View
    {
        return view('platform.integrations', [
            'integrations' => Integration::query()->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Integration $integration): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:enabled'],
            'settings' => ['array'],
            'settings.*' => ['nullable'],
        ]);

        $settings = collect($validated['settings'] ?? [])
            ->map(fn ($value) => is_string($value) ? trim($value) : $value)
            ->all();

        if ($integration->key === 'openedx') {
            $settings['auto_issue'] = ($settings['auto_issue'] ?? null) === '1';
        }

        if ($integration->key === 'linkedin') {
            $settings['share_enabled'] = ($settings['share_enabled'] ?? null) === '1';
        }

        if ($integration->key === 'webhook' && isset($settings['events'])) {
            $settings['events'] = collect(explode(',', (string) $settings['events']))
                ->map(fn (string $event): string => trim($event))
                ->filter()
                ->values()
                ->all();
        }

        $integration->update([
            'status' => ($validated['status'] ?? null) === 'enabled' ? 'enabled' : 'disabled',
            'settings' => array_replace($integration->settings ?? [], $settings),
        ]);

        return back()->with('status', "{$integration->name} integration saved.");
    }

    public function test(Integration $integration): RedirectResponse
    {
        $settings = $integration->settings ?? [];
        $missing = match ($integration->key) {
            'openedx' => empty($settings['base_url']) || empty($settings['client_id']) || empty($settings['client_secret']),
            'linkedin' => empty($settings['organization_id']),
            'webhook' => empty($settings['endpoint_url']) || empty($settings['secret']),
            default => true,
        };

        $message = $missing
            ? 'Missing required configuration.'
            : 'Configuration looks ready. External network call is not enabled in local mode.';

        $integration->update([
            'last_tested_at' => now(),
            'last_test_result' => $message,
        ]);

        return back()->with($missing ? 'integration_error' : 'status', "{$integration->name}: {$message}");
    }
}
