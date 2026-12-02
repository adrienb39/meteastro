<?php

declare(strict_types=1);

$publicDirectory = $_ENV['PUBLIC_DIRECTORY']
    ?? $_SERVER['PUBLIC_DIRECTORY']
    ?? getenv('PUBLIC_DIRECTORY')
    ?: 'public';

return [
    'public_directory' => $publicDirectory,
];
