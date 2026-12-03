<?php
/**
 * What the Catalogue check tab's form asks for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Acts on the tab's form once who sent it may and the nonce is theirs: it runs the check, asks for every part to be
 * read again, or offers parts kept out in the builder again and runs the check; and where nothing was asked it recalls
 * the last run. It answers with what the tab draws (the cohesion review's C-48, D-1228).
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, in `CheckScreen`.
 */
final class CheckActions {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param CatalogueCheck $check   The check.
	 * @param Reindex        $reindex Asks for every part to be read again.
	 * @param PartsKeptOut   $kept    Offers parts kept out in the builder again.
	 * @param Clock          $clock   When the check ran.
	 * @param LastRun|null   $last    The last run, kept until the next; none in a copy an earlier release's container
	 *                                built (D-880).
	 */
	public function __construct( private CatalogueCheck $check, private Reindex $reindex, private PartsKeptOut $kept, private Clock $clock, private ?LastRun $last ) {}

	/**
	 * What the form that was sent asked for, done; null when none was sent or who sent it may not ask.
	 *
	 * @since 1.7.0
	 */
	public function handle(): ?CheckAnswer {
		if ( ! isset( $_POST['cbuild_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return null;
		}
		check_admin_referer( CheckScreen::NONCE );
		if ( 'check' === $_POST['cbuild_action'] ) {
			return $this->run( null );
		}
		if ( 'reindex' === $_POST['cbuild_action'] ) {
			$this->reindex->requestReindex();
			return $this->recalled( true );
		}
		if ( 'offer' === $_POST['cbuild_action'] ) {
			// "Offer in the builder again" (Zach, 26 November): the parts picked lose the box that keeps them out, then
			// the check runs again, so the page shows what is left.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Offer keeps only whole numbers above zero.
			return $this->run( ( new Offer( $this->kept ) )->picked( isset( $_POST['cbuild_parts'] ) ? wp_unslash( $_POST['cbuild_parts'] ) : array() ) );
		}
		return null;
	}

	/**
	 * The last run, kept until the next (the M15 walkthrough's #4, D-790), or nothing found where none is kept.
	 *
	 * @since 1.7.0
	 *
	 * @param bool $asked Whether a reindex was asked for in this request.
	 */
	public function recalled( bool $asked = false ): CheckAnswer {
		$last = $this->last?->recalled();
		return null === $last ? new CheckAnswer( asked: $asked ) : new CheckAnswer( $last['found'], $last['ran'], $last['stale'], $asked );
	}

	/**
	 * Run the check, keep the run, and say when.
	 *
	 * @param array{offered: int, left: int}|null $offered What was offered in the builder again first, or null.
	 */
	private function run( ?array $offered ): CheckAnswer {
		$found = $this->check->run();
		$ran   = $this->clock->now();
		$this->last?->keep( $ran, $found );
		return new CheckAnswer( $found, $ran, false, false, $offered );
	}
}
