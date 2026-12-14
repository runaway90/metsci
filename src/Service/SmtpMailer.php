<?php

namespace App\Service;

use App\Entity\SmtpConfig;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class SmtpMailer
{
    public function isConfigured(SmtpConfig $smtp): bool
    {
        return $smtp->isEnabled() && (bool) $smtp->getHost();
    }

    public function send(SmtpConfig $smtp, string $to, string $subject, string $html): void
    {
        $tls       = $smtp->getEncryption() !== 'none';
        $transport = new EsmtpTransport($smtp->getHost(), $smtp->getPort() ?? 587, $tls);
        if ($smtp->getUsername()) {
            $transport->setUsername($smtp->getUsername());
        }
        if ($smtp->getPassword()) {
            $transport->setPassword($smtp->getPassword());
        }

        $from  = new Address($smtp->getFromEmail() ?? $smtp->getUsername(), $smtp->getFromName() ?? 'MetSci');
        $email = (new Email())->from($from)->to($to)->subject($subject)->html($html);

        (new Mailer($transport))->send($email);
    }
}
