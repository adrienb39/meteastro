<?php

declare(strict_types=1);

use App\Container;
use App\Controller\ErrorController;
use App\Service\PublicDirectory;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------

define('ROOT_PATH', realpath(__DIR__ . '/..'));

require_once ROOT_PATH . '/vendor/autoload.php';
require_once ROOT_PATH . '/config/bootstrap.php'; // doit définir $entityManager

/** @var EntityManager $entityManager */
$routes = require ROOT_PATH . '/config/routes.php';

// ---------------------------------------------------------------------------
// Conteneur d'injection de dépendances
// ---------------------------------------------------------------------------

$container = new Container();
$container->set(Container::class, fn() => $container);

$container->set(EntityManagerInterface::class, fn() => $entityManager);
$container->set(EntityManager::class, fn() => $entityManager);
$container->set('$entityManager', fn() => $entityManager);

$container->value('$uploadDir',    PublicDirectory::root() . '/uploads');
$container->value('$smtpHost',     getenv('SMTP_HOST') ?: 'smtp.gmail.com');
$container->value('$smtpUsername', getenv('SMTP_USER') ?: '');
$container->value('$smtpPassword', getenv('SMTP_PASS') ?: '');

// Services à paramètres scalaires : à adapter à leurs constructeurs réels.
// $container->set(\App\Service\UploadManager::class,
//     fn() => new \App\Service\UploadManager(PublicDirectory::root() . '/uploads'));
// $container->set(\App\Service\ContenuMailer::class,
//     fn() => new \App\Service\ContenuMailer(/* adresse de modération, config SMTP... */));

// ---------------------------------------------------------------------------
// Routage
// ---------------------------------------------------------------------------

/** Paramètres de route => motif regex capturant. */
const ROUTE_PLACEHOLDERS = [
    '{id}'                => '(\d+)',
    '{idSection}'         => '(\d+)',
    '{idContenuSection}'  => '(\d+)',
    '{validationId}'      => '(\d+)',
    '{titre}'             => '([a-zA-Z0-9-]+)',
    '{url}'               => '([a-zA-Z0-9-]+)',
    '{qrCodeUrl}'         => '([a-zA-Z0-9-]+)',
    '{token}'             => '([a-zA-Z0-9\-]+)',
    '{numeroInscription}' => '([_a-zA-Z0-9\-]+)',
    '{page}'              => '([a-zA-Z0-9\-]+)',
    '{action}'            => '([a-zA-Z0-9\-]+)',
    '{type}'               => '([a-zA-Z\-]+)',
    '{slugRandonnee}'     => '([a-zA-Z0-9\-]+)',
];

const ROUTE_INTEGER_PLACEHOLDERS = ['id', 'idSection', 'idContenuSection', 'validationId'];

/**
 * Transforme '/qrcodes/edit/{id}' en '#^/qrcodes/edit/(\d+)$#'.
 */
function compileRoute(string $pattern): string
{
    return '#^' . strtr($pattern, ROUTE_PLACEHOLDERS) . '$#';
}

/**
 * Cherche la route correspondant à l'URI.
 *
 * @return array{0: string, 1: string, 2: array<int, int|string>}|null
 *         [classe du contrôleur, action, paramètres capturés]
 */
function matchRoute(array $routes, string $uri): ?array
{
    foreach ($routes as $pattern => [$controllerName, $action]) {
        if (preg_match(compileRoute($pattern), $uri, $matches)) {
            $parameters = array_slice($matches, 1);
            preg_match_all('/\{([a-zA-Z][a-zA-Z0-9_]*)\}/', $pattern, $placeholderMatches);

            foreach ($placeholderMatches[1] as $index => $placeholder) {
                if (in_array($placeholder, ROUTE_INTEGER_PLACEHOLDERS, true)) {
                    $parameters[$index] = (int) $parameters[$index];
                }
            }

            return ["App\\Controller\\{$controllerName}", $action, $parameters];
        }
    }

    return null;
}

// ---------------------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------------------

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

try {
    $match = matchRoute($routes, $uri);

    if ($match === null) {
        $container->get(ErrorController::class)->error404();
        exit;
    }

    [$controllerClass, $action, $params] = $match;

    $controller = $container->get($controllerClass);

    if (!is_callable([$controller, $action])) {
        throw new \BadMethodCallException("Action introuvable : {$controllerClass}::{$action}()");
    }

    $controller->$action(...$params);
} catch (\Throwable $e) {
    error_log(sprintf(
        "[%s] %s dans %s:%d\n%s",
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    ));

    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Une erreur interne est survenue.';
}