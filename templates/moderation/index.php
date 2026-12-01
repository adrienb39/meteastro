<?php
/** @var array<int, array{item: object, type: string, submittedAt: \DateTimeInterface}> $queue */
/** @var array<string, array<string, int>> $counts */
/** @var string $status */
/** @var int $page */
/** @var int $pageCount */

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statusLabels = [
    'pending' => 'En attente',
    'approved' => 'Validés',
    'rejected' => 'Refusés',
];
$totals = array_fill_keys(array_keys($statusLabels), 0);
foreach ($counts as $typeCounts) {
    foreach ($totals as $state => $count) {
        $totals[$state] += $typeCounts[$state] ?? 0;
    }
}
?>
<div class="container py-5 moderation-page">
    <header class="moderation-header">
        <div>
            <span class="moderation-eyebrow"><i class="fa-solid fa-shield-halved me-2" aria-hidden="true"></i>Administration</span>
            <h1>Vérification des contenus</h1>
            <p>Examinez les publications avant leur mise en ligne. Les refus restent privés et peuvent être corrigés par leur auteur.</p>
        </div>
        <a href="/contenu" class="moderation-back-link"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Mes contenus</a>
    </header>

    <nav class="moderation-filters" aria-label="Filtrer les publications">
        <?php foreach ($statusLabels as $filter => $label): ?>
            <a href="/moderation?status=<?= rawurlencode($filter) ?>"
               class="moderation-filter <?= $status === $filter ? 'active' : '' ?>"
               <?= $status === $filter ? 'aria-current="page"' : '' ?>>
                <span><?= $e($label) ?></span>
                <strong><?= (int) $totals[$filter] ?></strong>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php foreach ($flashes as $flash): ?>
        <?php $alertClass = ($flash['type'] ?? '') === 'success' ? 'success' : 'danger'; ?>
        <div class="alert alert-<?= $alertClass ?>" role="alert">
            <?= $e((string) ($flash['message'] ?? '')) ?>
        </div>
    <?php endforeach; ?>

    <?php if ($queue === []): ?>
        <div class="moderation-empty">
            <i class="fa-solid fa-inbox" aria-hidden="true"></i>
            <h2><?= $status === 'pending' ? 'La file est à jour' : 'Aucune publication dans cette catégorie' ?></h2>
            <p>
                <?= $status === 'pending'
                    ? 'Aucune publication n’attend actuellement votre vérification.'
                    : 'Les publications correspondantes apparaîtront ici.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="moderation-queue">
            <?php foreach ($queue as $entry): ?>
                <?php
                $item = $entry['item'];
                $type = $entry['type'];
                $typeLabel = $type === 'astronomie' ? 'Astronomie' : 'Météorologie';
                $author = $item->getUser()?->getName() ?: 'Auteur inconnu';
                $content = (string) $item->getContenu();
                $content = preg_replace('/<(?:br|\/p|\/li|\/h[1-6])\b[^>]*>/i', "\n", $content) ?? $content;
                $preview = trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $reason = trim((string) $item->getRejectionReason());
                $reviewedAt = $item->getReviewedAt();
                ?>
                <article class="moderation-card">
                    <header class="moderation-card-header">
                        <div>
                            <span class="moderation-type moderation-type-<?= $e($type) ?>"><?= $e($typeLabel) ?></span>
                            <h2><?= $e((string) $item->getTitleContenu()) ?></h2>
                            <p>
                                Catégorie <strong><?= $e((string) $item->getTitle()) ?></strong>
                                <span aria-hidden="true">·</span>
                                Par <strong><?= $e((string) $author) ?></strong>
                                <span aria-hidden="true">·</span>
                                <?= $e($entry['submittedAt']->format('d/m/Y à H:i')) ?>
                            </p>
                        </div>
                        <span class="moderation-status moderation-status-<?= $e($status) ?>"><?= $e($statusLabels[$status]) ?></span>
                    </header>

                    <?php if ($item->getFilename() !== ''): ?>
                        <img
                            class="moderation-cover"
                            src="/uploads/<?= rawurlencode($item->getFilename()) ?>"
                            alt="Image de couverture : <?= $e((string) $item->getTitleContenu()) ?>"
                            loading="lazy">
                    <?php endif; ?>

                    <section class="moderation-content">
                        <h3>Aperçu de la publication</h3>
                        <div class="moderation-content-preview"><?= nl2br($e($preview)) ?></div>
                    </section>

                    <?php if ($status === 'rejected' && $reason !== ''): ?>
                        <div class="moderation-reason">
                            <strong>Motif du refus</strong>
                            <p><?= nl2br($e($reason)) ?></p>
                            <?php if ($reviewedAt !== null): ?>
                                <small>Refusé le <?= $e($reviewedAt->format('d/m/Y à H:i')) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($status === 'approved' && $reviewedAt !== null): ?>
                        <p class="moderation-reviewed">Validé le <?= $e($reviewedAt->format('d/m/Y à H:i')) ?></p>
                    <?php endif; ?>

                    <?php if ($status === 'pending'): ?>
                        <div class="moderation-actions">
                            <form action="/moderation/valider/<?= $e($type) ?>/<?= (int) $item->getId() ?>" method="post">
                                <input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
                                <button type="submit" class="moderation-approve-button">
                                    <i class="fa-solid fa-check me-2" aria-hidden="true"></i>Valider et publier
                                </button>
                            </form>

                            <form action="/moderation/refuser/<?= $e($type) ?>/<?= (int) $item->getId() ?>" method="post" class="moderation-reject-form">
                                <input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
                                <label for="reason-<?= $e($type) ?>-<?= (int) $item->getId() ?>">Motif à transmettre à l’auteur</label>
                                <textarea
                                    id="reason-<?= $e($type) ?>-<?= (int) $item->getId() ?>"
                                    name="reason"
                                    rows="3"
                                    minlength="10"
                                    maxlength="1000"
                                    placeholder="Expliquez clairement les corrections attendues…"
                                    required></textarea>
                                <button type="submit" class="moderation-reject-button">
                                    <i class="fa-solid fa-rotate-left me-2" aria-hidden="true"></i>Refuser avec motif
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($pageCount > 1): ?>
            <nav class="moderation-pagination" aria-label="Pagination des publications">
                <?php if ($page > 1): ?>
                    <a href="/moderation?status=<?= rawurlencode($status) ?>&amp;page=<?= $page - 1 ?>">
                        <i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Précédent
                    </a>
                <?php else: ?>
                    <span class="is-disabled">Précédent</span>
                <?php endif; ?>
                <span class="moderation-page-count">Page <?= $page ?> sur <?= $pageCount ?></span>
                <?php if ($page < $pageCount): ?>
                    <a href="/moderation?status=<?= rawurlencode($status) ?>&amp;page=<?= $page + 1 ?>">
                        Suivant<i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <span class="is-disabled">Suivant</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
