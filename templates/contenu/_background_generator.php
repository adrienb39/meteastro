<?php
/** @var object|null $currentItem */
$bgMode = $currentItem?->getBackgroundMode() ?? 'animated';
$feedId = $currentItem?->getHudFeedId() ?? '';

$animatedFeeds = [
	['id' => 'astro_nebula_animated', 'title' => 'Nébuleuse Active', 'tech' => 'CANVAS_PARTICLES', 'sim' => 'aurora'],
	['id' => 'astro_constellations_animated', 'title' => 'Réseau Céleste', 'tech' => 'CSS_MATRIX_NODES', 'sim' => 'matrix-grid'],
	['id' => 'astro_stars_animated', 'title' => 'Champ Hyperespace', 'tech' => 'WEBGL_STARS_FLOW', 'sim' => 'starfield'],
];
$staticFeeds = [
	['id' => 'astro_deep_space_static', 'title' => 'Espace Profond', 'tech' => 'GRADIENT_MATRICE', 'sim' => 'deep-space'],
	['id' => 'astro_supernova_static', 'title' => 'Supernova Statik', 'tech' => 'HIGH_CONTRAST_CSS', 'sim' => 'supernova-static'],
	['id' => 'astro_blueprint_static', 'title' => 'Matrice Éco', 'tech' => 'HUD_GRID_ONLY', 'sim' => 'hud-blueprint'],
];

$renderFeedCard = function (array $feed, string $simClass) use ($feedId) {
	$active = $feedId === $feed['id'];
	?>
	<label class="hud-feed-card-label">
		<input type="radio" name="feed_id" value="<?= $feed['id'] ?>" class="d-none" <?= $active ? 'checked' : '' ?>>
		<div class="hud-feed-card <?= $active ? 'active' : '' ?>">
			<div class="feed-preview-wrapper">
				<div class="feed-<?= $simClass ?>-simulation <?= $feed['sim'] ?>"></div>
			</div>
			<div class="feed-info">
				<span class="feed-title"><?= $feed['title'] ?></span>
				<span class="feed-tech">// <?= $feed['tech'] ?></span>
			</div>
		</div>
	</label>
	<?php
};
?>
<div class="data-card">
	<span class="card-label" style="color: var(--neon-blue);">// METEASTRO_MATRIX_GENERATOR</span>
	<div class="card-value fs-5 mb-2">Générateur d'Arrière-plans</div>
	<p class="panel-description mb-4" style="font-size: 0.85rem;">
		Sélectionnez le flux visuel généré automatiquement par MeteAstro pour habiller l'arrière-plan de votre interface.
	</p>

	<div class="hud-tabs-php-wrapper">
		<input type="radio" id="php-tab-toggle-animated" name="bg_mode" value="animated" class="tab-switch-radio d-none" <?= $bgMode === 'animated' ? 'checked' : '' ?>>
		<input type="radio" id="php-tab-toggle-static" name="bg_mode" value="static" class="tab-switch-radio d-none" <?= $bgMode === 'static' ? 'checked' : '' ?>>

		<ul class="nav nav-tabs hud-tabs border-secondary mb-3" role="tablist">
			<li class="nav-item"><label for="php-tab-toggle-animated" class="nav-link text-uppercase tab-trigger-animated" style="cursor: pointer;">// Flux Animés</label></li>
			<li class="nav-item"><label for="php-tab-toggle-static" class="nav-link text-uppercase tab-trigger-static" style="cursor: pointer;">// Flux Statiques</label></li>
		</ul>

		<div class="tab-content-php-custom">
			<div class="tab-pane-php-custom pane-animated-content">
				<div class="hud-feed-grid">
					<?php foreach ($animatedFeeds as $feed) $renderFeedCard($feed, 'animated'); ?>
				</div>
			</div>
			<div class="tab-pane-php-custom pane-static-content">
				<div class="hud-feed-grid">
					<?php foreach ($staticFeeds as $feed) $renderFeedCard($feed, 'static'); ?>
				</div>
			</div>
		</div>
	</div>

	<button type="submit" name="force_sync" value="1" id="btn-trigger-generation" class="w-100 btn-hud-action text-uppercase mt-4">
		<i class="fa-solid fa-wand-magic-sparkles me-2"></i> Forcer la Synchronisation
	</button>

	<div class="mt-3">
		<label class="hud-feed-card-label w-100 m-0">
			<input type="radio" name="feed_id" value="" class="d-none" <?= empty($feedId) ? 'checked' : '' ?>>
			<div class="hud-feed-card <?= empty($feedId) ? 'active' : '' ?>">
				<div class="feed-preview-wrapper" style="background: #05070a; height: 50px;"></div>
				<div class="feed-info">
					<span class="feed-title">Aucun effet</span>
					<span class="feed-tech">// NULL_BACKGROUND</span>
				</div>
			</div>
		</label>
	</div>
</div>