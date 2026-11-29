<?php
/** @var array $catsAstro @var array $catsMeteo */
?>
<div id="popup_overlay" class="modal-overlay">
	<div id="popup_box" class="modal-content-wrapper">
		<div class="content-card glass-modal">

			<button type="button" class="close-modal-btn" id="popup_close" aria-label="Fermer">
				<i class="fas fa-times"></i>
			</button>

			<div id="popup_flash"></div>

			<input type="radio" name="nav-tab" id="tab-astro" checked hidden>
			<input type="radio" name="nav-tab" id="tab-meteo" hidden>

			<div class="tab-nav">
				<label for="tab-astro"><i class="fas fa-user-astronaut me-2"></i>Astronomie</label>
				<label for="tab-meteo"><i class="fas fa-cloud-sun me-2"></i>Météorologie</label>
				<div class="tab-slider"></div>
			</div>

			<?php
			$sections = [
				'astro' => [
					'table' => 'astronomie',
					'title' => '🚀 Nouvelle Publication Stellaire',
					'catLabel' => 'Catégorie',
					'catOptionLabel' => '-- Choisir une catégorie --',
					'catNewLabel' => 'Créer une nouvelle catégorie',
					'categories' => $catsAstro,
					'btnClass' => 'btn-submit-astro',
					'btnIcon' => 'fa-paper-plane',
					'btnLabel' => 'Lancer la publication',
					'action' => 'insert-astronomie',
				],
				'meteo' => [
					'table' => 'meteorologie',
					'title' => '☁️ Nouveau Rapport Climatique',
					'catLabel' => 'Phénomène / Catégorie',
					'catOptionLabel' => '-- Choisir un phénomène --',
					'catNewLabel' => 'Nouveau phénomène',
					'categories' => $catsMeteo,
					'btnClass' => 'btn-submit-meteo',
					'btnIcon' => 'fa-cloud-upload-alt',
					'btnLabel' => 'Envoyer le rapport',
					'action' => 'insert-meteorologie',
				],
			];
			?>

			<?php foreach ($sections as $key => $s): ?>
				<div class="form-section form-<?= $key ?>">
					<h3 class="modal-title"><?= $s['title'] ?></h3>
					<form action="contenu/creer/<?= $s['table'] ?>" method="post" enctype="multipart/form-data" class="js-create-form">
						<div class="image-upload-grid">
							<div class="input-group-custom">
								<label class="label-glass">Image de couverture (Principale)</label>
								<input type="file" name="uploadfile" class="input-glass" required>
							</div>
							<div class="input-group-custom">
								<label class="label-glass">Image de fond (PNG/GIF)</label>
								<input type="file" name="background_img" class="input-glass">
							</div>
						</div>

						<div class="input-group-custom">
							<label class="label-glass">Galerie photos (Ajouter plusieurs images)</label>
							<input type="file" name="gallery_files[]" class="input-glass" accept="image/*" multiple>
						</div>

						<div class="input-group-custom">
							<label class="label-glass">Ajouter une ou plusieurs musiques (MP3/WAV)</label>
							<input type="file" name="music_files[]" class="input-glass" accept="audio/*" multiple>
						</div>

						<div class="category-block">
							<label class="label-glass"><?= $s['catLabel'] ?></label>
							<div class="dual-input">
								<select name="title_select" class="input-glass">
									<option value=""><?= $s['catOptionLabel'] ?></option>
									<?php foreach ($s['categories'] as $cat): ?>
										<option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
									<?php endforeach; ?>
								</select>
								<span class="or-separator">OU</span>
								<input type="text" name="new_category" placeholder="<?= $s['catNewLabel'] ?>" class="input-glass">
							</div>
						</div>

						<input type="text" name="title_contenu" placeholder="Titre de l'article" class="input-glass" required>

						<div class="editor-container">
							<textarea id="contenu-<?= $s['table'] ?>" name="contenu" class="summernote"></textarea>
						</div>

						<button type="button" data-action="<?= $s['action'] ?>" class="btn-progress-full js-submit-create <?= $s['btnClass'] ?>">
							<div class="progress-fill"></div>
							<span class="btn-text"><i class="fas <?= $s['btnIcon'] ?> me-2"></i><?= $s['btnLabel'] ?></span>
						</button>
					</form>
				</div>
			<?php endforeach; ?>

		</div>
	</div>
</div>