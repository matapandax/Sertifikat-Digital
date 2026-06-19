<?php

namespace App\Http\Controllers;

use App\Models\CertificateGroup;
use App\Models\CertificateBlock;
use App\Models\Credential;
use App\Models\CredentialVerification;
use App\Services\CertificateBlockchain;
use App\Services\CreditLedger;
use App\Services\CredentialLifecycle;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CredentialActionController extends Controller
{
    public function __construct(
        private readonly CertificateBlockchain $blockchain,
        private readonly CredentialLifecycle $lifecycle,
        private readonly CreditLedger $credits,
    )
    {
    }

    public function create(): View
    {
        return view('credentials.create-multiple', [
            'account' => [
                'institution' => 'ICE-Institute',
                'name' => 'Fitria',
            ],
            'spreadsheet' => [
                'accepted_formats' => 'CSV, XLS, XLSX',
                'max_size' => '20 MB',
            ],
        ]);
    }

    public function show(Credential $credential): Response
    {
        $credential->load('group', 'events', 'verification');
        $publicVerification = $this->lifecycle->syncVerificationStatus($credential);
        $block = $credential->latestBlock ?? $this->blockchain->issue($credential, 'issued');
        $verification = $this->blockchain->verify($block);

        return response()->view('credentials.show', [
            'credential' => $credential,
            'block' => $block,
            'verification' => $verification,
            'publicVerification' => $publicVerification,
        ]);
    }

    public function verify(string $verificationKey): Response
    {
        $publicVerification = CredentialVerification::query()
            ->with('credential.group', 'credential.events', 'credential.latestBlock')
            ->where('verification_key', $verificationKey)
            ->firstOrFail();

        $credential = $publicVerification->credential;
        $publicVerification = $this->lifecycle->syncVerificationStatus($credential);
        $block = $credential->latestBlock ?? $this->blockchain->issue($credential, 'issued');

        return response()->view('credentials.verify', [
            'block' => $block,
            'credential' => $credential->loadMissing('group', 'events'),
            'publicVerification' => $publicVerification,
            'verification' => $this->blockchain->verify($block),
        ]);
    }

    public function verifyBlockchain(string $blockHash): Response
    {
        $block = CertificateBlock::query()
            ->with('credential.group', 'credential.events')
            ->where('block_hash', $blockHash)
            ->firstOrFail();

        $publicVerification = $this->lifecycle->syncVerificationStatus($block->credential);

        return response()->view('credentials.verify', [
            'block' => $block,
            'credential' => $block->credential,
            'publicVerification' => $publicVerification,
            'verification' => $this->blockchain->verify($block),
        ]);
    }

    public function bulk(Request $request): RedirectResponse|StreamedResponse
    {
        $validated = $request->validate([
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['string', 'exists:credentials,external_id'],
            'action' => ['required', 'in:publish,expiry,resend,move,export,delete'],
            'target_group_id' => ['nullable', 'required_if:action,move', 'exists:certificate_groups,id'],
        ]);

        $credentials = Credential::query()
            ->whereIn('external_id', $validated['selected'])
            ->get();

        if ($validated['action'] === 'export') {
            return $this->downloadCsv($credentials, 'selected-credentials.csv');
        }

        if ($validated['action'] === 'delete') {
            $count = $credentials->count();
            Credential::query()->whereIn('external_id', $validated['selected'])->delete();

            return back()->with('status', "{$count} credential deleted.");
        }

        $credentials->each(function (Credential $credential) use ($validated): void {
            if ($validated['action'] === 'publish') {
                $status = collect($credential->status)->push('Issued')->unique()->values()->all();
                $credential->update(['status' => $status]);
                $this->lifecycle->syncVerificationStatus($credential);
                $this->lifecycle->recordEvent($credential, 'issued', ['action' => 'bulk_publish']);
                $this->blockchain->issue($credential->fresh(['group']), 'issued');
            }

            if ($validated['action'] === 'expiry') {
                $baseDate = $credential->issue_date ?? now();
                $credential->update(['expiry_date' => Carbon::parse($baseDate)->addYear()]);
                $this->lifecycle->syncVerificationStatus($credential);
                $this->lifecycle->recordEvent($credential, 'expiry_updated', ['action' => 'bulk_expiry']);
            }

            if ($validated['action'] === 'move') {
                $credential->update(['certificate_group_id' => $validated['target_group_id']]);
                $this->lifecycle->recordEvent($credential, 'moved', ['target_group_id' => $validated['target_group_id']]);
            }

        });

        $message = match ($validated['action']) {
            'publish' => 'Selected credentials were published.',
            'expiry' => 'Expiry date was set one year after issue date.',
            'resend' => 'Resend email request was queued.',
            'move' => 'Selected credentials were moved.',
            default => 'Selected credentials were updated.',
        };

        return back()->with('status', $message);
    }

    public function export(Request $request): StreamedResponse
    {
        $credentials = $this->filteredCredentials($request)->get();

        return $this->downloadCsv($credentials, 'credentials-export.csv');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['credential_id', 'recipient_name', 'recipient_email', 'group_identifier', 'issue_date', 'expiry_date', 'status']);
            fputcsv($output, ['66790000', 'Recipient Name', 'recipient@example.com', 'course-v1:UIIx+ECAU602101', '2026-06-17', '', 'Issued|Recipient confirmed']);
            fclose($output);
        }, 'credential-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'spreadsheet' => ['required', 'file', 'max:20480', 'mimes:csv,txt,xls,xlsx'],
        ]);

        $path = $validated['spreadsheet']->store('credential-imports');
        $extension = strtolower($validated['spreadsheet']->getClientOriginalExtension());

        if (! in_array($extension, ['csv', 'txt'], true)) {
            return back()->with('status', 'Spreadsheet uploaded and saved for review: '.$path);
        }

        try {
            $imported = $this->importCsv(Storage::path($path));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['spreadsheet' => $exception->getMessage()]);
        }

        return back()->with('status', "{$imported} credential rows imported from spreadsheet.");
    }

    private function filteredCredentials(Request $request): Builder
    {
        return Credential::query()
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
            ->when($request->filled('expiry'), function (Builder $query) use ($request): void {
                match ($request->string('expiry')->toString()) {
                    'has_expiry' => $query->whereNotNull('expiry_date'),
                    'no_expiry' => $query->whereNull('expiry_date'),
                    default => null,
                };
            })
            ->latest('issue_date');
    }

    private function downloadCsv(iterable $credentials, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($credentials): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Credential ID', 'Recipient Name', 'Recipient Email', 'Group Identifier', 'Issue Date', 'Expiry Date', 'Status']);

            foreach ($credentials as $credential) {
                fputcsv($output, [
                    $credential->external_id,
                    $credential->recipient_name,
                    $credential->recipient_email,
                    $credential->group?->identifier,
                    $credential->issue_date?->format('Y-m-d'),
                    $credential->expiry_date?->format('Y-m-d'),
                    implode('|', $credential->status ?? []),
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function importCsv(string $path): int
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return 0;
        }

        $headers = fgetcsv($handle);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($headers ?: [], $row);

            if (! $data || empty($data['credential_id']) || empty($data['group_identifier'])) {
                continue;
            }

            $group = CertificateGroup::query()->firstOrCreate(
                ['identifier' => $data['group_identifier']],
                [
                    'external_id' => 'local-'.uniqid(),
                    'name' => $data['group_identifier'],
                    'credentials_count' => 0,
                    'last_synced_at' => now(),
                ]
            );

            $exists = Credential::query()
                ->where('external_id', $data['credential_id'])
                ->exists();

            $credential = Credential::query()->updateOrCreate(
                ['external_id' => $data['credential_id']],
                [
                    'certificate_group_id' => $group->id,
                    'recipient_name' => $data['recipient_name'] ?: 'Unnamed Recipient',
                    'recipient_email' => $data['recipient_email'] ?: 'unknown@example.com',
                    'status' => collect(explode('|', $data['status'] ?: 'Issued'))->filter()->values()->all(),
                    'issue_date' => $data['issue_date'] ?: null,
                    'expiry_date' => $data['expiry_date'] ?: null,
                ]
            );

            if (! $exists) {
                $this->credits->consumeForCredential($credential, 'Credential imported');
            }

            $this->lifecycle->syncVerificationStatus($credential);
            $this->lifecycle->recordEvent($credential, 'imported', [
                'source' => 'csv',
                'group_identifier' => $group->identifier,
            ]);
            $this->blockchain->issue($credential->load('group'), 'imported');
            $imported++;
        }

        fclose($handle);

        return $imported;
    }
}
