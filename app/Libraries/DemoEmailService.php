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
                ->where('agu.group', 'superadmin')
                ->get()->getResultArray();
            $recipients = array_column($admins, 'secret');
        }
        $recipients = $this->validRecipients($recipients);

        if ($recipients === []) {
            log_message('error', 'Demo request notification has no configured support or super-admin email recipient.');

            return false;
        }

        $message = '<h2>New 7-day demo request</h2>'
            . '<p><strong>Pharmacy:</strong> ' . esc($request['pharmacy_name']) . '</p>'
            . '<p><strong>Contact:</strong> ' . esc($request['contact_name']) . '</p>'
            . '<p><strong>Email:</strong> ' . esc($request['email']) . '</p>'
            . '<p><strong>Phone:</strong> ' . esc($request['phone'] ?? 'Not provided') . '</p>'
            . '<p><strong>First branch:</strong> ' . esc($request['branch_name']) . '</p>'
            . '<p><strong>Location:</strong> ' . esc($request['location'] ?? 'Not provided') . '</p>'
            . '<p><strong>Notes:</strong><br>' . nl2br(esc($request['message'] ?? 'None')) . '</p>'
            . '<p><a href="' . esc(site_url('admin/demo-requests'), 'attr') . '">Review demo requests</a></p>';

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
        $message = '<h2>Your MyHesabu Pharmacy demo is ready</h2>'
            . '<p>Hello ' . esc($request['contact_name']) . ',</p>'
            . '<p>Your free 7-day demo for <strong>' . esc($request['pharmacy_name']) . '</strong> is active until '
            . esc($trialEndsAt) . '.</p>'
            . '<p><strong>Sign in:</strong> <a href="' . esc(site_url('login'), 'attr') . '">' . esc(site_url('login')) . '</a><br>'
            . '<strong>Email:</strong> ' . esc($request['email']) . '<br>'
            . '<strong>Temporary password:</strong> ' . esc($password) . '</p>'
            . '<p>Please change the temporary password after signing in.</p>';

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
}
