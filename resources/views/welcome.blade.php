<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Credentials', 'account' => $account])

        <main class="workspace">
            <section class="page-head">
                <div>
                    <p class="section-kicker">
                        <span class="page-icon">
                            <img src="{{ asset('flow-assets/checklist.png') }}" alt="" aria-hidden="true">
                        </span>
                        Credentials
                    </p>
                    <h1>Manage issued certificates</h1>
                </div>
                <div class="head-actions">
                    <a class="ghost-btn" href="#spreadsheet">Update Spreadsheet</a>
                    <a class="danger-btn" href="{{ route('credentials.create') }}">Create Credentials</a>
                </div>
            </section>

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

            <form class="filter-row" action="{{ route('credentials.index') }}" method="GET" aria-label="Credential filters">
                <label class="search-field">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="6"/>
                        <path d="m16 16 4 4"/>
                    </svg>
                    <input id="credential-search" name="q" type="search" value="{{ $activeFilters['q'] ?? '' }}" placeholder="Search for a name, email, or ID..." />
                </label>
                <select name="group">
                    <option value="">Groups</option>
                    @foreach ($filterGroups as $group)
                        <option value="{{ $group->id }}" @selected(($activeFilters['group'] ?? '') == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
                <select name="status">
                    <option value="">Status</option>
                    @foreach (['Issued', 'Recipient confirmed', 'Private link', 'LinkedIn ready', 'Opened'] as $status)
                        <option value="{{ $status }}" @selected(($activeFilters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <select name="issue_date">
                    <option value="">Issue date: All Time</option>
                    <option value="last_7_days" @selected(($activeFilters['issue_date'] ?? '') === 'last_7_days')>Last 7 days</option>
                    <option value="last_30_days" @selected(($activeFilters['issue_date'] ?? '') === 'last_30_days')>Last 30 days</option>
                    <option value="this_year" @selected(($activeFilters['issue_date'] ?? '') === 'this_year')>This year</option>
                </select>
                <select name="expiry">
                    <option value="">Expiry</option>
                    <option value="has_expiry" @selected(($activeFilters['expiry'] ?? '') === 'has_expiry')>Has expiry date</option>
                    <option value="no_expiry" @selected(($activeFilters['expiry'] ?? '') === 'no_expiry')>No expiry date</option>
                </select>
                <button type="submit">Apply</button>
                <a class="reset-filter" href="{{ route('credentials.index') }}">Reset</a>
            </form>

            <section class="list-toolbar">
                <p>Viewing {{ $pagination['from'] }} - {{ $pagination['to'] }} of {{ $pagination['total'] }} Credentials</p>
                <div class="pager">
                    <span>Page {{ $pagination['current_page'] }} of {{ $pagination['last_page'] }}</span>
                    <a href="{{ $credentials->previousPageUrl() ?? '#' }}" aria-label="Previous page">‹</a>
                    <a href="{{ $credentials->nextPageUrl() ?? '#' }}" aria-label="Next page">›</a>
                </div>
            </section>

            <form action="{{ route('credentials.bulk') }}" method="POST" data-bulk-form>
                @csrf
                <section class="bulk-actions" aria-label="Bulk credential actions">
                    <strong><span data-selected-count>0</span> Selected credentials</strong>
                    <button name="action" value="publish" type="submit">Publish</button>
                    <button name="action" value="expiry" type="submit">Set Expiry Date</button>
                    <button name="action" value="resend" type="submit">Resend Email</button>
                    <select name="target_group_id" aria-label="Target group for move action">
                        <option value="">Move to group</option>
                        @foreach ($filterGroups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }}</option>
                        @endforeach
                    </select>
                    <button name="action" value="move" type="submit">Move credentials</button>
                    <button name="action" value="export" type="submit">Export</button>
                    <button class="soft-danger" name="action" value="delete" type="submit" data-confirm="Delete selected credentials?">Delete</button>
                </section>

                <section class="data-panel">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" aria-label="Select all credentials" data-select-all></th>
                            <th>Credential ID</th>
                            <th>Status</th>
                            <th>Recipient</th>
                            <th>Group</th>
                            <th>Issue Date</th>
                            <th>Expiry Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($credentials as $credential)
                            <tr>
                                <td><input name="selected[]" value="{{ $credential['id'] }}" type="checkbox" aria-label="Select credential {{ $credential['id'] }}" data-select-row></td>
                                <td><a class="id-link" href="{{ route('credentials.show', $credential['id']) }}">{{ $credential['id'] }}</a></td>
                                <td>
                                    <div class="status-icons" aria-label="{{ implode(', ', $credential['status']) }}">
                                        @foreach (['Issued', 'Recipient confirmed', 'Private link', 'LinkedIn ready', 'Opened'] as $status)
                                            <span class="{{ in_array($status, $credential['status'], true) ? 'status-blue' : '' }}"></span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <div class="recipient">
                                        <span>{{ $credential['recipient_initials'] }}</span>
                                        <div>
                                            <strong>{{ $credential['recipient_name'] }}</strong>
                                            <small>{{ Str::limit($credential['recipient_email'], 31) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a class="course-link" href="#">{{ $credential['group_identifier'] }}</a>
                                    <small class="group-name">{{ $credential['group_name'] }}</small>
                                </td>
                                <td>{{ $credential['issue_date'] }}</td>
                                <td>{{ $credential['expiry_date'] ?? '−' }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('credentials.show', $credential['id']) }}">Open</a>
                                        <button class="dots" name="selected[]" value="{{ $credential['id'] }}" type="submit" aria-label="Export this credential" formaction="{{ route('credentials.bulk') }}" data-action-value="export">⋮</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </section>
            </form>

            <section class="flow-grid">
                <article class="guide-panel">
                    <div class="guide-title">
                        <span>i</span>
                        <h2>Quick guide to update your spreadsheet</h2>
                    </div>
                    <div class="guide-steps">
                        <div>
                            <p>1. Get your Credentials IDs ready to add to your spreadsheet.</p>
                            <button type="button" data-focus="#credential-search">Browse Credentials ↗</button>
                        </div>
                        <div>
                            <p>2. Use the template which includes Credential ID and required fields.</p>
                            <a class="guide-button" href="{{ route('credentials.template') }}">Download Spreadsheet Template ⇩</a>
                        </div>
                        <div>
                            <p>3. Confirm your custom attributes list before updating records.</p>
                            <a class="guide-button" href="{{ route('credentials.index', ['expiry' => 'has_expiry']) }}">Browse Custom Attributes ↗</a>
                        </div>
                    </div>
                </article>

                <form id="spreadsheet" class="upload-panel" action="{{ route('credentials.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="upload-icon">
                        <img src="{{ asset('flow-assets/letter.png') }}" alt="" aria-hidden="true">
                    </div>
                    <h2>Upload a spreadsheet of your recipients’ info from your computer</h2>
                    <p>We accept {{ $spreadsheet['accepted_formats'] }}. Max file size: {{ $spreadsheet['max_size'] }}</p>
                    <label class="danger-btn upload-button">
                        Upload Spreadsheet ⇧
                        <input name="spreadsheet" type="file" accept=".csv,.txt,.xls,.xlsx" data-auto-submit hidden>
                    </label>
                    <span class="or-text">Or</span>
                    <a class="ghost-btn" href="{{ route('credentials.template') }}">Download Spreadsheet Template ⇩</a>
                </form>
            </section>
        </main>

        <aside id="create-credential-modal" class="floating-modal" aria-label="Create credentials dialog preview" hidden>
            <div class="modal-head">
                <strong>Create Credentials</strong>
                <button type="button" aria-label="Close preview modal" data-modal-close>×</button>
            </div>
            <p>Select the group you would like to create credentials for</p>
            <label class="search-field">
                <input type="search" placeholder="Search for group identifier or display name..." data-group-search />
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="6"/>
                    <path d="m16 16 4 4"/>
                </svg>
            </label>
            <div class="group-results">
                <table>
                    <thead>
                        <tr>
                            <th>Group ID</th>
                            <th>Group Identifier</th>
                            <th>Group Name</th>
                            <th>Credentials</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $group)
                            <tr data-group-row>
                                <td>{{ $group['id'] }}</td>
                                <td>{{ $group['identifier'] }}</td>
                                <td>{{ $group['name'] }}</td>
                                <td>{{ $group['credentials'] }}</td>
                                <td><a class="id-link" href="{{ route('credentials.index', ['group' => $filterGroups->firstWhere('identifier', $group['identifier'])?->id]) }}">Select</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </aside>
    </div>
</body>
</html>
