<?php

namespace App\Http\Controllers;

use App\Models\CertificateGroup;
use App\Models\Credential;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificateDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $credentials = Credential::query()
            ->with('group')
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $search = $request->string('q')->toString();

                $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('external_id', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhere('recipient_email', 'like', "%{$search}%")
                        ->orWhereHas('group', fn (Builder $query) => $query
                            ->where('identifier', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('group'), fn (Builder $query) => $query->where('certificate_group_id', $request->integer('group')))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', 'like', '%"'.$request->string('status')->toString().'"%'))
            ->when($request->filled('issue_date'), function (Builder $query) use ($request): void {
                match ($request->string('issue_date')->toString()) {
                    'last_7_days' => $query->whereDate('issue_date', '>=', now()->subDays(7)),
                    'last_30_days' => $query->whereDate('issue_date', '>=', now()->subDays(30)),
                    'this_year' => $query->whereYear('issue_date', now()->year),
                    default => null,
                };
            })
            ->when($request->filled('expiry'), function (Builder $query) use ($request): void {
                match ($request->string('expiry')->toString()) {
                    'has_expiry' => $query->whereNotNull('expiry_date'),
                    'no_expiry' => $query->whereNull('expiry_date'),
                    default => null,
                };
            })
            ->latest('issue_date')
            ->paginate(20)
            ->withQueryString();

        $credentials->setCollection(
            $credentials->getCollection()->map(fn (Credential $credential): array => [
                'id' => $credential->external_id,
                'status' => $credential->status,
                'recipient_name' => $credential->recipient_name,
                'recipient_email' => $credential->recipient_email,
                'recipient_initials' => Str::of($credential->recipient_name)
                    ->explode(' ')
                    ->filter()
                    ->map(fn (string $name): string => Str::substr($name, 0, 1))
                    ->take(2)
                    ->implode(''),
                'group_identifier' => $credential->group->identifier,
                'group_name' => $credential->group->name,
                'issue_date' => $credential->issue_date?->format('M j, Y'),
                'expiry_date' => $credential->expiry_date?->format('M j, Y'),
            ])
        );

        $groups = CertificateGroup::query()
            ->orderByDesc('credentials_count')
            ->limit(6)
            ->get()
            ->map(fn (CertificateGroup $group): array => [
                'id' => $group->external_id,
                'identifier' => $group->identifier,
                'name' => $group->name,
                'credentials' => $group->credentials_count,
                'updated_at' => $group->last_synced_at?->format('M j, Y') ?? 'Not synced',
            ]);

        return view('welcome', [
            'account' => [
                'institution' => 'ICE-Institute',
                'name' => 'Fitria',
            ],
            'navigation' => [
                'Groups',
                'Designs',
                'Credentials',
                'Collections',
                'Pathways',
                'Emails',
                'Analytics',
                'Integrations',
            ],
            'credentials' => $credentials,
            'groups' => $groups,
            'filterGroups' => CertificateGroup::query()->orderBy('name')->get(['id', 'identifier', 'name']),
            'activeFilters' => $request->only(['q', 'group', 'status', 'issue_date', 'expiry']),
            'pagination' => [
                'from' => $credentials->firstItem() ?? 0,
                'to' => $credentials->lastItem() ?? 0,
                'total' => $credentials->total(),
                'current_page' => $credentials->currentPage(),
                'last_page' => $credentials->lastPage(),
            ],
            'bulkActions' => ['Publish', 'Set Expiry Date', 'Resend Email', 'Move credentials', 'Export', 'Delete'],
            'spreadsheet' => [
                'accepted_formats' => 'CSV, XLS, XLSX',
                'max_size' => '20 MB',
            ],
        ]);
    }
}
