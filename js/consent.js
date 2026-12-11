/*
 * Consent for Google Analytics (see inc/analytics.php and render_consent_banner()).
 *
 * Nothing is sent to Google, and no Google script is even requested, until the
 * visitor has clicked "Accepteren". "Weigeren" and "no choice yet" mean the same:
 * no measuring. The choice is stored in this browser only (localStorage, no
 * cookie) for 12 months, and can be changed at any time through the
 * "Cookie-instellingen" link in the footer. Withdrawing consent deletes the
 * Google cookies and stops measuring right away.
 */
(function () {
	'use strict';

	var bar = document.getElementById('consent');
	if (!bar) return;

	var id = bar.getAttribute('data-ga-id');
	var KEY = 'anne-miek-consent';
	var MAX_AGE = 365 * 24 * 60 * 60 * 1000;   // 12 months
	var root = document.documentElement;

	/* ---- stored choice ---- */
	function readChoice() {
		try {
			var saved = JSON.parse(localStorage.getItem(KEY));
			if (saved && (saved.v === 'granted' || saved.v === 'denied') && Date.now() - saved.t < MAX_AGE) {
				return saved.v;
			}
		} catch (e) { /* storage blocked or unreadable: treat as no choice */ }
		return null;
	}

	function saveChoice(value) {
		try { localStorage.setItem(KEY, JSON.stringify({ v: value, t: Date.now() })); } catch (e) { /* ignore */ }
	}

	/* ---- Google Analytics ---- */
	function loadAnalytics() {
		if (window.gaLoadedByConsent) {
			window['ga-disable-' + id] = false;
			return;
		}
		window.gaLoadedByConsent = true;
		window['ga-disable-' + id] = false;

		window.dataLayer = window.dataLayer || [];
		window.gtag = function () { window.dataLayer.push(arguments); };

		/* measuring is allowed, advertising use is not */
		window.gtag('consent', 'default', {
			analytics_storage: 'granted',
			ad_storage: 'denied',
			ad_user_data: 'denied',
			ad_personalization: 'denied'
		});
		window.gtag('js', new Date());
		window.gtag('config', id, {
			allow_google_signals: false,
			allow_ad_personalization_signals: false
		});

		var script = document.createElement('script');
		script.async = true;
		script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
		document.head.appendChild(script);
	}

	function stopAnalytics() {
		window['ga-disable-' + id] = true;

		var parts = location.hostname.split('.');
		var domains = [location.hostname];
		for (var i = 0; i < parts.length - 1; i++) domains.push('.' + parts.slice(i).join('.'));

		document.cookie.split(';').forEach(function (cookie) {
			var name = cookie.split('=')[0].trim();
			if (name === '_ga' || name.indexOf('_ga_') === 0 || name === '_gid' || name.indexOf('_gat') === 0) {
				var expired = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
				document.cookie = expired;
				domains.forEach(function (domain) { document.cookie = expired + '; domain=' + domain; });
			}
		});
	}

	/* ---- banner ---- */
	function showBanner(focus) {
		bar.hidden = false;
		root.classList.add('consent-open');
		root.style.setProperty('--consent-h', bar.offsetHeight + 'px');
		if (focus) bar.querySelector('button').focus();
	}

	function hideBanner() {
		bar.hidden = true;
		root.classList.remove('consent-open');
	}

	function choose(value) {
		saveChoice(value);
		if (value === 'granted') loadAnalytics(); else stopAnalytics();
		hideBanner();
	}

	bar.addEventListener('click', function (event) {
		var button = event.target.closest('[data-consent]');
		if (button) choose(button.getAttribute('data-consent'));
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && !bar.hidden && readChoice()) hideBanner();
	});

	window.addEventListener('resize', function () {
		if (!bar.hidden) root.style.setProperty('--consent-h', bar.offsetHeight + 'px');
	});

	/* footer link: reopen the choice */
	Array.prototype.forEach.call(document.querySelectorAll('[data-consent-open]'), function (link) {
		link.hidden = false;
		link.addEventListener('click', function () { showBanner(true); });
	});

	/* ---- start ---- */
	var choice = readChoice();
	if (choice === 'granted') loadAnalytics();
	else if (choice === null) showBanner(false);
})();
