<?php

namespace App\Libraries;

class DemoEmailService
{
    public function notifyAdministrators(array $request): bool
    {
        $recipients = $this->configuredRecipients();
        if ($recipients === []) {
            $admins = db_connect()->table('auth_groups_users agu')
                ->select('i.secret')
                ->join('auth_identities i', "i.user_id = agu.user_id AND i.type = 'email_password'", 'inner')
                ->join('users u', 'u.id = agu.user_id', 'inner')
                ->where('agu.group', 'superadmin')
                ->where('u.active', 1)
                ->where('u.deleted_at', null)
                ->get()->getResultArray();
            $recipients = array_column($admins, 'secret');
        }
        $recipients = $this->validRecipients($recipients);

        if ($recipients === []) {
            log_message('error', 'Demo request notification has no configured support or super-admin email recipient.');

            return false;
        }

        $message = '<p><strong>Pharmacy:</strong> ' . esc($request['pharmacy_name']) . '</p>'
            . '<p><strong>Contact:</strong> ' . esc($request['contact_name']) . '</p>'
            . '<p><strong>Email:</strong> ' . esc($request['email']) . '</p>'
            . '<p><strong>Phone:</strong> ' . esc($request['phone'] ?? 'Not provided') . '</p>'
            . '<p><strong>First branch:</strong> ' . esc($request['branch_name']) . '</p>'
            . '<p><strong>Location:</strong> ' . esc($request['location'] ?? 'Not provided') . '</p>'
            . '<p><strong>Notes:</strong><br>' . nl2br(esc($request['message'] ?? 'None')) . '</p>'
            . '<p><a href="' . esc(site_url('admin/demo-requests'), 'attr') . '">Review demo requests</a></p>';
        $message = $this->emailLayout('New 7-day demo request', $message);

        $sent = 0;
        foreach ($recipients as $recipient) {
            if ($this->send(
                [$recipient],
                'New MyHesabu 7-day demo request',
                $message,
                (string) $request['email'],
            )) {
                $sent++;
            }
        }

        if ($sent < count($recipients)) {
            log_message('warning', 'Demo request notification reached {sent} of {total} administrator recipients.', [
                'sent' => $sent,
                'total' => count($recipients),
            ]);
        }

        return $sent > 0;
    }

    public function sendCredentials(array $request, string $password, string $trialEndsAt): bool
    {
        $message = '<p>Hello ' . esc($request['contact_name']) . ',</p>'
            . '<p>Your free 7-day demo for <strong>' . esc($request['pharmacy_name']) . '</strong> is active until '
            . esc($trialEndsAt) . '.</p>'
            . '<p><strong>Sign in:</strong> <a href="' . esc(site_url('login'), 'attr') . '">' . esc(site_url('login')) . '</a><br>'
            . '<strong>Email:</strong> ' . esc($request['email']) . '<br>'
            . '<strong>Temporary password:</strong> ' . esc($password) . '</p>'
            . '<p>Please change the temporary password after signing in.</p>';
        $message = $this->emailLayout('Your MyHesabu Pharmacy demo is ready', $message);

        return $this->send(
            [(string) $request['email']],
            'Your MyHesabu Pharmacy demo access',
            $message,
        );
    }

    private function configuredRecipients(): array
    {
        $raw = env('MAIL_ADMIN_EMAILS', env('SUPPORT_EMAILS', ''));

        return $this->validRecipients(preg_split('/[,;]+/', (string) $raw) ?: []);
    }

    private function validRecipients(array $recipients): array
    {
        $emails = [];
        foreach ($recipients as $recipient) {
            $email = trim((string) $recipient);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emails[] = strtolower($email);
            }
        }

        return array_values(array_unique($emails));
    }

    private function send(array $recipients, string $subject, string $message, ?string $replyTo = null): bool
    {
        $config = config('Email');
        if (strtolower($config->protocol) === 'smtp' && (
            $config->SMTPHost === '' || $config->SMTPUser === '' || $config->SMTPPass === ''
        )) {
            log_message('error', 'Demo email not sent: SMTP host, username, and mailbox password must all be configured.');

            return false;
        }

        $email = service('email');
        $email->clear(true);
        $email->setTo($recipients);
        if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $email->setReplyTo($replyTo);
        }
        $email->setSubject($subject);
        $email->setAltMessage($this->plainText($message));
        $email->setMessage($message);

        if ($email->send()) {
            $email->clear(true);

            return true;
        }

        $diagnostics = preg_replace(
            '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i',
            '[redacted address]',
            $email->printDebugger(['headers']),
        );
        log_message('error', 'Demo email delivery failed: ' . $diagnostics);
        $email->clear(true);

        return false;
    }

    private function emailLayout(string $heading, string $content): string
    {
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . esc($heading) . '</title></head>'
            . '<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9;"><tr><td align="center" style="padding:32px 16px;">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#fff;border:1px solid #e2e8f0;border-radius:12px;">'
            . '<tr><td style="padding:24px 32px;background-color:#0f172a;border-radius:12px 12px 0 0;"><div style="font-size:22px;font-weight:700;color:#fff;">myhesabu <span style="color:#f59e0b;">pharmacy</span></div></td></tr>'
            . '<tr><td style="padding:32px;"><h1 style="margin:0 0 20px;font-size:24px;line-height:1.3;color:#0f172a;">' . esc($heading) . '</h1>'
            . '<div style="font-size:15px;line-height:1.7;color:#334155;">' . $content . '</div></td></tr>'
            . '<tr><td style="padding:18px 32px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.5;color:#64748b;">Automated message from MyHesabu Pharmacy. Please do not reply.</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    private function plainText(string $html): string
    {
        $text = preg_replace('/<br\s*\/?>|<\/p>/i', "\n", $html);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }
}
