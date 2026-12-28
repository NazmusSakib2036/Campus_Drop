@php
    $isLocalAction = !empty($actionUrl) && preg_match('~^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/~i', (string) $actionUrl);
@endphp
{{ $heading }}

{{ $bodyText }}
@if(!empty($buttonText) && !empty($actionUrl) && !$isLocalAction)

{{ $buttonText }}: {{ $actionUrl }}
@endif

@if(!empty($footerText))
--
{{ $footerText }}
@endif
© {{ date('Y') }} {{ $branding['brand_name'] ?? 'CampusDrop' }}
