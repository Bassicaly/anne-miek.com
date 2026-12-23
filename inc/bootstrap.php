<?php
// Shared start-up for every page: where the includes live and the helper functions.
// A page requires this first, sets its $title and $description, then requires
// header.php and nav.php, and ends with footer.php.
define('INC_DIR', __DIR__ . '/');

require_once INC_DIR . 'functions.php';
