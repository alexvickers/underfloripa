<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Spinner that loads the next stories when it comes into view
// (assets/js/load-more.js). Printed only when the main query has more pages.
global $wp_query;

if ($wp_query->max_num_pages <= 1) {
	return;
}
?>

<div id="load-more-spinner">
	<div class="lds-spinner">
		<div></div><div></div><div></div><div></div>
		<div></div><div></div><div></div><div></div>
	</div>
</div>
