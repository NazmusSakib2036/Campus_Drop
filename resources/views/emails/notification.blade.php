<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $heading }}</title>
    <style>
        @media only screen and (max-width: 600px) {
            .email-container { width: 100% !important; border-radius: 12px !important; }
            .email-pad { padding: 20px !important; }
            .email-btn { display: block !important; width: 100% !important; box-sizing: border-box; text-align: center !important; }
        }
    </style>
</head>
@php
    $brandName = $branding['brand_name'] ?? 'CampusDrop';
    $primary = $branding['primary_color'] ?? '#7C3AED';
    $accent = $branding['accent_color'] ?? '#06B6D4';
    $logoUrl = $branding['logo_url'] ?? null;
    if (!empty($logoUrl) && preg_match('~^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/~i', (string) $logoUrl)) {
        $logoUrl = null;
    }
    $isLocalAction = !empty($actionUrl) && preg_match('~^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/~i', (string) $actionUrl);
@endphp
<body style="margin:0; padding:0; background-color:#F1F5F9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0F172A;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F1F5F9; padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" class="email-container" width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; width:100%; background-color:#FFFFFF; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; box-shadow:0 6px 24px rgba(15,23,42,0.06);">
                    <!-- Brand Header -->
                    <tr>
                        <td bgcolor="{{ $primary }}" style="background-color:{{ $primary }}; background-image:linear-gradient(135deg, {{ $primary }}, {{ $accent }}); padding:24px 32px; text-align:left;" class="email-pad">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        @if(!empty($logoUrl))
                                            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" height="32" style="display:inline-block; vertical-align:middle; max-height:32px; margin-right:10px; border-radius:6px; background:#FFFFFF; padding:3px;">
                                        @endif
                                        <span style="color:#FFFFFF; font-size:20px; font-weight:800; letter-spacing:-0.02em; vertical-align:middle;">{{ $brandName }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td class="email-pad" style="padding:32px;">
                            <h1 style="margin:0 0 18px 0; font-size:22px; line-height:1.3; font-weight:800; color:#0F172A;">
                                {!! $heading !!}
                            </h1>

                            <div style="font-size:14px; line-height:1.7; color:#334155; word-break:break-word;">
                                {!! $bodyHtml !!}
                            </div>

                            @if(!empty($buttonText) && !empty($actionUrl) && !$isLocalAction)
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
                                    <tr>
                                        <td>
                                            <a href="{{ $actionUrl }}" target="_blank" class="email-btn"
                                               style="display:inline-block; padding:13px 26px; background-color:{{ $primary }}; color:#FFFFFF !important; text-decoration:none; font-size:14px; font-weight:700; border-radius:10px;">
                                                {{ $buttonText }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin:14px 0 0 0; font-size:11px; color:#64748B; word-break:break-all;">
                                    Direct link: <a href="{{ $actionUrl }}" style="color:{{ $primary }}; text-decoration:underline;">{{ $actionUrl }}</a>
                                </p>
                            @endif
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#F8FAFC; border-top:1px solid #E2E8F0; padding:18px 32px; font-size:12px; line-height:1.5; color:#64748B; text-align:center;">
                            @if(!empty($footerHtml))
                                <div>{!! $footerHtml !!}</div>
                            @endif
                            <div style="margin-top:6px; font-size:11px; color:#94A3B8;">
                                &copy; {{ date('Y') }} {{ $brandName }}. This is a transactional notification about your account or order.
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
