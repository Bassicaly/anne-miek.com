<?php
require_once __DIR__ . "/inc/bootstrap.php";
http_response_code(404);
$noindex = true;
$title = "Pagina niet gevonden";
$description = "Deze pagina bestaat niet (meer). Ga terug naar de startpagina van Anne-Miek Osteopathie.";
?>

<?php require INC_DIR . "header.php"; ?>

<?php require INC_DIR . "nav.php"; ?>

	<section id="content">
	<h1>Pagina niet gevonden</h1>
	<p>Deze pagina bestaat niet (meer). Misschien helpt een van deze pagina's u verder:</p>
	<ul>
		<li><a href="/index.php">Startpagina</a></li>
		<li><a href="/tarief.php">Tarieven en vergoeding</a></li>
		<li><a href="/contact.php">Contact en route</a></li>
	</ul>
	</section>

<?php require INC_DIR . "footer.php"; ?>
