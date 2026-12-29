<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $heading }}</title>
    <style>
        @media only screen and (max-width: 600px) {
            .email-container { width: 100% !important; border-radius: 10px !important; }
            .email-pad { padding: 22px 20px !important; }
            .email-btn { display: block !important; width: 100% !important; box-sizing: border-box; text-align: center !important; }
        }
    </style>
</head>
@php
    $brandName = $branding['brand_name'] ?? 'CampusDrop';
    $logoUrl = $branding['logo_url'] ?? null;
    if (!empty($logoUrl) && preg_match('~^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/~i', (string) $logoUrl)) {
        $logoUrl = null;
    }
    $isLocalAction = !empty($actionUrl) && preg_match('~^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/~i', (string) $actionUrl);
@endphp
<body style="margin:0; padding:0; background-color:#F8FAFC; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#111827;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F8FAFC; padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" class="email-container" width="580" cellpadding="0" cellspacing="0" border="0" style="max-width:580px; width:100%; background-color:#FFFFFF; border:1px solid #E5E7EB; border-radius:12px; overflow:hidden;">
                    <!-- Clean Minimalist White Brand Header -->
                    <tr>
                        <td bgcolor="#FFFFFF" style="background-color:#FFFFFF; border-bottom:1px solid #E5E7EB; padding:22px 32px; text-align:left;" class="email-pad">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        @if(!empty($logoUrl))
                                            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" height="28" style="display:inline-block; vertical-align:middle; max-height:28px; margin-right:10px; border-radius:50%;">
                                        @endif
                                        <span style="color:#111827; font-size:19px; font-weight:800; letter-spacing:-0.02em; vertical-align:middle;">{{ $brandName }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td class="email-pad" style="padding:32px; background-color:#FFFFFF;">
                            <h1 style="margin:0 0 18px 0; font-size:21px; line-height:1.35; font-weight:800; color:#111827;">
                                {!! $heading !!}
                            </h1>

                            <div style="font-size:14px; line-height:1.75; color:#374151; word-break:break-word;">
                                {!! $bodyHtml !!}
                            </div>

                            @if(!empty($otpCode))
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0 18px 0;">
                                    <tr>
                                        <td align="center" style="background-color:#F9FAFB; border:1px solid #D1D5DB; border-radius:10px; padding:18px 16px;">
                                            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; color:#6B7280; margin-bottom:6px;">
                                                One-Time Verification Code (OTP)
                                            </div>
                                            <div style="font-family:'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size:32px; font-weight:800; letter-spacing:8px; color:#111827;">
                                                {{ $otpCode }}
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @if(!empty($buttonText) && !empty($actionUrl) && !$isLocalAction)
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:26px;">
                                    <tr>
                                        <td>
                                            <a href="{{ $actionUrl }}" target="_blank" class="email-btn"
                                               style="display:inline-block; padding:12px 26px; background-color:#111827; color:#FFFFFF !important; text-decoration:none; font-size:14px; font-weight:700; border-radius:8px;">
                                                {{ $buttonText }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin:14px 0 0 0; font-size:11px; color:#6B7280; word-break:break-all;">
                                    Direct link: <a href="{{ $actionUrl }}" style="color:#111827; text-decoration:underline;">{{ $actionUrl }}</a>
                                </p>
                            @endif
                        </td>
                    </tr>

                    <!-- Clean Minimalist White Footer -->
                    <tr>
                        <td style="background-color:#FFFFFF; border-top:1px solid #E5E7EB; padding:18px 32px; font-size:12px; line-height:1.5; color:#6B7280; text-align:center;">
                            @if(!empty($footerHtml))
                                <div>{!! $footerHtml !!}</div>
                            @endif
                            <div style="margin-top:6px; font-size:11px; color:#9CA3AF;">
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
