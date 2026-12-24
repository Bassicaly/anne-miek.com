<?php
require_once __DIR__ . "/inc/bootstrap.php";
$title = "Osteopathie voor het hele gezin";
$description = "Osteopathie voor baby's, kinderen, zwangeren en volwassenen: Anne-Miek Osteopathie in Amsterdam behandelt het hele gezin. Kies uw situatie.";
$keywords = "osteopathie baby's kinderen zwangeren volwassenen amsterdam";
?>

<?php require INC_DIR . "header.php"; ?>

<?php require INC_DIR . "nav.php"; ?>

<section id="content">
	<h1>Voor wie?</h1>
	<p>Osteopathie is geschikt voor jong en oud. Anne-Miek behandelt baby's, kinderen, zwangere vrouwen en volwassenen. Kies hieronder het onderwerp dat bij u past.</p>
	<div class="cards">
		<a class="card" href="/babies.php">
			<h3>Baby's</h3>
			<p>Huilbaby's, slaapproblemen, darmkrampjes, reflux en een voorkeurshouding.</p>
		</a>
		<a class="card" href="/kinderen.php">
			<h3>Kinderen</h3>
			<p>Motorische ontwikkeling, astma, eczeem, bedplassen en buikpijn.</p>
		</a>
		<a class="card" href="/zwangerschap.php">
			<h3>Zwangeren</h3>
			<p>Een veilige manier om moeder en kind zo goed mogelijk voor te bereiden.</p>
		</a>
		<a class="card" href="/volwassenen.php">
			<h3>Volwassenen</h3>
			<p>Rug- en nekklachten, whiplash, RSI, migraine en maag- en darmklachten.</p>
		</a>
	</div>
</section>

<?php require INC_DIR . "footer.php"; ?>
