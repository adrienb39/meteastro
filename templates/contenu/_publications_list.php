<?php
/** @var object[] $userList @var object|null $currentItem */

$e = static fn(?string $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$displayText = static fn(?string $v): string => $e(
    html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8')
);
?>
<div class="mt-4">
    <h3 class="h5 text-white mb-4"><i class="fa-solid fa-folder-open me-2 text-info"></i> Vos dernières activités</h3>

    <div class="content-list-wrapper">
        <?php if (empty($userList)): ?>
            <div class="text-center py-4 text-secondary opacity-50">
                <i class="fa-solid fa-ghost fa-3x mb-3"></i>
                <p>Vous n'avez pas encore de publications.</p>
            </div>
        <?php else: ?>
            <?php foreach ($userList as $item): ?>
                <?php
                $type = strtolower($item->getType());
                $icon = $type === 'astronomie' ? 'fa-user-astronaut' : 'fa-cloud-bolt';
                $isActive = $currentItem
                    && (int) $item->getId() === (int) $currentItem->getId()
                    && $type === strtolower($currentItem->getType());
                $status = $item->getModerationStatus();
                [$statusClass, $statusIcon, $statusLabel] = match ($status) {
                    'approved' => ['status-verified', 'fa-check-double', 'Validé'],
                    'rejected' => ['status-rejected', 'fa-circle-exclamation', 'À corriger'],
                    'pending' => ['status-pending', 'fa-clock', 'En attente'],
                    default => ['status-unknown', 'fa-circle-question', 'Statut inconnu'],
                };
                ?>
                <div class="content-item d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3 text-white">
                        <div class="icon-circle bg-dark p-2 rounded-circle border border-secondary border-opacity-25 text-center" style="width: 45px;">
                            <i class="fa-solid <?= $icon ?> text-primary"></i>
                        </div>
                        <div>
                            <div class="fw-bold"><?= $displayText($item->getTitleContenu()) ?></div>
                            <div class="d-flex align-items-center gap-2">
                                <small class="text-secondary small fw-normal text-uppercase" style="letter-spacing: 1px; font-size: 0.7rem;">
                                    <?= $e($type) ?>
                                </small>
                                <span class="text-secondary opacity-25">|</span>
                                <small class="text-white-50" style="font-size: 0.75rem;">
                                    <i class="fa-regular fa-calendar-check me-1"></i> <?= $e($item->getDateFormatted()) ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="status-badge <?= $statusClass ?>">
                            <i class="fa-solid <?= $statusIcon ?> me-1" aria-hidden="true"></i><?= $statusLabel ?>
                        </span>
                        <div class="dropdown">
                            <button type="button" class="btn btn-link text-secondary p-0"
                                    aria-label="Actions pour la publication" aria-expanded="false"
                                    data-bs-toggle="dropdown" data-bs-boundary="viewport">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark">
                                <li>
                                    <button type="button" class="dropdown-item small btn-edit-trigger"
                                            data-id="<?= (int) $item->getId() ?>"
                                            data-type="<?= $e($type) ?>"
                                            data-title-c="<?= $displayText($item->getTitleContenu()) ?>"
                                            data-contenu="<?= $e($item->getContenu()) ?>"
                                            data-filename="<?= $e($item->getFilename()) ?>"
                                            data-bg="<?= $e($item->getBackgroundImg()) ?>"
                                            data-music="<?= $e($item->getMusicFile()) ?>"
                                            data-gallery="<?= $e($item->getGalleryImages()) ?>"
                                            data-rejection-reason="<?= $e($item->getRejectionReason()) ?>">
                                        <i class="fa-solid fa-pen me-2 small"></i>Modifier
                                    </button>
                                </li>
                                <li>
                                    <a href="/contenu?id=<?= (int) $item->getId() ?>&amp;type=<?= $e($type) ?>"
                                       class="dropdown-item small <?= $isActive ? 'active' : '' ?>">
                                        <i class="fa-solid fa-gear me-2 small" style="color: var(--color-neon);"></i>Paramètres
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <?php if ($status === 'rejected' && $item->getRejectionReason() !== null): ?>
                        <div class="content-item-feedback" role="status">
                            <strong>Motif de refus :</strong> <?= $e($item->getRejectionReason()) ?>
                            <span>Modifiez la publication pour la renvoyer en vérification.</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>