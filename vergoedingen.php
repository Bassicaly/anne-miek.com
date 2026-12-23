<?php
require_once __DIR__ . "/inc/bootstrap.php";
$title = "Vergoedingen osteopathie per verzekeraar";
$description = "Zoek snel wat uw zorgverzekeraar vergoedt voor osteopathie: bedrag per consult en per jaar, per pakket. Overzicht per 1 januari 2027 (ter oriëntatie).";
$keywords = "vergoeding osteopathie zorgverzekeraar aanvullende verzekering";

/*
 * Source: "Vergoedingenoverzicht osteopathie per 1 januari 2027" of the NVO
 * (https://www.osteopathie.nl/vergoeding/kosten-en-vergoeding), copied by hand.
 * When a new overview comes out: update $overview_date and the list below.
 *
 * Per package: [name, per consult (euro), per year (euro), note]
 * A null amount is shown as "-". A package without any amounts in the source
 * uses 'unknown' => true. An insurer with 'none' => true has no osteopathy
 * cover in its supplementary insurance.
 */
$overview_date = "1 januari 2027";
$insurers = [
	["name" => "Anderzorg", "none" => true],
	["name" => "A.S.R.", "unknown" => true, "packages" => [
		["Aanvulling Start"],
		["Aanvulling Extra"],
		["Aanvulling Uitgebreid"],
		["Aanvulling Optimaal"],
	]],
	["name" => "Aevitae", "packages" => [
		["Laef! 3", 40, 250],
		["Laef! 4", 40, 450],
	]],
	["name" => "CZ", "packages" => [
		["Jongeren", 30, 200],
		["Gezinnen", 40, 350, "niet meer af te sluiten"],
		["50+", 40, 350],
		["Plus", 40, 350, "valt onder rubriek Beweegzorg"],
		["Top", 40, 550],
	]],
	["name" => "De Christelijke Zorgverzekeraar", "packages" => [
		["Mediumpolis", 40, 320],
		["Largepolis", 40, 440],
		["Extra Largepolis", 40, 600, "niet meer af te sluiten"],
	]],
	["name" => "De Friesland", "packages" => [
		["AV Standaard", 40, 200],
		["AV Extra", 40, 400],
		["AV Optimaal", 40, 600, "niet meer af te sluiten"],
	]],
	["name" => "DSW Zorgverzekeraar", "packages" => [
		["AV Compact", 25, 250],
		["AV Student", 30, 450],
		["AV Standaard", 30, 450],
		["AV Top", 35, 450],
	]],
	["name" => "FBTO", "none" => true],
	["name" => "Interpolis", "packages" => [
		["Zonder zorgen", 40, 550],
	]],
	["name" => "IZA", "packages" => [
		["Extra Zorg 2", 40, 500],
		["Extra Zorg 3", 40, 650],
		["Classic Comfort", 25, 600],
	]],
	["name" => "IZZ (door VGZ)", "packages" => [
		["Zorg voor de Zorg + Extra 1", 40, 300],
		["Zorg voor de Zorg + Extra 2", 40, 500],
		["Zorg voor de Zorg + Extra 3", 40, 800],
	]],
	["name" => "Just", "packages" => [
		["Just Feel", 30, 200],
	]],
	["name" => "Menzis", "packages" => [
		["JongerenVerzorgd", 40, 200],
		["ExtraVerzorgd 2", 40, 300],
		["ExtraVerzorgd 3", 40, 500],
	]],
	["name" => "Nationale Nederlanden", "packages" => [
		["Extra", 50, 250],
		["Jij & Gemak", 25, 250],
		["Jij & Vitaal", 50, 350],
		["Compleet", 50, 500],
	]],
	["name" => "Ohra", "packages" => [
		["Aanvullend", 40, 200],
		["Extra Aanvullend", 40, 350],
		["Uitgebreid", 40, 500],
	]],
	["name" => "ONVZ", "packages" => [
		["Startfit", 30, 100],
		["Benfit", 40, 350, "valt onder rubriek \"houding, beweging & sport\""],
		["Optifit", 50, 550, "valt onder rubriek \"houding, beweging & sport\""],
		["Topfit", null, 1000, "voor chiropractie, osteopathie, manuele therapie en sportarts"],
	]],
	["name" => "Salland", "packages" => [
		["Plus", 40, 350],
		["Top", 40, 500],
	]],
	["name" => "Stad Holland Zorgverzekeraar", "packages" => [
		["Compact AV", 25, 250],
		["Jongeren AV", 25, 400],
		["Standaard AV", 30, 450],
		["Uitgebreide AV", 35, 450],
		["Extra Uitgebreide AV", 40, 450],
	]],
	["name" => "UMC", "packages" => [
		["Extra Zorg 2", 40, 300],
		["Extra Zorg 3", 40, 500],
	]],
	["name" => "United Consumers (VGZ)", "packages" => [
		["ZorgZeker 3", 40, 300],
	]],
	["name" => "Univé", "packages" => [
		["Aanvullend Beter", 40, 200],
		["Aanvullend Best", 40, 300],
	]],
	["name" => "VGZ", "packages" => [
		["Aanvullend Beter", 40, 300],
		["Aanvullend Best", 40, 500],
	]],
	["name" => "VGZ Bewuzt", "none" => true],
	["name" => "VinkVink", "none" => true],
	["name" => "ZieZo", "none" => true],
	["name" => "Zilveren Kruis", "packages" => [
		["Aanvullend 2**", 40, 250],
		["Aanvullend 3***", 40, 450],
		["Aanvullend 4****", 40, 650, "niet meer af te sluiten"],
	]],
	["name" => "Zorg en Zekerheid", "packages" => [
		["AV Basis", 25, 250],
		["AV Sure", 25, 250],
		["AV Standaard", 25, 250],
		["AV Top", 40, 460],
		["AV Plus", 40, 460],
		["AV GeZZin", 40, 460],
	]],
];

function euro($amount) {
	return $amount === null ? "-" : "&euro;&nbsp;" . number_format($amount, 0, ",", ".");
}
function h($text) {
	return htmlspecialchars($text, ENT_QUOTES, "UTF-8");
}
?>

<?php require INC_DIR . "header.php"; ?>

<?php require INC_DIR . "nav.php"; ?>

<section id="content">
	<h2>Vergoedingen per verzekeraar</h2>

	<div class="notice" role="note">
		<p><strong>Let op: dit is niet de officiële bron.</strong> Deze pagina is overgenomen uit het
		<em>Vergoedingenoverzicht osteopathie per <?= h($overview_date) ?></em> van de
		<a href="https://www.osteopathie.nl/vergoeding/kosten-en-vergoeding" target="_blank" rel="noopener">Nederlandse Vereniging voor Osteopathie (NVO)</a>
		en is er alleen om u sneller de weg te laten vinden. Er kunnen overnamefouten in staan en het overzicht kan
		inmiddels zijn gewijzigd.</p>
		<p><strong>Aan deze informatie kunnen geen rechten worden ontleend</strong>, net zoals aan het overzicht van de NVO zelf.
		Controleer de vergoeding altijd bij uw zorgverzekeraar en in uw polisvoorwaarden.</p>
	</div>

	<p>Zoek uw zorgverzekeraar of pakket. De bedragen gelden voor de aanvullende verzekering.</p>

	<div class="finder" hidden>
		<label for="insurer-search">Zoek op verzekeraar of pakket</label>
		<input type="search" id="insurer-search" placeholder="Bijvoorbeeld: CZ, Zilveren Kruis of Menzis" autocomplete="off">
		<p id="insurer-status" class="finder-status" role="status" aria-live="polite"></p>
	</div>

	<div class="insurers" id="insurers">
<?php foreach ($insurers as $insurer): ?>
		<article class="insurer" data-search="<?= h($insurer["name"] . " " . implode(" ", array_map(function ($p) { return $p[0]; }, $insurer["packages"] ?? []))) ?>">
			<h3><?= h($insurer["name"]) ?></h3>
<?php if (!empty($insurer["none"])): ?>
			<p class="none">Geen vergoeding voor osteopathie in de aanvullende verzekering.</p>
<?php else: ?>
<?php if (!empty($insurer["unknown"])): ?>
			<p class="none">In het overzicht van de NVO staan voor deze pakketten geen bedragen vermeld. Vraag het na bij de verzekeraar.</p>
<?php endif; ?>
			<table>
				<thead>
					<tr><th scope="col">Pakket</th><th scope="col" class="num">Per consult</th><th scope="col" class="num">Per jaar</th></tr>
				</thead>
				<tbody>
<?php foreach ($insurer["packages"] as $p): ?>
					<tr>
						<th scope="row"><?= h($p[0]) ?><?php if (!empty($p[3])): ?> <span class="pkg-note">(<?= h($p[3]) ?>)</span><?php endif; ?></th>
<?php if (!empty($insurer["unknown"])): ?>
						<td class="num" colspan="2">Niet vermeld</td>
<?php else: ?>
						<td class="num" data-label="Per consult"><?= euro($p[1]) ?></td>
						<td class="num" data-label="Per jaar"><?= euro($p[2]) ?></td>
<?php endif; ?>
					</tr>
<?php endforeach; ?>
				</tbody>
			</table>
<?php endif; ?>
		</article>
<?php endforeach; ?>
	</div>

	<p id="no-results" class="none" hidden>Geen verzekeraar of pakket gevonden. Controleer de spelling, of kijk bij de <a href="https://www.osteopathie.nl/vergoeding/kosten-en-vergoeding" target="_blank" rel="noopener">NVO</a>.</p>

	<p class="source-note">Bron: Vergoedingenoverzicht osteopathie per <?= h($overview_date) ?>, NVO.
	Bekijk het originele overzicht op <a href="https://www.osteopathie.nl/vergoeding/kosten-en-vergoeding" target="_blank" rel="noopener">osteopathie.nl</a>.
	Terug naar <a href="/tarief.php">tarieven</a>.</p>
</section>

<script defer src="<?=auto_version('/js/vergoedingen.js')?>"></script>

<?php require INC_DIR . "footer.php"; ?>
