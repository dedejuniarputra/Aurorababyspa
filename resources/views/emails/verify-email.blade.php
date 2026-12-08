<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Alamat Email</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f0f9ff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f0f9ff; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 520px; background-color: #ffffff; border: 1px solid #bae6fd; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 16px rgba(14, 165, 233, 0.08);">
                    <tr>
                        <td style="height: 6px; background-color: #fda4af; font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td align="center" style="padding: 28px 32px 16px 32px; border-bottom: 1px solid #e0f2fe;">
                            <div style="font-size: 22px; font-weight: 800; color: #0284c7; letter-spacing: 0.3px;">
                                Aurora Baby Mom Spa
                            </div>
                            <div style="margin-top: 4px; font-size: 12px; font-weight: 600; color: #e11d48; letter-spacing: 0.5px;">
                                Mom, Kids &amp; Baby Spa Lampung
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 28px 32px 24px 32px;">
                            <h1 style="margin: 0 0 12px 0; font-size: 18px; font-weight: 700; color: #0f172a;">
                                Halo, {{ $name }}!
                            </h1>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Terima kasih telah mendaftar di Aurora Baby Spa. Klik tombol di bawah ini untuk memverifikasi alamat email dan mengaktifkan akun Anda:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 24px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $verificationUrl }}" target="_blank" rel="noopener noreferrer" style="display: inline-block; background-color: #0284c7; color: #ffffff; font-size: 14px; font-weight: 700; text-decoration: none; padding: 13px 28px; border-radius: 10px;">
                                            Verifikasi Email Sekarang
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 20px 0;">
                                <tr>
                                    <td style="background-color: #fff1f2; border-left: 4px solid #fb7185; border-radius: 6px; padding: 12px 14px; font-size: 13px; line-height: 1.5; color: #881337;">
                                        Link aktivasi ini berlaku selama <strong>60 menit</strong>. Jika Anda tidak merasa mendaftar akun, silakan abaikan email ini.
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 6px 0; font-size: 12px; line-height: 1.5; color: #64748b;">
                                Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin: 0; font-size: 12px; line-height: 1.5; word-break: break-all;">
                                <a href="{{ $verificationUrl }}" style="color: #0284c7; text-decoration: underline;">{{ $verificationUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding: 18px 32px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; line-height: 1.5; color: #94a3b8;">
                            Salam hangat, <strong style="color: #475569;">Aurora Baby Spa</strong><br>
                            Email ini dikirim otomatis, mohon untuk tidak membalas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

