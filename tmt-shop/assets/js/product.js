/* Trang chi tiết sản phẩm: bộ ảnh (Swiper), sản phẩm cùng loại, nút +/- số lượng, chọn loại bằng nút, thanh mua dính đáy, mục lục. */
(($) => {
	'use strict';
	const a11y = {
		prevSlideMessage: 'Ảnh trước',
		nextSlideMessage: 'Ảnh sau',
		firstSlideMessage: 'Ảnh đầu tiên',
		lastSlideMessage: 'Ảnh cuối cùng',
		paginationBulletMessage: 'Xem ảnh {{index}}',
		slideLabelMessage: 'Ảnh {{index}} / {{slidesLength}}',
	};
	const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* Bộ ảnh: tự chuyển, ảnh nhỏ bên dưới, vuốt, phóng to, xem toàn màn hình. Chọn loại có ảnh riêng thì nhảy tới ảnh đó. */
	document.querySelectorAll('[data-gallery]').forEach((root) => {
		const main = root.querySelector('[data-gallery-main]');
		const thumbsEl = root.querySelector('[data-gallery-thumbs]');
		const counter = root.querySelector('[data-gallery-counter]');
		const count = main.querySelectorAll('.swiper-slide').length;
		const thumbs = thumbsEl ? new Swiper(thumbsEl, { slidesPerView: 'auto', spaceBetween: 14, watchSlidesProgress: true }) : null;
		const swiper = new Swiper(main, {
			loop: count > 1,
			speed: 450,
			grabCursor: count > 1,
			zoom: { maxRatio: 2.5 },
			keyboard: { enabled: true, onlyInViewport: true },
			a11y,
			autoplay: count > 1 && !reduceMotion ? { delay: Number(root.dataset.delay || 4000), pauseOnMouseEnter: true, disableOnInteraction: false } : false,
			navigation: { nextEl: root.querySelector('[data-gallery-next]'), prevEl: root.querySelector('[data-gallery-prev]') },
			pagination: { el: root.querySelector('[data-gallery-dots]'), clickable: true },
			thumbs: thumbs ? { swiper: thumbs } : undefined,
			on: { slideChange(s) { if (counter) counter.textContent = `${s.realIndex + 1} / ${count}`; } },
		});
		const toggleFull = (on) => {
			// Nhấp đúp để mở thì Swiper cũng phóng ảnh theo khung nhỏ: trả về 1x rồi mới đổi khung, kẻo ảnh lệch/méo.
			if (swiper.zoom && swiper.zoom.out) swiper.zoom.out();
			root.classList.toggle('is-full', on);
			document.documentElement.style.overflow = on ? 'hidden' : '';
			swiper.update();
			if (on) swiper.autoplay && swiper.autoplay.stop(); else if (swiper.params.autoplay && swiper.params.autoplay.enabled) swiper.autoplay.start();
		};
		const full = root.querySelector('[data-gallery-full]');
		full && full.addEventListener('click', () => toggleFull(true));
		root.querySelector('[data-gallery-close]').addEventListener('click', () => toggleFull(false));
		main.addEventListener('dblclick', () => { if (!root.classList.contains('is-full')) toggleFull(true); });
		document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && root.classList.contains('is-full')) toggleFull(false); });

		$('form.variations_form').on('found_variation', (e, v) => {
			if (!v || !v.image_id) return;
			const slide = main.querySelector(`.swiper-slide[data-image-id="${v.image_id}"]:not(.swiper-slide-duplicate)`);
			if (slide) swiper.slideToLoop(Number(slide.dataset.swiperSlideIndex || 0));
		});
	});

	/* Sản phẩm cùng loại: băng chuyền. */
	document.querySelectorAll('[data-carousel]').forEach((el) => {
		const wrap = el.closest('[data-carousel-wrap]') || el.parentElement;
		new Swiper(el, {
			slidesPerView: 2.15,
			spaceBetween: 10,
			a11y,
			navigation: { nextEl: wrap.querySelector('[data-carousel-next]'), prevEl: wrap.querySelector('[data-carousel-prev]') },
			breakpoints: { 768: { slidesPerView: 3, spaceBetween: 14 }, 992: { slidesPerView: 4, spaceBetween: 16 } },
		});
	});

	/* Nút - / + quanh ô số lượng của WooCommerce. */
	const qty = (box) => {
		const input = box.querySelector('input.qty');
		if (!input || input.type === 'hidden' || box.querySelector('.sf-q')) return;
		const step = (d) => {
			const min = parseFloat(input.min) || 1, max = parseFloat(input.max) || Infinity, s = parseFloat(input.step) || 1;
			input.value = Math.min(max, Math.max(min, (parseFloat(input.value) || min) + d * s));
			$(input).trigger('change');
		};
		const mk = (d, label, text) => {
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'sf-q';
			b.setAttribute('aria-label', label);
			b.textContent = text;
			b.addEventListener('click', () => step(d));
			return b;
		};
		input.before(mk(-1, 'Bớt 1', '−'));
		input.after(mk(1, 'Thêm 1', '+'));
		// Mẫu Figma: "Số lượng" [− 1 +] gợi ý hỏi tiệm, trên một hàng.
		const row = document.createElement('div');
		row.className = 'sf-quantity-row';
		const lb = document.createElement('label');
		lb.textContent = 'Số lượng';
		if (input.id) lb.htmlFor = input.id;
		box.before(row);
		row.append(lb, box);
		const hint = box.closest('.sf-buy-wrap')?.dataset.buyHint;
		if (hint) { const h = document.createElement('span'); h.className = 'sf-buy-hint'; h.textContent = hint; row.append(h); }
	};
	document.querySelectorAll('.sf-buy-wrap .quantity').forEach(qty);

	/* Chọn loại: thay ô chọn của WooCommerce bằng nút (kiểu buttons) hoặc danh sách (kiểu list); kiểu select giữ nguyên. */
	const wrap = document.querySelector('.sf-buy-wrap');
	const style = wrap ? wrap.dataset.variantStyle : 'select';
	$('form.variations_form').on('click', '.sf-buy-now.disabled', (e) => { e.preventDefault(); $(e.currentTarget).closest('form').find('.single_add_to_cart_button').trigger('click'); });
	$('form.variations_form').each(function () {
		if (style === 'select') return;
		const form = this;
		const build = () => {
			form.querySelectorAll('.variations select').forEach((sel) => {
				let box = sel.parentElement.querySelector('.sf-vopts');
				if (!box) {
					box = document.createElement('div');
					box.className = 'sf-vopts' + (style === 'list' ? ' is-list' : '');
					box.setAttribute('role', 'group');
					sel.after(box);
					sel.setAttribute('data-sf-hidden-select', '');
					box.addEventListener('click', (e) => {
						const b = e.target.closest('button');
						if (!b || b.disabled) return;
						$(sel).val(sel.value === b.dataset.v ? '' : b.dataset.v).trigger('change');
					});
				}
				box.innerHTML = '';
				[...sel.options].forEach((o) => {
					if (!o.value) return;
					const b = document.createElement('button');
					b.type = 'button';
					b.dataset.v = o.value;
					b.textContent = o.textContent;
					b.disabled = o.disabled;
					b.classList.toggle('on', o.value === sel.value);
					b.setAttribute('aria-pressed', o.value === sel.value ? 'true' : 'false');
					box.appendChild(b);
				});
			});
		};
		$(form).on('woocommerce_update_variation_values reset_data', () => setTimeout(build, 0));
		// "Mua ngay" khóa/mở cùng nút "Thêm vào giỏ" (chưa chọn đủ loại thì chưa mua được).
		$(form).on('show_variation hide_variation reset_data', () => setTimeout(() => {
			const add = form.querySelector('.single_add_to_cart_button'), now = form.querySelector('.sf-buy-now');
			if (add && now) now.classList.toggle('disabled', add.classList.contains('disabled'));
		}, 0));
		$(form).on('change', '.variations select', build);
		build();
	});

	/* Thanh mua dính đáy (điện thoại): bấm nút trong form mua của WooCommerce; loại chưa chọn thì cuộn tới chỗ chọn. */
	document.querySelectorAll('[data-sf-buy]').forEach((btn) => {
		btn.addEventListener('click', () => {
			const form = document.querySelector('.sf-buy-wrap form.cart');
			if (!form) return;
			const target = form.querySelector(btn.dataset.sfBuy === 'now' ? '.sf-buy-now' : '.single_add_to_cart_button');
			if (!target || target.classList.contains('disabled')) {
				form.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
				return;
			}
			target.click();
		});
	});

	/* Tab theo mẫu Figma (port app): mở một mục, các mục khác ẩn; không JS thì đọc hết. */
	(() => {
		const root = document.querySelector('[data-product-details]');
		const nav = root && root.querySelector('.sf-tabs');
		if (!nav) return;
		const tabs = [...nav.querySelectorAll('a')];
		const panels = [...root.querySelectorAll(':scope > [data-detail-panel]')];
		nav.setAttribute('role', 'tablist');
		const select = (tab) => {
			const id = tab.hash.slice(1);
			tabs.forEach((a) => {
				const on = a === tab;
				a.classList.toggle('on', on);
				a.setAttribute('role', 'tab');
				a.setAttribute('aria-selected', String(on));
				a.setAttribute('aria-controls', 'panel-' + a.hash.slice(1));
				a.tabIndex = on ? 0 : -1;
			});
			panels.forEach((panel) => {
				const name = panel.dataset.detailPanel;
				if (!tabs.some((a) => a.hash === '#' + name)) return;
				panel.id = 'panel-' + name;
				panel.setAttribute('role', 'tabpanel');
				panel.setAttribute('aria-labelledby', 'tab-' + name);
				panel.hidden = name !== id;
			});
			// Swiper trong mục vừa mở cần đo lại sau khi được hiện.
			window.dispatchEvent(new Event('resize'));
		};
		tabs.forEach((a, i) => {
			a.addEventListener('click', (e) => {
				e.preventDefault();
				select(a);
				history.replaceState(null, '', a.hash);
			});
			a.addEventListener('keydown', (e) => {
				let next;
				if (e.key === 'ArrowRight') next = (i + 1) % tabs.length;
				else if (e.key === 'ArrowLeft') next = (i + tabs.length - 1) % tabs.length;
				else if (e.key === 'Home') next = 0;
				else if (e.key === 'End') next = tabs.length - 1;
				else return;
				e.preventDefault();
				tabs[next].focus();
				tabs[next].click();
			});
		});
		const open = (hash) => { const t = tabs.find((a) => a.hash === hash); if (t) { select(t); return t; } return null; };
		root.querySelectorAll('[data-detail-link]').forEach((link) => link.addEventListener('click', (e) => {
			if (!open(link.hash)) return;
			e.preventDefault();
			nav.scrollIntoView({ block: 'start', behavior: reduceMotion ? 'auto' : 'smooth' });
		}));
		// Link từ chỗ khác (vd. #danh-gia, #comment-12): mở mục chứa nó.
		const fromHash = () => {
			if (open(location.hash)) return;
			const el = location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1)));
			const panel = el && el.closest('[data-detail-panel]');
			if (panel) { open('#' + panel.dataset.detailPanel); el.scrollIntoView(); }
		};
		select(tabs[0]);
		fromHash();
		window.addEventListener('hashchange', fromHash);
		const header = document.querySelector('.sf-header');
		const place = () => {
			const h = header && getComputedStyle(header).position === 'sticky' ? Math.max(0, Math.round(header.getBoundingClientRect().bottom)) : 0;
			nav.style.top = h + 'px';
			nav.style.scrollMarginTop = h + 'px';
		};
		place();
		window.addEventListener('resize', place);
	})();
})(jQuery);

/* Banner khuyến mãi: đếm ngược tới giờ kết thúc (hết giờ thì ẩn), chép mã giảm giá. */
(() => {
	'use strict';
	const cds = [...document.querySelectorAll('[data-promo-end]')];
	const pad = (n) => String(n).padStart(2, '0');
	const tick = () => cds.forEach((el) => {
		const left = Math.floor((new Date(el.dataset.promoEnd) - Date.now()) / 1000);
		if (left <= 0) { el.hidden = true; return; }
		const d = Math.floor(left / 86400), h = Math.floor((left % 86400) / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
		const box = el.querySelector('[data-promo-cd]');
		if (!box) return;
		if (box.dataset.label === undefined) { const l = box.querySelector('span'); box.dataset.label = l ? l.outerHTML : ''; }
		box.innerHTML = (d ? '' : box.dataset.label) + (d ? '<em>' + d + '</em> ngày ' : '') + '<em>' + pad(h) + '</em>:<em>' + pad(m) + '</em>:<em>' + pad(s) + '</em>';
	});
	if (cds.length) { tick(); setInterval(tick, 1000); }
	document.querySelectorAll('[data-promo-copy]').forEach((b) => b.addEventListener('click', async () => {
		try { await navigator.clipboard.writeText(b.dataset.promoCopy); b.textContent = 'Đã chép'; } catch (e) { b.textContent = b.dataset.promoCopy; }
		setTimeout(() => { b.textContent = 'Chép mã'; }, 2000);
	}));
})();

/* Giới thiệu nâng cao: tô mục lục theo khối đang xem. */
(() => {
	const root = document.querySelector('[data-gt]');
	if (!root || !('IntersectionObserver' in window)) return;
	const links = [...root.querySelectorAll('[data-gt-link]')];
	if (!links.length) return;
	const io = new IntersectionObserver((entries) => {
		entries.forEach((e) => {
			if (!e.isIntersecting) return;
			links.forEach((a) => a.classList.toggle('on', a.getAttribute('href') === '#' + e.target.id));
		});
	}, { rootMargin: '-45% 0px -50% 0px' });
	links.forEach((a) => { const t = document.getElementById(a.getAttribute('href').slice(1)); if (t) io.observe(t); });
})();

/* Giá KM có hạn (plugin): đếm ngược tới giờ kết thúc. */
(() => {
	const els = [...document.querySelectorAll('[data-sf-countdown]')];
	if (!els.length) return;
	const tick = () => els.forEach((el) => {
		const left = Math.max(0, Math.floor((new Date(el.dataset.sfCountdown) - Date.now()) / 1000));
		const d = Math.floor(left / 86400), h = Math.floor((left % 86400) / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
		el.textContent = (d ? d + ' ngày ' : '') + [h, m, s].map((n) => String(n).padStart(2, '0')).join(':');
	});
	tick();
	setInterval(tick, 1000);
})();
