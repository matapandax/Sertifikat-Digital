<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Credential {{ $credential->external_id }}</title>
    @include('partials.assets')
</head>
<body>
    @php
        $initials = Str::of($credential->recipient_name)
            ->explode(' ')
            ->filter()
            ->map(fn (string $name): string => Str::substr($name, 0, 1))
            ->take(2)
            ->implode('');
        $shareUrl = route('credentials.show', $credential);
        $verifyUrl = route('credentials.verify', $publicVerification->verification_key);
        $issueDate = $credential->issue_date?->format('F j, Y') ?? 'Not set';
        $expiryDate = $credential->expiry_date?->format('F j, Y') ?? 'Does not expire';
        $programTitle = Str::upper($credential->group->name);
        $courseCode = Str::after($credential->group->identifier, 'course-v1:') ?: $credential->group->identifier;
    @endphp

    <div class="credential-public-shell">
        <header class="credential-preview-toolbar">
            <a href="{{ route('credentials.index') }}">‹ Close</a>
            <nav aria-label="Preview actions">
                <a href="mailto:{{ $credential->recipient_email }}">Email a Preview</a>
                <button type="button" data-copy-value="{{ $shareUrl }}">Share Preview</button>
            </nav>
        </header>

        <section class="credential-preview-banner">
            <h1>Default Preview</h1>
            <p>Preview credentials do not affect your allowance</p>
        </section>

        <header class="credential-public-nav">
            <a class="brand credential-public-brand" href="{{ route('credentials.index') }}" aria-label="Back to E-Certificate">
                <span class="brand-mark">
                    <img src="{{ asset('flow-assets/home-angle.svg') }}" alt="" aria-hidden="true">
                </span>
                <span>E-Certificate <small>Credential.net</small></span>
            </a>
            <nav aria-label="Credential navigation">
                <a href="{{ route('credentials.index', ['expiry' => 'has_expiry']) }}">Suggested Credentials</a>
                <a href="{{ route('credentials.index') }}">Sign in</a>
            </nav>
        </header>

        <main>
            <section class="credential-hero">
                <article class="public-certificate" aria-label="Certificate preview">
                    <img src="{{ asset('flow-assets/certificate-red-preview.png') }}" alt="Certificate preview for {{ $credential->recipient_name }}">
                </article>
            </section>

            <section class="credential-result">
                <article class="credential-main">
                    @if (session('status'))
                        <p class="status-message">{{ session('status') }}</p>
                    @endif

                    <div class="issuer-line">
                        <span class="issuer-mark"><img src="{{ asset('flow-assets/home-angle.svg') }}" alt="" aria-hidden="true"></span>
                        <a href="{{ route('credentials.index') }}">ICE Institute ↗</a>
                    </div>
                    <h2>{{ $credential->group->name }}</h2>
                    <div class="credential-actions" aria-label="Credential actions">
                        <a href="{{ route('credentials.export', ['q' => $credential->external_id]) }}">⌕ PDF</a>
                        <a href="mailto:{{ $credential->recipient_email }}"><img src="{{ asset('flow-assets/letter.png') }}" alt="" aria-hidden="true"> EMAIL</a>
                        <button type="button" data-copy-value='&lt;iframe src="{{ $shareUrl }}"&gt;&lt;/iframe&gt;'>EMBED</button>
                        <a href="{{ route('integrations.index') }}">ⓘ HELP</a>
                        <button type="button" data-copy-value="{{ $shareUrl }}">MORE⌄</button>
                    </div>
                    <a class="signin-line" href="{{ route('credentials.index') }}">Sign in to access more options</a>

                    <div class="recipient-public">
                        <span>{{ $initials }}</span>
                        <div>
                            <strong>{{ $credential->recipient_name }}</strong>
                            <a href="{{ route('credentials.index', ['q' => $credential->recipient_email]) }}">View All Credentials</a>
                        </div>
                    </div>

                    <dl class="credential-facts">
                        <div>
                            <dt>{{ Str::upper($courseCode) }}</dt>
                            <dd>{{ $credential->group->identifier }}</dd>
                        </div>
                        <div>
                            <dt>Issued On</dt>
                            <dd>{{ $issueDate }}</dd>
                        </div>
                        <div>
                            <dt>Expires On</dt>
                            <dd>{{ $expiryDate }}</dd>
                        </div>
                        <div>
                            <dt>Credential ID</dt>
                            <dd>{{ $credential->external_id }}</dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd>{{ implode(', ', $credential->status ?? []) }}</dd>
                        </div>
                    </dl>
                </article>

                <aside class="credential-sidebar" aria-label="Credential sidebar">
                    <section class="share-card">
                        <div>
                            <h3>Share Credential</h3>
                            <p>Show this credential on your social network</p>
                        </div>
                        <span class="ribbon-badge"><img src="{{ asset('flow-assets/medal-ribbon-star.png') }}" alt="" aria-hidden="true"></span>
                        <div class="share-buttons">
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}"><img src="{{ asset('flow-assets/facebook.png') }}" alt="Facebook"></a>
                            <a href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}"><img src="{{ asset('flow-assets/twitter.png') }}" alt="Twitter"></a>
                            <a href="https://api.whatsapp.com/send?text={{ urlencode($shareUrl) }}"><img src="{{ asset('flow-assets/whatsapp.png') }}" alt="WhatsApp"></a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($shareUrl) }}"><img src="{{ asset('flow-assets/linkedin.png') }}" alt="LinkedIn"></a>
                            <button type="button" data-copy-value="{{ $shareUrl }}">⋮</button>
                        </div>
                    </section>

                    <section class="verification-card">
                        <h3>Credential Verification</h3>
                        <p><span><img src="{{ asset('flow-assets/check-square.svg') }}" alt="" aria-hidden="true"></span> Status: <strong>{{ Str::headline($publicVerification->status) }}</strong></p>
                        <a href="{{ $verifyUrl }}">Verify Credential</a>
                    </section>

                    <section class="blockchain-card">
                        <h3>Blockchain Proof</h3>
                        <p class="{{ $verification['valid'] && $verification['on_chain'] ? 'valid' : 'invalid' }}">
                            @if ($verification['valid'] && $verification['on_chain'])
                                Verified on-chain
                            @elseif ($verification['valid'])
                                Proof ready, waiting for blockchain anchoring
                            @else
                                Ledger verification failed
                            @endif
                        </p>
                        <dl>
                            <div>
                                <dt>Block</dt>
                                <dd>#{{ $block->block_index }}</dd>
                            </div>
                            <div>
                                <dt>Certificate Hash</dt>
                                <dd>{{ Str::limit($block->payload_hash, 18, '') }}...</dd>
                            </div>
                            <div>
                                <dt>Block Hash</dt>
                                <dd>{{ Str::limit($block->block_hash, 18, '') }}...</dd>
                            </div>
                            <div>
                                <dt>Chain Status</dt>
                                <dd>{{ Str::headline($verification['on_chain_status']) }}</dd>
                            </div>
                            @if ($block->chain_tx_hash)
                                <div>
                                    <dt>Transaction</dt>
                                    <dd>{{ Str::limit($block->chain_tx_hash, 18, '') }}...</dd>
                                </div>
                            @endif
                        </dl>
                        @if ($block->chain_explorer_url)
                            <a href="{{ $block->chain_explorer_url }}" target="_blank" rel="noreferrer">View On Explorer</a>
                        @endif
                        <a href="{{ $verifyUrl }}">Open Credential Verification</a>
                        <a href="{{ route('credentials.verify.blockchain', $block->block_hash) }}">Open Blockchain Proof</a>
                    </section>

                    <section class="issuer-card">
                        <h3>More about the Issuer</h3>
                        <div class="issuer-mini">
                            <span class="issuer-mark"><img src="{{ asset('flow-assets/home-angle.svg') }}" alt="" aria-hidden="true"></span>
                            <strong>ICE Institute</strong>
                        </div>
                        <a href="{{ route('credentials.index') }}">Visit Issuer Website ↗</a>
                        <small>More credentials from the Issuer</small>
                        <a href="{{ route('credentials.index') }}">View All Credentials →</a>
                    </section>
                </aside>
            </section>
        </main>

        <footer class="credential-footer">
            <a class="brand credential-public-brand" href="{{ route('credentials.index') }}">
                <span class="brand-mark">
                    <img src="{{ asset('flow-assets/home-angle.svg') }}" alt="" aria-hidden="true">
                </span>
                <span>E-Certificate</span>
            </a>
            <nav aria-label="Footer navigation">
                <a href="{{ route('credentials.index') }}">Issue Credentials</a>
                <a href="{{ route('credentials.index') }}">Credential Recipients</a>
                <a href="{{ route('integrations.index') }}">Terms of Service</a>
                <a href="{{ route('integrations.index') }}">Privacy Policy</a>
                <a href="{{ route('integrations.index') }}">Accessibility</a>
                <a href="{{ route('integrations.index') }}">Site Map</a>
            </nav>
        </footer>
    </div>
</body>
</html>
