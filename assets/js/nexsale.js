(function () {
	'use strict';

	function initCarousels() {
		document.querySelectorAll('.nexsale-layout-carousel').forEach(function (wrapper) {
			var track = wrapper.querySelector('.nexsale-track');
			var prev = wrapper.querySelector('.nexsale-prev');
			var next = wrapper.querySelector('.nexsale-next');
			if (!track || !prev || !next) return;

			var getStep = function () {
				var card = track.querySelector('.nexsale-card');
				return card ? card.getBoundingClientRect().width + 20 : 300;
			};

			var scrollNext = function () {
				if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 2) {
					track.scrollTo({ left: 0, behavior: 'smooth' });
				} else {
					track.scrollBy({ left: getStep(), behavior: 'smooth' });
				}
			};

			var scrollPrev = function () {
				if (track.scrollLeft <= 2) {
					track.scrollTo({ left: track.scrollWidth, behavior: 'smooth' });
				} else {
					track.scrollBy({ left: -getStep(), behavior: 'smooth' });
				}
			};

			prev.addEventListener('click', scrollPrev);
			next.addEventListener('click', scrollNext);

			var timer = setInterval(scrollNext, 3500);
			var pause = function () {
				if (timer) {
					clearInterval(timer);
					timer = null;
				}
			};
			var resume = function () {
				if (!timer) {
					timer = setInterval(scrollNext, 3500);
				}
			};

			wrapper.addEventListener('mouseenter', pause);
			wrapper.addEventListener('mouseleave', resume);
			wrapper.addEventListener('touchstart', pause, { passive: true });
			wrapper.addEventListener('focusin', pause);
			wrapper.addEventListener('focusout', resume);
		});
	}

	function initAjaxAddToCart() {
		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.nexsale-ajax-add');
			if (!btn || typeof nexsaleData === 'undefined') return;

			e.preventDefault();
			var productId = btn.getAttribute('data-product-id');
			if (!productId || btn.disabled) return;

			var originalText = btn.textContent;
			btn.disabled = true;
			btn.textContent = nexsaleData.i18n.adding;

			var body = new URLSearchParams();
			body.append('action', 'nexsale_add_to_cart');
			body.append('nonce', nexsaleData.nonce);
			body.append('product_id', productId);

			fetch(nexsaleData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					if (data && data.success) {
						btn.textContent = nexsaleData.i18n.added;
						if (typeof jQuery !== 'undefined') {
							jQuery(document.body).trigger('wc_fragment_refresh');
						}
						setTimeout(function () {
							btn.textContent = originalText;
							btn.disabled = false;
						}, 1500);
					} else {
						btn.textContent = nexsaleData.i18n.error;
						btn.disabled = false;
					}
				})
				.catch(function () {
					btn.textContent = nexsaleData.i18n.error;
					btn.disabled = false;
				});
		});
	}

	function initPagination() {
		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.nexsale-load-more');
			if (!btn || typeof nexsaleData === 'undefined') return;

			var wrapper = btn.closest('.nexsale-wrapper');
			if (!wrapper) return;

			var page = parseInt(wrapper.getAttribute('data-page') || '1', 10) + 1;
			var maxPages = parseInt(wrapper.getAttribute('data-max-pages') || '1', 10);
			if (page > maxPages) return;

			btn.disabled = true;
			var originalText = btn.textContent;
			btn.textContent = nexsaleData.i18n.loading;

			var body = new URLSearchParams();
			body.append('action', 'nexsale_load_more');
			body.append('nonce', nexsaleData.nonce);
			body.append('page', String(page));
			body.append('atts', wrapper.getAttribute('data-atts') || '{}');

			fetch(nexsaleData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					if (data && data.success && data.data && data.data.html) {
						var track = wrapper.querySelector('.nexsale-track');
						if (track) {
							track.insertAdjacentHTML('beforeend', data.data.html);
						}
						wrapper.setAttribute('data-page', String(page));
						if (page >= maxPages) {
							btn.parentElement.remove();
						} else {
							btn.textContent = originalText;
							btn.disabled = false;
						}
					} else {
						btn.textContent = originalText;
						btn.disabled = false;
					}
				})
				.catch(function () {
					btn.textContent = originalText;
					btn.disabled = false;
				});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initCarousels();
		initAjaxAddToCart();
		initPagination();
	});
})();
