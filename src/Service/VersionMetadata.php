<?php

declare(strict_types=1);

namespace App\Service;

final class VersionMetadata
{
    /**
     * @return array{
     *     siteVersion: string,
     *     appBuild: int,
     *     updated: array{day: string, num: int, month: string, year: int}
     * }
     */
    public static function load(): array
    {
        $path = dirname(__DIR__, 2) . '/config/version.json';
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('Impossible de lire les métadonnées de version.');
        }

        try {
            $metadata = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \UnexpectedValueException('Les métadonnées de version ne sont pas un JSON valide.', 0, $exception);
        }

        if (
            !is_array($metadata)
            || !isset($metadata['siteVersion'], $metadata['appBuild'], $metadata['updated'])
            || !is_string($metadata['siteVersion'])
            || !preg_match('/^\d+\.\d+\.\d+$/D', $metadata['siteVersion'])
            || !is_int($metadata['appBuild'])
            || $metadata['appBuild'] < 0
            || !is_array($metadata['updated'])
            || !isset(
                $metadata['updated']['day'],
                $metadata['updated']['num'],
                $metadata['updated']['month'],
                $metadata['updated']['year']
            )
            || !is_string($metadata['updated']['day'])
            || !is_int($metadata['updated']['num'])
            || !is_string($metadata['updated']['month'])
            || !is_int($metadata['updated']['year'])
        ) {
            throw new \UnexpectedValueException('Les métadonnées de version sont invalides.');
        }

        return $metadata;
    }
}
