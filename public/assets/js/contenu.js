$(document).ready(function () {
	// --- Éditeurs Summernote ---
	const summernoteConfig = {
		height: 320,
		lang: 'fr-FR',
		dialogsInBody: true,
		toolbar: [
			['style', ['style']],
			['font', ['bold', 'italic', 'underline', 'clear']],
			['color', ['color']],
			['para', ['ul', 'ol', 'paragraph']],
			['insert', ['link', 'picture', 'video', 'hr']],
			['view', ['fullscreen', 'codeview', 'help']],
		],
	};

	$('#contenu-astronomie').summernote({ ...summernoteConfig, placeholder: '<b>🔭 Partagez vos découvertes stellaires...</b><br>Détaillez vos observations, matériel utilisé, etc.' });
	$('#contenu-meteorologie').summernote({ ...summernoteConfig, placeholder: '<b>☁️ Rapport météorologique...</b><br>Décrivez les phénomènes observés, températures, pressions...' });
	$('#edit-summernote').summernote({
		...summernoteConfig,
		placeholder: 'Rédigez ou mettez à jour le contenu de votre publication...',
	});

	// --- Popup nouvelle publication ---
	$('#popup_open').on('click', () => $('#popup_overlay').addClass('active'));
	$('#popup_close').on('click', () => $('#popup_overlay').removeClass('active'));

	// --- Soumission des formulaires de création (astro / météo) ---
	document.querySelectorAll('.js-submit-create').forEach((btn) => {
		const form = btn.closest('form');
		const fill = btn.querySelector('.progress-fill');
		const text = btn.querySelector('.btn-text');
		const defaultText = text.innerHTML;
		const categorySelect = form.querySelector('[name="title_select"]');
		const newCategory = form.querySelector('[name="new_category"]');
		const clearCategoryError = () => categorySelect.setCustomValidity('');

		categorySelect.addEventListener('change', clearCategoryError);
		newCategory.addEventListener('input', clearCategoryError);

		btn.addEventListener('click', function () {
			if (!form.reportValidity()) return;

			if (!categorySelect.value.trim() && !newCategory.value.trim()) {
				categorySelect.setCustomValidity('Choisissez une catégorie ou saisissez-en une nouvelle.');
				categorySelect.reportValidity();
				return;
			}
			clearCategoryError();

			const formData = new FormData(form);
			const xhr = new XMLHttpRequest();

			xhr.upload.addEventListener('progress', function (e) {
				if (e.lengthComputable) {
					btn.classList.add('uploading');
					btn.style.pointerEvents = 'none';
					const percent = Math.round((e.loaded / e.total) * 100);
					fill.style.width = percent + '%';
					text.innerHTML = `<i class="fas fa-spinner fa-spin me-2"></i> ${percent}%`;
				}
			});

			xhr.onload = function () {
				if (xhr.status === 200) {
					text.innerHTML = '✅ Terminé !';
					window.location.href = '/contenu';
				} else {
					let message = 'Erreur lors de la publication.';
					try {
						const body = JSON.parse(xhr.responseText);
						if (body.message) message = body.message;
					} catch (err) { /* réponse non-JSON, on garde le message par défaut */ }
					alert(message);
					btn.classList.remove('uploading');
					btn.style.pointerEvents = 'auto';
					fill.style.width = '0%';
					text.innerHTML = defaultText;
				}
			};
			xhr.onerror = function () {
				alert('Erreur réseau pendant le téléchargement.');
				btn.classList.remove('uploading');
				btn.style.pointerEvents = 'auto';
				fill.style.width = '0%';
				text.innerHTML = defaultText;
			};

			xhr.open('POST', form.getAttribute('action'));
			xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
			xhr.send(formData);
		});
	});

	// --- Déclenchement du panneau d'édition depuis la liste ---
	$('.btn-edit-trigger').on('click', function () {
		const btn = $(this);
		const type = btn.data('type');
		const uploadPath = '/uploads/';

		const badge = $('#edit-type-badge');
		if (type === 'astronomie') {
			badge.text('Secteur Astronomie').css({ 'background-color': '#3b82f6', color: '#fff' }).html('<i class="fa-solid fa-user-astronaut me-2"></i> Astronomie');
		} else {
			badge.text('Secteur Météorologie').css({ 'background-color': '#ef4444', color: '#fff' }).html('<i class="fa-solid fa-cloud-bolt me-2"></i> Météorologie');
		}

		$('#edit-id').val(btn.data('id'));
		$('#edit-type').val(type);
		$('#edit-title-c').val(btn.data('title-c'));
		$('#edit-summernote').summernote('code', btn.data('contenu'));
		const rejectionReason = btn.data('rejection-reason');
		$('#edit-rejection-text').text(rejectionReason || '');
		$('#edit-rejection-notice').prop('hidden', !rejectionReason);

		if (btn.data('filename')) {
			$('#prev-filename').attr('src', uploadPath + btn.data('filename')).show();
		} else {
			$('#prev-filename').hide();
		}

		if (btn.data('bg')) {
			$('#prev-bg').attr('src', uploadPath + btn.data('bg')).show();
		} else {
			$('#prev-bg').hide();
		}

		$('#prev-gallery').empty();
		if (btn.data('gallery')) {
			btn.data('gallery').toString().split(',').forEach((img) => {
				const filename = img.trim();
				if (!filename) return;
				const image = document.createElement('img');
				image.src = uploadPath + encodeURIComponent(filename);
				image.alt = 'Image de la galerie';
				image.className = 'rounded border';
				image.style.cssText = 'width:50px;height:50px;object-fit:cover;';
				document.getElementById('prev-gallery').append(image);
			});
		}

		$('#container-prev-music').empty();
		if (btn.data('music')) {
			btn.data('music').toString().split(',').forEach((file) => {
				const filename = file.trim();
				if (!filename) return;
				const wrapper = document.createElement('div');
				wrapper.className = 'p-2 rounded bg-dark border border-secondary mb-2';
				const label = document.createElement('small');
				label.className = 'text-white-50 d-block mb-1';
				label.textContent = filename;
				const audio = document.createElement('audio');
				audio.controls = true;
				audio.className = 'w-100';
				audio.style.height = '30px';
				audio.src = uploadPath + encodeURIComponent(filename);
				wrapper.append(label, audio);
				document.getElementById('container-prev-music').append(wrapper);
			});
		}

		$('#edit-overlay-page').addClass('active');
		$('body').addClass('modal-open');
	});

	$('#close-edit').on('click', function () {
		$('#edit-overlay-page').removeClass('active');
		$('body').removeClass('modal-open');
	});

	// --- Soumission du formulaire d'édition ---
	const editBtn = document.getElementById('btn-submit-edit');
	if (editBtn) {
		const form = editBtn.closest('form');
		const fill = editBtn.querySelector('.progress-fill');
		const label = editBtn.querySelector('.btn-label');
		const icon = editBtn.querySelector('i');

		const resetBtn = () => {
			editBtn.disabled = false;
			fill.style.width = '0%';
			label.textContent = 'Transmettre les données';
			icon.className = 'fas fa-satellite-dish me-3';
		};

		editBtn.addEventListener('click', function (e) {
			e.preventDefault();
			if (!form.reportValidity()) return;
			const formData = new FormData(form);
			const xhr = new XMLHttpRequest();

			xhr.upload.addEventListener('progress', function (e) {
				if (e.lengthComputable) {
					editBtn.disabled = true;
					const percent = Math.round((e.loaded / e.total) * 100);
					fill.style.width = percent + '%';
					label.textContent = `Transmission : ${percent}%`;
					icon.className = 'fas fa-spinner fa-spin me-3';
				}
			});

			xhr.onload = function () {
				if (xhr.status === 200) {
					fill.style.background = '#22c55e';
					label.textContent = 'Données transmises !';
					icon.className = 'fas fa-check-circle me-3';
					setTimeout(() => window.location.reload(), 1200);
				} else {
					let message = 'Échec de la transmission.';
					try {
						const body = JSON.parse(xhr.responseText);
						if (body.message) message = body.message;
					} catch (err) { /* response was not JSON */ }
					alert(message);
					resetBtn();
				}
			};
			xhr.onerror = function () {
				alert('Erreur réseau.');
				resetBtn();
			};

			xhr.open('POST', form.getAttribute('action'));
			xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
			xhr.send(formData);
		});
	}

	// --- Panneau latéral paramètres HUD : ouverture/fermeture via hash ---
	function handleNavigation() {
		const sidebar = document.getElementById('settingsSidebar');
		const overlay = document.getElementById('settings-overlay');
		if (!sidebar) return;

		if (sidebar.getAttribute('data-should-open') === 'true') {
			sidebar.classList.add('open');
			overlay?.classList.add('open');
			document.body.classList.add('panel-active');
		}
	}
	window.addEventListener('load', handleNavigation);

	document.querySelectorAll('.close-btn').forEach((btn) => {
		btn.addEventListener('click', function (e) {
			e.preventDefault();
			const sidebar = document.getElementById('settingsSidebar');
			const overlay = document.getElementById('settings-overlay');
			sidebar?.classList.remove('open');
			overlay?.classList.remove('open', 'show');
			document.body.classList.remove('panel-active');
			setTimeout(() => { window.location.href = btn.getAttribute('href'); }, 400);
		});
	});

	document.getElementById('settings-overlay')?.addEventListener('click', () => {
		document.getElementById('settingsSidebar')?.classList.remove('open');
		document.getElementById('settings-overlay')?.classList.remove('open', 'show');
		document.body.classList.remove('panel-active');
	});

	// --- Sélection visuelle des cartes de flux (arrière-plans) ---
	document.querySelectorAll('.hud-feed-card').forEach((card) => {
		card.addEventListener('click', function () {
			document.querySelectorAll('.hud-feed-card').forEach((c) => c.classList.remove('active'));
			this.classList.add('active');
		});
	});

	// --- Simulation visuelle du bouton "Forcer la synchronisation" ---
	const genBtn = document.getElementById('btn-trigger-generation');
	genBtn?.addEventListener('click', function (e) {
		// Laisse le submit natif du formulaire suivre son cours (POST vers contenu/parametres) ;
		// on ajoute juste un retour visuel immédiat.
		const initialHTML = this.innerHTML;
		this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Calcul des coordonnées stellaires...';
		this.style.opacity = '0.7';
		this.style.pointerEvents = 'none';
	});

	// Protection basique contre le clic droit sur les images
	document.addEventListener('contextmenu', (e) => {
		if (e.target.tagName === 'IMG') e.preventDefault();
	});
});