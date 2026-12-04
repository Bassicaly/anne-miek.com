/*
 * Navigation behaviour.
 *
 * Small screens: a "Menu" button shows and hides the menu. Submenus are always
 * visible there (see css/main.css), so nothing else is needed.
 *
 * Wide screens: with a mouse the submenus open on hover (CSS). On touch
 * devices there is no hover, so the first tap on a parent item opens its
 * submenu and a second tap follows the link. Tapping anywhere else closes it.
 *
 * Without JavaScript the full menu stays visible (the CSS only collapses it
 * when the "js" class is set on <html>).
 */
(function () {
	'use strict';

	var nav = document.getElementById('main-nav');
	if (!nav) return;

	/* ---- Menu button (small screens) ---- */
	var toggle = nav.querySelector('.nav-toggle');
	if (toggle) {
		toggle.addEventListener('click', function () {
			var open = nav.classList.toggle('nav-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && nav.classList.contains('nav-open')) {
				nav.classList.remove('nav-open');
				toggle.setAttribute('aria-expanded', 'false');
				toggle.focus();
			}
		});
	}

	/* ---- Tap-to-open submenus (wide screens on touch devices) ---- */
	var items = nav.querySelectorAll('.dropdown');
	if (!items.length || !window.matchMedia) return;

	function closeAll(except) {
		Array.prototype.forEach.call(items, function (item) {
			if (item !== except) item.classList.remove('open');
		});
	}

	Array.prototype.forEach.call(items, function (item) {
		var link = item.querySelector('a');

		link.addEventListener('click', function (event) {
			var wide = window.matchMedia('(min-width: 48em)').matches;
			if (!wide || !window.matchMedia('(hover: none)').matches) return;

			var isPlaceholder = link.getAttribute('href') === '#';
			if (!item.classList.contains('open')) {
				event.preventDefault();
				closeAll(item);
				item.classList.add('open');
			} else if (isPlaceholder) {
				event.preventDefault();
				item.classList.remove('open');
			}
		});
	});

	document.addEventListener('click', function (event) {
		if (!event.target.closest('.dropdown')) closeAll();
	});
})();
