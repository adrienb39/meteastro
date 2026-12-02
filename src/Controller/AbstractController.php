<?php

namespace App\Controller;

use App\Service\VersionMetadata;

abstract class AbstractController
{
    private const TEMPLATES_DIR = __DIR__ . '/../../templates/';

    /** Variables attendues par base.php : évite les « Undefined variable ». */
    private const LAYOUT_DEFAULTS = [
        'bodyClass'    => '',
        'isAurora'     => false,
        'isMatrixGrid' => false,
        'isStarfield'  => false,
        'isDeepSpace'  => false,
        'isSupernova'  => false,
        'isBlueprint'  => false,
    ];

    // -------------------------------------------------------------------
    // Session / messages flash
    // -------------------------------------------------------------------

    protected function ensureSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /** Ajoute un message flash, lu une fois par pullFlashes() puis effacé. */
    protected function flash(string $type, string $message): void
    {
        $this->ensureSession();
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    // -------------------------------------------------------------------
    // Rendu
    // -------------------------------------------------------------------

    /** Rend le template dans le layout commun (templates/base.php). */
    protected function render(string $template, array $data = []): void
    {
        $content = $this->renderPartial($template, $data);

        // Le layout reçoit $content + ses variables par défaut + les données de la vue
        extract(['version' => VersionMetadata::load()] + $data + self::LAYOUT_DEFAULTS, EXTR_SKIP);

        require self::TEMPLATES_DIR . 'base.php';
    }

    /** Rend un template sans layout et retourne le HTML. */
    protected function renderPartial(string $template, array $data = []): string
    {
        extract($data + self::LAYOUT_DEFAULTS, EXTR_SKIP);

        ob_start();
        try {
            include self::TEMPLATES_DIR . ltrim($template, '/') . '.php';
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return ob_get_clean();
    }

    protected function renderMenuItems(array $items, int $parentId = 0): string
    {
        $html = '';
        foreach ($items as $item) {
            if ($item->getParent() !== $parentId) {
                continue;
            }

            $hasChildren = false;
            foreach ($items as $child) {
                if ($child->getParent() === $item->getId()) {
                    $hasChildren = true;
                    break;
                }
            }

            $class = htmlspecialchars((string) ($item->getClass() ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $url = htmlspecialchars($item->getUrl(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $name = htmlspecialchars(ucfirst($item->getMenuName()), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if ($hasChildren) {
                $html .= '<li class="nav-item dropdown">';
                $html .= '<a class="nav-link dropdown-toggle ' . $class . '" href="' . $url . '" role="button" data-bs-toggle="dropdown" aria-expanded="false">' . $name . '</a>';
                $html .= '<ul class="dropdown-menu shadow border-0 animate slideIn">';
                $html .= $this->renderMenuItems($items, $item->getId());
                $html .= '</ul></li>';
                continue;
            }

            $linkClass = $parentId === 0 ? 'nav-link' : 'dropdown-item';
            $html .= '<li><a class="' . $linkClass . ' ' . $class . '" href="' . $url . '">' . $name . '</a></li>';
        }

        return $html;
    }

    public function renderError(int $code = 404, ?string $message = null, array $data = []): void
    {
        http_response_code($code);

        $defaultMessages = [
            403 => "Accès refusé. Vous n'avez pas les autorisations nécessaires.",
            404 => "Désolé, la page que vous recherchez s'est évaporée dans le cosmos.",
            500 => 'Une erreur interne est survenue sur le serveur.',
        ];

        $viewParams = array_merge([
            'code'    => $code,
            'message' => $message ?? ($defaultMessages[$code] ?? 'Une erreur est survenue.'),
        ], $data);

        $this->render('error/404', $viewParams);
        exit;
    }

    // -------------------------------------------------------------------
    // Redirections / réponses JSON
    // -------------------------------------------------------------------

    protected function redirect(string $url, int $status = 302): void
    {
        header('Location: ' . $url, true, $status);
        exit;
    }

    protected function isAjax(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Requête AJAX : répond en JSON avec le code $status.
     * Requête classique : redirige vers $redirectUrl.
     */
    protected function jsonOrRedirect(array $payload, string $redirectUrl, int $status = 200): void
    {
        if ($this->isAjax()) {
            $this->json($payload, $status);
            return;
        }

        $this->redirect($redirectUrl);
    }
}