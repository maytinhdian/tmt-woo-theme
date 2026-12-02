/* WooCommerce → Lên cấu hình, mục 1 (port app pc-slot-picker.js, QĐ-087 B1): bấm "+ Thêm nhóm" ở thẻ khe mở bảng tích danh mục
 * (máy tính = khung nổi cạnh nút, điện thoại = bảng trượt từ đáy). Ô tìm bỏ dấu, cây danh mục: tích cha = tích hết con, vài con = gạch
 * ngang; "đang dùng ở ..." = khe khác đã chọn. Xong mới đổi chip, chip chỉ giữ danh mục tích cao nhất (cha đã gồm con).
 * Mỗi chip giữ một input ẩn slot[khe][], form Lưu như cũ. */
(function () {
	'use strict';
	const src = document.getElementById('tmt-pcb-cats');
	if (!src) return;
	const D = JSON.parse(src.textContent);
	const byId = new Map(D.cats.map((c) => [c.id, c]));
	const kids = new Map();
	D.cats.forEach((c) => { const p = byId.has(c.parent) ? c.parent : 0; if (!kids.has(p)) kids.set(p, []); kids.get(p).push(c.id); });
	kids.forEach((list) => list.sort((a, b) => byId.get(a).name.localeCompare(byId.get(b).name, 'vi')));
	const fold = (s) => String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/gi, 'd').toLowerCase();
	const phone = () => window.matchMedia('(max-width: 782px)').matches; // theo khung CSS, không theo innerWidth (bảng rộng làm trang tràn ngang)
	const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	const desc = (id, out = []) => { (kids.get(id) || []).forEach((k) => { out.push(k); desc(k, out); }); return out; };
	const order = desc(0); // cây theo thứ tự hiển thị

	const pane = document.createElement('div');
	pane.className = 'slot-menu';
	pane.hidden = true;
	pane.setAttribute('role', 'dialog');
	pane.innerHTML = '<div class="slot-menu-head"><b></b><button type="button" class="slot-menu-x" aria-label="Đóng">×</button></div>'
		+ '<input type="search" class="slot-menu-q" placeholder="Tìm danh mục" aria-label="Tìm danh mục">'
		+ '<p class="slot-menu-hint">Tích nhóm cha là lấy cả nhóm con.</p><div class="slot-menu-list"></div>'
		+ '<div class="slot-menu-foot"><button type="button" class="button" data-clear>Bỏ chọn</button><button type="button" class="button button-primary" data-done>Xong</button></div>';
	const back = document.createElement('div');
	back.className = 'slot-menu-back';
	back.hidden = true;
	document.body.append(back, pane);
	const list = pane.querySelector('.slot-menu-list');
	const q = pane.querySelector('.slot-menu-q');
	const doneBtn = pane.querySelector('[data-done]');

	let card = null;
	let opener = null;
	let on = new Set();

	const chipIds = (c) => [...c.querySelectorAll('.slot-chip')].map((x) => +x.dataset.id);
	const usedElsewhere = () => {
		const m = new Map();
		document.querySelectorAll('.slot-card').forEach((c) => {
			if (c === card) return;
			chipIds(c).forEach((id) => [id, ...desc(id)].forEach((x) => { if (!m.has(x)) m.set(x, []); m.get(x).push(D.slots[c.dataset.slot] || c.dataset.slot); }));
		});
		return m;
	};
	const state = (id) => { // 1 = tích, 0 = không, 0.5 = vài con
		const ks = kids.get(id);
		if (!ks || !ks.length) return on.has(id) ? 1 : 0;
		const s = ks.map(state);
		if (s.every((v) => v === 1)) return 1;
		return s.some((v) => v > 0) ? 0.5 : 0;
	};
	const tops = () => order.filter((id) => state(id) === 1 && !(byId.get(id).parent && state(byId.get(id).parent) === 1));
	const depth = (id) => { let d = 0, c = byId.get(id); while (c && byId.has(c.parent) && d < 8) { d++; c = byId.get(c.parent); } return d; };

	function draw() {
		const used = usedElsewhere();
		const f = fold(q.value.trim());
		const show = new Set();
		order.forEach((id) => {
			if (!f || fold(byId.get(id).path).includes(f)) {
				show.add(id);
				for (let c = byId.get(id); c && byId.has(c.parent); c = byId.get(c.parent)) show.add(c.parent);
			}
		});
		list.innerHTML = order.filter((id) => show.has(id)).map((id) => {
			const st = state(id);
			const u = used.get(id);
			return '<label class="slot-cat" style="--depth:' + depth(id) + '"><input type="checkbox" value="' + id + '"' + (st === 1 ? ' checked' : '') + (st === 0.5 ? ' data-mixed' : '') + '>'
				+ '<span>' + esc(byId.get(id).name) + '</span>' + (u ? '<small class="slot-used">đang dùng ở ' + esc([...new Set(u)].join(', ')) + '</small>' : '') + '</label>';
		}).join('') || '<p class="slot-menu-hint">Không có danh mục khớp.</p>';
		list.querySelectorAll('[data-mixed]').forEach((i) => { i.indeterminate = true; });
		const n = tops().length;
		doneBtn.textContent = n ? 'Xong · ' + n + ' nhóm' : 'Xong';
	}

	function place() {
		if (phone()) { pane.classList.add('is-sheet'); pane.style.cssText = ''; return; }
		pane.classList.remove('is-sheet');
		const r = opener.getBoundingClientRect();
		const w = 340;
		const left = Math.min(Math.max(8, r.left), window.innerWidth - w - 8);
		const below = window.innerHeight - r.bottom - 12;
		const top = below > 360 ? r.bottom + 6 : Math.max(40, r.top - 6 - Math.min(460, pane.offsetHeight || 460));
		pane.style.cssText = 'left:' + left + 'px;top:' + top + 'px;width:' + w + 'px';
	}

	function open(c, btn) {
		card = c;
		opener = btn;
		on = new Set();
		chipIds(c).forEach((id) => { on.add(id); desc(id).forEach((x) => on.add(x)); });
		pane.querySelector('.slot-menu-head b').textContent = 'Nhóm hàng cho ' + (D.slots[c.dataset.slot] || '');
		q.value = '';
		draw();
		pane.hidden = false;
		back.hidden = false;
		btn.setAttribute('aria-expanded', 'true');
		place();
		if (!phone()) q.focus();
	}
	function close() {
		if (pane.hidden) return;
		pane.hidden = true;
		back.hidden = true;
		if (opener) { opener.setAttribute('aria-expanded', 'false'); opener.focus(); }
	}
	function chip(slot, id) {
		const c = byId.get(id);
		const s = document.createElement('span');
		s.className = 'slot-chip is-new';
		s.dataset.id = id;
		s.title = c.path;
		s.innerHTML = '<span>' + esc(c.name) + '</span><button type="button" class="slot-chip-x" aria-label="Bỏ ' + esc(c.path) + '">×</button><input type="hidden" name="slot[' + esc(slot) + '][]" value="' + id + '">';
		return s;
	}

	list.addEventListener('change', (e) => {
		const id = +e.target.value;
		[id, ...desc(id)].forEach((x) => (e.target.checked ? on.add(x) : on.delete(x)));
		draw();
	});
	q.addEventListener('input', draw);
	pane.querySelector('[data-clear]').addEventListener('click', () => { on.clear(); draw(); });
	pane.querySelector('.slot-menu-x').addEventListener('click', close);
	back.addEventListener('click', close);
	doneBtn.addEventListener('click', () => {
		const box = card.querySelector('.slot-chips');
		const before = new Set(chipIds(card));
		box.replaceChildren(...tops().map((id) => { const s = chip(card.dataset.slot, id); if (before.has(id)) s.classList.remove('is-new'); return s; }));
		close();
	});
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
	window.addEventListener('resize', () => { if (!pane.hidden) place(); });
	document.addEventListener('click', (e) => {
		const add = e.target.closest('.slot-add');
		if (add) { open(add.closest('.slot-card'), add); return; }
		const x = e.target.closest('.slot-chip-x');
		if (x) x.closest('.slot-chip').remove();
	});
})();
