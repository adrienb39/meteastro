<?php

declare(strict_types=1);

namespace App\Service;

final class PublicDirectory
{
    public static function root(): string
    {
        static $root;
        if ($root !== null) {
            return $root;
        }

        $projectRoot = dirname(__DIR__, 2);
        $paths = require $projectRoot . '/config/paths.php';
        $directory = $paths['public_directory'] ?? null;

        if (!is_string($directory) || trim($directory) === '') {
            throw new \UnexpectedValueException('Le chemin du dossier public est invalide.');
        }

        $directory = rtrim($directory, '/\\');
        $isAbsolute = str_starts_with($directory, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $directory) === 1;

        $root = $isAbsolute
            ? $directory
            : $projectRoot . DIRECTORY_SEPARATOR . $directory;

        return $root;
    }
}
