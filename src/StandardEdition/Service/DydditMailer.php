<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Syntaxys\Dyddit\StandardEdition\Repository\SystemSettingRepository;

class DydditMailer
{
    public function __construct(
        private readonly SystemSettingRepository $settings,
        private readonly SecretCipher $cipher,
    ) {
    }

    public function isConfigured(): bool
    {
        $host = trim((string) $this->settings->get('smtp.host', ''));
        $fromEmail = trim((string) $this->settings->get('smtp.from_email', ''));

        return $host !== '' && filter_var($fromEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function createEmail(): Email
    {
        $fromEmail = trim((string) $this->settings->get('smtp.from_email', ''));
        $fromName = trim((string) $this->settings->get('smtp.from_name', 'Dyddit'));

        $from = $fromName !== '' ? new Address($fromEmail, $fromName) : new Address($fromEmail);

        return (new Email())->from($from);
    }

    public function send(Email $email): void
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('SMTP relay is not configured yet.');
        }

        $this->appendSignatures($email);

        $dsn = $this->buildDsn();
        $transport = Transport::fromDsn($dsn);
        $mailer = new Mailer($transport);
        $mailer->send($email);
    }

    private function appendSignatures(Email $email): void
    {
        $textSignature = trim((string) $this->settings->get('smtp.signature_text', ''));
        $htmlSignature = trim((string) $this->settings->get('smtp.signature_html', ''));

        $textBody = $email->getTextBody();
        if (is_string($textBody) && $textSignature !== '') {
            $email->text(rtrim($textBody) . "\n\n-- \n" . $textSignature);
        }

        $htmlBody = $email->getHtmlBody();
        if (is_string($htmlBody)) {
            $footerHtml = $htmlSignature !== ''
                ? $htmlSignature
                : ($textSignature !== '' ? nl2br(htmlspecialchars($textSignature, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : '');

            if ($footerHtml !== '') {
                $divider = '<hr style="border:none;border-top:1px solid #e5e7eb;margin:24px 0 16px;">';
                $email->html($htmlBody . "\n" . $divider . '<div style="font-size:13px;color:#6b7280;">' . $footerHtml . '</div>');
            }
        }
    }

    private function buildDsn(): string
    {
        $host = trim((string) $this->settings->get('smtp.host', ''));
        $port = (int) ($this->settings->get('smtp.port', '587') ?: 587);
        $encryption = (string) $this->settings->get('smtp.encryption', 'tls');
        $username = (string) $this->settings->get('smtp.username', '');
        $password = $this->cipher->decrypt($this->settings->get('smtp.password', ''));

        $scheme = $encryption === 'ssl' ? 'smtps' : 'smtp';

        $auth = '';
        if ($username !== '') {
            $auth = rawurlencode($username);
            if ($password !== '') {
                $auth .= ':' . rawurlencode($password);
            }
            $auth .= '@';
        }

        $query = '';
        if ($encryption === 'none') {
            $query = '?verify_peer=0&auto_tls=0';
        }

        return sprintf('%s://%s%s:%d%s', $scheme, $auth, $host, $port, $query);
    }
}
