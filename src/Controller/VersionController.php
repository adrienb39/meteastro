<?php

namespace App\Controller;

use App\Service\VersionMetadata;

final class VersionController
{
    public function show(): void
    {
        $metadata = VersionMetadata::load();
        $siteVersion = $metadata['siteVersion'];
        $appBuild = $metadata['appBuild'];

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        echo json_encode([
            'status' => 'success',
            'version' => $siteVersion,
            'siteVersion' => $siteVersion,
            'appBuild' => $appBuild,
            'appVersion' => $siteVersion . '+' . $appBuild,
            'updated' => $metadata['updated'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
