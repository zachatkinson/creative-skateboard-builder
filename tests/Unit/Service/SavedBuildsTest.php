<?php
/**
 * Saved builds: kept, renamed, deleted and listed for their owner alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Saved builds under My builds (roadmap, milestone 8): "save, rename, delete and open, with nonces; owner-only;
 * re-checked on opening". The service checks the build and the owner; the hooks check the nonce.
 */
final class SavedBuildsTest extends TestCase {

	private const int KIT = 900;

	private const int ANA = 7;

	private const int BEN = 8;

	private const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private InMemorySavedBuilds $store;

	private FakeClock $clock;

	private \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryStoredSessions $sessions;

	private SavedBuilds $builds;

	private FakeLogger $logger;

	private InMemoryKits $kits;

	private FakeMoney $money;

	protected function setUp(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->store  = new InMemorySavedBuilds();
		$this->clock  = new FakeClock();
		$this->sessions = new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryStoredSessions();
		$this->logger = new FakeLogger();
		$this->kits   = $kits;
		$this->money  = new FakeMoney();
		$this->builds = new SavedBuilds( $this->store, new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ), new CountingUuids(), $this->clock, $this->logger, $this->money, $kits );
	}

	public function test_a_complete_build_is_kept_with_its_picks_in_step_order_and_its_name(): void {
		$picks = array_reverse( self::COMPLETE, true ) + array( 'nothing' => 5 );
		$saved = $this->builds->save( self::ANA, self::KIT, $picks, true, '  My street board  ' );
		self::assertSame( SavedBuilds::SAVED, $saved['code'] );
		$build = $this->builds->find( self::ANA, $saved['uuid'] );
		self::assertNotNull( $build );
		self::assertSame( self::COMPLETE, $build->picks, 'the picks the build counts, in step order, and nothing else sent' );
		self::assertSame( array( self::KIT, true, 'My street board', self::ANA ), array( $build->kit, $build->assembly, $build->name, $build->user ) );
		self::assertEquals( $this->clock->now(), $build->created );
		self::assertEquals( $this->clock->now(), $build->updated );
	}

	// Spec (configurator): A saved build that has changed (D-254), "From 1.0.0, Save build keeps each part's price and
	// its currency beside its pick".
	public function test_a_build_is_kept_with_each_lines_price_its_total_and_the_currency(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, false, '' );
		$build = $this->builds->find( self::ANA, $saved['uuid'] );
		self::assertNotNull( $build?->prices );
		self::assertSame( 'CAD', $build->prices->currency );
		self::assertSame( array_keys( self::COMPLETE ), array_keys( $build->prices->lines ), 'a line for each slot picked' );
		self::assertSame( 7000, $build->prices->lines[ SlotKey::DECK ], 'the 8.5 deck' );
		self::assertSame( array_sum( $build->prices->lines ), $build->prices->total, 'with no assembly fee' );

		$renamed = $this->builds->rename( self::ANA, $saved['uuid'], 'Mine' );
		self::assertTrue( $renamed );
		self::assertEquals( $build->prices, $this->builds->find( self::ANA, $saved['uuid'] )?->prices, 'a rename keeps them' );
	}

	// Spec (configurator): A saved build that has changed (D-254), "What's checked" and "The screen".
	public function test_a_build_reopened_names_what_changed_each_new_price_and_the_totals_then_and_now(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, false, '' );
		self::assertNull( $this->builds->reopened( self::ANA, $saved['uuid'] ), 'nothing has changed' );
		$then = $this->builds->find( self::ANA, $saved['uuid'] )?->prices;
		self::assertNotNull( $then );

		$parts                    = Shop::parts();
		$parts[ SlotKey::WHEELS ] = array_map( static fn( Part $part ): Part => 302 === $part->id ? Shop::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::WHEELS ] );
		$parts[ SlotKey::TRUCKS ] = array_map( static fn( Part $part ): Part => 149 === $part->id ? Shop::priced( $part, 5900 ) : $part, $parts[ SlotKey::TRUCKS ] );
		$this->kits->add( self::KIT, Shop::kit(), $parts );

		$reopened = $this->builds->reopened( self::ANA, $saved['uuid'] );
		self::assertNotNull( $reopened );
		self::assertSame( array( SlotKey::WHEELS ), array_map( static fn( $change ): string => $change->slot, $reopened->check->changes ), 'the sold-out wheels' );
		self::assertSame( 301, $reopened->state->counted()[ SlotKey::WHEELS ]->id, 'the build as it would be, with the closest wheels' );
		self::assertSame( array( array( SlotKey::TRUCKS, 149, $then->lines[ SlotKey::TRUCKS ], 5900 ) ), array_map( static fn( array $price ): array => array( $price['slot'], $price['part'], $price['then'], $price['now'] ), $reopened->prices ), 'each new price, then and now: a pair at 59.00' );
		self::assertSame( array( $then->total, $reopened->state->quote->total ), array( $reopened->then, $reopened->state->quote->total ) );
		$found = $this->builds->find( self::ANA, $saved['uuid'] );
		self::assertNotNull( $found );
		self::assertEquals( $reopened, $this->builds->changed( $found ), 'My builds\' compare reads the same from the build it has read (#136)' );

		$this->money->currency = 'USD';
		$other                 = $this->builds->reopened( self::ANA, $saved['uuid'] );
		self::assertSame( array(), $other?->prices, 'prices are compared in the same currency alone' );
		self::assertNull( $other?->then );
		self::assertNull( $this->builds->reopened( self::BEN, $saved['uuid'] ), 'another customer\'s' );
	}

	// D-254 and D-208: a build kept without prices, as an earlier release's container keeps one, still names what
	// changed, with no price then to set beside a price now.
	public function test_a_build_kept_without_prices_reopens_with_what_changed_and_no_prices(): void {
		$plain = new SavedBuilds( $this->store, new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ), new CountingUuids(), $this->clock, $this->logger );
		$saved = $plain->save( self::ANA, self::KIT, self::COMPLETE, false, '' );
		self::assertNull( $plain->find( self::ANA, $saved['uuid'] )?->prices );

		$parts                    = Shop::parts();
		$parts[ SlotKey::WHEELS ] = array_map( static fn( Part $part ): Part => 302 === $part->id ? Shop::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::WHEELS ] );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$reopened = $this->builds->reopened( self::ANA, $saved['uuid'] );
		self::assertNotNull( $reopened );
		self::assertSame( array( SlotKey::WHEELS ), array_map( static fn( $change ): string => $change->slot, $reopened->check->changes ) );
		self::assertSame( array(), $reopened->prices );
		self::assertNull( $reopened->then );
	}

	// D-254: a build whose kit no longer reads has nothing to reopen into.
	public function test_a_build_whose_kit_no_longer_reads_does_not_reopen(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, false, '' );
		unset( $this->kits->kits[ self::KIT ] );
		self::assertNotNull( $this->builds->find( self::ANA, $saved['uuid'] ) );
		self::assertNull( $this->builds->reopened( self::ANA, $saved['uuid'] ) );
	}

	public function test_a_build_short_of_a_part_or_of_no_kit_or_from_no_one_is_not_kept(): void {
		$short = self::COMPLETE;
		unset( $short[ SlotKey::GRIP ] );
		self::assertSame( SavedBuilds::NOT_READY, $this->builds->save( self::ANA, self::KIT, $short, true, '' )['code'] );
		self::assertSame( SavedBuilds::NOT_READY, $this->builds->save( self::ANA, 404, self::COMPLETE, true, '' )['code'] );
		self::assertSame( SavedBuilds::SIGNED_OUT, $this->builds->save( 0, self::KIT, self::COMPLETE, true, '' )['code'] );
		self::assertSame( array(), $this->store->rows );
	}

	// The options audit's S1 (D-650): a kit whose Save build is off takes no save, whatever a form sends, not even of a
	// build saved before it was turned off; that build stays in My builds.
	public function test_a_kit_whose_save_build_is_off_keeps_no_build_and_keeps_those_saved_before(): void {
		$before = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Before' );
		self::assertSame( SavedBuilds::SAVED, $before['code'] );
		$off = Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), array( 'schema_version' => 1, 'presets' => array() ), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'save_build' => false ) );
		$this->kits->add( self::KIT, $off, Shop::parts() );
		self::assertSame( array( SavedBuilds::NOT_OFFERED, '' ), array_values( $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'After' ) ) );
		self::assertSame( SavedBuilds::NOT_OFFERED, $this->builds->save( self::ANA, self::KIT, self::COMPLETE, false, '', $before['uuid'] )['code'], 'nor saved again' );
		self::assertSame( array( 'Before' ), array_map( static fn( $build ): string => $build->name, $this->builds->of( self::ANA ) ), 'the build saved before is kept as it was' );
		self::assertTrue( $this->builds->find( self::ANA, $before['uuid'] )?->assembly );
	}

	// The options audit's B6 (D-651): a build is saved assembled as the kit decides it, whatever the form sends.
	public function test_a_build_is_saved_assembled_as_a_kit_that_decides_it_says(): void {
		foreach ( array( 'always' => true, 'never' => false ) as $choice => $assembled ) {
			$this->kits->add( self::KIT, Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), array( 'schema_version' => 1, 'presets' => array() ), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'assembly' => $choice ) ), Shop::parts() );
			$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, ! $assembled, $choice );
			self::assertSame( $assembled, $this->builds->find( self::ANA, $saved['uuid'] )?->assembly, $choice );
			$again = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, ! $assembled, '', $saved['uuid'] );
			self::assertSame( array( SavedBuilds::UPDATED, $assembled ), array( $again['code'], $this->builds->find( self::ANA, $saved['uuid'] )?->assembly ), $choice . ', saved again' );
		}
	}

	public function test_a_name_is_cut_to_a_hundred_characters(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, false, str_repeat( 'é', 120 ) );
		self::assertSame( str_repeat( 'é', 100 ), $this->builds->find( self::ANA, $saved['uuid'] )?->name );
	}

	public function test_saving_a_build_opened_from_my_builds_updates_it_and_keeps_when_it_was_first_saved(): void {
		$first = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'First' );
		$this->clock->advance( 60 );
		$other = array( SlotKey::WHEELS => 303 ) + self::COMPLETE;
		$again = $this->builds->save( self::ANA, self::KIT, $other, false, '', $first['uuid'] );
		self::assertSame( array( SavedBuilds::UPDATED, $first['uuid'] ), array( $again['code'], $again['uuid'] ) );
		$build = $this->builds->find( self::ANA, $first['uuid'] );
		self::assertSame( 303, $build?->picks[ SlotKey::WHEELS ] );
		self::assertSame( 'First', $build?->name, 'an empty name keeps the one it had' );
		self::assertFalse( $build?->assembly );
		self::assertSame( 60, ( $build?->updated->getTimestamp() ?? 0 ) - ( $build?->created->getTimestamp() ?? 0 ) );
		self::assertCount( 1, $this->store->rows );
	}

	public function test_another_customers_uuid_is_never_updated_renamed_or_deleted_and_a_save_under_it_is_a_new_build(): void {
		// IDOR (roadmap, milestone 8): another customer's UUID, and a guessed one.
		$hers = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Ana\'s' );
		$his  = $this->builds->save( self::BEN, self::KIT, self::COMPLETE, false, 'Ben\'s', $hers['uuid'] );
		self::assertSame( SavedBuilds::SAVED, $his['code'] );
		self::assertNotSame( $hers['uuid'], $his['uuid'] );
		self::assertFalse( $this->builds->rename( self::BEN, $hers['uuid'], 'Taken' ) );
		self::assertFalse( $this->builds->delete( self::BEN, $hers['uuid'] ) );
		self::assertNull( $this->builds->find( self::BEN, $hers['uuid'] ) );
		self::assertFalse( $this->builds->rename( self::BEN, '00000000-0000-4000-8000-000000000000', 'Guessed' ) );
		self::assertSame( 'Ana\'s', $this->builds->find( self::ANA, $hers['uuid'] )?->name );
		self::assertSame( array( $his['uuid'] ), array_map( static fn( $build ): string => $build->uuid, $this->builds->of( self::BEN ) ) );
	}

	public function test_a_build_is_renamed_and_deleted_by_its_owner(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Old' );
		$this->clock->advance( 5 );
		self::assertTrue( $this->builds->rename( self::ANA, $saved['uuid'], ' New ' ) );
		self::assertSame( 'New', $this->builds->find( self::ANA, $saved['uuid'] )?->name );
		self::assertSame( 5, ( $this->builds->find( self::ANA, $saved['uuid'] )?->updated->getTimestamp() ?? 0 ) - ( $this->builds->find( self::ANA, $saved['uuid'] )?->created->getTimestamp() ?? 0 ) );
		self::assertTrue( $this->builds->delete( self::ANA, $saved['uuid'] ) );
		self::assertFalse( $this->builds->delete( self::ANA, $saved['uuid'] ), 'gone already' );
		self::assertSame( array(), $this->builds->of( self::ANA ) );
	}

	public function test_a_customer_keeps_a_hundred_builds_at_most_and_may_still_update_one(): void {
		for ( $i = 0; $i < SavedBuilds::MOST; $i++ ) {
			$last = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, (string) $i );
		}
		self::assertSame( SavedBuilds::FULL, $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'one more' )['code'] );
		self::assertSame( SavedBuilds::UPDATED, $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'changed', $last['uuid'] ?? '' )['code'] );
		self::assertSame( SavedBuilds::SAVED, $this->builds->save( self::BEN, self::KIT, self::COMPLETE, true, '' )['code'], 'each customer counts their own' );
		self::assertSame( 100, $this->builds->forget( self::ANA ) );
		self::assertSame( array(), $this->builds->of( self::ANA ) );
		self::assertCount( 1, $this->builds->of( self::BEN ) );
	}

	/**
	 * Undo (Cowork's 0.8.0 review, F3; D-231): the build as it was deleted, its UUID and dates the same, even with a part
	 * the kit no longer has; twice is once; the most kept still holds; a refused write is a failure; no one owns nothing.
	 */
	public function test_restore_puts_a_deleted_build_back_as_it_was_once_within_the_most(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Street' );
		$build = $this->builds->find( self::ANA, $saved['uuid'] );
		self::assertNotNull( $build );
		$this->builds->delete( self::ANA, $build->uuid );
		$this->clock->advance( 60 );
		$gone = new \CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild( $build->uuid, $build->user, $build->kit, array( SlotKey::WHEELS => 999 ) + $build->picks, $build->assembly, $build->name, $build->created, $build->updated );
		self::assertSame( SavedBuilds::SAVED, $this->builds->restore( $gone ) );
		self::assertEquals( $gone, $this->builds->find( self::ANA, $build->uuid ), 'as it was, the part gone since among its picks' );
		self::assertSame( SavedBuilds::SAVED, $this->builds->restore( $gone ), 'sent twice' );
		self::assertCount( 1, $this->store->rows );

		$this->builds->delete( self::ANA, $build->uuid );
		for ( $i = 0; $i < SavedBuilds::MOST; $i++ ) {
			$this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, (string) $i );
		}
		self::assertSame( SavedBuilds::FULL, $this->builds->restore( $gone ) );
		self::assertNull( $this->builds->find( self::ANA, $build->uuid ) );
		$this->builds->forget( self::ANA );
		$this->store->refuse = true;
		self::assertSame( SavedBuilds::FAILED, $this->builds->restore( $gone ) );
		$this->store->refuse = false;
		$no_one = new \CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild( $build->uuid, 0, $build->kit, $build->picks, true, '', $build->created, $build->updated );
		self::assertSame( SavedBuilds::SIGNED_OUT, $this->builds->restore( $no_one ) );
		self::assertSame( array(), $this->store->rows );
	}

	public function test_restore_at_one_short_of_the_most_puts_it_back(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Kept' );
		$build = $this->builds->find( self::ANA, $saved['uuid'] );
		self::assertNotNull( $build );
		$this->builds->delete( self::ANA, $build->uuid );
		for ( $i = 1; $i < SavedBuilds::MOST; $i++ ) {
			$this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, (string) $i );
		}
		self::assertSame( SavedBuilds::SAVED, $this->builds->restore( $build ), 'the hundredth' );
		self::assertCount( SavedBuilds::MOST, $this->builds->of( self::ANA ) );
	}

	/**
	 * Milestone 9's CI mutation run: a build Undo sends while it is still there is answered as saved without a write,
	 * even on a full account, and the first user's build is theirs to put back.
	 */
	public function test_restore_of_a_build_still_there_writes_nothing_and_user_one_is_signed_in(): void {
		$first = $this->builds->save( 1, self::KIT, self::COMPLETE, true, 'First' );
		$build = $this->builds->find( 1, $first['uuid'] );
		self::assertNotNull( $build );
		for ( $i = 1; $i < SavedBuilds::MOST; $i++ ) {
			$this->builds->save( 1, self::KIT, self::COMPLETE, true, (string) $i );
		}
		$this->store->refuse = true;
		self::assertSame( SavedBuilds::SAVED, $this->builds->restore( $build ), 'there already, on a full account, with no write' );
		self::assertSame( array(), $this->logger->lines, 'no write was tried' );
		$this->store->refuse = false;
		self::assertTrue( $this->builds->delete( 1, $build->uuid ), 'user 1 deletes their own' );
		self::assertSame( SavedBuilds::SAVED, $this->builds->restore( $build ), 'user 1' );
		self::assertEquals( $build, $this->builds->find( 1, $build->uuid ) );
	}

	/**
	 * Audit of milestone 8: a write the table refuses is said as a failure, not as saved, and the owner hears of it in
	 * WooCommerce's log, with the build's UUID and nothing about the customer.
	 */
	public function test_a_save_or_rename_the_table_refuses_is_a_failure_and_is_logged(): void {
		$kept = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Street' );
		$this->store->refuse = true;
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Park' );
		self::assertSame( SavedBuilds::FAILED, $saved['code'] );
		self::assertSame( '', $saved['uuid'] );
		self::assertSame( SavedBuilds::FAILED, $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Again', $kept['uuid'] )['code'], 'saved over' );
		self::assertFalse( $this->builds->rename( self::ANA, $kept['uuid'], 'Renamed' ) );
		self::assertCount( 3, $this->logger->lines );
		foreach ( $this->logger->lines as $line ) {
			self::assertSame( 'error', $line['level'] );
			self::assertSame( 'A saved build could not be written.', $line['message'] );
			self::assertSame( array( 'uuid' ), array_keys( $line['context'] ), 'the UUID alone: no user, no name' );
		}
		self::assertSame( $kept['uuid'], $this->logger->lines[1]['context']['uuid'] );
		$this->store->refuse = false;
		self::assertSame( 'Street', $this->builds->find( self::ANA, $kept['uuid'] )?->name );
	}

	/**
	 * The release audit's DIFF-6: a delete the table refuses is logged as a refused write is, by the UUID alone, and
	 * My builds' "it is in the log" holds for Delete as for Rename. A UUID that is not theirs is no refusal.
	 */
	public function test_a_delete_the_table_refuses_is_logged_and_one_of_no_build_of_theirs_is_not(): void {
		$kept                = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Street' );
		$this->store->refuse = true;
		self::assertFalse( $this->builds->delete( self::ANA, $kept['uuid'] ) );
		self::assertSame(
			array(
				array(
					'level'   => 'error',
					'message' => 'A saved build could not be deleted.',
					'context' => array( 'uuid' => $kept['uuid'] ),
				),
			),
			array_map( static fn( array $line ): array => array( 'level' => $line['level'], 'message' => $line['message'], 'context' => $line['context'] ), $this->logger->lines )
		);
		$this->store->refuse = false;
		self::assertFalse( $this->builds->delete( self::ANA, '00000000-0000-4000-8000-000000000000' ) );
		self::assertCount( 1, $this->logger->lines, 'a build that is not theirs: nothing refused, nothing logged' );
		self::assertTrue( $this->builds->delete( self::ANA, $kept['uuid'] ) );
		self::assertCount( 1, $this->logger->lines );
	}

	/**
	 * No one is user 0: a row the table holds for it, as a row left by a deleted account might, is never found, listed,
	 * changed or forgotten, and a build with no UUID is never looked up. User 1, the site's first account, is a customer
	 * like any other.
	 */
	public function test_user_zero_owns_nothing_and_user_one_is_a_customer(): void {
		$at = $this->clock->now();
		foreach ( array( 'nobodys' => 0, '' => self::ANA ) as $uuid => $user ) {
			$this->store->rows[ (string) $uuid ] = new SavedBuild( (string) $uuid, $user, self::KIT, self::COMPLETE, false, 'Kept', $at, $at );
		}
		self::assertNull( $this->builds->find( 0, 'nobodys' ) );
		self::assertNull( $this->builds->find( self::ANA, '' ), 'no UUID, no lookup' );
		self::assertSame( array(), $this->builds->of( 0 ) );
		self::assertFalse( $this->builds->delete( 0, 'nobodys' ) );
		self::assertSame( 0, $this->builds->forget( 0 ) );
		self::assertCount( 2, $this->store->rows, 'nothing was deleted' );

		$saved = $this->builds->save( 1, self::KIT, self::COMPLETE, false, 'First' );
		self::assertSame( SavedBuilds::SAVED, $saved['code'] );
		self::assertNotNull( $this->builds->find( 1, $saved['uuid'] ) );
	}

	// The 1.6.0 audit's S9-1 (D-1105): an erasure is noted, so a build deleted before it is not brought back.
	public function test_an_erasure_deletes_the_builds_and_notes_when_for_undo(): void {
		$this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Street' );
		$this->builds->save( self::BEN, self::KIT, self::COMPLETE, true, 'Ben' );
		$deleted = $this->clock->now()->getTimestamp();
		$this->clock->advance( 60 );
		self::assertSame( 1, ( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->erase( self::ANA ) );
		self::assertSame( array(), $this->builds->of( self::ANA ) );
		self::assertCount( 1, $this->builds->of( self::BEN ), 'no one else\'s' );
		$erased = $this->clock->now()->getTimestamp();
		self::assertSame( $erased, $this->store->erased( self::ANA ) );

		self::assertTrue( ( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->since( self::ANA, $deleted ), 'deleted before the erasure' );
		self::assertTrue( ( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->since( self::ANA, $erased ), 'in the same second' );
		self::assertFalse( ( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->since( self::BEN, $deleted ), 'never erased' );
		self::assertSame( $erased, $this->store->erased( self::ANA ), 'kept while a copy may predate it' );
		self::assertFalse( ( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->since( self::ANA, $erased + 1 ), 'deleted after it' );
		self::assertNull( $this->store->erased( self::ANA ), 'and forgotten then' );

		self::assertSame( 0, ( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->erase( 0 ), 'no one signed in' );
		( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->erase( 1 );
		self::assertNotNull( $this->store->erased( 1 ), 'the first user is a customer too' );
		self::assertNull( $this->store->erased( 0 ) );
		$this->store->markErased( 0, 5 );
		self::assertFalse( ( new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions ) )->since( 0, 0 ), 'user 0 owns nothing' );
	}

	public function test_a_deleted_builds_copy_kept_in_the_customers_session_is_reported(): void {
		$erased = new ErasedBuilds( $this->store, $this->store, $this->clock, $this->sessions );
		self::assertFalse( $erased->copyKept( self::ANA ), 'no session' );
		$this->sessions->sessions[ self::ANA ] = array( 'cbuild_deleted' => null );
		self::assertFalse( $erased->copyKept( self::ANA ), 'Undo dropped it' );
		$this->sessions->sessions[ self::ANA ] = array( 'cbuild_deleted' => array( 'uuid' => 'c0ffee' ) );
		self::assertTrue( $erased->copyKept( self::ANA ) );
		self::assertFalse( $erased->copyKept( self::BEN ), 'only theirs' );
	}

	// The 1.6.0 audit's S7-1 (D-1104): a kit no visitor may see takes no saved build, saved again or new.
	public function test_a_kit_that_is_not_public_takes_no_saved_build(): void {
		$saved = $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Street' );
		$this->kits->hidden[] = self::KIT;
		self::assertSame( array( 'code' => SavedBuilds::NOT_READY, 'uuid' => '' ), $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Park' ) );
		self::assertSame( SavedBuilds::NOT_READY, $this->builds->save( self::ANA, self::KIT, self::COMPLETE, true, 'Again', $saved['uuid'] )['code'], 'nor saved again' );
		self::assertSame( array( 'Street' ), array_map( static fn( $build ): string => $build->name, $this->builds->of( self::ANA ) ), 'the build saved before stays' );
	}

	// D-1352: built with 1.6.0's arguments, with no kits, it saves a build of any kit, as 1.6.0 did.
	public function test_built_as_the_previous_release_builds_it_a_build_of_any_kit_is_saved(): void {
		$plain                = new SavedBuilds( $this->store, new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ), new CountingUuids(), $this->clock, $this->logger, $this->money );
		$this->kits->hidden[] = self::KIT;
		self::assertSame( SavedBuilds::SAVED, $plain->save( self::ANA, self::KIT, self::COMPLETE, true, 'Street' )['code'] );
	}
}
