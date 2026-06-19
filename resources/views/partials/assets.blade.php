@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <style>
        {!! file_get_contents(resource_path('css/app.css')) !!}
    </style>
    <script defer>
        {!! file_get_contents(resource_path('js/app.js')) !!}
    </script>
@endif
