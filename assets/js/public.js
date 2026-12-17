/* Apply form: show the chosen file with a Remove button, and say at once if it is too big or not a PDF.
   The server checks everything again; this only saves the applicant a wasted send. */
(function () {
	'use strict';
	var t = window.gccareersPublic || {};
	// After a send with problems, start at the first one. The browser's jump to #gccareers-apply takes the focus
	// (and skips autofocus), so this runs once the page has loaded.
	window.addEventListener('load', function () {
		var bad = document.querySelector('.gccareers-apply [autofocus]');
		if (bad) bad.focus();
	});
	document.addEventListener('DOMContentLoaded', function () {
		var input = document.getElementById('gccareers-resume');
		if (!input) return;
		var box = input.parentNode.querySelector('.gccareers-file-chosen');
		var label = box.querySelector('span');
		var remove = box.querySelector('.gccareers-file-remove');
		var note = document.createElement('p');
		note.className = 'gccareers-error';
		note.id = 'gccareers-err-resume-live';
		note.setAttribute('role', 'alert');
		note.hidden = true;
		box.parentNode.insertBefore(note, box.nextSibling);
		function kb(n) { return n < 1048576 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB'; }
		input.addEventListener('change', function () {
			var f = input.files && input.files[0];
			note.hidden = true;
			if (!f) { box.hidden = true; return; }
			label.textContent = f.name + ' (' + kb(f.size) + ')';
			box.hidden = false;
			var problem = !/\.pdf$/i.test(f.name) ? t.notPdf : (t.maxBytes && f.size > t.maxBytes ? t.tooBig : '');
			if (problem) { note.textContent = problem; note.hidden = false; }
		});
		remove.addEventListener('click', function () {
			input.value = '';
			box.hidden = true;
			note.hidden = true;
			input.focus();
		});
	});
})();
