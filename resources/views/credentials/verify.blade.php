<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Credential {{ $credential->external_id }}</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Credentials'])

        <main class="workspace">
            <section class="page-head">
                <div>
                    <p class="section-kicker">Credential Verification</p>
                    <h1>Credential {{ $credential->external_id }}</h1>
                </div>
                <a class="danger-btn" href="{{ route('credentials.show', $credential) }}">Back to Certificate</a>
            </section>

            <section class="blockchain-verify-panel">
                <article class="{{ $publicVerification->status === 'valid' && $verification['valid'] ? 'verified' : 'failed' }}">
                    <span>
                        @if ($publicVerification->status === 'valid' && $verification['valid'])
                            Valid Credential
                        @elseif ($publicVerification->status === 'revoked')
                            Revoked Credential
                        @elseif ($publicVerification->status === 'expired')
                            Expired Credential
                        @else
                            Verification Pending
                        @endif
                    </span>
                    <h2>{{ $credential->recipient_name }}</h2>
                    <p>{{ $credential->group->name }} · {{ $credential->issue_date?->format('F j, Y') ?? 'Not set' }}</p>
                </article>

                <dl>
                    <div>
                        <dt>Public Verification Key</dt>
                        <dd>{{ $publicVerification->verification_key }}</dd>
                    </div>
                    <div>
                        <dt>Credential Status</dt>
                        <dd>{{ Str::headline($publicVerification->status) }}</dd>
                    </div>
                    <div>
                        <dt>Block Index</dt>
                        <dd>#{{ $block->block_index }}</dd>
                    </div>
                    <div>
                        <dt>Event Type</dt>
                        <dd>{{ Str::headline($block->event_type) }}</dd>
                    </div>
                    <div>
                        <dt>Payload Hash</dt>
                        <dd>{{ $block->payload_hash }}</dd>
                    </div>
                    <div>
                        <dt>Previous Hash</dt>
                        <dd>{{ $block->previous_hash }}</dd>
                    </div>
                    <div>
                        <dt>Block Hash</dt>
                        <dd>{{ $block->block_hash }}</dd>
                    </div>
                    <div>
                        <dt>Chain Network</dt>
                        <dd>{{ $block->chain_network ?? 'Not configured' }}</dd>
                    </div>
                    <div>
                        <dt>Chain Status</dt>
                        <dd>{{ Str::headline($verification['on_chain_status']) }}</dd>
                    </div>
                    @if ($block->chain_tx_hash)
                        <div>
                            <dt>Transaction Hash</dt>
                            <dd>{{ $block->chain_tx_hash }}</dd>
                        </div>
                    @endif
                    @if ($block->chain_explorer_url)
                        <div>
                            <dt>Explorer</dt>
                            <dd><a href="{{ $block->chain_explorer_url }}" target="_blank" rel="noreferrer">{{ $block->chain_explorer_url }}</a></dd>
                        </div>
                    @endif
                    @if ($verification['on_chain_error'])
                        <div>
                            <dt>Blockchain Message</dt>
                            <dd>{{ $verification['on_chain_error'] }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Issued At</dt>
                        <dd>{{ $block->issued_at->format('F j, Y H:i:s') }}</dd>
                    </div>
                </dl>

                <div class="verification-checks">
                    <span class="{{ $verification['payload_hash_matches'] ? 'pass' : 'fail' }}">Payload hash</span>
                    <span class="{{ $verification['block_hash_matches'] ? 'pass' : 'fail' }}">Block hash</span>
                    <span class="{{ $verification['previous_hash_matches'] ? 'pass' : 'fail' }}">Previous block</span>
                    <span class="{{ $verification['on_chain'] ? 'pass' : 'fail' }}">On-chain transaction</span>
                </div>

                <dl>
                    @forelse ($credential->events as $event)
                        <div>
                            <dt>{{ Str::headline($event->type) }}</dt>
                            <dd>{{ $event->occurred_at->format('F j, Y H:i:s') }}</dd>
                        </div>
                    @empty
                        <div>
                            <dt>Event History</dt>
                            <dd>No credential events recorded yet.</dd>
                        </div>
                    @endforelse
                </dl>
            </section>
        </main>
    </div>
</body>
</html>
