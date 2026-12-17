/* Gatecraft Careers admin: the questions repeater, the logo picker, choose-all in the inbox and dragging on the board.
   The server checks every move again; dragging only saves a click. */
(function () {
	'use strict';
	var i18n = window.gccareersAdmin || {};

	function initQuestions(box) {
		var list = box.querySelector('.q-list'), tpl = box.querySelector('.q-template'), add = box.querySelector('.q-add');
		var max = parseInt(box.getAttribute('data-max'), 10) || 20, next = Date.now();
		function sync(row) { row.setAttribute('data-type', row.querySelector('.q-type').value); }
		function limit() { add.disabled = list.children.length >= max; }
		Array.prototype.forEach.call(list.children, sync);
		add.addEventListener('click', function () {
			if (list.children.length >= max) return;
			var html = tpl.innerHTML.replace(/__i__/g, 'n' + (next++));
			var holder = document.createElement('div');
			holder.innerHTML = html;
			var row = holder.firstElementChild;
			list.appendChild(row);
			sync(row);
			limit();
			row.querySelector('input[type=text]').focus();
		});
		box.addEventListener('change', function (e) {
			if (e.target.classList.contains('q-type')) sync(e.target.closest('.q-row'));
		});
		box.addEventListener('click', function (e) {
			var row = e.target.closest('.q-row');
			if (!row) return;
			if (e.target.classList.contains('q-remove')) { row.remove(); limit(); }
			if (e.target.classList.contains('q-up') && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
		});
		limit();
	}

	function initLogo(wrap) {
		var input = wrap.querySelector('input[type=hidden]'), img = wrap.querySelector('img');
		var pick = wrap.querySelector('.logo-choose'), clear = wrap.querySelector('.logo-clear'), frame;
		function show(url) { img.src = url || ''; img.hidden = !url; clear.hidden = !url; }
		pick.addEventListener('click', function () {
			if (!window.wp || !wp.media) return;
			if (!frame) {
				frame = wp.media({ title: i18n.logoTitle || '', button: { text: i18n.logoButton || '' }, library: { type: 'image' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					input.value = String(a.id);
					show(a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url);
				});
			}
			frame.open();
		});
		clear.addEventListener('click', function () { input.value = '0'; show(''); });
	}

	function initCheckAll(box) {
		box.addEventListener('change', function () {
			Array.prototype.forEach.call(box.closest('form').querySelectorAll('input[name="ids[]"]'), function (c) { c.checked = box.checked; });
		});
	}

	function initBoard(board) {
		var live = document.querySelector('.gccareers-live'), dragged = null;
		function say(text) { if (live) live.textContent = text; }
		board.addEventListener('dragstart', function (e) {
			var card = e.target.closest('.board-card');
			if (!card) return;
			dragged = card;
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData('text/plain', card.getAttribute('data-id'));
		});
		board.addEventListener('dragend', function () { dragged = null; Array.prototype.forEach.call(board.querySelectorAll('.is-target'), function (c) { c.classList.remove('is-target'); }); });
		function allowed(col) { return dragged && (' ' + dragged.getAttribute('data-moves') + ' ').indexOf(' ' + col.getAttribute('data-stage') + ' ') !== -1; }
		board.addEventListener('dragover', function (e) {
			var col = e.target.closest('.board-col');
			if (col && allowed(col)) { e.preventDefault(); col.classList.add('is-target'); }
		});
		board.addEventListener('dragleave', function (e) { var col = e.target.closest('.board-col'); if (col) col.classList.remove('is-target'); });
		board.addEventListener('drop', function (e) {
			var col = e.target.closest('.board-col');
			if (!col || !allowed(col)) return;
			e.preventDefault();
			var body = new FormData();
			body.append('_gccnonce', i18n.nonce);
			body.append('to', col.getAttribute('data-stage'));
			body.append('ajax', '1');
			var url = String(i18n.moveUrl).replace('%2F0%2Fmove', '%2F' + encodeURIComponent(dragged.getAttribute('data-id')) + '%2Fmove');
			fetch(url, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
				if (res.confirm) { window.location.href = res.confirm; return; }
				if (res.ok) { say(i18n.moved); window.location.reload(); return; }
				say(res.message || i18n.notMoved);
			}).catch(function () { say(i18n.notMoved); });
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.forEach.call(document.querySelectorAll('.gccareers-check-all'), initCheckAll);
		Array.prototype.forEach.call(document.querySelectorAll('.gccareers .board'), initBoard);
		Array.prototype.forEach.call(document.querySelectorAll('.gccareers-questions'), initQuestions);
		Array.prototype.forEach.call(document.querySelectorAll('.gccareers .logo-pick'), initLogo);
	});
})();
