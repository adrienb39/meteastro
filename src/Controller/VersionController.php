<?php

namespace App\Controller;

final class VersionController
{
    public function show(): void
    {
        $metadata = require dirname(__DIR__, 2) . '/public/version.php';
        $siteVersion = $metadata['siteVersion'] ?? null;
        $appBuild = $metadata['appBuild'] ?? null;

        if (
            !is_string($siteVersion)
            || !preg_match('/^\d+\.\d+\.\d+$/D', $siteVersion)
            || !is_int($appBuild)
            || $appBuild < 0
        ) {
            throw new \UnexpectedValueException('Les métadonnées de version sont invalides.');
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        echo json_encode([
            'status' => 'success',
            'version' => $siteVersion,
            'siteVersion' => $siteVersion,
            'appBuild' => $appBuild,
            'appVersion' => $siteVersion . '+' . $appBuild,
            'updated' => $metadata['updated'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
