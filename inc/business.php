<?php
/*
 * Business facts for the structured data (JSON-LD) that search engines read
 * (see render_business_jsonld() in functions.php). Keep these in step with the
 * contact page. The opening days and times change around December 2027.
 */
return [
	'name'       => 'Anne-Miek Osteopathie',
	'url'        => 'https://www.anne-miek.com/',
	'email'      => 'osteopathie@anne-miek.com',
	'telephone'  => '+31625505914',
	'image'      => 'https://www.anne-miek.com/img/bloeminhandenheader.png',
	'person'     => ['name' => 'Anne-Miek de Nijs', 'job_title' => 'Osteopaat'],
	'location'   => [
		'name'     => 'Praktijk tussen de Bogen',
		'url'      => 'https://tussendebogen34.nl',
		'street'   => 'Tussen de Bogen 34',
		'postcode' => '1013 JB',
		'city'     => 'Amsterdam',
		'country'  => 'NL',
		'latitude' => 52.384331,
		'longitude' => 4.884337,
	],
	// schema.org day names; times as HH:MM
	'open_days'  => ['Monday', 'Tuesday', 'Wednesday'],
	'opens'      => '08:30',
	'closes'     => '17:00',
	// pages that carry the data (home and contact are enough)
	'show_on'    => ['/index.php', '/contact.php'],
];
