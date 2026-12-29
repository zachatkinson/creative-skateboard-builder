<?php
/**
 * Rename, Delete and Undo on My builds: each by its own nonce, for the build's owner alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\StartAddress;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Port\ShopperSession;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\PostsSavedBuildForms;

/**
 * Roadmap, milestone 8: "IDOR tests, with another customer's ID and a guessed UUID" (D-217), and Delete's Undo (D-231,
 * D-275).
 */
final class SavedBuildChangesTest extends CartTestCase {

	use PostsSavedBuildForms;

	public function test_another_customer_cannot_rename_or_delete_a_build_by_its_uuid_or_a_guessed_one(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Ana\'s' ) );
		$hers = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;

		wp_set_current_user( $this->ben );
		foreach ( array( SavedBuildHooks::RENAME, SavedBuildHooks::DELETE ) as $action ) {
			foreach ( array( $hers, '00000000-0000-4000-8000-000000000000' ) as $uuid ) {
				// His own valid nonce for her UUID: the nonce passes, the owner check does not.
				$this->post(
					array(
						SavedBuildHooks::FIELD => $action,
						SavedBuildHooks::UUID  => $uuid,
						SavedBuildHooks::NAME  => 'Taken',
						SavedBuildHooks::NONCE => wp_create_nonce( $action . '_' . $uuid ),
					)
				);
				self::assertSame( array( 'That build is not among your saved builds.' ), self::notices( 'error' ), $action . ' ' . $uuid );
			}
		}
		// Saved from a page opened with her UUID: a new build of his.
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Ben\'s', $hers ) );
		self::assertSame( array( 'The build is saved. It is listed below.' ), self::notices() );
		self::assertSame( 'Ana\'s', $this->service( SavedBuilds::class )->find( $this->ana, $hers )?->name );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ben ) );
		self::assertNotSame( $hers, $this->service( SavedBuilds::class )->of( $this->ben )[0]->uuid );
	}

	// The M17 second pass's FRONT-7 (D-1635): a Rename or Delete the table refused said the build could not be saved.
	public function test_a_change_the_table_refuses_is_said_as_a_change(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ) ) );
		$uuid = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;
		wc_clear_notices();
		// The table refuses each change: an empty query is one wpdb does not run.
		$refuse = static fn( string $query ): string => str_starts_with( $query, 'DELETE FROM' ) || str_starts_with( $query, 'UPDATE' ) ? '' : $query;
		add_filter( 'query', $refuse );
		try {
			foreach ( array( SavedBuildHooks::RENAME, SavedBuildHooks::DELETE ) as $action ) {
				$this->post(
					array(
						SavedBuildHooks::FIELD => $action,
						SavedBuildHooks::UUID  => $uuid,
						SavedBuildHooks::NAME  => 'Renamed',
						SavedBuildHooks::NONCE => wp_create_nonce( $action . '_' . $uuid ),
					)
				);
				self::assertSame( array( 'The shop could not change this build. It is as it was. Try again in a moment.' ), self::notices( 'error' ), $action );
				wc_clear_notices();
			}
		} finally {
			remove_filter( 'query', $refuse );
		}
		self::assertNotNull( $this->service( SavedBuilds::class )->find( $this->ana, $uuid ), 'kept' );
	}

	public function test_the_owner_renames_and_deletes_with_each_builds_own_nonce(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ) ) );
		$uuid = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::RENAME,
				SavedBuildHooks::UUID  => $uuid,
				SavedBuildHooks::NAME  => 'Cruiser',
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::DELETE . '_' . $uuid ),
			)
		);
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ), 'Delete\'s nonce does not rename' );
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::RENAME,
				SavedBuildHooks::UUID  => $uuid,
				SavedBuildHooks::NAME  => 'Cruiser',
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::RENAME . '_' . $uuid ),
			)
		);
		self::assertSame( array( 'The build is renamed.' ), self::notices() );
		self::assertSame( 'Cruiser', $this->service( SavedBuilds::class )->find( $this->ana, $uuid )?->name );
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::DELETE,
				SavedBuildHooks::UUID  => $uuid,
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::DELETE . '_' . $uuid ),
			)
		);
		self::assertSame( array( 'The build is deleted.' ), self::notices() );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
	}

	/**
	 * Delete Ana's one build and give back the Undo form's fields, as the page after the delete draws them.
	 *
	 * @param string $name The build's name.
	 * @return array{0: SavedBuild, 1: array<string, mixed>, 2: string}
	 */
	private function deleteAndOfferUndo( string $name ): array {
		WC()->initialize_session();
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), $name ) );
		$build = $this->service( SavedBuilds::class )->of( $this->ana )[0];
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::DELETE,
				SavedBuildHooks::UUID  => $build->uuid,
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::DELETE . '_' . $build->uuid ),
			)
		);
		self::assertSame( array( 'The build is deleted.' ), self::notices() );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ), 'gone from the table' );
		$page = $this->page();
		self::assertSame( 1, preg_match( '#<form class="cbuild-my-builds__undo"[^>]*>(.*?)</form>#s', $page, $form ), 'Undo offered' );
		preg_match_all( '#<input type="hidden" name="([^"]+)" value="([^"]*)">#', $form[1], $inputs, PREG_SET_ORDER );
		$fields = array();
		foreach ( $inputs as $input ) {
			$fields[ html_entity_decode( $input[1] ) ] = html_entity_decode( $input[2] );
		}
		return array( $build, $fields, $page );
	}

	/**
	 * Cowork's 0.8.0 review, F3 (#55; D-231): Delete has an Undo, a form under its notice that saves the build back,
	 * with its name, picks and assembly, checked and priced again as any save. It is offered once, the session keeps
	 * the build only until then, and its nonce is the deleted build's.
	 */
	public function test_a_deleted_build_comes_back_with_undo_as_it_was_once_and_by_its_own_nonce(): void {
		[ $build, $fields, $page ] = $this->deleteAndOfferUndo( 'Street setup' );
		self::assertStringContainsString( 'aria-label="Undo deleting Street setup">Undo</button>', $page );
		self::assertSame( array( SavedBuildHooks::FIELD, SavedBuildHooks::UUID, SavedBuildHooks::NONCE ), array_keys( $fields ), 'the form names the build; the build itself is the server\'s copy' );

		// Another customer, with the form as it was: their nonce is not the deleted build's.
		wp_set_current_user( $this->ben );
		$this->post( $fields );
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ben ) );
		// His own valid nonce for her UUID, as Rename and Delete are tried: the nonce passes, the owner check does not
		// (the 1.11.0 audit's ALL-L-9).
		$this->post(
			array(
				SavedBuildHooks::FIELD => SavedBuildHooks::RESTORE,
				SavedBuildHooks::UUID  => $build->uuid,
				SavedBuildHooks::NONCE => wp_create_nonce( SavedBuildHooks::RESTORE . '_' . $build->uuid ),
			)
		);
		self::assertSame( array( 'That build can no longer be brought back.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ben ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
		// No nonce at all.
		wp_set_current_user( $this->ana );
		$this->post( array( SavedBuildHooks::NONCE => '' ) + $fields );
		self::assertSame( array( 'That form has expired. Try again.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );

		$to = $this->post( $fields );
		self::assertSame( array( 'The build is back in My builds.' ), self::notices() );
		self::assertSame( SavedBuildHooks::url(), $to );
		$back = $this->service( SavedBuilds::class )->of( $this->ana );
		self::assertCount( 1, $back );
		self::assertEquals( $build, $back[0], 'the same build: its UUID, name, picks, assembly and dates' );

		// Sent again, by Back or a second press: nothing more is made.
		$this->post( $fields );
		self::assertSame( array( 'The build is back in My builds.' ), self::notices() );
		self::assertCount( 1, $this->service( SavedBuilds::class )->of( $this->ana ) );
		self::assertStringNotContainsString( 'cbuild-my-builds__undo', $this->page(), 'offered once' );
	}

	// Cowork's review of 0.9.0, F1 (#66): a theme can move WooCommerce's notice far from Undo, so the form says what it
	// undoes. F2 (#67): the copy is kept 15 minutes from the Delete, not until the session ends (D-275).
	public function test_undo_says_which_build_it_brings_back_and_is_offered_for_fifteen_minutes(): void {
		$clock = new FakeClock();
		$hooks = $this->service( SavedBuildHooks::class );
		$this->container()->set(
			SavedBuildHooks::class,
			( new SavedBuildHooks(
				fn(): SavedBuilds => $this->service( SavedBuilds::class ),
				fn(): MyBuildsView => $this->service( MyBuildsView::class ),
				$clock,
				fn(): ErasedBuilds => $this->service( ErasedBuilds::class ),
				fn(): StartAddress => $this->service( StartAddress::class )
			) )->withSession( fn(): ShopperSession => $this->service( ShopperSession::class ) )
		);
		try {
			[ , $fields, $page ] = $this->deleteAndOfferUndo( 'Street setup' );
			self::assertStringContainsString( 'Street setup is deleted. You can undo this for 15 minutes.', wp_strip_all_tags( $page ) );
			self::assertStringContainsString( 'aria-label="Undo deleting Street setup">Undo</button>', $page, 'the button keeps its name' );
			$clock->advance( 15 * 60 - 1 );
			$this->post( $fields );
			self::assertSame( array( 'The build is back in My builds.' ), self::notices(), 'within the 15 minutes' );

			$this->service( SavedBuilds::class )->delete( $this->ana, $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid );
			[ , $fields ] = $this->deleteAndOfferUndo( 'Late setup' );
			$clock->advance( 15 * 60 + 1 );
			$this->post( $fields );
			self::assertSame( array( 'That build can no longer be brought back.' ), self::notices( 'error' ), 'not after them' );
			self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
			// The auditor's 1.0.0 should-fix P2: and the copy is out of the session, read past its 15 minutes.
			self::assertNull( WC()->session->get( UndoStore::KEY ), 'the build is not kept past its Undo' );
		} finally {
			$this->container()->set( SavedBuildHooks::class, $hooks );
		}
	}

	public function test_undo_brings_back_a_build_whose_part_went_since_as_it_was(): void {
		[ $build, $fields ] = $this->deleteAndOfferUndo( 'Old wheels' );
		wp_trash_post( $this->parts['wheels'] );
		$this->service( Kits::class )->forget();
		$this->post( $fields );
		self::assertSame( array( 'The build is back in My builds.' ), self::notices() );
		self::assertSame( array(), self::notices( 'error' ) );
		$back = $this->service( SavedBuilds::class )->of( $this->ana );
		self::assertCount( 1, $back );
		self::assertSame( $build->picks, $back[0]->picks, 'the gone part kept, for Open to name' );
		self::assertStringContainsString( 'A part has changed since you saved it. Open the build to see which.', $this->page() );
	}

	public function test_undo_names_an_unnamed_build_as_the_list_did_and_is_offered_on_the_next_view_alone(): void {
		[ $build, $fields, $page ] = $this->deleteAndOfferUndo( '' );
		self::assertSame( 1, preg_match( '#aria-label="Undo deleting ([^"]+)">Undo</button>#', $page, $label ) );
		$listed = $this->service( MyBuildsView::class )->name( $build );
		self::assertNotSame( '', $listed );
		self::assertSame( $listed, html_entity_decode( $label[1], ENT_QUOTES ), 'named as My builds named it' );
		// A later view: the offer has passed, and the form sent from the old page says so.
		self::assertStringNotContainsString( 'cbuild-my-builds__undo', $this->page() );
		$this->post( $fields );
		self::assertSame( array( 'That build can no longer be brought back.' ), self::notices( 'error' ) );
		self::assertSame( array(), $this->service( SavedBuilds::class )->of( $this->ana ) );
	}

	public function test_undo_on_a_full_account_says_so_and_keeps_nothing_over_the_most(): void {
		[ , $fields ] = $this->deleteAndOfferUndo( 'One too many' );
		$store = $this->service( SavedBuildStore::class );
		$now   = new \DateTimeImmutable( '2026-11-18 03:00:00', new \DateTimeZone( 'UTC' ) );
		for ( $i = 0; $i < SavedBuilds::MOST; $i++ ) {
			$store->put( new SavedBuild( sprintf( '00000000-0000-4000-8000-%012d', $i ), $this->ana, $this->kit, $this->picks(), true, 'Full ' . $i, $now, $now ) );
		}
		$this->post( $fields );
		self::assertSame( array( 'You have 100 saved builds, the most you can keep. Delete one to save another.' ), self::notices( 'error' ) );
		self::assertCount( SavedBuilds::MOST, $this->service( SavedBuilds::class )->of( $this->ana ) );
	}
}
