<?php
/*
 * Site-wide notice bar (shown above the header on every page).
 *
 * This is the only file you need to edit to post or remove a notice.
 *
 *   message  Text to show. Simple HTML is allowed, e.g. a link:
 *            'De praktijk is gesloten van 24 t/m 31 december. <a href="/contact.php">Contact</a>'
 *            Leave it empty ('') to show nothing. That is the normal state.
 *   type     'info'       calm panel, for general news
 *            'belangrijk' gold bar, for closures and urgent news
 *   from     First day the notice is shown, 'YYYY-MM-DD'. Empty = right away.
 *   until    Last day the notice is shown, 'YYYY-MM-DD' (the whole day counts).
 *            Empty = until you clear the message. Set this, so a notice can
 *            never be forgotten and stay online. Add a time ('2026-12-24 18:00')
 *            to switch it off at a specific moment.
 *
 * Dates use Dutch time. A date that cannot be read is ignored, so a typo
 * shows the notice instead of hiding it; you will see it on the page.
 */
return [
	'message' => 'Mijn voicemail werkt op dit moment niet. Stuur mij bij voorkeur een e-mail: <a href="mailto:osteopathie@anne-miek.com">osteopathie@anne-miek.com</a>',
	'type'    => 'info',
	'from'    => '',
	'until'   => '',
];
