<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\Email;

/**
 * @internal
 */
final class EmailConfigTest extends CIUnitTestCase
{
    public function testConfiguredSmtpServerAndUserAreAvailableToTheMailer(): void
    {
        $config = new Email();
        if ($config->SMTPHost === '') {
            $this->markTestSkipped('SMTP is not configured in this environment.');
        }

        $this->assertSame('smtp', $config->protocol);
        $this->assertSame('Hesabu Pharmacy', $config->fromName);
        $this->assertNotSame('', $config->fromEmail);
        $this->assertNotSame('', $config->SMTPUser);
        $this->assertGreaterThan(0, $config->SMTPPort);
    }

    public function testSmtpSettingsAreReadFromEnvironment(): void
    {
        $values = [
            'MAIL_FROM_ADDRESS' => 'mail@example.test',
            'MAIL_FROM_NAME' => 'MyHesabu Test',
            'MAIL_ADMIN_EMAILS' => 'admin@example.test',
            'MAIL_PROTOCOL' => 'smtp',
            'MAIL_HOST' => 'smtp.example.test',
            'MAIL_AUTH_METHOD' => 'plain',
            'MAIL_USER' => 'mailer@example.test',
            'MAIL_PASS' => 'test-only-password',
            'MAIL_PORT' => '587',
            'MAIL_TIMEOUT' => '12',
            'MAIL_SMTP_CRYPTO' => 'tls',
            'MAIL_TYPE' => 'html',
        ];
        $previous = [];

        foreach ($values as $key => $value) {
            $previous[$key] = [
                'serverExists' => array_key_exists($key, $_SERVER),
                'server' => $_SERVER[$key] ?? null,
                'envExists' => array_key_exists($key, $_ENV),
                'env' => $_ENV[$key] ?? null,
                'getenv' => getenv($key),
            ];
            $_SERVER[$key] = $value;
            $_ENV[$key] = $value;
            putenv($key . '=' . $value);
        }

        try {
            $config = new Email();

            $this->assertSame('mail@example.test', $config->fromEmail);
            $this->assertSame('MyHesabu Test', $config->fromName);
            $this->assertSame('admin@example.test', $config->recipients);
            $this->assertSame('smtp', $config->protocol);
            $this->assertSame('smtp.example.test', $config->SMTPHost);
            $this->assertSame('plain', $config->SMTPAuthMethod);
            $this->assertSame('mailer@example.test', $config->SMTPUser);
            $this->assertSame('test-only-password', $config->SMTPPass);
            $this->assertSame(587, $config->SMTPPort);
            $this->assertSame(12, $config->SMTPTimeout);
            $this->assertSame('tls', $config->SMTPCrypto);
            $this->assertSame('html', $config->mailType);
        } finally {
            foreach ($previous as $key => $state) {
                if ($state['serverExists']) {
                    $_SERVER[$key] = $state['server'];
                } else {
                    unset($_SERVER[$key]);
                }

                if ($state['envExists']) {
                    $_ENV[$key] = $state['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($state['getenv'] === false) {
                    putenv($key);
                } else {
                    putenv($key . '=' . $state['getenv']);
                }
            }
        }
    }
}
