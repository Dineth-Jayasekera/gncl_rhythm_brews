<?php

namespace App\Services;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class PhpMailerService
{
    /**
     * @param  array<int, array{data:string,name:string,mime:string}>  $attachments
     *
     * @throws Exception
     */
    public function send(string $to, string $subject, string $html, array $attachments = [], ?string $toName = null): void
    {
        $cfg = config('ticketing.smtp');
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->Port = $cfg['port'];
        $mail->SMTPAuth = filled($cfg['username']);
        $mail->Username = (string) $cfg['username'];
        $mail->Password = (string) $cfg['password'];
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';

        $enc = strtolower((string) $cfg['encryption']);
        if ($enc === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($enc === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->setFrom($cfg['from_address'], $cfg['from_name']);
        $mail->addAddress($to, $toName ?? '');
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<(style|head)[^>]*>.*?<\/\1>/is', '', $html))));

        foreach ($attachments as $a) {
            $mail->addStringAttachment($a['data'], $a['name'], PHPMailer::ENCODING_BASE64, $a['mime']);
        }

        $mail->send();
    }
}
