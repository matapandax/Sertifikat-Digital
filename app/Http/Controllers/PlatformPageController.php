<?php

namespace App\Http\Controllers;

use App\Models\CertificateGroup;
use App\Models\CertificateDesign;
use App\Models\Credential;
use App\Models\CredentialEvent;
use App\Models\CreditTransaction;
use App\Services\CreditLedger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PlatformPageController extends Controller
{
    public function groups(): View
    {
        return view('platform.groups', [
            'groups' => CertificateGroup::query()->orderByDesc('credentials_count')->get(),
        ]);
    }

    public function collections(): View
    {
        $groups = CertificateGroup::query()
            ->orderByDesc('credentials_count')
            ->limit(3)
            ->get();

        $collections = $groups->map(fn (CertificateGroup $group, int $index): array => [
            'name' => $group->name,
            'type' => 'Certification Program',
            'credentials' => $group->credentials_count,
            'groups' => max(1, (int) ceil($group->credentials_count / 10)),
            'milestones' => max(1, $index + 1),
            'status' => $group->credentials_count > 0 ? 'Published' : 'Draft',
            'updated' => $group->last_synced_at?->format('j M, Y') ?? 'Not synced',
            'accent' => $index % 2 === 0 ? 'red' : 'blue',
            'thumbnail' => $index % 2 === 0 ? 'collection-thumb-red.png' : 'collection-thumb-blue.png',
        ]);

        return view('platform.collections', [
            'collections' => $collections,
            'total' => $collections->count(),
        ]);
    }

    public function pathways(): View
    {
        return view('platform.board', [
            'page' => 'Pathways',
            'title' => 'Public Pathways',
            'description' => 'Create visible learning paths that group credentials together.',
            'items' => [
                ['title' => 'Digital Business Starter', 'meta' => '3 credentials'],
                ['title' => 'Healthcare Foundations', 'meta' => '2 credentials'],
            ],
        ]);
    }

    public function emails(): View
    {
        return view('platform.board', [
            'page' => 'Emails',
            'title' => 'Credential Emails',
            'description' => 'Manage delivery, reminder, and recipient email templates.',
            'items' => [
                ['title' => 'Credential Issued', 'meta' => 'Active template'],
                ['title' => 'Reminder to Share', 'meta' => 'Draft'],
            ],
        ]);
    }

    public function analytics(Request $request, CreditLedger $ledger): View
    {
        $sections = collect([
            'overview' => 'Overview',
            'recipient-activity' => 'Recipient Activity',
            'engagement' => 'Engagement',
            'spotlight-directories' => 'Spotlight Directories',
            'recommendations' => 'Recommendations',
            'marketing-roi' => 'Marketing ROI',
            'logs' => 'Logs',
        ]);
        $activeSection = $request->string('section')->toString() ?: 'overview';
        $activeSection = $sections->has($activeSection) ? $activeSection : 'overview';

        $credentials = Credential::query()
            ->with('group')
            ->latest('issue_date')
            ->get();

        $issued = $credentials->count();
        $opened = $credentials->filter(fn (Credential $credential): bool => in_array('Opened', $credential->status ?? [], true))->count();
        $shares = $credentials->filter(fn (Credential $credential): bool => in_array('LinkedIn ready', $credential->status ?? [], true))->count();
        $privateLinks = $credentials->filter(fn (Credential $credential): bool => in_array('Private link', $credential->status ?? [], true))->count();
        $confirmed = $credentials->filter(fn (Credential $credential): bool => in_array('Recipient confirmed', $credential->status ?? [], true))->count();
        $owners = $credentials->pluck('recipient_email')->unique()->count();
        $groups = CertificateGroup::query()->count();
        $designs = CertificateDesign::query()->count();
        $totalGroupCredentials = max(1, CertificateGroup::query()->sum('credentials_count'));

        $rate = fn (int $value): int => $issued > 0 ? (int) round(($value / $issued) * 100) : 0;

        $activity = collect([
            ['label' => 'Credentials Issued', 'value' => $issued, 'rate' => $issued > 0 ? 100 : 0, 'tone' => 'red'],
            ['label' => 'Credentials Opened', 'value' => $opened, 'rate' => $rate($opened), 'tone' => 'orange'],
            ['label' => 'LinkedIn Ready', 'value' => $shares, 'rate' => $rate($shares), 'tone' => 'gold'],
            ['label' => 'Private Credential Links', 'value' => $privateLinks, 'rate' => $rate($privateLinks), 'tone' => 'gray'],
        ]);

        $groupPerformance = CertificateGroup::query()
            ->orderByDesc('credentials_count')
            ->limit(5)
            ->get()
            ->map(fn (CertificateGroup $group): array => [
                'name' => $group->name,
                'identifier' => $group->identifier,
                'credentials' => $group->credentials_count,
                'rate' => (int) round(($group->credentials_count / $totalGroupCredentials) * 100),
            ]);

        $recommendations = collect([
            [
                'title' => 'Improve recipient open rate',
                'description' => $rate($opened) < 60
                    ? 'Open rate is below 60%. Prioritize resend email and preview links for unopened credentials.'
                    : 'Open rate is healthy. Keep sharing reminders active for newly issued credentials.',
                'action' => 'Review unopened credentials',
                'url' => route('credentials.index'),
            ],
            [
                'title' => 'Use credits before bulk imports',
                'description' => $ledger->balance() <= 10
                    ? 'Credit balance is low. Top up before importing another recipient spreadsheet.'
                    : 'Credit balance can support the next issuing batch.',
                'action' => 'Open credit ledger',
                'url' => route('analytics.index', ['section' => 'marketing-roi']),
            ],
            [
                'title' => 'Strengthen group performance',
                'description' => $groupPerformance->isEmpty()
                    ? 'No group performance data is available yet.'
                    : 'Promote the strongest groups and inspect low-volume groups before the next campaign.',
                'action' => 'View groups',
                'url' => route('groups.index'),
            ],
        ]);

        $logs = CredentialEvent::query()
            ->with('credential')
            ->latest('occurred_at')
            ->limit(10)
            ->get();

        return view('platform.analytics', [
            'sections' => $sections,
            'activeSection' => $activeSection,
            'activeSectionLabel' => $sections[$activeSection],
            'issued' => $issued,
            'opened' => $opened,
            'groups' => $groups,
            'designs' => $designs,
            'owners' => $owners,
            'shares' => $shares,
            'privateLinks' => $privateLinks,
            'confirmed' => $confirmed,
            'uniqueViews' => $opened + $shares,
            'openRate' => $rate($opened),
            'shareRate' => $rate($shares),
            'creditsLeft' => $ledger->balance(),
            'creditsTopUp' => (int) CreditTransaction::query()->where('type', 'topup')->sum('quantity'),
            'creditsUsed' => abs((int) CreditTransaction::query()->where('type', 'usage')->sum('quantity')),
            'creditTransactions' => CreditTransaction::query()->latest()->limit(5)->get(),
            'activity' => $activity,
            'groupPerformance' => $groupPerformance,
            'recommendations' => $recommendations,
            'logs' => $logs,
            'influencers' => $credentials
                ->take(5)
                ->values()
                ->map(fn (Credential $credential, int $index): array => [
                    'name' => $credential->recipient_name,
                    'course' => $credential->group?->identifier ?? 'course-v1:ICE',
                    'views' => collect($credential->status ?? [])->intersect(['Opened', 'LinkedIn ready', 'Private link'])->count(),
                    'initials' => collect(explode(' ', $credential->recipient_name))
                        ->filter()
                        ->map(fn (string $name): string => mb_substr($name, 0, 1))
                        ->take(2)
                        ->implode(''),
                ]),
        ]);
    }

    public function integrations(): View
    {
        return view('platform.board', [
            'page' => 'Integrations',
            'title' => 'Integrations',
            'description' => 'Connect certificate delivery with external services.',
            'items' => [
                ['title' => 'Open edX', 'meta' => 'Course completion sync'],
                ['title' => 'LinkedIn', 'meta' => 'Credential sharing'],
                ['title' => 'Webhook', 'meta' => 'Event delivery'],
            ],
        ]);
    }
}
