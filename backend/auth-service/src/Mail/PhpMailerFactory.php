<?php

declare(strict_types=1);

namespace App\Mail;

use App\Config\MailConfig;
use PHPMailer\PHPMailer\PHPMailer;

final class PhpMailerFactory
{
    public function __construct(private readonly MailConfig $config)
    {
    }

    public function create(): PHPMailer
    {
        $mailer = new PHPMailer(true);

        $mailer->isSMTP();
        $mailer->Host = $this->config->host;
        $mailer->Port = $this->config->port;
        // Mailhog не требует ни авторизации, ни шифрования — это dev-приёмник писем
        $mailer->SMTPAuth = false;
        $mailer->SMTPAutoTLS = false;

        $mailer->setFrom($this->config->fromAddress, $this->config->fromName);
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;

        return $mailer;
    }
}
