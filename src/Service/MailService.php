<?php

namespace App\Service;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoie les e-mails de code (vérification d'inscription et réinitialisation
 * de mot de passe), sur le même gabarit visuel que les autres communications
 * Meteastro.
 *
 * Configuration : paramètres du constructeur, sinon variables d'environnement
 * SMTP_HOST, SMTP_USER, SMTP_PASS, SMTP_FROM_NAME, SMTP_PORT.
 * Aucun identifiant n'est défini dans le code.
 */
class MailService
{
    public const TYPE_VERIFICATION = 'verification';
    public const TYPE_RESET = 'reset';

    private string $host;
    private string $user;
    private string $pass;
    private string $fromName;
    private int $port;
    private string $logoPath;
    private string $logoUrl;

    public function __construct(
        ?string $smtpHost = null,
        ?string $smtpUsername = null,
        ?string $smtpPassword = null,
        ?string $fromName = null,
        ?int $smtpPort = null,
        string $publicBaseUrl = 'https://meteastro.fr',
    ) {
        $this->host     = $smtpHost ?? (getenv('SMTP_HOST') ?: 'smtp.gmail.com');
        $this->user     = $smtpUsername ?? (getenv('SMTP_USER') ?: '');
        $this->pass     = $smtpPassword ?? (getenv('SMTP_PASS') ?: '');
        $this->fromName = $fromName ?? (getenv('SMTP_FROM_NAME') ?: 'Meteastro - Station de Contrôle');
        $this->port     = $smtpPort ?? (int) (getenv('SMTP_PORT') ?: 587);
        $this->logoPath = PublicDirectory::root() . '/assets/images/logo.png';
        $this->logoUrl  = rtrim($publicBaseUrl, '/') . '/assets/images/logo.png';
    }

    /**
     * @param string $type 'verification' | 'reset'
     */
    public function sendCodeEmail(string $userEmail, string $userName, string $code, string $type): bool
    {
        if ($this->user === '' || $this->pass === '') {
            error_log('[MailService] SMTP non configuré (SMTP_USER / SMTP_PASS manquants), mail non envoyé.');
            return false;
        }

        if (!PHPMailer::validateAddress($userEmail)) {
            error_log('[MailService] Adresse destinataire invalide, mail non envoyé.');
            return false;
        }

        $content = $this->contentFor($type);
        $mail = new PHPMailer(true);

        try {
            $this->configureSmtp($mail);

            $mail->setFrom($this->user, $this->fromName);
            $mail->addAddress($userEmail, $this->singleLine($userName));
            $mail->addReplyTo($this->user, 'Support Meteastro');

            if (is_file($this->logoPath)) {
                $mail->addEmbeddedImage($this->logoPath, 'meteastro_logo');
                $logoSrc = 'cid:meteastro_logo';
            } else {
                $logoSrc = $this->logoUrl;
            }

            $mail->isHTML(true);
            $mail->Subject = $content['subject'];
            $mail->Body = $this->buildBody(
                $content['title'],
                $this->e($this->singleLine($userName)),
                $content['intro'],
                $this->e($code),
                $content['footer'],
                $this->e($userEmail),
                $logoSrc
            );
            $mail->AltBody = sprintf(
                "%s\n\nBonjour %s, %s\n\nCode : %s\n\n%s",
                $content['title'],
                $this->singleLine($userName),
                $content['intro'],
                $code,
                $content['footer']
            );

            return $mail->send();
        } catch (PHPMailerException $e) {
            error_log('[MailService] Échec de l\'envoi (' . $type . ') : ' . $mail->ErrorInfo);
            return false;
        }
    }

    // -------------------------------------------------------------------
    // SMTP
    // -------------------------------------------------------------------

    private function configureSmtp(PHPMailer $mail): void
    {
        $mail->isSMTP();
        $mail->Host = $this->host;
        $mail->SMTPAuth = true;
        $mail->Username = $this->user;
        $mail->Password = $this->pass;
        $mail->Port = $this->port;
        $mail->SMTPSecure = $this->port === 465
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->SMTPDebug = 0;
        $mail->Timeout = 15;
    }

    // -------------------------------------------------------------------
    // Contenu
    // -------------------------------------------------------------------

    /** @return array{subject: string, title: string, intro: string, footer: string} */
    private function contentFor(string $type): array
    {
        if ($type === self::TYPE_RESET) {
            return [
                'subject' => '🔑 [METEASTRO] Votre code de réinitialisation de mot de passe',
                'title'   => 'Réinitialisation de mot de passe',
                'intro'   => 'vous avez demandé la réinitialisation de votre mot de passe. Voici votre code de vérification :',
                'footer'  => "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.",
            ];
        }

        return [
            'subject' => '🚀 [METEASTRO] Confirmez votre adresse e-mail',
            'title'   => 'Bienvenue sur Meteastro',
            'intro'   => 'merci pour votre inscription ! Voici votre code de vérification pour activer votre compte :',
            'footer'  => "Si vous n'êtes pas à l'origine de cette inscription, ignorez simplement cet e-mail.",
        ];
    }

    private function buildBody(
        string $title,
        string $pseudo,
        string $intro,
        string $code,
        string $footerNote,
        string $email,
        string $logoSrc
    ): string {
        $title = $this->e($title);
        $intro = $this->e($intro);
        $footerNote = $this->e($footerNote);
        $logoSrc = $this->e($logoSrc);

        return <<<HTML
            <div style="background-color: #020617; padding: 40px 10px; font-family: Arial, sans-serif;">
                <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #0f172a; border-radius: 12px; border: 1px solid #1e293b; color: #f1f5f9;">
                    <tr>
                        <td align="center" style="padding: 30px; background: #1e293b; border-radius: 12px 12px 0 0;">
                            <img src="{$logoSrc}" alt="Meteastro" width="80" style="margin-bottom: 12px;">
                            <div style="color: #38bdf8; font-size: 11px; text-transform: uppercase; letter-spacing: 3px; font-weight: bold;">Station de Communication Meteastro</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <h2 style="font-size: 20px; color: #38bdf8; margin-top: 0;">{$title}</h2>
                            <p style="color: #e2e8f0; line-height: 1.6; font-size: 14px;">
                                Bonjour {$pseudo}, {$intro}
                            </p>
                            <div align="center" style="background: #020617; border: 1px solid #334155; padding: 20px; border-radius: 8px; margin: 20px 0;">
                                <span style="font-size: 28px; letter-spacing: 6px; font-weight: bold; color: #f59e0b;">{$code}</span>
                            </div>
                            <p style="color: #94a3b8; font-size: 12px; line-height: 1.6;">{$footerNote}</p>
                            <p style="margin-top: 25px; font-size: 12px; color: #64748b; text-align: center;">
                                Cet e-mail a été envoyé à {$email}.
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            HTML;
    }

    // -------------------------------------------------------------------
    // Utilitaires
    // -------------------------------------------------------------------

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Retire retours à la ligne et espaces superflus (nom utilisé dans un en-tête). */
    private function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }
}