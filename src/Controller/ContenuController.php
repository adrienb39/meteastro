<?php

namespace App\Controller;

use App\Controller\Concerns\AuthAwareTrait;
use App\Entity\Astronomie;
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

        $userList = $this->getUserPublications($userId);
        $currentItem = $itemId
            ? $this->loadOwnedItem($itemId, $userId)
            : $this->loadFirstItem($userId);

        if ($itemId && !$currentItem) {
            $this->renderError(404, "Cette publication n'existe pas ou ne vous appartient pas.");
            return;
        }

        $this->render('contenu/index', [
            'catsAstro' => $this->getCategories(Astronomie::class),
            'catsMeteo' => $this->getCategories(Meteorologie::class),
            'userList' => $userList,
            'currentItem' => $currentItem,
            'itemType' => $currentItem ? strtolower($currentItem->getType()) : null,
            'settingsShouldOpen' => $itemId !== null,
            'flashes' => $this->pullFlashes(),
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
            $this->jsonOrRedirect(['status' => 'error', 'message' => "Erreur lors du téléchargement de l'image de couverture."], 'index.php', 422);
            return;
        }

        $title = trim($_POST['new_category'] ?? '') !== ''
            ? htmlspecialchars(trim($_POST['new_category']))
            : htmlspecialchars($_POST['title_select'] ?? '');

        if ($title === '') {
            $this->jsonOrRedirect(['status' => 'error', 'message' => 'Veuillez sélectionner ou créer une catégorie.'], 'index.php', 422);
            return;
        }

        $entity = new $entityClass();
        $entity->setTitle($title);
        $entity->setTitleContenu(htmlspecialchars($_POST['title_contenu'] ?? ''));
        $entity->setContenu($_POST['contenu'] ?? '');
        $entity->setFilename($this->uploads->uploadSingle($_FILES['uploadfile']));
        $entity->setBackgroundImg($this->uploads->uploadSingle($_FILES['background_img'] ?? [], null, 'bg_'));
        $entity->setGalleryImages(implode(',', $this->uploads->uploadMultiple($_FILES['gallery_files'] ?? [], 'gal_')) ?: null);
        $entity->setMusicFile(implode(',', $this->uploads->uploadMultiple($_FILES['music_files'] ?? [], 'music_')) ?: null);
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

        $this->jsonOrRedirect(['status' => 'created', 'id' => $entity->getId()], 'index.php?msg=' . urlencode('Publication réussie !'));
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

        $item->setTitleContenu(htmlspecialchars($_POST['title_contenu'] ?? ''));
        $item->setContenu($_POST['contenu'] ?? '');
        $item->setFilename($this->uploads->uploadSingle($_FILES['uploadfile'] ?? [], $item->getFilename()));
        $item->setBackgroundImg($this->uploads->uploadSingle($_FILES['background_img'] ?? [], $item->getBackgroundImg()));
        $item->setMusicFile($this->uploads->uploadSingle($_FILES['music_file'] ?? [], $item->getMusicFile()));
        $item->setVerified('n');

        $this->em->flush();

        $this->mailer->envoyerMailModeration($_POST['type'], [
            'id' => $item->getId(),
            'title_c' => $item->getTitleContenu(),
            'contenu' => $item->getContenu(),
            'filename' => $item->getFilename(),
            'background_img' => $item->getBackgroundImg(),
            'music_file' => $item->getMusicFile(),
        ], isEdit: true);

        $this->jsonOrRedirect(['status' => 'updated'], 'index.php');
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
        $this->redirect('index.php?id=' . $item->getId());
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

    private function loadOwnedItem(int $id, int $userId): ?object
    {
        foreach (self::TYPES as $class) {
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
}