<?php
require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function kirimEmail(string $tujuan, string $namaTujuan, string $subjek, string $isiHtml, string $isiTeks, ?string &$galat = null): bool
{
    $cfg = require __DIR__ . '/mail.php';
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['username'];
        $mail->Password   = $cfg['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) $cfg['port'];
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        $mail->setFrom($cfg['username'], $cfg['nama']);
        $mail->addAddress($tujuan, $namaTujuan);

        $mail->isHTML(true);
        $mail->Subject = $subjek;
        $mail->Body    = $isiHtml;
        $mail->AltBody = $isiTeks;

        $mail->send();
        return true;
    } catch (Exception $e) {
        $galat = $mail->ErrorInfo;
        return false;
    }
}