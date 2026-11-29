<?php

namespace App\Controller;

use App\Entity\MenuConnect;
use App\Entity\MenuPrincipal;
use Doctrine\ORM\EntityManagerInterface;

class ErrorController extends AbstractController
{
    private const IP_LIST_FILE = __DIR__ . '/../../iplist.txt';
    private const IP_MONTHLY_FILE = __DIR__ . '/../../iplist_date.txt';

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function error404(): void
    {
        $this->ensureSession();

        $isConnected = isset($_SESSION['email'], $_SESSION['password']);

        $entityClass = $isConnected ? MenuConnect::class : MenuPrincipal::class;
        $menuItems = $this->entityManager
            ->getRepository($entityClass)
            ->findBy([], ['parent' => 'ASC', 'id' => 'ASC']);

        // Statistiques de visite
        $ip = $this->getIP();
        if ($ip !== null) {
            $this->addUniqueIP($ip);
            $this->addUniqueIPMonthly($ip);
        }

        $this->renderError(404, null, [
            'nombreVisite' => $this->getUniqueVisitor(),
            'isConnected'  => $isConnected,
            'userName'     => $isConnected ? ($_SESSION['name'] ?? '') : '',
            'userEmail'    => $isConnected ? ($_SESSION['email'] ?? '') : '',
            'menuHtml'     => $this->buildMenuHtml($menuItems),
            'jsonPlaylist' => '[]', // pas de playlist sur une page 404
        ]);
    }

    // -------------------------------------------------------------------
    // Menu
    // -------------------------------------------------------------------

    /** @param array<int, object> $items */
    private function buildMenuHtml(array $items): string
    {
        $byParent = [];
        foreach ($items as $item) {
            $byParent[(int) $item->getParent()][] = $item;
        }

        return $this->renderMenuLevel($byParent, 0);
    }

    /** @param array<int, array<int, object>> $byParent */
    private function renderMenuLevel(array $byParent, int $parentId, array $visited = []): string
    {
        $html = '';

        foreach ($byParent[$parentId] ?? [] as $item) {
            $id = (int) $item->getId();
            if (isset($visited[$id])) {
                continue; // protection contre un parent cyclique en base
            }

            $label = $this->e($this->ucfirst((string) $item->getMenuName()));
            $url   = $this->e((string) $item->getUrl());
            $class = $this->e((string) ($item->getClass() ?? ''));

            if (!empty($byParent[$id])) {
                $children = $this->renderMenuLevel($byParent, $id, $visited + [$id => true]);

                $html .= '<li class="nav-item dropdown">'
                    . '<a class="nav-link dropdown-toggle ' . $class . '" href="' . $url . '"'
                    . ' role="button" data-bs-toggle="dropdown" aria-expanded="false">' . $label . '</a>'
                    . '<ul class="dropdown-menu shadow border-0 animate slideIn">' . $children . '</ul>'
                    . '</li>';
            } else {
                $linkClass = $parentId === 0 ? 'nav-link' : 'dropdown-item';
                $html .= '<li><a class="' . $linkClass . ' ' . $class . '" href="' . $url . '">' . $label . '</a></li>';
            }
        }

        return $html;
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** ucfirst compatible UTF-8 (« énergie » → « Énergie »). */
    private function ucfirst(string $value): string
    {
        return mb_strtoupper(mb_substr($value, 0, 1)) . mb_substr($value, 1);
    }

    // -------------------------------------------------------------------
    // Statistiques de visites
    // -------------------------------------------------------------------

    /** Adresse IP du client (REMOTE_ADDR : les en-têtes X-Forwarded-* sont falsifiables). */
    private function getIP(): ?string
    {
        $ip = trim($_SERVER['REMOTE_ADDR'] ?? '');

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }

    /** @return string[] */
    private function readIpList(): array
    {
        if (!is_file(self::IP_LIST_FILE)) {
            return [];
        }

        $content = (string) file_get_contents(self::IP_LIST_FILE);

        return array_values(array_filter(array_map('trim', explode(',', $content))));
    }

    /** Ajoute l'IP à iplist.txt (format « ip1,ip2,... ») si elle n'y figure pas. */
    private function addUniqueIP(string $ip): void
    {
        $list = $this->readIpList();

        if (in_array($ip, $list, true)) {
            return;
        }

        $toWrite = $list === [] ? $ip : ',' . $ip;
        file_put_contents(self::IP_LIST_FILE, $toWrite, FILE_APPEND | LOCK_EX);
    }

    private function getUniqueVisitor(): int
    {
        return count($this->readIpList());
    }

    /** Journal mensuel : une ligne « YYYY-MM-IP » par IP et par mois. */
    private function addUniqueIPMonthly(string $ip): void
    {
        $record = date('Y-m') . '-' . $ip;

        $lines = is_file(self::IP_MONTHLY_FILE)
            ? array_map('trim', file(self::IP_MONTHLY_FILE, FILE_IGNORE_NEW_LINES) ?: [])
            : [];

        // Comparaison exacte : « 1.2.3.4 » ne doit pas matcher « 1.2.3.45 »
        if (!in_array($record, $lines, true)) {
            file_put_contents(self::IP_MONTHLY_FILE, $record . "\n", FILE_APPEND | LOCK_EX);
        }
    }
}