<?php
/**
 * Deck-alone mode's choice (#374, D-3813, D-3814): opened from a deck's page, once the shopper's graphic is placed on
 * the deck, under the editor. The proof's words, the editor's deck being the proof here from 1.16.0 (#442, D-4272);
 * the deck's name and price; Add this deck to cart, a plain form to the deck's page with the review's confirmation,
 * which the server judges with or without the script; and Build a complete with it, a link to the next step out of the
 * mode, with what the other parts cost at least: a page load, as the deck's page is, so the page out of the mode draws
 * no panel (builder.php). Focus goes to the heading as it appears: by `autofocus` on a page drawn with it, by the
 * editor's script after an upload.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<section class="cbuild-alone" aria-labelledby="cbuild-alone-heading" data-wp-interactive="creative-skateboard-builder" data-wp-bind--hidden="!state.view.alone.shown">
	<h3 class="cbuild-alone__heading" id="cbuild-alone-heading" tabindex="-1" data-wp-bind--autofocus="state.view.alone.shown"><?php esc_html_e( 'Your deck', 'creative-skateboard-builder' ); ?></h3>
	<?php // From 1.16.0 the editor's deck above is the proof, drawn as it prints, so the panel says the proof's words alone (#442, D-4272). ?>
	<?php require __DIR__ . '/proof-notes.php'; ?>
	<p class="cbuild-alone__deck"><span data-wp-text="state.view.alone.name"></span> <span data-wp-text="state.view.alone.price"></span></p>
	<?php // A page post with or without the script: the server adds the deck as its own line, or says why not (D-3814). ?>
	<form class="cbuild-alone__form" method="post" data-wp-bind--action="state.view.alone.action">
		<?php
		$cbuild_carry = array( 'state.view.alone.fields' );
		require __DIR__ . '/carry.php';
		$cbuild_confirm_id = 'cbuild-alone-confirm';
		require __DIR__ . '/confirm.php';
		unset( $cbuild_confirm_id );
		?>
		<button class="cbuild-button cbuild-button--primary" type="submit" data-wp-text="state.view.alone.add"></button>
	</form>
	<p class="cbuild-alone__or">
		<a class="cbuild-button cbuild-alone__complete" rel="nofollow" data-wp-bind--href="state.view.alone.complete.url" data-wp-text="state.view.alone.complete.text"></a>
		<span data-wp-text="state.view.alone.complete.from"></span>
	</p>
</section>
