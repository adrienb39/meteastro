<?php

declare(strict_types=1);

$versionFile = dirname(__DIR__) . '/config/version.json';
$requestedVersion = $argv[1] ?? null;

if (!is_string($requestedVersion) || !preg_match('/^\d+\.\d+\.\d+$/D', $requestedVersion)) {
    fwrite(STDERR, "Usage : php bin/set-version.php <major.minor.patch>\n");
    exit(2);
}

$contents = file_get_contents($versionFile);
if ($contents === false) {
    throw new RuntimeException('Impossible de lire les métadonnées de version.');
}

try {
    $metadata = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    throw new UnexpectedValueException('Les métadonnées de version ne sont pas un JSON valide.', 0, $exception);
}

if (
    !is_array($metadata)
    || !isset($metadata['siteVersion'])
    || !is_string($metadata['siteVersion'])
    || !preg_match('/^\d+\.\d+\.\d+$/D', $metadata['siteVersion'])
    || !isset($metadata['appBuild'])
    || !is_int($metadata['appBuild'])
    || $metadata['appBuild'] < 0
) {
    throw new UnexpectedValueException('Les métadonnées de version sont invalides.');
}

if ($requestedVersion === $metadata['siteVersion']) {
    printf("Version inchangée : %s (build %d).\n", $metadata['siteVersion'], $metadata['appBuild']);
    exit(0);
}

if ($metadata['appBuild'] === PHP_INT_MAX) {
    throw new OverflowException('Le numéro de build ne peut plus être incrémenté.');
}

$weekdayNames = [
    1 => 'Lundi',
    2 => 'Mardi',
    3 => 'Mercredi',
    4 => 'Jeudi',
    5 => 'Vendredi',
    6 => 'Samedi',
    7 => 'Dimanche',
];
$monthNames = [
    1 => 'Janvier',
    2 => 'Février',
    3 => 'Mars',
    4 => 'Avril',
    5 => 'Mai',
    6 => 'Juin',
    7 => 'Juillet',
    8 => 'Août',
    9 => 'Septembre',
    10 => 'Octobre',
    11 => 'Novembre',
    12 => 'Décembre',
];
$today = new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));

$metadata['siteVersion'] = $requestedVersion;
$metadata['appBuild']++;
$metadata['updated'] = [
    'day' => $weekdayNames[(int) $today->format('N')],
    'num' => (int) $today->format('j'),
    'month' => $monthNames[(int) $today->format('n')],
    'year' => (int) $today->format('Y'),
];
$contents = json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
$directory = dirname($versionFile);
$temporaryFile = tempnam($directory, '.version-');

if ($temporaryFile === false) {
    throw new RuntimeException('Impossible de créer un fichier temporaire à côté de la source de version.');
}

if (dirname($temporaryFile) !== $directory) {
    unlink($temporaryFile);
    throw new RuntimeException('Le fichier temporaire doit être créé dans le dossier de version.');
}

try {
    $bytesWritten = file_put_contents($temporaryFile, $contents, LOCK_EX);
    if ($bytesWritten !== strlen($contents)) {
        throw new RuntimeException('Impossible d’écrire complètement les métadonnées de version.');
    }

    $permissions = fileperms($versionFile);
    if ($permissions === false || !chmod($temporaryFile, $permissions & 0777)) {
        throw new RuntimeException('Impossible de préserver les permissions de la source de version.');
    }

    if (!rename($temporaryFile, $versionFile)) {
        throw new RuntimeException('Impossible de remplacer la source de version.');
    }
} finally {
    if (is_file($temporaryFile) && !unlink($temporaryFile)) {
        fwrite(STDERR, "Impossible de supprimer le fichier temporaire : {$temporaryFile}\n");
    }
}

printf("Version mise à jour : %s (build %d).\n", $metadata['siteVersion'], $metadata['appBuild']);
