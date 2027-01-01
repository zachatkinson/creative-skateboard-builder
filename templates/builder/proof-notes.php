<?php
/**
 * What the proof says of a one-off deck (spec: Proof, rights, approval and the print file (A3); D-2203): how white
 * prints, that print comes out darker than a screen, the days it adds and its returns notice. The review's proof draws
 * it under its deck, and from 1.16.0 deck-alone mode's panel under the editor, whose deck is the proof there (#442,
 * D-4272).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<p class="cbuild-proof__note" data-wp-text="state.view.proof.prints"></p>
<p class="cbuild-proof__note"><?php esc_html_e( 'Print comes out a little darker than a screen shows it.', 'creative-skateboard-builder' ); ?></p>
<p class="cbuild-proof__note" data-wp-bind--hidden="!state.view.proof.hasLead" data-wp-text="state.view.proof.lead"></p>
<p class="cbuild-proof__note cbuild-proof__returns" data-wp-text="state.view.proof.returns"></p>
