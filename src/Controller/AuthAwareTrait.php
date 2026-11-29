<?php

namespace App\Controller\Concerns;

/**
 * Petites briques transverses dont AbstractController ne s'occupe pas
 * (session/auth, messages flash, réponses JSON pour les appels XHR).
 * Utilisé par ContenuController et ModerationController.
 */
trait AuthAwareTrait
{
    protected function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function requireLogin(): void
    {
        $this->ensureSession();
        if (empty($_SESSION['user_id'])) {
            $this->redirect('connexion/login.php');
        }
    }

    protected function requireAdmin(): void
    {
        $this->requireLogin();
        if (empty($_SESSION['is_admin'])) {
            $this->renderError(403);
        }
    }

    protected function currentUserId(): int
    {
        $this->ensureSession();
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    protected function flash(string $type, string $message): void
    {
        $this->ensureSession();
        $_SESSION['flash'][$type][] = $message;
    }

    protected function isXhr(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    /**
     * Réponse JSON pour les appels XHR (formulaires en AJAX), sinon redirection
     * classique. $httpStatus permet au JS existant (qui ne teste que
     * `xhr.status === 200`) de distinguer succès/échec sans parser le JSON.
     */
    protected function jsonOrRedirect(array $payload, string $fallbackUrl = 'index.php', int $httpStatus = 200): void
    {
        if ($this->isXhr()) {
            http_response_code($httpStatus);
            header('Content-Type: application/json');
            echo json_encode($payload);
            exit;
        }
        if ($httpStatus >= 400 && isset($payload['message'])) {
            $this->flash('error', $payload['message']);
        }
        $this->redirect($fallbackUrl);
    }
}
