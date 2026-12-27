<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Your Email — CampusDrop</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;box-shadow:0 8px 24px rgba(15,23,42,0.06);">
                    <tr>
                        <td style="background:linear-gradient(135deg,#7c3aed,#4f46e5);padding:24px 28px;text-align:center;">
                            <div style="font-size:20px;font-weight:800;color:#ffffff;letter-spacing:-0.02em;">CampusDrop</div>
                            <div style="font-size:11px;color:#e0e7ff;letter-spacing:0.08em;text-transform:uppercase;margin-top:4px;">Customize Cloth Store</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 10px 0;font-size:19px;font-weight:800;color:#0f172a;">Verify your email address</h1>
                            <p style="margin:0 0 18px 0;font-size:14px;line-height:1.55;color:#475569;">
                                Hi {{ $user->name }},<br>
                                Enter the one-time 6-digit verification code below to activate your CampusDrop account:
                            </p>
                            <div style="background:#f8fafc;border:2px dashed #7c3aed;border-radius:12px;padding:18px;text-align:center;margin:0 0 18px 0;">
                                <span style="font-family:'Courier New',Courier,monospace;font-size:32px;font-weight:900;letter-spacing:8px;color:#5b21b6;">{{ $code }}</span>
                            </div>
                            <p style="margin:0 0 10px 0;font-size:13px;line-height:1.5;color:#475569;">
                                This code expires in <strong>{{ $expiresInMinutes }} minutes</strong> and can be entered up to 5 times.
                            </p>
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#94a3b8;">
                                If you did not create a CampusDrop account, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f8fafc;padding:14px 28px;text-align:center;font-size:11px;color:#94a3b8;border-top:1px solid #e2e8f0;">
                            &copy; {{ date('Y') }} CampusDrop &bull; Automated Verification Email
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
