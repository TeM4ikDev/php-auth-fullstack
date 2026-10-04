<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\PHPMailer;

final class PhpMailerService implements MailerInterface
{
    public function __construct(private readonly PHPMailer $mailer)
    {
    }

    public function send(string $to, string $subject, string $body): void
    {
        // PHPMailer — синглтон на весь процесс; addAddress аддитивен, без очистки
        // адреса из предыдущего письма накопились бы в следующем
        $this->mailer->clearAddresses();
        $this->mailer->addAddress($to);
        $this->mailer->Subject = $subject;
        $this->mailer->Body = $body;

        $this->mailer->send();
    }
}
