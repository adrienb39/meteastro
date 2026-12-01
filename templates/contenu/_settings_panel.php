<?php
/** @var object|null $currentItem @var string|null $itemType @var bool $settingsShouldOpen */
$hasFilename = $currentItem && trim((string) $currentItem->getFilename()) !== '' && trim((string) $currentItem->getFilename()) !== '0';
$imgPath = $hasFilename ? '/uploads/' . htmlspecialchars($currentItem->getFilename()) : '';

$isMusicChecked = $currentItem && (int) $currentItem->getEnableMusic() === 1;
$musicFiles = $currentItem
    ? array_filter(
        array_map('trim', explode(',', (string) $currentItem->getMusicFile())),
        static fn(string $file): bool => $file !== '' && $file !== '0'
    )
    : [];
?>
<div class="panel-overlay" id="settings-overlay"></div>

<div class="side-panel" id="settingsSidebar" data-should-open="<?= $settingsShouldOpen ? 'true' : 'false' ?>">

	<div class="panel-header">
		<div>
			<span class="panel-subtitle" id="settings-system-mode">
				<?= $itemType === 'astronomie' ? '// SYSTEM_MODE_ASTRONOMY_ACTIVE' : '// SYSTEM_MODE_METEOROLOGY_ACTIVE' ?>
			</span>
			<h2 id="settingsSidebarLabel">
				<i class="fa-solid fa-gear me-2" style="color: var(--color-neon);"></i>Paramètres
			</h2>
		</div>
		<a href="/contenu" class="close-btn" aria-label="Fermer"></a>
	</div>

	<div class="panel-content">
		<form id="form-page-settings" method="POST" action="/contenu/parametres"
			  enctype="multipart/form-data" class="panel-grid">

			<input type="hidden" name="action_update_hud" value="1">
			<input type="hidden" name="item_id" value="<?= (int) ($currentItem->getId() ?? 0) ?>">
			<input type="hidden" name="item_type" value="<?= htmlspecialchars((string) $itemType) ?>">

			<div class="panel-left-col">
				<div class="mb-4">
					<?php if ($hasFilename): ?>
						<div class="hud-media-container" id="container-prev-filename-settings">
							<img src="<?= $imgPath ?>" alt="Aperçu de la couverture">
						</div>
					<?php endif; ?>
				</div>

				<div class="data-card mission-briefing mb-3">
					<span class="card-label">ÉLÉMENT SÉLECTIONNÉ</span>
					<div class="card-value"><?= htmlspecialchars(html_entity_decode($currentItem->getTitleContenu() ?? 'Chargement...', ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
				</div>

				<?php if ($itemType === 'astronomie'): ?>
					<div class="data-card border border-info mb-3" style="background: rgba(0, 242, 255, 0.03);">
						<span class="card-label" style="color: var(--neon-blue);"><i class="fa-solid fa-user-astronaut me-1"></i> ASTRO_METRICS</span>
						<div class="panel-description small text-white-50 mb-2">Flux de données stellaires et cartographie céleste activés.</div>
						<div class="d-flex justify-content-between border-top border-secondary pt-2 mt-2">
							<span class="small text-muted">Focalisation :</span>
							<span class="small fw-bold text-info">Deep Space Network</span>
						</div>
					</div>
				<?php endif; ?>

				<?php if (in_array($itemType, ['meteorologie', 'météorologie'], true)): ?>
					<div class="data-card border border-warning mb-3" style="background: rgba(255, 204, 0, 0.03);">
						<span class="card-label" style="color: var(--star-gold);"><i class="fa-solid fa-cloud-sun-rain me-1"></i> METEO_TELEMETRY</span>
						<div class="panel-description small text-white-50 mb-2">Capteurs troposphériques et analyses barométriques en ligne.</div>
						<div class="d-flex justify-content-between border-top border-secondary pt-2 mt-2">
							<span class="small text-muted">Index Alerte :</span>
							<span class="small fw-bold text-warning">Temps Réel Actif</span>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<div class="panel-right-col d-flex flex-column gap-3">

				<div class="data-card">
					<div class="d-flex align-items-center justify-content-between">
						<div>
							<span class="card-label" style="color: var(--neon-blue);">VISUAL_FEED</span>
							<div class="card-value fs-5">Afficher les images</div>
							<p class="panel-description mt-2" style="font-size: 0.85rem;">Active ou désactive le rendu des flux d'images sur l'interface publique.</p>
						</div>
						<div class="form-check form-switch custom-hud-switch">
							<input class="form-check-input" type="checkbox" role="switch" name="show_images" value="1"
								   <?= ($currentItem && (int) $currentItem->getShowImages() === 1) ? 'checked' : '' ?>>
						</div>
					</div>
				</div>

				<div class="data-card">
					<div class="d-flex align-items-center justify-content-between mb-3">
						<div>
							<span class="card-label" style="color: var(--neon-purple);">AUDIO_MODULE</span>
							<div class="card-value fs-5">Musique de fond</div>
							<p class="panel-description mt-2" style="font-size: 0.85rem;">Lance l'ambiance sonore atmosphérique configurée dès l'initialisation de la page.</p>
						</div>
						<div class="form-check form-switch custom-hud-switch">
							<input class="form-check-input" type="checkbox" role="switch" name="enable_music" value="1" <?= $isMusicChecked ? 'checked' : '' ?>>
						</div>
					</div>

					<?php if ($isMusicChecked && $musicFiles !== []): ?>
						<div class="hud-audio-container" id="container-prev-music-settings">
							<div class="mt-2 p-2 rounded-2" style="background: rgba(0, 0, 0, 0.2); border: 1px solid rgba(255, 255, 255, 0.05);">
								<span class="card-label" style="font-size: 0.65rem; color: var(--color-text-muted); display: block; letter-spacing: 1px;">// AUDIO_PREVIEW_PLAYER</span>
								<?php foreach ($musicFiles as $musicFile): ?>
									<audio controls class="w-100 mt-2" src="/uploads/<?= rawurlencode($musicFile) ?>"></audio>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<?php if ($itemType === 'astronomie'): ?>
					<?php include __DIR__ . '/_background_generator.php'; ?>
				<?php endif; ?>

				<div class="mt-4">
					<button type="submit" class="btn-live border-0 text-uppercase w-100">
						<i class="fa-solid fa-floppy-disk me-2"></i> Sauvegarder les paramètres de la matrice
					</button>
				</div>
			</div>
		</form>
	</div>
</div>