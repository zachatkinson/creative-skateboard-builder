<?php
/**
 * The error summary (spec: Keyboard and screen readers): what keeps the build from where the shopper asked to go,
 * each linking to its step.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<?php // The summary takes focus on a page drawn with it where it stopped the shopper's move, by `autofocus`, as after a move in the page; a panel the page opens keeps its own (ROT-F-402, D-4132). ?>
<div class="cbuild-errors" data-wp-interactive="creative-skateboard-builder" tabindex="-1" data-wp-bind--hidden="!state.view.errors.shown" data-wp-bind--autofocus="state.view.errors.focus">
	<?php // An h2, as the step's heading after it is: the summary is the panel's first section (GOV.UK's error summary; UX-9, D-1803). ?>
	<h2 class="cbuild-errors__heading" data-wp-text="state.view.errors.heading"></h2>
	<ul class="cbuild-errors__list">
		<template data-wp-each--error="state.view.errors.items">
			<li><a rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="context.error.url" data-wp-text="context.error.text"></a></li>
		</template>
	</ul>
</div>
