<?php

namespace App\Service;

/**
 * Centralise la logique d'upload de fichiers, dupliquée à plusieurs endroits
 * dans les anciens fichiers (image couverture, image de fond, galerie, musiques).
 */
class UploadManager
{
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function __construct(private string $uploadDir)
    {
        $this->uploadDir = rtrim($uploadDir, '/') . '/';
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * Upload d'un fichier unique (couverture, fond...). Retourne le nom du
     * fichier stocké, ou $fallback si aucun fichier n'a été envoyé.
     */
    public function uploadSingle(array $fileInput, ?string $fallback = null, string $prefix = ''): ?string
    {
        if (empty($fileInput['name']) || $fileInput['error'] !== UPLOAD_ERR_OK) {
            return $fallback;
        }

        $safeName = $this->sanitizeFilename($fileInput['name']);
        $newName = $prefix . time() . '_' . $safeName;

        return move_uploaded_file($fileInput['tmp_name'], $this->uploadDir . $newName)
            ? $newName
            : $fallback;
    }

    /**
     * Upload d'un fichier unique en restreignant l'extension (utilisé pour
     * les images du panneau "paramètres HUD").
     */
    public function uploadSingleImage(array $fileInput): ?string
    {
        if (empty($fileInput['name']) || $fileInput['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $ext = strtolower(pathinfo($fileInput['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return null;
        }

        $base = pathinfo($fileInput['name'], PATHINFO_FILENAME);
        $clean = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $base) . '.' . $ext;

        return move_uploaded_file($fileInput['tmp_name'], $this->uploadDir . $clean) ? $clean : null;
    }

    /**
     * Upload multiple (galerie, musiques...). $filesArray = $_FILES['champ']
     * au format PHP natif (name[], tmp_name[], error[]...).
     *
     * @return string[] noms de fichiers stockés avec succès
     */
    public function uploadMultiple(array $filesArray, string $prefix = ''): array
    {
        $stored = [];

        if (empty($filesArray['name']) || empty($filesArray['name'][0])) {
            return $stored;
        }

        foreach ($filesArray['name'] as $key => $originalName) {
            if ($filesArray['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }

            $newName = $prefix . time() . '_' . uniqid() . '_' . $this->sanitizeFilename($originalName);
            if (move_uploaded_file($filesArray['tmp_name'][$key], $this->uploadDir . $newName)) {
                $stored[] = $newName;
            }
        }

        return $stored;
    }

    public function fileExists(?string $filename): bool
    {
        return !empty($filename) && file_exists($this->uploadDir . $filename);
    }

    private function sanitizeFilename(string $name): string
    {
        return basename($name);
    }
}