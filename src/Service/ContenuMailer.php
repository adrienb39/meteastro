<?php

namespace App\Service;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Envoie les mails de modération (création + modification) pour
 * les contenus Astronomie / Météorologie.
 *
 * Remplace les fonctions envoyerMailValidation() / envoyerMailValidation2()
 * qui étaient dupliquées dans divers/contenu.php et contenu.php.
 */
class ContenuMailer
{
    private string $host;
    private string $username;
    private string $password;
    private string $uploadDir;
    private string $publicUrl;

    public function __construct(
        string $smtpHost,
        string $smtpUsername,
        string $smtpPassword,
        string $uploadDir,
        string $publicBaseUrl = 'https://meteastro.fr'
    ) {
        $this->host = $smtpHost;
        $this->username = $smtpUsername;
        $this->password = $smtpPassword;
        $this->uploadDir = rtrim($uploadDir, '/') . '/';
        $this->publicUrl = rtrim($publicBaseUrl, '/');
    }

    /**
     * @param string $table 'astronomie' | 'meteorologie'
     * @param array  $data  ['id','title','title_c','contenu','filename','background_img','music_file']
     * @param bool   $isEdit true = mail "modification", false = mail "création"
     */
    public function envoyerMailModeration(string $table, array $data, bool $isEdit = false): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $this->host;
            $mail->SMTPAuth = true;
            $mail->Username = $this->username;
            $mail->Password = $this->password;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->CharSet = 'UTF-8';

            $mail->setFrom($this->username, 'Système de Modération');
            $mail->addAddress($this->username);

            $imgStatus = $this->attachIfExists($mail, $data['filename'] ?? null, 'Image_Principale')
                ? '✅ Image jointe' : '❌ Aucune image';
            $this->attachIfExists($mail, $data['background_img'] ?? null, 'Image_Fond');
            $musicStatus = $this->attachIfExists($mail, $data['music_file'] ?? null, 'Musique_Ambiance')
                ? '✅ Musique jointe' : '❌ Aucune musique';

            $mail->isHTML(true);
            $mail->Subject = '🔍 Modération Meteastro : ' . ($data['title_c'] ?? '');
            $mail->Body = $this->buildBody($table, $data, $imgStatus, $musicStatus, $isEdit);

            $mail->send();
            return true;
        } catch (PHPMailerException $e) {
            return false;
        }
    }

    private function attachIfExists(PHPMailer $mail, ?string $filename, string $label): bool
    {
        if (!empty($filename) && file_exists($this->uploadDir . $filename)) {
            $mail->addAttachment($this->uploadDir . $filename, $label);
            return true;
        }
        return false;
    }

    private function buildBody(string $table, array $data, string $imgStatus, string $musicStatus, bool $isEdit): string
    {
        $title = $isEdit ? 'Nouveau contenu à vérifier (Modification)' : 'Nouveau contenu à vérifier';
        $approveLabel = $isEdit ? 'VÉRIFIER ET APPROUVER LA MODIFICATION' : 'VÉRIFIER ET APPROUVER';
        $redirectUrl = $this->publicUrl . '/redirect.php?id=' . urlencode((string) $data['id']) . '&table=' . urlencode($table);

        return "
            <div style='font-family: Arial, sans-serif; border: 1px solid #333; padding: 20px; border-radius: 10px; background-color: #f9f9f9;'>
                <h2 style='color: #1d4ed8;'>{$title}</h2>
                <p><strong>Section :</strong> " . ucfirst($table) . "</p>
                <p><strong>Titre de l'article :</strong> " . ($data['title_c'] ?? '') . "</p>
                <p style='font-size: 13px; color: #666;'>Fichiers : {$imgStatus} | {$musicStatus}</p>
                <hr style='border: 0; border-top: 1px solid #ddd;'>
                <p><strong>Aperçu du texte :</strong></p>
                <div style='background: white; padding: 15px; border: 1px solid #ddd; border-radius: 5px; max-height: 400px; overflow-y: auto;'>
                    " . ($data['contenu'] ?? '') . "
                </div>
                <br>
                <div style='text-align: center; margin-top: 20px;'>
                    <a href='{$redirectUrl}'
                       style='background-color: #22c55e; color: white; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>
                       ✅ {$approveLabel}
                    </a>
                </div>
                <p style='font-size: 11px; color: #999; margin-top: 25px; text-align: center;'>
                    L'approbation rendra le contenu immédiatement public.
                </p>
            </div>";
    }
}