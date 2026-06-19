@php
    $nav = [
        'Groups' => route('groups.index'),
        'Designs' => route('designs.index'),
        'Credentials' => route('credentials.index'),
        'Collections' => route('collections.index'),
        'Pathways' => route('pathways.index'),
        'Emails' => route('emails.index'),
        'Analytics' => route('analytics.index'),
        'Integrations' => route('integrations.index'),
    ];
    $activePage ??= 'Credentials';
    $account ??= ['institution' => 'ICE-Institute', 'name' => 'Fitria'];
@endphp

<header class="topbar">
    <a class="brand" href="{{ route('credentials.index') }}" aria-label="E-Certificate home">
        <span class="brand-mark">
            <img src="{{ asset('flow-assets/home-angle.svg') }}" alt="" aria-hidden="true">
        </span>
        <span>E-Certificate</span>
    </a>

    <nav class="main-nav" aria-label="Primary navigation">
        @foreach ($nav as $label => $url)
            <a class="{{ $activePage === $label ? 'active' : '' }} {{ $label === 'Integrations' ? 'muted' : '' }}" href="{{ $url }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <div class="account-tools">
        <a href="{{ route('integrations.index') }}">Help</a>
        <button class="select-btn" type="button">{{ $account['institution'] }} <span>⌄</span></button>
        <button class="profile-btn" type="button" aria-label="Open profile">
            <span class="avatar-ring">{{ mb_substr($account['name'], 0, 1) }}</span>
            <strong>{{ $account['name'] }}</strong>
            <span>⌄</span>
        </button>
    </div>
</header>
