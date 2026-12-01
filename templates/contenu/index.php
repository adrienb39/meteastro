<?php
/**
 * Variables reçues du contrôleur (ContenuController::index) :
 * @var array       $catsAstro
 * @var array       $catsMeteo
 * @var object[]    $userList
 * @var object|null $currentItem
 * @var string|null $itemType
 * @var bool        $settingsShouldOpen
 * @var array       $flashes
 *
 * Ce template est injecté dans $content par AbstractController::render(),
 * lui-même inclus dans templates/base.php (qui fournit <head>/<body>/nav).
 * Il n'y a donc plus ni <!DOCTYPE>, ni <head>, ni <body> ici.
 */
$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/contenu.css">

<div class="container py-5">
	<div class="row g-4 align-items-start">
		<div class="col-lg-7">
			<div class="glass-container">

				<?php foreach (['error' => 'danger', 'success' => 'success'] as $type => $class): ?>
					<?php foreach ($flashes[$type] ?? [] as $message): ?>
						<div class="alert alert-<?= $class ?>" role="alert"><?= $e((string) $message) ?></div>
					<?php endforeach; ?>
				<?php endforeach; ?>

				<header class="mb-4">
					<h1 class="display-5 fw-bold text-white mb-2">
						Espace Création <i class="fa-solid fa-rocket rocket-icon text-primary"></i>
					</h1>
					<p class="text-secondary">Gérez vos publications astronomiques et météorologiques.</p>
				</header>

				<div class="content-form">
					<button type="button" class="btn-combined" id="popup_open" aria-haspopup="dialog" aria-controls="popup_overlay">
						<div class="btn-content">
							<i class="fas fa-plus-circle"></i>
							<span>NOUVELLE PUBLICATION</span>
						</div>
					</button>
				</div>

				<?php include __DIR__ . '/_publications_list.php'; ?>

				<div class="mt-4 pt-3 border-top border-secondary border-opacity-25">
					<a href="/" class="text-decoration-none text-info small">
						<i class="fa-solid fa-arrow-left me-2"></i> Retour au tableau de bord
					</a>
				</div>
			</div>
		</div>

		<div class="col-lg-5 content-promo-column">
			<aside class="content-promo-card" aria-labelledby="content-promo-title">
				<div class="content-promo-copy">
					<span class="content-promo-eyebrow"><i class="fa-solid fa-star me-2" aria-hidden="true"></i>Carnet d’observation</span>
					<h2 id="content-promo-title">Le ciel a toujours une histoire à raconter.</h2>
					<p>Partagez vos découvertes, vos images et les phénomènes qui vous ont émerveillé.</p>
				</div>
				<img
					src="/assets/images/atelier-astronomie.svg"
					alt="Un télescope installé près d’un observatoire, tourné vers une planète et les constellations."
					class="content-promo-art"
					width="960"
					height="760"
					loading="lazy">
				<div class="content-promo-caption">
					<span><i class="fa-solid fa-eye me-2" aria-hidden="true"></i>Observer</span>
					<span><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>Partager</span>
				</div>
			</aside>
		</div>
	</div>
</div>

<?php include __DIR__ . '/_popup_create.php'; ?>
<?php include __DIR__ . '/_edit_overlay.php'; ?>
<?php if ($currentItem !== null): ?>
	<?php include __DIR__ . '/_settings_panel.php'; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="/assets/js/contenu.js"></script>