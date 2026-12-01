<?php

namespace App\Controller;

use App\Controller\Concerns\AuthAwareTrait;
use App\Entity\Astronomie;
use App\Entity\MenuConnect;
use App\Entity\Meteorologie;
use Doctrine\ORM\EntityManagerInterface;

class ModerationController extends AbstractController
{
    use AuthAwareTrait;

    private const TYPES = [
        'astronomie' => Astronomie::class,
        'meteorologie' => Meteorologie::class,
    ];

    private const STATUSES = ['pending', 'approved', 'rejected'];
    private const PAGE_SIZE = 50;
    private const CSRF_SESSION_KEY = '_moderation_csrf';
    private const FLASH_SESSION_KEY = '_moderation_flash';

    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function index(): void
    {
        $this->requireAdmin();

        $status = $_GET['status'] ?? 'pending';
        if (!\is_string($status) || !\in_array($status, self::STATUSES, true)) {
            $status = 'pending';
        }

        $pageInput = $_GET['page'] ?? null;
        $page = \is_string($pageInput) && \ctype_digit($pageInput)
            ? max(1, (int) $pageInput)
            : 1;
        $counts = [];
        $repositories = [];
        foreach (self::TYPES as $type => $entityClass) {
            $repository = $this->em->getRepository($entityClass);
            $repositories[$type] = $repository;
            foreach (self::STATUSES as $countedStatus) {
                $counts[$type][$countedStatus] = $repository->count([
                    'moderationStatus' => $countedStatus,
                ]);
            }
        }

        $pageCount = 1;
        foreach (array_keys(self::TYPES) as $type) {
            $pageCount = max(
                $pageCount,
                (int) ceil($counts[$type][$status] / self::PAGE_SIZE)
            );
        }
        $page = min($page, $pageCount);

        $queue = [];
        foreach (self::TYPES as $type => $entityClass) {
            $repository = $repositories[$type];
            $dateField = $type === 'astronomie' ? 'dateAstronomie' : 'dateMeteorologie';
            $items = $repository->findBy(
                ['moderationStatus' => $status],
                [$dateField => 'DESC'],
                self::PAGE_SIZE,
                ($page - 1) * self::PAGE_SIZE
            );

            foreach ($items as $item) {
                $submittedAt = $type === 'astronomie'
                    ? $item->getDateAstronomie()
                    : $item->getDateMeteorologie();
                $queue[] = [
                    'item' => $item,
                    'type' => $type,
                    'submittedAt' => $submittedAt,
                ];
            }
        }

        usort(
            $queue,
            static fn(array $left, array $right): int =>
                $right['submittedAt']->getTimestamp() <=> $left['submittedAt']->getTimestamp()
        );

        $menuItems = $this->em->getRepository(MenuConnect::class)
            ->findBy([], ['parent' => 'ASC', 'id' => 'ASC']);

        $this->render('moderation/index', [
            'isConnected' => true,
            'isAdmin' => true,
            'userName' => (string) ($_SESSION['name'] ?? ''),
            'userEmail' => (string) ($_SESSION['email'] ?? ''),
            'menuHtml' => $this->renderMenuItems($menuItems),
            'queue' => $queue,
            'counts' => $counts,
            'status' => $status,
            'page' => $page,
            'pageCount' => $pageCount,
            'csrfToken' => $this->csrfToken(),
            'flashes' => $this->pullModerationFlashes(),
        ]);
    }

    public function valider(string $type, int $id): void
    {
        $this->requireAdmin();
        $this->requirePostAndCsrf();

        $item = $this->findItem($type, $id);
        if ($item === null) {
            $this->renderError(404, 'Cette publication est introuvable.');
            return;
        }

        if ($item->getModerationStatus() !== 'pending') {
            $this->addModerationFlash('error', 'Cette publication a déjà été traitée.');
            $this->redirect('/moderation');
        }

        $item->setVerified(true);
        $item->setModerationStatus('approved');
        $item->setRejectionReason(null);
        $item->setReviewedAt(new \DateTimeImmutable());
        $item->setReviewedBy($this->currentUserId());
        $this->em->flush();

        unset($_SESSION[self::CSRF_SESSION_KEY]);
        $this->addModerationFlash('success', 'La publication a été validée et est maintenant visible.');
        $this->redirect('/moderation');
    }

    public function refuser(string $type, int $id): void
    {
        $this->requireAdmin();
        $this->requirePostAndCsrf();

        $reasonInput = $_POST['reason'] ?? '';
        if (!\is_string($reasonInput)) {
            $this->addModerationFlash('error', 'Le motif doit contenir entre 10 et 1 000 caractères.');
            $this->redirect('/moderation');
        }

        $reason = trim($reasonInput);
        if (mb_strlen($reason, 'UTF-8') < 10 || mb_strlen($reason, 'UTF-8') > 1000) {
            $this->addModerationFlash('error', 'Le motif doit contenir entre 10 et 1 000 caractères.');
            $this->redirect('/moderation');
        }

        $item = $this->findItem($type, $id);
        if ($item === null) {
            $this->renderError(404, 'Cette publication est introuvable.');
            return;
        }

        if ($item->getModerationStatus() !== 'pending') {
            $this->addModerationFlash('error', 'Cette publication a déjà été traitée.');
            $this->redirect('/moderation');
        }

        $item->setVerified(false);
        $item->setModerationStatus('rejected');
        $item->setRejectionReason($reason);
        $item->setReviewedAt(new \DateTimeImmutable());
        $item->setReviewedBy($this->currentUserId());
        $this->em->flush();

        unset($_SESSION[self::CSRF_SESSION_KEY]);
        $this->addModerationFlash('success', 'La publication a été refusée. Son auteur pourra la corriger puis la renvoyer.');
        $this->redirect('/moderation?status=rejected');
    }

    public function legacyMailRedirect(): void
    {
        $this->redirect('/moderation');
    }

    private function findItem(string $type, int $id): Astronomie|Meteorologie|null
    {
        if ($id <= 0 || !isset(self::TYPES[$type])) {
            return null;
        }

        $item = $this->em->getRepository(self::TYPES[$type])->find($id);

        return $item instanceof Astronomie || $item instanceof Meteorologie ? $item : null;
    }

    private function requirePostAndCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->renderError(405, 'Cette action doit être envoyée avec un formulaire sécurisé.');
        }

        $expected = $_SESSION[self::CSRF_SESSION_KEY] ?? null;
        $submitted = $_POST['_csrf'] ?? null;
        if (
            !\is_string($expected)
            || !\is_string($submitted)
            || !hash_equals($expected, $submitted)
        ) {
            $this->addModerationFlash('error', 'Votre session de modération a expiré. Rechargez la page et réessayez.');
            $this->redirect('/moderation');
        }
    }

    private function csrfToken(): string
    {
        if (!isset($_SESSION[self::CSRF_SESSION_KEY]) || !\is_string($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CSRF_SESSION_KEY];
    }

    private function addModerationFlash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_SESSION_KEY][] = ['type' => $type, 'message' => $message];
    }

    private function pullModerationFlashes(): array
    {
        $flashes = $_SESSION[self::FLASH_SESSION_KEY] ?? [];
        unset($_SESSION[self::FLASH_SESSION_KEY]);

        return \is_array($flashes) ? $flashes : [];
    }
}
