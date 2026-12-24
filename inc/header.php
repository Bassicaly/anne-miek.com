<!DOCTYPE html>

<?php
	// Pages set their own title and description; these defaults only protect a page that forgets to
	$title = $title ?? "Anne-Miek Osteopathie";
	$description = $description ?? "Osteopathie in Amsterdam bij Anne-Miek de Nijs.";
	// Full page title, with the practice name added where the page title lacks it
	$site_name = "Anne-Miek Osteopathie";
	$full_title = (stripos($title, $site_name) === false) ? $title . " - " . $site_name : $title;
	// Canonical URL: index.php is served as the site root
	$canonical_path = ($_SERVER['SCRIPT_NAME'] === '/index.php') ? '/' : $_SERVER['SCRIPT_NAME'];
	$canonical_url = "https://www.anne-miek.com" . $canonical_path;
?>
<html lang="nl">
<head>
	<meta charset="utf-8">
	<!-- SEO (search engine optimisation) -->
	<meta name="msvalidate.01" content="F9BEBE1E3AA8E36ACBDABD1FB23C479B" />
	<title><?= htmlspecialchars($full_title) ?></title>
	<!-- Use keyword-rich title, less than 60 characters -->
	
	<meta name="description" content="<?= htmlspecialchars($description) ?>">
	<!-- Use keyword-rich description, less than 160 characters -->
	<?php if (!empty($noindex)): ?><meta name="robots" content="noindex"><?php endif; ?>
	<link rel="canonical" href="<?= htmlspecialchars($canonical_url) ?>">
	<meta property="og:type" content="website">
	<meta property="og:locale" content="nl_NL">
	<meta property="og:site_name" content="<?= $site_name ?>">
	<meta property="og:title" content="<?= htmlspecialchars($full_title) ?>">
	<meta property="og:description" content="<?= htmlspecialchars($description) ?>">
	<meta property="og:url" content="<?= htmlspecialchars($canonical_url) ?>">
	<meta property="og:image" content="https://www.anne-miek.com/img/bloeminhandenheader.png">
	<?php render_business_jsonld(INC_DIR . "business.php", $_SERVER['SCRIPT_NAME']); ?>
	<!-- END SEO -->
    
    <!-- setup at least some compatability for mobile devices -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	
	<link rel="stylesheet" href="<?=auto_version('/css/main.css')?>">
	<link rel="icon" type="image/png" href="/img/favicon.png">
	<script>document.documentElement.className += ' js';</script>
	<script defer src="<?=auto_version('/js/nav.js')?>"></script>
	<script defer src="<?=auto_version('/js/notice.js')?>"></script>
	<script defer src="<?=auto_version('/js/embed.js')?>"></script>
</head>

<body>
	<div id="site">
		<div id="attention"><?php render_notice(INC_DIR . "notice.php"); ?></div>
		<header id="main-head">
			<div>
				<img src="/img/bloeminhandenheader.webp" alt="bloem in handen" width="1000" height="493" fetchpriority="high">
				<p class="site-title">Anne-Miek Osteopathie</p>				
			</div>
		</header>
