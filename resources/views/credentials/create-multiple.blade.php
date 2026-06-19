<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Credentials - E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Credentials', 'account' => $account])

        <main class="workspace create-workspace">
            <section class="create-titlebar" aria-labelledby="create-title">
                <a class="back-link" href="{{ route('credentials.index') }}" aria-label="Back to credentials">
                    <span aria-hidden="true">‹</span>
                </a>
                <div>
                    <h1 id="create-title">Create Credentials For Multiple Groups</h1>
                    <p><span>Step 1 / 3</span> Upload Your Spreadsheet</p>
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

            <section class="spreadsheet-guide" aria-labelledby="guide-title">
                <div class="guide-title">
                    <span>i</span>
                    <h2 id="guide-title">Quick guide to update your spreadsheet</h2>
                </div>
                <div class="guide-steps">
                    <div>
                        <p>1. Get your Groups IDs ready to add to your spreadsheet. Click to browse these groups.</p>
                        <a class="guide-button" href="{{ route('groups.index') }}">Browse Groups</a>
                    </div>
                    <div>
                        <p>2. Use the template which includes Credentials ID and required fields, or use your own spreadsheet.</p>
                        <a class="guide-button" href="{{ route('credentials.template') }}">Download Spreadsheet Template ⇩</a>
                    </div>
                    <div>
                        <p>3. Access your custom attributes list to confirm you are adding or updating all the correct fields.</p>
                        <a class="guide-button" href="{{ route('credentials.index', ['expiry' => 'has_expiry']) }}">Browse Custom Attributes ↗</a>
                    </div>
                </div>
            </section>

            <p class="renewal-note">
                <span>i</span>
                <strong>You can use the update function to renew expired credentials.</strong>
                Note that each credential renewed may reduce your Recipient Credit by 1.
            </p>

            <form class="spreadsheet-dropzone" action="{{ route('credentials.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="upload-stack" aria-hidden="true">
                    <span></span>
                    <strong><img src="{{ asset('flow-assets/letter.png') }}" alt=""></strong>
                </div>
                <h2>Upload a spreadsheet of your recipients’ info from your computer</h2>
                <p>We accept most spreadsheet formats, ie: {{ $spreadsheet['accepted_formats'] }}. Max file size: {{ $spreadsheet['max_size'] }}</p>
                <label class="danger-btn upload-button">
                    Upload Spreadsheet ⇧
                    <input name="spreadsheet" type="file" accept=".csv,.txt,.xls,.xlsx" data-auto-submit hidden>
                </label>
                <span class="or-text">Or</span>
                <a class="ghost-btn" href="{{ route('credentials.template') }}">Download Spreadsheet Template ⇩</a>
            </form>
        </main>
    </div>
</body>
</html>
