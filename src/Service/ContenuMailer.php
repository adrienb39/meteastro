<?php

namespace App\Service;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoie les mails de modération (création + modification) pour
 * les contenus Astronomie / Météorologie.
 */
class ContenuMailer
{
    private const TABLES = ['astronomie', 'meteorologie'];

    /** Balises conservées dans l'aperçu du texte (le reste est retiré). */
    private const PREVIEW_ALLOWED_TAGS = '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><blockquote><a>';

    private string $uploadDir;
    private string $publicUrl;

    public function __construct(
        private string $smtpHost,
        private string $smtpUsername,
        private string $smtpPassword,
        string $uploadDir,
        string $publicBaseUrl = 'https://meteastro.fr',
        private int $smtpPort = 587,
    ) {
        $this->uploadDir = rtrim($uploadDir, '/') . '/';
        $this->publicUrl = rtrim($publicBaseUrl, '/');
    }

    /**
     * @param string $table  'astronomie' | 'meteorologie'
     * @param array  $data   ['id','title','title_c','contenu','filename','background_img','music_file']
     *                       (music_file peut contenir plusieurs fichiers séparés par des virgules)
     * @param bool   $isEdit true = mail « modification », false = mail « création »
     */
    public function envoyerMailModeration(string $table, array $data, bool $isEdit = false): bool
    {
        $table = $this->normalizeTable($table);
        if ($table === null || !isset($data['id'])) {
            error_log('[ContenuMailer] Table ou identifiant invalide, mail non envoyé.');
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $this->configureSmtp($mail);

            $mail->setFrom($this->smtpUsername, 'Système de Modération');
            $mail->addAddress($this->smtpUsername);

            $hasImage = $this->attachFiles($mail, $data['filename'] ?? null, 'Image_Principale');
            $this->attachFiles($mail, $data['background_img'] ?? null, 'Image_Fond');
            $hasMusic = $this->attachFiles($mail, $data['music_file'] ?? null, 'Musique_Ambiance');

            $mail->isHTML(true);
            $mail->Subject = '🔍 Modération Meteastro : ' . $this->plain($data['title_c'] ?? '');
            $mail->Body = $this->buildBody(
                $table,
                $data,
                $hasImage ? '✅ Image jointe' : '❌ Aucune image',
                $hasMusic ? '✅ Musique jointe' : '❌ Aucune musique',
                $isEdit
            );
            $mail->AltBody = sprintf(
                "%s\nSection : %s\nTitre : %s\nApprouver : %s",
                $isEdit ? 'Contenu modifié à vérifier' : 'Nouveau contenu à vérifier',
                ucfirst($table),
                $this->plain($data['title_c'] ?? ''),
                $this->approvalUrl($table, $data['id'])
            );

            return $mail->send();
        } catch (PHPMailerException $e) {
            error_log('[ContenuMailer] Échec de l\'envoi : ' . $e->getMessage());
            return false;
        }
    }

    // -------------------------------------------------------------------
    // SMTP
    // -------------------------------------------------------------------

    private function configureSmtp(PHPMailer $mail): void
    {
        $mail->isSMTP();
        $mail->Host = $this->smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $this->smtpUsername;
        $mail->Password = $this->smtpPassword;
        $mail->Port = $this->smtpPort;
        $mail->SMTPSecure = $this->smtpPort === 465
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Timeout = 15;
    }

    // -------------------------------------------------------------------
    // Pièces jointes
    // -------------------------------------------------------------------

    /**
     * Joint un ou plusieurs fichiers (liste séparée par des virgules).
     * Retourne true si au moins un fichier a été joint.
     */
    private function attachFiles(PHPMailer $mail, ?string $filenames, string $label): bool
    {
        $attached = 0;

        foreach (array_filter(array_map('trim', explode(',', (string) $filenames))) as $filename) {
            // basename() : empêche toute sortie du dossier d'upload (../)
            $safeName = basename($filename);
            $path = $this->uploadDir . $safeName;

            if (!is_file($path)) {
                continue;
            }

            $extension = pathinfo($safeName, PATHINFO_EXTENSION);
            $attached++;
            $displayName = $label . ($attached > 1 ? '_' . $attached : '') . ($extension !== '' ? '.' . $extension : '');

            $mail->addAttachment($path, $displayName);
        }

        return $attached > 0;
    }

    // -------------------------------------------------------------------
    // Corps du mail
    // -------------------------------------------------------------------

    private function buildBody(string $table, array $data, string $imgStatus, string $musicStatus, bool $isEdit): string
    {
        $title = $isEdit ? 'Contenu modifié à vérifier' : 'Nouveau contenu à vérifier';
        $approveLabel = $isEdit ? 'VÉRIFIER ET APPROUVER LA MODIFICATION' : 'VÉRIFIER ET APPROUVER';

        $section = $this->e(ucfirst($table));
        $articleTitle = $this->e($this->plain($data['title_c'] ?? ''));
        $preview = strip_tags((string) ($data['contenu'] ?? ''), self::PREVIEW_ALLOWED_TAGS);
        $url = $this->e($this->approvalUrl($table, $data['id']));

        return <<<HTML
            <div style="font-family: Arial, sans-serif; border: 1px solid #333; padding: 20px; border-radius: 10px; background-color: #f9f9f9;">
                <h2 style="color: #1d4ed8;">{$this->e($title)}</h2>
                <p><strong>Section :</strong> {$section}</p>
                <p><strong>Titre de l'article :</strong> {$articleTitle}</p>
                <p style="font-size: 13px; color: #666;">Fichiers : {$this->e($imgStatus)} | {$this->e($musicStatus)}</p>
                <hr style="border: 0; border-top: 1px solid #ddd;">
                <p><strong>Aperçu du texte :</strong></p>
                <div style="background: white; padding: 15px; border: 1px solid #ddd; border-radius: 5px; max-height: 400px; overflow-y: auto;">
                    {$preview}
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="{$url}"
                       style="background-color: #22c55e; color: white; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;">
                       ✅ {$this->e($approveLabel)}
                    </a>
                </div>
                <p style="font-size: 11px; color: #999; margin-top: 25px; text-align: center;">
                    L'approbation rendra le contenu immédiatement public.
                </p>
            </div>
            HTML;
    }

    private function approvalUrl(string $table, int|string $id): string
    {
        return $this->publicUrl . '/redirect.php?' . http_build_query(['id' => (int) $id, 'table' => $table]);
    }

    // -------------------------------------------------------------------
    // Utilitaires
    // -------------------------------------------------------------------

    /** Accepte aussi les variantes rencontrées dans l'ancien code. */
    private function normalizeTable(string $table): ?string
    {
        $table = strtolower(trim($table));
        $table = match ($table) {
            'astronomy' => 'astronomie',
            'météorologie', 'meteorology' => 'meteorologie',
            default => $table,
        };

        return in_array($table, self::TABLES, true) ? $table : null;
    }

    /** Texte brut : le titre est déjà passé par htmlspecialchars() à l'enregistrement. */
    private function plain(string $value): string
    {
        return html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}