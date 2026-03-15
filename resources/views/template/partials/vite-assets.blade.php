@php
    $cssEntry = $cssEntry ?? 'resources/css/template.css';
    $manifest = null;
    $buildDir = public_path('build/manifest.json');
    if (file_exists($buildDir)) {
        $manifest = json_decode(file_get_contents($buildDir), true);
    }
@endphp
@if($manifest && isset($manifest[$cssEntry]))
    @php $cssPath = asset('build/' . $manifest[$cssEntry]['file']); @endphp
    <link rel="stylesheet" href="{{ $cssPath }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ $cssPath }}"></noscript>
    @if(isset($manifest['resources/js/template.js']))
        @php $jsPath = asset('build/' . $manifest['resources/js/template.js']['file']); @endphp
        <script type="module" src="{{ $jsPath }}"></script>
    @endif
@else
    @vite([$cssEntry, 'resources/js/template.js'])
@endif
