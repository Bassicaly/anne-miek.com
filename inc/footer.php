<?php $ga_id = analytics_id(INC_DIR . "analytics.php"); ?>
	<footer id="main-footer">
		Designed and hosted at <span class="mylogo">Bolster Data Services</span><br>
<?php if ($ga_id !== ''): ?>
		<p class="footer-links"><a href="/privacy.php">Uw privacy</a> &middot; <button type="button" class="link-button" data-consent-open hidden>Cookie-instellingen</button></p>
<?php endif; ?>
	</footer>
<?php render_consent_banner($ga_id); ?>
</div>
<?php if ($ga_id !== ''): ?>
<script defer src="<?=auto_version('/js/consent.js')?>"></script>
<?php endif; ?>
</body>
</html>
