<div id="edit-overlay-page" class="edit-full-page">
	<div class="container py-5">
		<div class="d-flex justify-content-between align-items-center mb-5">
			<button type="button" class="btn btn-outline-light rounded-pill px-4" id="close-edit">
				<i class="fa-solid fa-arrow-left me-2"></i> Annuler et retourner
			</button>

			<div class="text-center">
				<h2 class="text-white fw-bold mb-0">Modification de la publication</h2>
				<span id="edit-type-badge" class="badge rounded-pill mt-2 px-3 py-2 text-uppercase" style="letter-spacing: 1px;"></span>
			</div>

			<div style="width: 140px;"></div>
		</div>

		<div class="glass-container">
			<form id="form-edit-content" action="/contenu/modifier" method="post" enctype="multipart/form-data">
				<input type="hidden" name="id" id="edit-id">
				<input type="hidden" name="type" id="edit-type">

				<div class="row">
					<div class="col-lg-4 border-end border-secondary border-opacity-25">
						<div class="mb-4">
							<label class="label-glass mb-2">Couverture actuelle</label>
							<div id="container-prev-filename" class="mb-2">
								<img id="prev-filename" src="" class="rounded w-100 shadow-sm border border-secondary"
									 style="display:none; object-fit: cover; max-height: 200px;">
							</div>
							<input type="file" name="uploadfile" class="input-glass" accept="image/jpeg,image/png,image/gif,image/webp">
						</div>

						<div class="mb-4">
							<label class="label-glass mb-2">Image de fond</label>
							<div id="container-prev-bg" class="mb-2">
								<img id="prev-bg" src="" class="rounded w-100 shadow-sm border border-secondary"
									 style="display:none; object-fit: cover; max-height: 120px; opacity: 0.7;">
							</div>
							<input type="file" name="background_img" class="input-glass" accept="image/jpeg,image/png,image/gif,image/webp">
						</div>

						<div class="mb-4">
							<label class="label-glass mb-2">Musique</label>
							<div id="container-prev-music" class="mb-2"></div>
							<input type="file" name="music_files[]" class="input-glass" accept="audio/mpeg,audio/ogg,audio/wav,audio/mp4,audio/aac,audio/flac" multiple>
						</div>

						<div class="mb-4">
							<label class="label-glass mb-2">Galerie photos</label>
							<div id="prev-gallery" class="d-flex flex-wrap gap-2 mb-2"></div>
							<input type="file" name="gallery_files[]" class="input-glass" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
						</div>
					</div>

					<div class="col-lg-8 ps-lg-5">
						<div class="mb-4">
							<label class="label-glass">Titre de l'article</label>
							<input type="text" name="title_contenu" id="edit-title-c" class="input-glass" maxlength="100" required>
						</div>

						<div class="edit-rejection-notice" id="edit-rejection-notice" hidden role="status">
							<strong>Motif du refus</strong>
							<p id="edit-rejection-text"></p>
							<span>Après correction et enregistrement, la publication sera renvoyée en vérification.</span>
						</div>

						<div class="editor-container mb-4">
							<label class="label-glass">Contenu de l'article</label>
							<textarea id="edit-summernote" name="contenu"></textarea>
						</div>

						<button type="button" class="btn-cosmic-glass w-100 mt-4 progress-btn" id="btn-submit-edit">
							<div class="progress-fill"></div>
							<span class="btn-text-content">
								<i class="fas fa-satellite-dish me-3"></i>
								<span class="btn-label">Transmettre les données</span>
							</span>
						</button>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>