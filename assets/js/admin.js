(function () {
	'use strict';

	function initTabs() {
		var wrap = document.querySelector('.nexsale-admin-wrap');
		if (!wrap) return;

		var tabs = wrap.querySelectorAll('.nav-tab[data-tab]');
		var panels = wrap.querySelectorAll('.nexsale-tab-panel[data-tab]');

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function (e) {
				e.preventDefault();
				var target = tab.getAttribute('data-tab');
				if (!target) return;

				tabs.forEach(function (t) { t.classList.remove('nav-tab-active'); });
				tab.classList.add('nav-tab-active');

				panels.forEach(function (p) {
					if (p.getAttribute('data-tab') === target) {
						p.removeAttribute('hidden');
					} else {
						p.setAttribute('hidden', '');
					}
				});

				if (window.history && window.history.replaceState) {
					window.history.replaceState(null, '', tab.getAttribute('href'));
				}
			});
		});
	}

	function showNotice(message, isError) {
		var notice = document.getElementById('nexsale-admin-notice');
		if (!notice) return;
		notice.className = 'notice is-dismissible ' + (isError ? 'notice-error' : 'notice-success');
		notice.querySelector('p').textContent = message;
		notice.style.display = 'block';
		setTimeout(function () {
			notice.style.display = 'none';
		}, 3500);
	}

	function initAjaxSave() {
		if (typeof nexsaleAdminData === 'undefined') return;

		document.querySelectorAll('.nexsale-ajax-form').forEach(function (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();

				var submitBtn = form.querySelector('input[type="submit"], button[type="submit"]');
				var origText = submitBtn ? submitBtn.value : '';
				if (submitBtn) {
					submitBtn.disabled = true;
					submitBtn.value = nexsaleAdminData.i18n.saving;
				}

				var formData = new FormData(form);
				formData.set('action', 'nexsale_save_settings');
				formData.set('nonce', nexsaleAdminData.nonce);

				fetch(nexsaleAdminData.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
					.then(function (res) { return res.json(); })
					.then(function (data) {
						if (data && data.success) {
							showNotice((data.data && data.data.message) || nexsaleAdminData.i18n.saved, false);
						} else {
							showNotice((data && data.data && data.data.message) || nexsaleAdminData.i18n.error, true);
						}
					})
					.catch(function () {
						showNotice(nexsaleAdminData.i18n.error, true);
					})
					.finally(function () {
						if (submitBtn) {
							submitBtn.disabled = false;
							submitBtn.value = origText;
						}
					});
			});
		});
	}

	function initGenerator() {
		var codeEl = document.getElementById('ns-gen-code');
		if (!codeEl) return;

		var ids = [
			'ns-gen-title', 'ns-gen-layout', 'ns-gen-columns', 'ns-gen-limit',
			'ns-gen-cat-mode', 'ns-gen-category', 'ns-gen-min-discount', 'ns-gen-orderby', 'ns-gen-order',
			'ns-gen-rating', 'ns-gen-badge', 'ns-gen-button', 'ns-gen-pagination', 'ns-gen-badge-text'
		];

		function getSelectedCats() {
			var catEl = document.getElementById('ns-gen-category');
			if (!catEl) return '';
			return Array.prototype.slice.call(catEl.selectedOptions || [])
				.map(function (opt) { return opt.value; })
				.filter(Boolean)
				.join(',');
		}

		function collectAtts() {
			var atts = {};
			var title = document.getElementById('ns-gen-title').value.trim();
			var layout = document.getElementById('ns-gen-layout').value;
			var cols = document.getElementById('ns-gen-columns').value;
			var limit = document.getElementById('ns-gen-limit').value;
			var catMode = document.getElementById('ns-gen-cat-mode').value;
			var cat = getSelectedCats();
			var minDisc = parseInt(document.getElementById('ns-gen-min-discount').value || '0', 10);
			var orderby = document.getElementById('ns-gen-orderby').value;
			var order = document.getElementById('ns-gen-order').value;
			var badgeText = document.getElementById('ns-gen-badge-text').value.trim();
			var paginationEl = document.getElementById('ns-gen-pagination');

			if (title) atts.title = title;
			if (layout !== 'grid') atts.layout = layout;
			atts.limit = limit;
			atts.columns = cols;
			if (cat) {
				if (catMode === 'exclude') {
					atts.exclude_category = cat;
				} else {
					atts.category = cat;
				}
			}
			if (minDisc > 0) atts.min_discount = String(minDisc);
			if (orderby !== 'date') atts.orderby = orderby;
			if (order !== 'DESC') atts.order = order;
			if (!document.getElementById('ns-gen-rating').checked) atts.show_rating = 'false';
			if (!document.getElementById('ns-gen-badge').checked) atts.show_badge = 'false';
			if (!document.getElementById('ns-gen-button').checked) atts.show_button = 'false';
			if (paginationEl && paginationEl.checked) atts.pagination = 'true';
			if (badgeText) atts.badge = badgeText;
			return atts;
		}

		function updateShortcode() {
			var parts = ['[nexsale'];
			var title = document.getElementById('ns-gen-title').value.trim();
			var layout = document.getElementById('ns-gen-layout').value;
			var cols = document.getElementById('ns-gen-columns').value;
			var limit = document.getElementById('ns-gen-limit').value;
			var catMode = document.getElementById('ns-gen-cat-mode').value;
			var cat = getSelectedCats();
			var minDisc = parseInt(document.getElementById('ns-gen-min-discount').value || '0', 10);
			var orderby = document.getElementById('ns-gen-orderby').value;
			var order = document.getElementById('ns-gen-order').value;
			var badgeText = document.getElementById('ns-gen-badge-text').value.trim();
			var paginationEl = document.getElementById('ns-gen-pagination');

			if (paginationEl) {
				if (layout === 'carousel') {
					paginationEl.checked = false;
					paginationEl.disabled = true;
				} else {
					paginationEl.disabled = false;
				}
			}

			if (title) parts.push('title="' + title + '"');
			if (layout !== 'grid') parts.push('layout="' + layout + '"');
			parts.push('limit="' + limit + '"');
			parts.push('columns="' + cols + '"');
			if (cat) {
				parts.push((catMode === 'exclude' ? 'exclude_category' : 'category') + '="' + cat + '"');
			}
			if (minDisc > 0) parts.push('min_discount="' + minDisc + '"');
			if (orderby !== 'date') parts.push('orderby="' + orderby + '"');
			if (order !== 'DESC') parts.push('order="' + order + '"');
			if (!document.getElementById('ns-gen-rating').checked) parts.push('show_rating="false"');
			if (!document.getElementById('ns-gen-badge').checked) parts.push('show_badge="false"');
			if (!document.getElementById('ns-gen-button').checked) parts.push('show_button="false"');
			if (paginationEl && paginationEl.checked) parts.push('pagination="true"');
			if (badgeText) parts.push('badge="' + badgeText + '"');

			codeEl.textContent = parts.join(' ') + ']';
		}

		var editingId = null;
		var banner = document.getElementById('ns-editing-banner');
		var editingName = document.getElementById('ns-editing-name');
		var unsavedBadge = document.getElementById('ns-unsaved-badge');
		var savePresetBtn = document.getElementById('ns-gen-save-preset');
		var cancelEditBtn = document.getElementById('ns-gen-cancel-edit');

		function setUnsaved(dirty) {
			if (unsavedBadge) {
				unsavedBadge.style.display = dirty && editingId ? 'inline-block' : 'none';
			}
		}

		function setEditingState(id) {
			editingId = id || null;
			if (banner && editingName) {
				if (editingId) {
					editingName.textContent = editingId;
					banner.style.display = 'flex';
				} else {
					banner.style.display = 'none';
				}
			}
			if (savePresetBtn) {
				savePresetBtn.textContent = editingId ? 'Update Preset' : 'Add Preset';
			}
			document.querySelectorAll('#ns-presets-list tr[data-preset-id]').forEach(function (tr) {
				tr.classList.toggle('ns-preset-active', tr.getAttribute('data-preset-id') === editingId);
			});
			setUnsaved(false);
		}

		ids.forEach(function (id) {
			var el = document.getElementById(id);
			if (el) {
				el.addEventListener('input', function () { updateShortcode(); setUnsaved(true); });
				el.addEventListener('change', function () { updateShortcode(); setUnsaved(true); });
			}
		});

		if (cancelEditBtn) {
			cancelEditBtn.addEventListener('click', function () {
				document.getElementById('ns-gen-preset-id').value = '';
				setEditingState(null);
			});
		}

		var copyBtn = document.getElementById('ns-gen-copy');
		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				navigator.clipboard.writeText(codeEl.textContent).then(function () {
					var orig = copyBtn.textContent;
					copyBtn.textContent = 'Copied!';
					setTimeout(function () { copyBtn.textContent = orig; }, 1500);
				});
			});
		}

		var savePresetBtn = document.getElementById('ns-gen-save-preset');
		if (savePresetBtn && typeof nexsaleAdminData !== 'undefined') {
			savePresetBtn.addEventListener('click', function () {
				var presetId = (document.getElementById('ns-gen-preset-id').value || '').trim();
				if (!presetId) {
					showNotice('Please enter a Preset ID.', true);
					return;
				}
				var body = new URLSearchParams();
				body.append('action', 'nexsale_save_preset');
				body.append('nonce', nexsaleAdminData.nonce);
				body.append('preset_id', presetId);
				body.append('atts', JSON.stringify(collectAtts()));

				fetch(nexsaleAdminData.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString()
				})
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (res && res.success) {
							showNotice(res.data.message, false);
							setTimeout(function () { window.location.reload(); }, 600);
						} else {
							showNotice((res && res.data && res.data.message) || 'Error saving preset.', true);
						}
					});
			});
		}

		document.addEventListener('click', function (e) {
			var copyPreset = e.target.closest('.ns-preset-copy');
			if (copyPreset) {
				navigator.clipboard.writeText(copyPreset.getAttribute('data-shortcode') || '');
				copyPreset.textContent = 'Copied!';
				setTimeout(function () { copyPreset.textContent = 'Copy'; }, 1200);
				return;
			}

			var loadPreset = e.target.closest('.ns-preset-load');
			if (loadPreset) {
				var pidToLoad = loadPreset.getAttribute('data-id') || '';
				var atts = JSON.parse(loadPreset.getAttribute('data-atts') || '{}');
				document.getElementById('ns-gen-preset-id').value = pidToLoad;
				document.getElementById('ns-gen-title').value = atts.title || '';
				document.getElementById('ns-gen-layout').value = atts.layout || 'grid';
				document.getElementById('ns-gen-columns').value = atts.columns || '4';
				document.getElementById('ns-gen-limit').value = atts.limit || '8';
				var catMode = atts.exclude_category ? 'exclude' : 'include';
				var catList = (atts.exclude_category || atts.category || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
				document.getElementById('ns-gen-cat-mode').value = catMode;
				var catSelect = document.getElementById('ns-gen-category');
				Array.prototype.slice.call(catSelect.options).forEach(function (opt) {
					opt.selected = catList.indexOf(opt.value) !== -1;
				});
				document.getElementById('ns-gen-min-discount').value = atts.min_discount || '0';
				document.getElementById('ns-gen-orderby').value = atts.orderby || 'date';
				document.getElementById('ns-gen-order').value = atts.order || 'DESC';
				document.getElementById('ns-gen-rating').checked = atts.show_rating !== 'false';
				document.getElementById('ns-gen-badge').checked = atts.show_badge !== 'false';
				document.getElementById('ns-gen-button').checked = atts.show_button !== 'false';
				document.getElementById('ns-gen-pagination').checked = atts.pagination === 'true';
				document.getElementById('ns-gen-badge-text').value = atts.badge || '';
				updateShortcode();
				setEditingState(pidToLoad);
				showNotice('Loaded preset "' + pidToLoad + '" for editing.', false);
				if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
				return;
			}

			var delPreset = e.target.closest('.ns-preset-delete');
			if (delPreset && typeof nexsaleAdminData !== 'undefined') {
				var pid = delPreset.getAttribute('data-id');
				var body = new URLSearchParams();
				body.append('action', 'nexsale_delete_preset');
				body.append('nonce', nexsaleAdminData.nonce);
				body.append('preset_id', pid);

				fetch(nexsaleAdminData.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString()
				})
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (res && res.success) {
							var row = delPreset.closest('tr');
							if (row) row.remove();
							showNotice(res.data.message, false);
						}
					});
			}
		});
	}

	function initLivePreview() {
		var panel = document.querySelector('.nexsale-tab-panel[data-tab="customize"]');
		var wrap = document.getElementById('ns-live-preview-wrap');
		if (!panel || !wrap) return;

		var val = function (name) {
			var el = panel.querySelector('[name="nexsale_settings[' + name + ']"]');
			if (!el) return '';
			return el.type === 'checkbox' ? el.checked : el.value;
		};

		function updatePreview() {
			var showImg = !!val('show_image');
			var showTitle = !!val('show_title');
			var titlePlace = val('title_place') || 'below';

			document.getElementById('ns-prev-media').style.display = showImg ? '' : 'none';
			document.getElementById('ns-prev-title-above').style.display = (showTitle && titlePlace === 'above') ? '' : 'none';
			document.getElementById('ns-prev-title-below').style.display = (showTitle && titlePlace !== 'above') ? '' : 'none';
			document.getElementById('ns-prev-price').style.display = val('show_price') ? '' : 'none';
			document.getElementById('ns-prev-rating').style.display = val('show_rating') ? '' : 'none';
			document.getElementById('ns-prev-btn').style.display = val('show_button') ? '' : 'none';
			document.getElementById('ns-prev-view').style.display = val('show_view_button') ? '' : 'none';
			document.getElementById('ns-prev-stock').style.display = val('show_stock_status') ? '' : 'none';
			document.getElementById('ns-prev-cats').style.display = val('show_category') ? '' : 'none';
			document.getElementById('ns-prev-sku').style.display = val('show_sku') ? '' : 'none';

			var badge = document.getElementById('ns-prev-badge');
			badge.style.display = val('show_badge') ? '' : 'none';
			var bStyle = val('badge_style') || 'percent_off';
			var bPos = val('badge_position') || 'top-left';
			var bShape = (['ribbon', 'circle', 'corner'].indexOf(bStyle) !== -1) ? 'nexsale-badge-' + bStyle : 'nexsale-badge-pill';
			badge.className = 'nexsale-badge ' + bShape + ' nexsale-pos-' + bPos;

			var bTextMap = {
				sale: 'SALE',
				minus_percent: '-25%',
				percent_off: '25% OFF',
				save_percent: 'SAVE 25%',
				custom: (val('badge_text') || 'SAVE {discount}%').replace('{discount}', '25')
			};
			badge.textContent = bTextMap[bStyle] || '25% OFF';

			wrap.style.setProperty('--nexsale-radius', (val('card_border_radius') || 8) + 'px');
			wrap.style.setProperty('--nexsale-pad', (val('card_padding') || 14) + 'px');
			wrap.style.setProperty('--nexsale-card-bg', val('card_bg_color') || '#ffffff');
			wrap.style.setProperty('--nexsale-title-size', (val('title_size') || 15) + 'px');
			wrap.style.setProperty('--nexsale-title-color', val('title_color') || '#111827');
			wrap.style.setProperty('--nexsale-title-align', val('title_align') || 'left');
			wrap.style.setProperty('--nexsale-reg-color', val('regular_price_color') || '#9ca3af');
			wrap.style.setProperty('--nexsale-sale-color', val('sale_price_color') || '#e63946');
			wrap.style.setProperty('--nexsale-badge-bg', val('badge_bg_color') || '#e63946');
			wrap.style.setProperty('--nexsale-badge-color', val('badge_text_color') || '#ffffff');
			wrap.style.setProperty('--nexsale-badge-size', (val('badge_font_size') || 12) + 'px');
			wrap.style.setProperty('--nexsale-btn-bg', val('button_bg_color') || '#111827');
			wrap.style.setProperty('--nexsale-btn-hover', val('button_hover_color') || '#374151');
		}

		panel.addEventListener('input', updatePreview);
		panel.addEventListener('change', updatePreview);
		updatePreview();
	}

	document.addEventListener('DOMContentLoaded', function () {
		initTabs();
		initAjaxSave();
		initLivePreview();
		initGenerator();
	});
})();
