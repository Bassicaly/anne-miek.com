/*
 * Search box for the reimbursement overview (vergoedingen.php).
 *
 * Filters the insurer blocks as you type. Matches on insurer name and package
 * name, ignoring case and accents (so "unive" finds "Univé"). Without
 * JavaScript the search box stays hidden and the full list is shown.
 */
(function () {
	'use strict';

	var finder = document.querySelector('.finder');
	var input = document.getElementById('insurer-search');
	var list = document.getElementById('insurers');
	var status = document.getElementById('insurer-status');
	var none = document.getElementById('no-results');
	if (!finder || !input || !list) return;

	function normalise(text) {
		return text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
	}

	var blocks = Array.prototype.slice.call(list.querySelectorAll('.insurer'));
	var index = blocks.map(function (block) {
		return normalise(block.getAttribute('data-search') || block.textContent);
	});

	function filter() {
		var words = normalise(input.value).split(/\s+/).filter(Boolean);
		var shown = 0;

		blocks.forEach(function (block, i) {
			var match = words.every(function (word) { return index[i].indexOf(word) !== -1; });
			block.hidden = !match;
			if (match) shown++;
		});

		none.hidden = shown !== 0;
		if (!words.length) {
			status.textContent = '';
		} else if (shown) {
			status.textContent = shown + (shown === 1 ? ' verzekeraar gevonden' : ' verzekeraars gevonden');
		} else {
			status.textContent = 'Geen resultaten';
		}
	}

	finder.hidden = false;
	input.addEventListener('input', filter);
})();
