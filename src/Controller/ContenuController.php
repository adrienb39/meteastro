<?php

namespace App\Controller;

use App\Controller\Concerns\AuthAwareTrait;
use App\Entity\Astronomie;
use App\Entity\MenuConnect;
use App\Entity\Meteorologie;
use App\Service\ContenuMailer;
use App\Service\UploadManager;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Remplace contenu.php (page complète) + divers/contenu.php (popup de création,
 * inclus dans contenu.php). Toute la logique métier qui traînait dans le HTML
 * est ici ; les templates ne font plus que de l'affichage et s'intègrent dans
 * le layout commun via AbstractController::render() (base.php).
 *
 * NB sécurité : le nom de table cible ('astronomie' | 'meteorologie') est
 * résolu une seule fois via resolveEntityClass(), jamais interpolé
 * directement dans une requête.
 */
class ContenuController extends AbstractController
{
    use AuthAwareTrait;

    private const TYPES = [
        'astronomie' => Astronomie::class,
        'meteorologie' => Meteorologie::class,
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private ContenuMailer $mailer,
        private UploadManager $uploads,
    ) {
    }

    /**
     * GET /contenu — espace création : liste des publications de l'utilisateur
     * + panneaux popup/édition/paramètres.
     */
    public function index(): void
    {
        $this->requireLogin();
        $userId = $this->currentUserId();

        $itemId = $this->requestInt('id'); // ?id=xx -> item à afficher dans le panneau paramètres
        $requestedType = isset($_GET['type']) ? trim((string) $_GET['type']) : null;
        $requestedType = $requestedType !== '' ? $requestedType : null;

        $userList = $this->getUserPublications($userId);
        try {
            $currentItem = $itemId
                ? $this->loadOwnedItem($itemId, $userId, $requestedType)
                : $this->loadFirstItem($userId);
        } catch (\InvalidArgumentException $e) {
            $this->renderError(404, $e->getMessage());
            return;
        }

        if ($itemId && !$currentItem) {
            $this->renderError(404, "Cette publication n'existe pas ou ne vous appartient pas.");
            return;
        }

        $menuItems = $this->em->getRepository(MenuConnect::class)
            ->findBy([], ['parent' => 'ASC', 'id' => 'ASC']);

        $this->render('contenu/index', [
            'catsAstro' => $this->getCategories(Astronomie::class),
            'catsMeteo' => $this->getCategories(Meteorologie::class),
            'userList' => $userList,
            'currentItem' => $currentItem,
            'itemType' => $currentItem ? strtolower($currentItem->getType()) : null,
            'settingsShouldOpen' => $itemId !== null,
            'flashes' => $this->pullFlashes(),
            'isConnected' => true,
            'userName' => (string) ($_SESSION['name'] ?? ''),
            'userEmail' => (string) ($_SESSION['email'] ?? ''),
            'menuHtml' => $this->renderMenuItems($menuItems),
        ]);
    }

    /**
     * POST /contenu/creer/{type} — remplace traiterInsertion() de divers/contenu.php.
     */
    public function create(string $type): void
    {
        $this->requireLogin();

        try {
            $entityClass = $this->resolveEntityClass($type);
        } catch (\InvalidArgumentException $e) {
            $this->renderError(404, $e->getMessage());
            return;
        }

        if (!$this->hasValidUpload('uploadfile')) {
            $this->jsonOrRedirect(['status' => 'error', 'message' => "Erreur lors du téléchargement de l'image de couverture."], '/contenu', 422);
            return;
        }

        $newCategory = trim((string) ($_POST['new_category'] ?? ''));
        $selectedCategory = trim((string) ($_POST['title_select'] ?? ''));
        $title = $newCategory !== '' ? $newCategory : $selectedCategory;

        if ($title === '' || mb_strlen($title, 'UTF-8') > 100) {
            $this->jsonOrRedirect(['status' => 'error', 'message' => 'Veuillez sélectionner ou créer une catégorie.'], '/contenu', 422);
            return;
        }

        $titleContent = trim((string) ($_POST['title_contenu'] ?? ''));
        if ($titleContent === '' || mb_strlen($titleContent, 'UTF-8') > 100) {
            $this->jsonOrRedirect(['status' => 'error', 'message' => 'Le titre de la publication est obligatoire et limité à 100 caractères.'], '/contenu', 422);
            return;
        }

        $storedFiles = [];
        $filename = $this->uploads->uploadSingleImage($_FILES['uploadfile']);
        if ($filename === null) {
            $this->jsonOrRedirect(['status' => 'error', 'message' => "L'image de couverture est invalide ou dépasse la taille autorisée."], '/contenu', 422);
            return;
        }
        $storedFiles[] = $filename;

        $backgroundInput = $_FILES['background_img'] ?? [];
        $backgroundFilename = null;
        if ($this->countSelectedUploads($backgroundInput) > 0) {
            $backgroundFilename = $this->uploads->uploadSingleImage($backgroundInput, 'bg_');
            if ($backgroundFilename === null) {
                $this->rejectUpload('L’image de fond doit être une image valide de moins de 20 Mo.', $storedFiles);
                return;
            }
            $storedFiles[] = $backgroundFilename;
        }

        $galleryInput = $_FILES['gallery_files'] ?? [];
        $galleryFiles = $this->uploads->uploadMultipleImages($galleryInput, 'gal_');
        if (count($galleryFiles) !== $this->countSelectedUploads($galleryInput)) {
            $this->rejectUpload('Chaque fichier de la galerie doit être une image valide de moins de 20 Mo.', [...$storedFiles, ...$galleryFiles]);
            return;
        }
        $storedFiles = [...$storedFiles, ...$galleryFiles];

        $musicInput = $_FILES['music_files'] ?? [];
        $musicFiles = $this->uploads->uploadMultipleAudio($musicInput, 'music_');
        if (count($musicFiles) !== $this->countSelectedUploads($musicInput)) {
            $this->rejectUpload('Chaque fichier musical doit être un fichier audio valide de moins de 20 Mo.', [...$storedFiles, ...$musicFiles]);
            return;
        }

        $entity = new $entityClass();
        $entity->setTitle($title);
        $entity->setTitleContenu($titleContent);
        $entity->setContenu((string) ($_POST['contenu'] ?? ''));
        $entity->setFilename($filename);
        $entity->setBackgroundImg($backgroundFilename);
        $entity->setGalleryImages(implode(',', $galleryFiles) ?: null);
        $entity->setMusicFile(implode(',', $musicFiles) ?: null);
        $entity->setVerified('n');
        $entity->setUser($this->em->getReference(\App\Entity\User::class, $this->currentUserId()));

        $this->em->persist($entity);
        $this->em->flush();

        $this->mailer->envoyerMailModeration($type, [
            'id' => $entity->getId(),
            'title' => $entity->getTitle(),
            'title_c' => $entity->getTitleContenu(),
            'contenu' => $entity->getContenu(),
            'filename' => $entity->getFilename(),
            'background_img' => $entity->getBackgroundImg(),
            'music_file' => $entity->getMusicFile(),
        ], isEdit: false);

        $this->jsonOrRedirect(['status' => 'created', 'id' => $entity->getId()], '/contenu');
    }

    /**
     * POST /contenu/modifier — remplace le bloc de traitement POST de contenu.php.
     */
    public function edit(): void
    {
        $this->requireLogin();
        $userId = $this->currentUserId();

        $id = (int) ($_POST['id'] ?? 0);

        try {
            $entityClass = $this->resolveEntityClass($_POST['type'] ?? '');
        } catch (\InvalidArgumentException $e) {
            $this->renderError(404, $e->getMessage());
            return;
        }

        $item = $this->em->getRepository($entityClass)->findOneBy(['id' => $id, 'userId' => $userId]);
        if (!$item) {
            $this->renderError(404, "Cette publication n'existe pas ou ne vous appartient pas.");
            return;
        }

        $titleContent = trim((string) ($_POST['title_contenu'] ?? ''));
        if ($titleContent === '' || mb_strlen($titleContent, 'UTF-8') > 100) {
            $this->jsonOrRedirect(['status' => 'error', 'message' => 'Le titre de la publication est obligatoire et limité à 100 caractères.'], '/contenu', 422);
            return;
        }

        $storedFiles = [];
        $filename = $item->getFilename();
        $backgroundFilename = $item->getBackgroundImg();
        foreach ([
            'uploadfile' => ['prefix' => '', 'setter' => 'cover'],
            'background_img' => ['prefix' => 'bg_', 'setter' => 'background'],
        ] as $field => $config) {
            $input = $_FILES[$field] ?? [];
            if ($this->countSelectedUploads($input) === 0) {
                continue;
            }
            $uploaded = $this->uploads->uploadSingleImage($input, $config['prefix']);
            if ($uploaded === null) {
                $this->rejectUpload('Les images doivent être valides et faire moins de 20 Mo.', $storedFiles);
                return;
            }
            $storedFiles[] = $uploaded;
            if ($config['setter'] === 'cover') {
                $filename = $uploaded;
            } else {
                $backgroundFilename = $uploaded;
            }
        }

        $galleryInput = $_FILES['gallery_files'] ?? [];
        $galleryFiles = $this->uploads->uploadMultipleImages($galleryInput, 'gal_');
        if (count($galleryFiles) !== $this->countSelectedUploads($galleryInput)) {
            $this->rejectUpload('Chaque fichier de la galerie doit être une image valide de moins de 20 Mo.', [...$storedFiles, ...$galleryFiles]);
            return;
        }
        $storedFiles = [...$storedFiles, ...$galleryFiles];

        $musicInput = $_FILES['music_files'] ?? [];
        $musicFiles = $this->uploads->uploadMultipleAudio($musicInput, 'music_');
        if (count($musicFiles) !== $this->countSelectedUploads($musicInput)) {
            $this->rejectUpload('Chaque fichier musical doit être un fichier audio valide de moins de 20 Mo.', [...$storedFiles, ...$musicFiles]);
            return;
        }

        $item->setTitleContenu($titleContent);
        $item->setContenu((string) ($_POST['contenu'] ?? ''));
        $item->setFilename($filename);
        $item->setBackgroundImg($backgroundFilename);
        $item->setGalleryImages($this->mergeFileNames($item->getGalleryImages(), $galleryFiles));
        $item->setMusicFile($this->mergeFileNames($item->getMusicFile(), $musicFiles));
        $item->setVerified('n');

        $this->em->flush();

        $this->mailer->envoyerMailModeration($_POST['type'], [
            'id' => $item->getId(),
            'title_c' => $item->getTitleContenu(),
            'contenu' => $item->getContenu(),
            'filename' => $item->getFilename(),
            'background_img' => $item->getBackgroundImg(),
            'gallery_images' => $item->getGalleryImages(),
            'music_file' => $item->getMusicFile(),
        ], isEdit: true);

        $this->jsonOrRedirect(['status' => 'updated'], '/contenu');
    }

    /**
     * POST /contenu/parametres — remplace le bloc "CONTROL_CENTER" (mise à jour
     * du HUD : show_images / enable_music / background_mode / hud_feed_id).
     */
    public function updateSettings(): void
    {
        $this->requireLogin();
        $userId = $this->currentUserId();

        $itemId = (int) ($_POST['item_id'] ?? 0);
        $type = strtolower(trim($_POST['item_type'] ?? ''));

        try {
            $entityClass = $this->resolveEntityClass($type);
        } catch (\InvalidArgumentException $e) {
            $this->renderError(404, $e->getMessage());
            return;
        }

        $item = $itemId > 0
            ? $this->em->getRepository($entityClass)->findOneBy(['id' => $itemId, 'userId' => $userId])
            : null;

        if (!$item) {
            $this->renderError(403, 'Élément introuvable ou accès refusé.');
            return;
        }

        $item->setShowImages(isset($_POST['show_images']) ? 1 : 0);
        $item->setEnableMusic(isset($_POST['enable_music']) ? 1 : 0);

        if ($entityClass === Astronomie::class) {
            $item->setBackgroundMode($_POST['bg_mode'] ?? 'animated');
            $item->setHudFeedId(trim($_POST['feed_id'] ?? ''));
        }

        $newImage = $this->uploads->uploadSingleImage($_FILES['uploadfile'] ?? []);
        if ($newImage !== null) {
            $item->setFilename($newImage);
        }

        $this->em->flush();

        $this->flash('success', 'Configuration [Matrice: ' . strtoupper($type) . '] appliquée et synchronisée avec succès.');
        $this->redirect('/contenu?id=' . $item->getId() . '&type=' . rawurlencode(strtolower($item->getType())));
    }

    // -------------------------------------------------------------------
    // Requêtes de lecture
    // -------------------------------------------------------------------

    private function getCategories(string $entityClass): array
    {
        $qb = $this->em->createQueryBuilder();
        $rows = $qb->select('DISTINCT e.title')
            ->from($entityClass, 'e')
            ->where('e.title IS NOT NULL')
            ->andWhere("e.title != ''")
            ->orderBy('e.title', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_column($rows, 'title');
    }

    /** Union astronomie + météorologie pour un utilisateur, triée par id desc. */
    private function getUserPublications(int $userId): array
    {
        $astro = $this->em->getRepository(Astronomie::class)->findBy(['userId' => $userId]);
        $meteo = $this->em->getRepository(Meteorologie::class)->findBy(['userId' => $userId]);

        $all = array_merge($astro, $meteo);
        usort($all, fn($a, $b) => $b->getId() <=> $a->getId());

        return $all;
    }

    private function loadOwnedItem(int $id, int $userId, ?string $type = null): ?object
    {
        $classes = $type === null ? self::TYPES : [$this->resolveEntityClass($type)];
        foreach ($classes as $class) {
            $item = $this->em->getRepository($class)->findOneBy(['id' => $id, 'userId' => $userId]);
            if ($item) {
                return $item;
            }
        }
        return null;
    }

    private function loadFirstItem(int $userId): ?object
    {
        foreach (self::TYPES as $class) {
            $item = $this->em->getRepository($class)->findOneBy(['userId' => $userId], ['id' => 'ASC']);
            if ($item) {
                return $item;
            }
        }
        return null;
    }

    // -------------------------------------------------------------------
    // Utilitaires internes
    // -------------------------------------------------------------------

    private function resolveEntityClass(string $type): string
    {
        $type = strtolower(trim($type));
        // tolère les variantes déjà rencontrées dans l'ancien code ('météorologie', 'astronomy'...)
        $normalized = match (true) {
            in_array($type, ['astronomie', 'astronomy'], true) => 'astronomie',
            in_array($type, ['meteorologie', 'météorologie', 'meteorology'], true) => 'meteorologie',
            default => null,
        };

        if ($normalized === null || !isset(self::TYPES[$normalized])) {
            throw new \InvalidArgumentException("Type de contenu invalide : {$type}");
        }

        return self::TYPES[$normalized];
    }

    private function hasValidUpload(string $field): bool
    {
        return isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK;
    }

    private function requestInt(string $key): ?int
    {
        return isset($_GET[$key]) ? (int) $_GET[$key] : null;
    }

    private function pullFlashes(): array
    {
        $this->ensureSession();
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flashes;
    }

    private function renderMenuItems(array $items, int $parentId = 0): string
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

    private function countSelectedUploads(array $files): int
    {
        $names = $files['name'] ?? '';
        if (is_array($names)) {
            return count(array_filter($names, static fn($name): bool => trim((string) $name) !== ''));
        }

        return trim((string) $names) === '' ? 0 : 1;
    }

    private function rejectUpload(string $message, array $storedFiles = []): void
    {
        foreach ($storedFiles as $filename) {
            $this->uploads->delete($filename);
        }
        $this->jsonOrRedirect(['status' => 'error', 'message' => $message], '/contenu', 422);
    }

    private function mergeFileNames(?string $current, array $additions): ?string
    {
        $files = array_filter(
            array_map('trim', explode(',', (string) $current)),
            static fn(string $file): bool => $file !== '' && $file !== '0'
        );
        $files = array_values(array_unique([...$files, ...$additions]));

        return $files === [] ? null : implode(',', $files);
    }
}