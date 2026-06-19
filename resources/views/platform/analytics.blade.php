<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Analytics - E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Analytics'])

        @php
            $sectionUrl = fn (string $section): string => route('analytics.index', ['section' => $section]);
        @endphp

        <main class="insights-workspace">
            <section class="insights-head">
                <div class="insights-title">
                    <span aria-hidden="true"></span>
                    <h1>Insights</h1>
                </div>
                <a href="{{ $sectionUrl('recommendations') }}">View recommendations -></a>
            </section>

            <div class="insights-layout">
                <aside class="insights-sidebar" aria-label="Insights sections">
                    @foreach ($sections as $key => $label)
                        <a class="{{ $activeSection === $key ? 'active' : '' }} {{ $key === 'spotlight-directories' ? 'muted' : '' }}" href="{{ $sectionUrl($key) }}">
                            @if ($key === 'spotlight-directories')
                                <span>★</span>
                            @endif
                            {{ $label }}
                            @if ($key === 'marketing-roi')
                                <span>⌃</span>
                            @endif
                        </a>
                    @endforeach
                    <a href="{{ route('pathways.index') }}">Pathways</a>
                </aside>

                <section class="insights-panel">
                    <p class="insights-kicker">Insights</p>
                    <h2>{{ $activeSectionLabel }}</h2>

                    @if (session('status'))
                        <p class="status-message">{{ session('status') }}</p>
                    @endif

                    @if ($errors->any())
                        <div class="error-message">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if ($activeSection === 'overview')
                        <div class="insights-grid">
                            <article class="department-card">
                                <h3>Department Stats</h3>
                                <div class="department-stats">
                                    <span><strong>{{ $groups }}</strong>Groups</span>
                                    <span><strong>{{ $owners }}</strong>Credential Owners</span>
                                    <span><strong>{{ $designs }}</strong>Certificate Designs</span>
                                    <span><strong>{{ $confirmed }}</strong>Confirmed Recipients</span>
                                    <span><strong>{{ $privateLinks }}</strong>Private Links</span>
                                </div>
                            </article>

                            <article class="credits-card">
                                <div>
                                    <h3>Department Credits Left</h3>
                                    <strong>{{ number_format($creditsLeft) }}</strong>
                                    <p>{{ number_format($creditsUsed) }} used from {{ number_format($creditsTopUp) }} topped up credits</p>
                                    <form class="credit-topup-form" action="{{ route('credits.topup') }}" method="POST">
                                        @csrf
                                        <input name="quantity" type="number" min="1" max="100000" value="100" aria-label="Credit quantity">
                                        <button class="danger-btn" type="submit">Top Up</button>
                                    </form>
                                </div>
                                <span class="credits-icon">
                                    <img src="{{ asset('flow-assets/home-angle.svg') }}" alt="" aria-hidden="true">
                                </span>
                            </article>

                            <article class="activity-summary">
                                <header>
                                    <h3>Recipient Activity Summary <span>ⓘ</span></h3>
                                    <a href="{{ $sectionUrl('recipient-activity') }}">Recipient activity details ›</a>
                                </header>
                                <div class="summary-bars">
                                    @foreach ($activity as $item)
                                        <div class="summary-item {{ $item['tone'] }}" style="--height: {{ max(38, 52 + ($item['rate'] * 1.45)) }}px">
                                            <i></i>
                                            <strong>{{ $item['value'] }}</strong>
                                            <span>{{ $item['label'] }} · {{ $item['rate'] }}%</span>
                                        </div>
                                    @endforeach
                                </div>
                            </article>

                            <article class="influencer-card">
                                <header>
                                    <h3>Top 5 Influencers for the last 30 days</h3>
                                    <span>ⓘ</span>
                                </header>
                                <div class="influencer-table">
                                    <div class="influencer-heading">
                                        <span>Influencer</span>
                                        <span>Views</span>
                                    </div>
                                    @foreach ($influencers as $index => $influencer)
                                        <div class="influencer-row">
                                            <span>{{ $index + 1 }}</span>
                                            <b>{{ $influencer['initials'] }}</b>
                                            <div>
                                                <strong>{{ $influencer['name'] }}</strong>
                                                <small>{{ Str::limit($influencer['course'], 30) }}</small>
                                            </div>
                                            <em>{{ $influencer['views'] }}</em>
                                        </div>
                                    @endforeach
                                </div>
                                <a href="{{ route('credentials.index') }}">See the full list ›</a>
                            </article>
                        </div>

                        <div class="insights-article-grid">
                            <article>
                                <div>
                                    <span>Group Performance</span>
                                    <h3>Top groups by issued credentials</h3>
                                    <div class="real-bars">
                                        @foreach ($groupPerformance as $group)
                                            <p style="--bar: {{ max(4, $group['rate']) }}%">
                                                <strong>{{ $group['name'] }}</strong>
                                                <span>{{ $group['credentials'] }} credentials · {{ $group['rate'] }}%</span>
                                            </p>
                                        @endforeach
                                    </div>
                                </div>
                                <i class="article-icon people"></i>
                            </article>
                            <article>
                                <div>
                                    <span>Credit Ledger</span>
                                    <h3>Credit is counted per issued credential.</h3>
                                    <div class="credit-ledger">
                                        @foreach ($creditTransactions as $transaction)
                                            <p>
                                                <strong>{{ $transaction->quantity > 0 ? '+' : '' }}{{ $transaction->quantity }}</strong>
                                                <span>{{ $transaction->description }}</span>
                                                <small>{{ $transaction->created_at->format('M j, Y H:i') }}</small>
                                            </p>
                                        @endforeach
                                    </div>
                                </div>
                                <i class="article-icon funnel"></i>
                            </article>
                        </div>
                    @endif

                    @if ($activeSection === 'recipient-activity')
                        <div class="analytics-section-grid">
                            @foreach ($activity as $item)
                                <article class="analytics-detail-card">
                                    <span>{{ $item['label'] }}</span>
                                    <strong>{{ number_format($item['value']) }}</strong>
                                    <div class="detail-meter" style="--bar: {{ $item['rate'] }}%"></div>
                                    <small>{{ $item['rate'] }}% of issued credentials</small>
                                </article>
                            @endforeach
                        </div>
                        <article class="analytics-table-card">
                            <header>
                                <h3>Recent recipient activity</h3>
                                <a href="{{ route('credentials.index') }}">Open credentials</a>
                            </header>
                            @foreach ($influencers as $influencer)
                                <div class="analytics-row">
                                    <b>{{ $influencer['initials'] }}</b>
                                    <span>{{ $influencer['name'] }}</span>
                                    <small>{{ $influencer['course'] }}</small>
                                    <em>{{ $influencer['views'] }} tracked actions</em>
                                </div>
                            @endforeach
                        </article>
                    @endif

                    @if ($activeSection === 'engagement')
                        <div class="metric-grid">
                            <article><span>{{ $openRate }}%</span><strong>Open Rate</strong></article>
                            <article><span>{{ $shareRate }}%</span><strong>Share Ready Rate</strong></article>
                            <article><span>{{ number_format($uniqueViews) }}</span><strong>Unique Engagement Signals</strong></article>
                        </div>
                        <article class="analytics-panel">
                            <h2>Engagement by group</h2>
                            <div class="activity-bars">
                                @foreach ($groupPerformance as $group)
                                    <span style="--bar: {{ max(4, $group['rate']) }}%">{{ $group['name'] }} · {{ $group['credentials'] }} credentials</span>
                                @endforeach
                            </div>
                        </article>
                    @endif

                    @if ($activeSection === 'spotlight-directories')
                        <div class="insights-article-grid">
                            @foreach ($groupPerformance as $group)
                                <article>
                                    <div>
                                        <span>Directory Candidate</span>
                                        <h3>{{ $group['name'] }}</h3>
                                        <p>{{ $group['credentials'] }} issued credentials. Share this group as a public collection when the credential count is ready.</p>
                                        <a href="{{ route('collections.index') }}">Open collections ›</a>
                                    </div>
                                    <i class="article-icon people"></i>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if ($activeSection === 'recommendations')
                        <div class="recommendation-list">
                            @foreach ($recommendations as $recommendation)
                                <article>
                                    <div>
                                        <span>Recommendation</span>
                                        <h3>{{ $recommendation['title'] }}</h3>
                                        <p>{{ $recommendation['description'] }}</p>
                                    </div>
                                    <a href="{{ $recommendation['url'] }}">{{ $recommendation['action'] }} ›</a>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if ($activeSection === 'marketing-roi')
                        <div class="analytics-section-grid">
                            <article class="analytics-detail-card">
                                <span>Credits Top Up</span>
                                <strong>{{ number_format($creditsTopUp) }}</strong>
                                <small>Total available credit purchased or seeded</small>
                            </article>
                            <article class="analytics-detail-card">
                                <span>Credits Used</span>
                                <strong>{{ number_format($creditsUsed) }}</strong>
                                <small>1 credit consumed per issued credential</small>
                            </article>
                            <article class="analytics-detail-card">
                                <span>Credits Left</span>
                                <strong>{{ number_format($creditsLeft) }}</strong>
                                <small>Balance available for the next issuing batch</small>
                            </article>
                        </div>
                        <article class="analytics-table-card">
                            <header>
                                <h3>Credit transactions</h3>
                                <a href="{{ route('credentials.create') }}">Create credentials</a>
                            </header>
                            @foreach ($creditTransactions as $transaction)
                                <div class="analytics-row">
                                    <b>{{ $transaction->quantity > 0 ? '+' : '' }}{{ $transaction->quantity }}</b>
                                    <span>{{ $transaction->description }}</span>
                                    <small>{{ Str::headline($transaction->type) }}</small>
                                    <em>{{ $transaction->created_at->format('M j, Y H:i') }}</em>
                                </div>
                            @endforeach
                        </article>
                    @endif

                    @if ($activeSection === 'logs')
                        <article class="analytics-table-card">
                            <header>
                                <h3>Credential event logs</h3>
                                <a href="{{ route('credentials.index') }}">Open credentials</a>
                            </header>
                            @forelse ($logs as $log)
                                <div class="analytics-row">
                                    <b>{{ Str::substr(Str::headline($log->type), 0, 2) }}</b>
                                    <span>{{ Str::headline($log->type) }}</span>
                                    <small>{{ $log->credential?->external_id ?? 'System event' }}</small>
                                    <em>{{ $log->occurred_at?->format('M j, Y H:i') }}</em>
                                </div>
                            @empty
                                <p class="empty-state">No credential events have been recorded yet.</p>
                            @endforelse
                        </article>
                    @endif
                </section>
            </div>
        </main>
    </div>
</body>
</html>
