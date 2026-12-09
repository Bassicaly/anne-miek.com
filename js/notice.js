/*
 * Close button for the notice bar (see inc/notice.php and render_notice()).
 *
 * Closing hides the notice for the rest of the browser session only. It is
 * stored in sessionStorage, so there is no cookie and nothing is sent anywhere.
 * A notice with new text is shown again. Without JavaScript the notice simply
 * stays visible.
 */
(function () {
	'use strict';

	var bar = document.querySelector('.notice-bar');
	if (!bar || bar.hidden) return;

	var button = document.createElement('button');
	button.type = 'button';
	button.className = 'notice-close';
	button.setAttribute('aria-label', 'Melding sluiten');
	button.textContent = '×';

	button.addEventListener('click', function () {
		bar.hidden = true;
		try {
			sessionStorage.setItem('notice-' + bar.getAttribute('data-notice-id'), '1');
		} catch (e) { /* storage blocked: it just comes back on the next page */ }
	});

	bar.appendChild(button);
})();
