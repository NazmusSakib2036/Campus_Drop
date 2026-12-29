<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Your Email — CampusDrop</title>
</head>
<body style="margin:0;padding:0;background-color:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 12px;background-color:#F8FAFC;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background:#FFFFFF;border-radius:12px;border:1px solid #E5E7EB;overflow:hidden;">
                    <tr>
                        <td style="background-color:#FFFFFF;border-bottom:1px solid #E5E7EB;padding:22px 32px;text-align:left;">
                            <div style="font-size:19px;font-weight:800;color:#111827;letter-spacing:-0.02em;">CampusDrop</div>
                            <div style="font-size:11px;color:#6B7280;letter-spacing:0.06em;text-transform:uppercase;margin-top:2px;">Customize Cloth Store</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;background-color:#FFFFFF;">
                            <h1 style="margin:0 0 12px 0;font-size:20px;font-weight:800;color:#111827;">Verify your email address</h1>
                            <p style="margin:0 0 20px 0;font-size:14px;line-height:1.65;color:#374151;">
                                Hi {{ $user->name }},<br>
                                Enter the one-time 6-digit verification code below to activate your CampusDrop account:
                            </p>
                            <div style="background:#F9FAFB;border:1px solid #D1D5DB;border-radius:10px;padding:18px;text-align:center;margin:0 0 20px 0;">
                                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:#6B7280;margin-bottom:6px;">
                                    One-Time Verification Code (OTP)
                                </div>
                                <span style="font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:32px;font-weight:800;letter-spacing:8px;color:#111827;">{{ $code }}</span>
                            </div>
                            <p style="margin:0 0 10px 0;font-size:13px;line-height:1.55;color:#374151;">
                                This code expires in <strong>{{ $expiresInMinutes }} minutes</strong> and can be entered up to 5 times.
                            </p>
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#6B7280;">
                                If you did not create a CampusDrop account, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#FFFFFF;padding:16px 32px;text-align:center;font-size:11px;color:#9CA3AF;border-top:1px solid #E5E7EB;">
                            &copy; {{ date('Y') }} CampusDrop &bull; Automated Verification Email
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
