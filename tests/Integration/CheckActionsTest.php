<?php
/**
 * The Catalogue check's actions: the reindex started again and parts offered again, by whom and with what.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\Check\Offer;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Audit, Security: the capability and the nonce. A shop manager starts the reindex again and offers kept-out parts
 * again, at most a hundred a press; anyone else runs nothing, and what the form sends is checked, never trusted.
 */
final class CheckActionsTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\DrawsTheCheckScreen;

	public function test_a_manager_starts_the_reindex_again_from_the_page_and_nobody_else_does(): void {
		$sent = static function ( CheckScreen $screen, bool $nonce = true ): string {
			$_POST['cbuild_action'] = 'reindex';
			unset( $_REQUEST['_wpnonce'] );
			if ( $nonce ) {
				$_REQUEST['_wpnonce'] = wp_create_nonce( CheckScreen::NONCE );
			}
			$screen->handle();
			return self::drawn( $screen );
		};
		// A reindex that stopped for good: the check says where to start it again, and the page has the button.
		$this->service( ReindexStore::class )->save( ( new ReindexState( ReindexState::FAILED, 0, 0, 1, null, false, ReindexState::MAX_FAILURES, 'gone' ) )->toArray() );
		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screen() );
		self::assertStringContainsString( 'Start it again with &quot;Read every part again&quot; on this page', $page );
		self::assertStringContainsString( '<input type="hidden" name="cbuild_action" value="reindex" />', $page );
		self::assertStringContainsString( 'id="cbuild-reindex" class="button" value="Read every part again"', $page );
		self::assertStringNotContainsString( 'Every part is being read again in the background', $page );

		$this->signedInAs( 'editor' );
		self::assertSame( '', $sent( $this->screen() ) );
		self::assertSame( ReindexState::FAILED, get_option( Options::REINDEX )['phase'], 'not for who cannot manage the shop' );

		$this->signedInAs( 'shop_manager' );
		try {
			$sent( $this->screen(), false );
			self::fail( 'The reindex was asked for without its nonce.' );
		} catch ( \WPDieException $stopped ) {
			self::assertSame( ReindexState::FAILED, get_option( Options::REINDEX )['phase'] );
		}

		$page = $sent( $this->screen() );
		self::assertStringContainsString( '<div class="notice notice-success inline" role="status"><p>Every part is being read again in the background', $page );
		self::assertStringContainsString( '<p>Last run on ', $page, 'the last run, kept, and not a new one (D-790)' );
		self::assertStringContainsString( 'value="Run the check again"', $page );
		self::assertSame( 2, get_option( Options::REINDEX )['run'] );
		self::assertSame( ReindexState::ROWS, get_option( Options::REINDEX )['phase'] );
		self::assertCount( 1, self::waiting( Options::JOB_REINDEX ) );
		self::work();
		self::assertSame( ReindexState::DONE, get_option( Options::REINDEX )['phase'] );
	}

	public function test_who_cannot_manage_the_shop_runs_nothing_and_sees_nothing_and_the_form_needs_its_nonce(): void {
		$this->signedInAs( 'editor' );
		$screen = $this->screen();
		self::assertSame( '', self::checked( $screen ) );

		$this->signedInAs( 'shop_manager' );
		try {
			self::checked( $this->screen(), false );
			self::fail( 'The check ran without its nonce.' );
		} catch ( \WPDieException $stopped ) {
			self::assertStringContainsString( 'expired', $stopped->getMessage() );
		}
		// Another action sent to the tab runs nothing: no check is kept, no reindex asked for, and a part kept out and
		// sent as Offer's is still kept out (the 1.13.0 audit's T1-18: the class makes no kit, so empty kits said nothing).
		$kept                   = self::keptPart( 'Kept deck' );
		$reindex                = get_option( Options::REINDEX );
		$_POST['cbuild_action'] = 'export';
		$_POST['cbuild_parts']  = array( (string) $kept->get_id() );
		$_REQUEST['_wpnonce']   = wp_create_nonce( CheckScreen::NONCE );
		$screen                 = $this->screen();
		try {
			self::assertNull( $screen->handle() );
		} finally {
			unset( $_POST['cbuild_parts'] );
		}
		self::assertStringNotContainsString( 'role="status"', self::drawn( $screen ) );
		self::assertNull( $this->service( CheckRuns::class )->last(), 'no check run kept' );
		self::assertSame( $reindex, get_option( Options::REINDEX ), 'no reindex asked for' );
		self::assertSame( 'yes', get_post_meta( $kept->get_id(), Options::META_NOT_OFFERED, true ), 'nothing offered again' );
	}

	// "Offer in the builder again" (Zach, 26 November): a box each with no script, the kit's action with one.
	public function test_parts_kept_out_are_offered_again_by_their_boxes_and_only_they_are_saved(): void {
		$own    = self::keptPart( 'Kept deck' );
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Kept trucks' );
		$parent->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$parent->save();
		$size = new \WC_Product_Variation();
		$size->set_parent_id( $parent->get_id() );
		$size->set_regular_price( '30' );
		$size->save();
		$other = self::keptPart( 'Left kept' );
		$free  = new \WC_Product_Simple();
		$free->set_name( 'Offered' );
		$free->save();
		$screen = $this->keptOutScreens();

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $screen() );
		self::assertMatchesRegularExpression( '#<input type="checkbox" name="cbuild_parts\[\]" value="' . $own->get_id() . '" id="cbuild-pick-' . $own->get_id() . '" />\s*<label for="cbuild-pick-' . $own->get_id() . '" class="screen-reader-text">Kept deck</label>#', $page );
		self::assertStringContainsString( '<th scope="col">Pick</th>', $page );
		self::assertSame( 1, substr_count( $page, '<th scope="col">Pick</th>' ), 'only the parts kept out are picked' );

		// What the offer saves, it says it changed, so the builder's caches of those parts are emptied.
		$told = array();
		$tell = static function ( array $parts ) use ( &$told ): void {
			$told = array_merge( $told, $parts );
		};
		add_action( 'cbuild_parts_changed', $tell );
		$page   = self::offered( $screen(), array( (string) $own->get_id(), (string) $size->get_id(), (string) $free->get_id(), (string) $own->get_id() ) );
		self::assertStringContainsString( '<div class="notice notice-success inline" role="status"><p>2 parts are offered in the builder again.</p></div>', $page );
		self::assertStringContainsString( '<h2 id="cbuild-kept">Parts kept out of the builder</h2>', $page, 'the check ran again' );
		self::assertStringContainsString( 'Left kept', $page );
		self::assertStringNotContainsString( '>Kept deck</a>', $page );
		self::assertSame( '', (string) get_post_meta( $own->get_id(), Options::META_NOT_OFFERED, true ) );
		self::assertSame( '', (string) get_post_meta( $parent->get_id(), Options::META_NOT_OFFERED, true ), 'the variation\'s product\'s box' );
		self::assertSame( 'yes', get_post_meta( $other->get_id(), Options::META_NOT_OFFERED, true ), 'a part not picked keeps its box' );
		remove_action( 'cbuild_parts_changed', $tell );
		self::assertSame( array( $own->get_id(), $parent->get_id() ), $told, 'the part and the variation\'s product, and nothing that was not kept out' );

		// Pressed again, nothing picked is kept out.
		$page = self::offered( $screen(), array( (string) $own->get_id() ) );
		self::assertStringContainsString( 'None of the parts picked was kept out, so nothing changed.', $page );
	}

	// M15's audit: one press offers 100 parts at most, so a request never saves the kit's 5,000; the page says how many
	// picked were left for the next press, and the parts left are still listed, by name, to pick again (D-803).
	public function test_one_press_offers_a_hundred_parts_and_says_how_many_were_left(): void {
		$parts = array();
		for ( $n = 1; $n <= Offer::LIMIT + 2; $n++ ) {
			$parts[] = self::keptPart( sprintf( 'Kept part %03d', $n ) );
		}
		$screen = $this->keptOutScreens();
		$this->signedInAs( 'shop_manager' );

		self::assertSame( 100, Offer::LIMIT );
		$page  = self::offered( $screen(), array_map( static fn( \WC_Product $part ): string => (string) $part->get_id(), $parts ) );
		$still = array_values( array_filter( $parts, static fn( \WC_Product $part ): bool => 'yes' === get_post_meta( $part->get_id(), Options::META_NOT_OFFERED, true ) ) );
		self::assertCount( 2, $still, 'the first hundred picked saved, the rest left as they were' );
		self::assertSame( array( $parts[100]->get_id(), $parts[101]->get_id() ), array_map( static fn( \WC_Product $part ): int => $part->get_id(), $still ) );
		self::assertStringContainsString( '<div class="notice notice-success inline" role="status"><p>100 parts are offered in the builder again. 2 more parts picked were left for the next press: one press offers 100 at most.</p></div>', $page );
		self::assertStringContainsString( '>Kept part 101</a>', $page, 'a part left is named, to pick again' );
		self::assertStringContainsString( '>Kept part 102</a>', $page );

		$page = self::offered( $screen(), array( (string) $parts[100]->get_id() ) );
		self::assertStringContainsString( '<p>1 part is offered in the builder again.</p>', $page, 'nothing left, nothing said of it' );
	}

	/**
	 * Offer these parts again from the check's form, and draw the page.
	 *
	 * @param CheckScreen $screen The screen.
	 * @param mixed       $parts  What the form sends as the parts.
	 * @param bool        $nonce  Whether the form's nonce is sent.
	 */
	private static function offered( CheckScreen $screen, mixed $parts, bool $nonce = true ): string {
		$_POST['cbuild_action'] = 'offer';
		$_POST['cbuild_parts']  = $parts;
		unset( $_REQUEST['_wpnonce'] );
		if ( $nonce ) {
			$_REQUEST['_wpnonce'] = wp_create_nonce( CheckScreen::NONCE );
		}
		$screen->handle();
		return self::drawn( $screen );
	}

	// Audit, Security: what the form sends is not trusted. The nonce, the capability, the shape and each part are checked.
	public function test_a_hostile_offer_changes_nothing_it_may_not(): void {
		$kept   = self::keptPart( 'Kept deck' );
		$theirs = self::keptPart( 'Not theirs' );
		$screen = $this->keptOutScreens();
		$still  = static fn( \WC_Product $part ): string => (string) get_post_meta( $part->get_id(), Options::META_NOT_OFFERED, true );

		$this->signedInAs( 'customer' );
		self::assertSame( '', self::offered( $screen(), array( (string) $kept->get_id() ) ) );
		self::assertSame( 'yes', $still( $kept ), 'not for who cannot manage the shop' );

		$this->signedInAs( 'shop_manager' );
		try {
			self::offered( $screen(), array( (string) $kept->get_id() ), false );
			self::fail( 'The parts were offered without the nonce.' );
		} catch ( \WPDieException $stopped ) {
			self::assertSame( 'yes', $still( $kept ) );
		}
		$post = self::factory()->post->create();
		update_post_meta( $post, Options::META_NOT_OFFERED, 'yes' );
		foreach ( array( (string) $kept->get_id(), array( array( (string) $kept->get_id() ) ), array( '-' . $kept->get_id(), $kept->get_id() . 'x', '0x' . dechex( $kept->get_id() ), ' ' . $kept->get_id(), '' ), array( (string) $post, '999999999' ) ) as $sent ) {
			$page = self::offered( $screen(), $sent );
			self::assertStringContainsString( 'None of the parts picked was kept out, so nothing changed.', $page, (string) wp_json_encode( $sent ) );
			self::assertSame( 'yes', $still( $kept ), (string) wp_json_encode( $sent ) );
		}
		self::assertSame( 'yes', get_post_meta( $post, Options::META_NOT_OFFERED, true ), 'a post that is not a product is left alone' );

		// A manager who may not edit this product leaves it as it is.
		$deny = static function ( array $caps, string $cap, int $user, array $args ) use ( $theirs ): array {
			return in_array( $cap, array( 'edit_post', 'edit_product' ), true ) && ( $args[0] ?? 0 ) === $theirs->get_id() ? array( 'do_not_allow' ) : $caps;
		};
		add_filter( 'map_meta_cap', $deny, 10, 4 );
		try {
			$page = self::offered( $screen(), array( (string) $theirs->get_id(), (string) $kept->get_id() ) );
		} finally {
			remove_filter( 'map_meta_cap', $deny );
		}
		self::assertStringContainsString( '1 part is offered in the builder again.', $page );
		self::assertSame( 'yes', $still( $theirs ) );
		self::assertSame( '', $still( $kept ) );
	}
}
