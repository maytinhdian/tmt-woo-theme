/* Thanh toán kiểu C: ẩn/hiện ô địa chỉ theo cách nhận hàng, thanh bước sáng theo mục đang xem.
 * Giỏ cập nhật tại chỗ (port app storefront-cart-page.js): số lượng, bỏ món, đổi quà, mã giảm giá, thêm từ "Mua kèm" gửi bằng
 * fetch rồi chỉ thay các vùng [data-sfc-part], thông báo WooCommerce và số trên icon giỏ; ô khách đang gõ ở mục 2 giữ nguyên. */
(($) => {
	'use strict';
	const addr = document.getElementById('sfc-address');
	const sync = () => {
		const r = document.querySelector('#sfc-ship input[name^="shipping_method"]:checked');
		if (addr && r) addr.hidden = r.dataset.pickup === '1';
	};
	$(document.body).on('change', '#sfc-ship input[name^="shipping_method"]', sync);
	sync();

	const home = document.getElementById('sf-checkout');
	let busy = false;

	/** Gửi yêu cầu (WooCommerce xử lý rồi chuyển về trang thanh toán), lấy HTML trả về và thay các vùng giỏ. */
	const refresh = (url, init) => {
		if (busy || !home) return;
		busy = true;
		document.querySelectorAll('[data-sfc-part]').forEach((el) => el.classList.add('is-busy'));
		fetch(url, Object.assign({ credentials: 'same-origin' }, init))
			.then((res) => res.text().then((html) => ({ res, html })))
			.then(({ res, html }) => {
				const doc = new DOMParser().parseFromString(html, 'text/html');
				if (!doc.getElementById('sf-checkout')) { location.href = res.url; return; } // giỏ trống: sang trang giỏ trống
				document.querySelectorAll('[data-sfc-part]').forEach((el) => {
					const next = doc.querySelector('[data-sfc-part="' + el.dataset.sfcPart + '"]');
					if (next) el.replaceWith(document.importNode(next, true));
				});
				const n = document.querySelector('.woocommerce-notices-wrapper');
				const n2 = doc.querySelector('.woocommerce-notices-wrapper');
				if (n && n2) n.replaceWith(document.importNode(n2, true));
				document.querySelectorAll('.sf-cart-n').forEach((el) => {
					const v = doc.querySelector('.sf-cart-n');
					if (v) el.replaceWith(document.importNode(v, true));
				});
				const note = document.querySelector('.woocommerce-notices-wrapper .woocommerce-error, .woocommerce-notices-wrapper .woocommerce-message');
				if (note) note.scrollIntoView({ block: 'nearest' });
				if (location.search) history.replaceState(null, '', home.getAttribute('action'));
				sync();
				$(document.body).trigger('update_checkout'); // tổng tiền, phí giao, thanh dưới điện thoại
			})
			.catch(() => location.reload())
			.finally(() => {
				busy = false;
				document.querySelectorAll('[data-sfc-part].is-busy').forEach((el) => el.classList.remove('is-busy'));
			});
	};

	// Nút −/+ (form #tmt-qty-form) và Áp dụng mã (form #tmt-coupon-form): nút nằm ngoài form nên lấy tên/giá trị từ nút bấm.
	document.addEventListener('submit', (e) => {
		const form = e.target;
		if (!(form instanceof HTMLFormElement) || (form.id !== 'tmt-qty-form' && form.id !== 'tmt-coupon-form')) return;
		e.preventDefault();
		const data = new FormData(form);
		if (form.id === 'tmt-coupon-form') {
			const code = document.getElementById('sfc-coupon');
			if (!code || !code.value.trim()) { if (code) code.focus(); return; }
			data.set('coupon_code', code.value.trim());
		}
		const b = e.submitter;
		if (b && b.name) data.set(b.name, b.value);
		refresh(form.getAttribute('action'), { method: 'POST', body: data });
	});

	// Bỏ món, bỏ mã, đổi quà: các link GET trong vùng giỏ.
	document.addEventListener('click', (e) => {
		const a = e.target.closest('[data-sfc-part] a.sfc-rm, [data-sfc-part] .sfc-vok a, [data-sfc-part] .sfc-gift-pick a');
		if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
		e.preventDefault();
		refresh(a.href);
	});

	// Thêm từ "Mua kèm" (thêm giỏ bằng AJAX): lấy lại trang để mục 1 và tổng tiền có món mới.
	$(document.body).on('added_to_cart', () => refresh(home ? home.getAttribute('action') : location.href));

	// Có lỗi khi đặt: WooCommerce đưa thông báo lên đầu form; cuộn tới đó (mặc định đã cuộn, chỉ cần mở lại mục chứa ô sai).
	$(document.body).on('checkout_error', () => {
		const bad = document.querySelector('.woocommerce-invalid input, .woocommerce-invalid select');
		if (bad && bad.closest('[hidden]')) bad.closest('[hidden]').hidden = false;
	});

	const dots = document.querySelectorAll('[data-step-dot]');
	if (!('IntersectionObserver' in window) || !dots.length) return;
	const seen = new Set();
	const io = new IntersectionObserver((entries) => {
		entries.forEach((e) => (e.isIntersecting ? seen.add(+e.target.dataset.step) : seen.delete(+e.target.dataset.step)));
		const on = seen.size ? Math.max(...seen) : 1;
		dots.forEach((d) => { const n = +d.dataset.stepDot; d.classList.toggle('on', n === on); d.classList.toggle('done', n < on); });
	}, { rootMargin: '-45% 0px -45% 0px' });
	document.querySelectorAll('.sfc-sec[data-step]').forEach((s) => io.observe(s));
})(jQuery);
