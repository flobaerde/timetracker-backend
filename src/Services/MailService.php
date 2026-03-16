<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService
{
    private array $config;

    public function __construct()
    {
        $this->config = (require __DIR__ . '/../../config/config.php')['smtp'];
    }

    /**
     * Sendet eine E-Mail über SMTP.
     *
     * @param string $to Empfänger-E-Mail
     * @param string $subject Betreff
     * @param string $body Inhalt (HTML)
     * @param string $altBody Alternativer Inhalt (Reintext)
     * @return bool True bei Erfolg, false bei Fehler
     */
    public function send(?string $to, string $subject, string $body, string $altBody = ''): bool
    {
        if (empty($to)) {
            error_log("E-Mail-Versand abgebrochen: Keine Empfänger-E-Mail angegeben.");
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            // Server Einstellungen
            $mail->isSMTP();
            $mail->Host       = $this->config['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->config['username'];
            $mail->Password   = $this->config['password'];
            $mail->SMTPSecure = $this->config['encryption'] === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = $this->config['port'];
            $mail->CharSet    = 'UTF-8';

            // Absender & Empfänger
            $mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $mail->addAddress($to);

            // Inhalt
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            if ($altBody) {
                $mail->AltBody = $altBody;
            } else {
                $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $body));
            }

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("E-Mail-Versand an {$to} fehlgeschlagen. Fehler: {$mail->ErrorInfo}");
            return false;
        }
    }
}
