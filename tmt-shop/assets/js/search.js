/* Gợi ý khi gõ ở ô tìm đầu trang (port app storefront-search.js, QĐ-049 S15).
 * Gõ từ 2 ký tự, chờ 250 ms, hỏi GET tmt/v1/goi-y?q= (inc/search.php trả {html}: bỏ dấu, bán chạy trước).
 * Khung đặt ở <body> (position: fixed) ngay dưới ô vì kiểu ô "box" có overflow: hidden. ↑↓ chạy trên [data-sfs-item],
 * Enter mở dòng đang chọn (không chọn dòng nào thì gửi form như cũ = trang tìm), Esc / bấm ra ngoài thì đóng. */
(function () {
	'use strict';
	const WAIT = 250;
	const MIN = 2;

	function setup(form) {
		if (form.dataset.sfsReady) return;
		form.dataset.sfsReady = '1';
		const input = form.querySelector('input[name="s"]');
		const url = form.dataset.suggestUrl;
		if (!input || !url) return;

		const pop = document.createElement('div');
		pop.className = 'sfs-pop';
		pop.hidden = true;
		pop.id = 'sfs-pop';
		document.body.appendChild(pop);
		input.setAttribute('role', 'combobox');
		input.setAttribute('aria-autocomplete', 'list');
		input.setAttribute('aria-controls', pop.id);
		input.setAttribute('aria-expanded', 'false');
		input.setAttribute('autocomplete', 'off');

		const cache = new Map();
		let timer = null;
		let ctrl = null;
		let active = -1;

		const place = () => {
			const r = form.getBoundingClientRect();
			const phone = window.innerWidth < 576;
			pop.style.top = Math.round(r.bottom + 6) + 'px';
			pop.style.left = phone ? '8px' : Math.round(r.left) + 'px';
			pop.style.width = phone ? 'calc(100vw - 16px)' : Math.round(Math.max(r.width, 420)) + 'px';
			pop.style.maxHeight = Math.max(200, window.innerHeight - r.bottom - 16) + 'px';
		};
		const items = () => [...pop.querySelectorAll('[data-sfs-item]')];
		const mark = (i) => {
			active = i;
			items().forEach((el, k) => {
				el.classList.toggle('is-active', k === i);
				el.setAttribute('aria-selected', k === i ? 'true' : 'false');
			});
			if (i >= 0 && items()[i]) items()[i].scrollIntoView({ block: 'nearest' });
		};
		const open = (html) => {
			pop.innerHTML = html;
			active = -1;
			place();
			pop.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		};
		const close = () => {
			pop.hidden = true;
			active = -1;
			input.setAttribute('aria-expanded', 'false');
		};

		const load = async (q) => {
			if (cache.has(q)) return open(cache.get(q));
			if (ctrl) ctrl.abort();
			ctrl = new AbortController();
			form.classList.add('is-loading');
			try {
				const res = await fetch(url + (url.includes('?') ? '&' : '?') + 'q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, signal: ctrl.signal });
				if (res.status === 204) return close();
				if (!res.ok) return;
				const data = await res.json();
				if (!data || !data.html) return;
				cache.set(q, data.html);
				if (input.value.trim() === q && document.activeElement === input) open(data.html);
			} catch (e) { /* gõ tiếp thì lượt cũ bị hủy: bỏ qua */ } finally {
				form.classList.remove('is-loading');
			}
		};

		input.addEventListener('input', () => {
			clearTimeout(timer);
			const q = input.value.trim();
			if (q.length < MIN) { if (ctrl) ctrl.abort(); return close(); }
			timer = setTimeout(() => load(q), WAIT);
		});
		input.addEventListener('focus', () => {
			const q = input.value.trim();
			if (q.length >= MIN && cache.has(q)) open(cache.get(q));
		});
		input.addEventListener('blur', () => setTimeout(() => { if (!pop.contains(document.activeElement)) close(); }, 150));
		input.addEventListener('keydown', (e) => {
			if (e.isComposing) return;
			if (e.key === 'Escape') { if (!pop.hidden) { e.preventDefault(); close(); } return; }
			if (pop.hidden) return;
			const list = items();
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				if (!list.length) return;
				mark(e.key === 'ArrowDown' ? (active + 1) % list.length : (active <= 0 ? list.length - 1 : active - 1));
			} else if (e.key === 'Enter' && active >= 0 && list[active]) {
				e.preventDefault();
				list[active].click();
			}
		});
		// Bấm trong khung không làm ô mất focus trước khi link chạy.
		pop.addEventListener('mousedown', (e) => { if (!e.target.closest('a')) e.preventDefault(); });
		document.addEventListener('click', (e) => { if (!pop.hidden && !pop.contains(e.target) && !form.contains(e.target)) close(); });
		window.addEventListener('resize', () => { if (!pop.hidden) place(); });
		window.addEventListener('scroll', () => { if (!pop.hidden) place(); }, { passive: true });
		form.addEventListener('submit', close);
	}

	const init = () => document.querySelectorAll('form.sf-search[data-suggest-url]').forEach(setup);
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
