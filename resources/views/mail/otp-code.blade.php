@php($action = $isRegistration ? 'verify your email address' : 'reset your password')
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
</head>
<body style="margin:0; padding:24px; background:#f4f4f5; font-family: -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color:#18181b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width:480px; background:#ffffff; border-radius:12px; padding:32px;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td>
                            <h1 style="margin:0 0 8px; font-size:20px;">{{ config('app.name') }}</h1>
                            <p style="margin:0 0 24px; color:#52525b; font-size:14px;">
                                Use the code below to {{ $action }}.
                            </p>

                            <div style="text-align:center; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:10px; padding:20px; margin-bottom:24px;">
                                <span style="font-size:34px; font-weight:700; letter-spacing:10px; color:#047857;">{{ $code }}</span>
                            </div>

                            <p style="margin:0 0 8px; color:#52525b; font-size:14px;">
                                This code expires in <strong>{{ $ttlMinutes }} minutes</strong>.
                            </p>
                            <p style="margin:0; color:#a1a1aa; font-size:13px;">
                                If you didn't request this, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
