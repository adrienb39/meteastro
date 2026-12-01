<?php

namespace App\Service;

/**
 * Centralise l'upload de fichiers (image de couverture, image de fond,
 * galerie, musiques) avec validation de l'extension, du type MIME réel
 * et de la taille.
 */
class UploadManager
{
    /** Extension => types MIME acceptés (détectés par finfo, pas fournis par le navigateur). */
    private const IMAGE_TYPES = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
    ];

    private const AUDIO_TYPES = [
        'mp3'  => ['audio/mpeg', 'audio/mp3'],
        'ogg'  => ['audio/ogg', 'application/ogg'],
        'wav'  => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
        'm4a'  => ['audio/mp4', 'audio/x-m4a', 'video/mp4'],
        'aac'  => ['audio/aac', 'audio/x-hx-aac-adts'],
        'flac' => ['audio/flac', 'audio/x-flac'],
    ];

    private string $uploadDir;

    /**
     * @param string $uploadDir Dossier de stockage (créé s'il n'existe pas)
     * @param int    $maxBytes  Taille maximale par fichier (20 Mo par défaut ;
     *                          php.ini : upload_max_filesize et post_max_size doivent suivre)
     */
    public function __construct(string $uploadDir, private int $maxBytes = 20 * 1024 * 1024)
    {
        $this->uploadDir = rtrim($uploadDir, '/') . '/';

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            throw new \RuntimeException("Impossible de créer le dossier d'upload : {$this->uploadDir}");
        }
    }

    // -------------------------------------------------------------------
    // API publique
    // -------------------------------------------------------------------

    /**
     * Fichier unique (couverture, fond, musique) : image ou audio.
     * Retourne le nom stocké, ou $fallback si rien n'a été envoyé ou si le fichier est refusé.
     */
    public function uploadSingle(array $fileInput, ?string $fallback = null, string $prefix = ''): ?string
    {
        return $this->store($fileInput, self::IMAGE_TYPES + self::AUDIO_TYPES, $prefix) ?? $fallback;
    }

    /** Fichier unique, images uniquement (panneau « paramètres »). Retourne null en cas de refus. */
    public function uploadSingleImage(array $fileInput, string $prefix = ''): ?string
    {
        return $this->store($fileInput, self::IMAGE_TYPES, $prefix);
    }

    /**
     * Upload multiple (galerie, musiques). $filesArray = $_FILES['champ'] au format
     * PHP natif (name[], tmp_name[], error[]...). Les fichiers refusés sont ignorés.
     *
     * @return string[] noms de fichiers stockés avec succès
     */
    public function uploadMultiple(array $filesArray, string $prefix = ''): array
    {
        return $this->storeMultiple($filesArray, self::IMAGE_TYPES + self::AUDIO_TYPES, $prefix);
    }

    /** Upload de plusieurs images pour une galerie. */
    public function uploadMultipleImages(array $filesArray, string $prefix = ''): array
    {
        return $this->storeMultiple($filesArray, self::IMAGE_TYPES, $prefix);
    }

    /** Upload de plusieurs fichiers audio. */
    public function uploadMultipleAudio(array $filesArray, string $prefix = ''): array
    {
        return $this->storeMultiple($filesArray, self::AUDIO_TYPES, $prefix);
    }

    /**
     * @param array<string, string[]> $allowed extension => types MIME acceptés
     * @return string[] noms de fichiers stockés avec succès
     */
    private function storeMultiple(array $filesArray, array $allowed, string $prefix): array
    {
        if (!isset($filesArray['name'])) {
            return [];
        }

        // Champ sans « [] » : $_FILES a la forme d'un fichier unique
        if (!is_array($filesArray['name'])) {
            $one = $this->store($filesArray, $allowed, $prefix);
            return $one !== null ? [$one] : [];
        }

        $stored = [];
        foreach (array_keys($filesArray['name']) as $key) {
            $file = [
                'name'     => $filesArray['name'][$key] ?? '',
                'tmp_name' => $filesArray['tmp_name'][$key] ?? '',
                'error'    => $filesArray['error'][$key] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $filesArray['size'][$key] ?? 0,
            ];

            $name = $this->store($file, $allowed, $prefix);
            if ($name !== null) {
                $stored[] = $name;
            }
        }

        return $stored;
    }

    public function fileExists(?string $filename): bool
    {
        return $filename !== null && $filename !== '' && is_file($this->uploadDir . basename($filename));
    }

    /** Supprime un fichier du dossier d'upload (ex. ancien fichier remplacé). */
    public function delete(?string $filename): bool
    {
        return $this->fileExists($filename) && unlink($this->uploadDir . basename((string) $filename));
    }

    // -------------------------------------------------------------------
    // Interne
    // -------------------------------------------------------------------

    /**
     * Valide puis déplace un fichier ($_FILES au format unitaire).
     *
     * @param array<string, string[]> $allowed extension => types MIME acceptés
     */
    private function store(array $file, array $allowed, string $prefix): ?string
    {
        $original = (string) ($file['name'] ?? '');
        $tmp = (string) ($file['tmp_name'] ?? '');

        if ($original === '' || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        if (!is_uploaded_file($tmp)) {
            return null;
        }

        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!isset($allowed[$extension])) {
            return null; // extension non autorisée (.php, .html, .svg, etc.)
        }

        $size = filesize($tmp);
        if ($size === false || $size === 0 || $size > $this->maxBytes) {
            return null;
        }

        if (!in_array($this->detectMime($tmp), $allowed[$extension], true)) {
            return null; // contenu qui ne correspond pas à l'extension
        }

        $newName = $this->buildName($original, $extension, $prefix);

        return move_uploaded_file($tmp, $this->uploadDir . $newName) ? $newName : null;
    }

    private function detectMime(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return (string) $finfo->file($path);
    }

    /** « prefix + horodatage + aléa + nom nettoyé + extension » : unique et sans caractère risqué. */
    private function buildName(string $original, string $extension, string $prefix): string
    {
        $base = pathinfo($original, PATHINFO_FILENAME);
        $base = function_exists('iconv') ? (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) : $base;
        $base = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $base), '_'));
        $base = substr($base, 0, 60) ?: 'fichier';

        $prefix = (string) preg_replace('/[^A-Za-z0-9_-]/', '', $prefix);

        return $prefix . time() . '_' . bin2hex(random_bytes(4)) . '_' . $base . '.' . $extension;
    }
}