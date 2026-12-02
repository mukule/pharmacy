<?php
$loginUrl = url_to('verify-magic-link') . '?token=' . rawurlencode($token);
$minutes = (int) (setting('Auth.magicLinkLifetime') / 60);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MyHesabu Pharmacy sign-in link</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9;">
    <tr>
        <td align="center" style="padding:32px 16px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;">
                <tr>
                    <td style="padding:24px 32px;background-color:#0f172a;border-radius:12px 12px 0 0;">
                        <div style="font-size:22px;font-weight:700;color:#ffffff;">myhesabu <span style="color:#f59e0b;">pharmacy</span></div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <h1 style="margin:0 0 20px;font-size:24px;line-height:1.3;color:#0f172a;">Your sign-in link</h1>
                        <p style="margin:0 0 16px;font-size:16px;line-height:1.6;">Hello <?= esc($user->username ?: 'there') ?>,</p>
                        <p style="margin:0 0 24px;font-size:16px;line-height:1.6;color:#334155;">A sign-in link was requested for your MyHesabu Pharmacy account. This link can be used once and expires in <?= $minutes ?> minutes.</p>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                            <tr>
                                <td bgcolor="#f59e0b" style="border-radius:8px;">
                                    <a href="<?= esc($loginUrl, 'attr') ?>" style="display:inline-block;padding:13px 22px;color:#ffffff;text-decoration:none;font-size:16px;font-weight:700;">Sign in securely</a>
                                </td>
                            </tr>
                        </table>
                        <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#475569;">If the button doesn’t work, copy this link into your browser:</p>
                        <p style="margin:0 0 24px;font-size:13px;line-height:1.6;word-break:break-all;"><a href="<?= esc($loginUrl, 'attr') ?>" style="color:#047857;"><?= esc($loginUrl) ?></a></p>
                        <div style="padding:16px;background-color:#f8fafc;border-radius:8px;">
                            <p style="margin:0 0 8px;font-size:14px;font-weight:700;color:#334155;">Request details</p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#475569;">Requested <?= esc($date) ?> from IP <?= esc($ipAddress) ?>.</p>
                        </div>
                        <p style="margin:24px 0 0;font-size:14px;line-height:1.6;color:#475569;">If you didn’t request this link, you can ignore this email. Your account remains secure.</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 32px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.5;color:#64748b;">
                        This is an automated security email from MyHesabu Pharmacy. Please do not reply.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
