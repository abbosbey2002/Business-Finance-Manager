<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('auth::messages.magic_link.email_subject', ['app' => config('app.name')]) }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:40px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;padding:40px 32px;">
                    <tr>
                        <td>
                            <p style="margin:0 0 16px;color:#465fff;font-weight:600;letter-spacing:.04em;">
                                {{ config('app.name') }}
                            </p>
                            <h1 style="margin:0 0 8px;font-size:24px;color:#101828;">
                                {{ __('auth::messages.magic_link.email_heading', ['name' => $userName]) }}
                            </h1>
                            <p style="margin:0 0 24px;color:#475467;font-size:15px;line-height:1.6;">
                                {{ __('auth::messages.magic_link.email_intro', ['minutes' => $expiresInMinutes]) }}
                            </p>
                            <a href="{{ $url }}"
                               style="display:inline-block;background:#465fff;color:#fff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:600;">
                                {{ __('auth::messages.magic_link.email_cta') }}
                            </a>
                            <p style="margin:24px 0 0;color:#98a2b3;font-size:13px;line-height:1.6;">
                                {{ __('auth::messages.magic_link.email_fallback') }}
                                <br>
                                <a href="{{ $url }}" style="color:#465fff;word-break:break-all;">{{ $url }}</a>
                            </p>
                            <hr style="border:none;border-top:1px solid #eaecf0;margin:32px 0;">
                            <p style="margin:0;color:#98a2b3;font-size:12px;">
                                {{ __('auth::messages.magic_link.email_footer') }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
