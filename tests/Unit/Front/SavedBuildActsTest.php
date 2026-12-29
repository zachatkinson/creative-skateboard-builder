<?php
/**
 * What My builds' forms do, once their request is read and its nonce checked.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildActs;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildForm;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopperSession;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryStoredSessions;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): save, rename, delete and Undo, and the notice each leaves.
 */
#[CoversClass( SavedBuildActs::class )]
final class SavedBuildActsTest extends TestCase {

	private const int KIT = 900;

	private const int ANA = 7;

	private const string UUID = '6f1c2b8e-1d5a-4c3b-9e7f-0a1b2c3d4e5f';

	private const array COMPLETE = array(
		SlotKey::DECK     => '103',
		SlotKey::TRUCKS   => '149',
		SlotKey::WHEELS   => '302',
		SlotKey::BEARINGS => '501',
		SlotKey::HARDWARE => '601',
		SlotKey::GRIP     => '701',
	);

	private InMemorySavedBuilds $store;

	private InMemoryKits $kits;

	private SavedBuilds $saved;

	private UndoStore $undo;

	/**
	 * The notices left, each its words and type.
	 *
	 * @var list<array{0: string, 1: string}>
	 */
	private array $notices = array();

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->store = new InMemorySavedBuilds();
		$clock       = new FakeClock();
		$this->saved = Answers::savedBuilds( $this->store, $this->kits, new FakeMoney(), clock: $clock );
		$erased      = new ErasedBuilds( $this->store, $this->store, $clock, new InMemoryStoredSessions() );
		$this->undo  = new UndoStore( new InMemoryShopperSession(), $clock, static fn(): ErasedBuilds => $erased );
	}

	private function acts( bool $undo = true ): SavedBuildActs {
		return new SavedBuildActs(
			fn(): SavedBuilds => $this->saved,
			$undo ? $this->undo : null,
			function ( string $words, string $type ): void {
				$this->notices[] = array( $words, $type );
			}
		);
	}

	private static function build( string $uuid = self::UUID ): SavedBuild {
		$at = new DateTimeImmutable( '2026-11-01 12:00:00', new DateTimeZone( 'UTC' ) );
		return new SavedBuild( $uuid, self::ANA, self::KIT, array( SlotKey::DECK => 103 ), true, 'Mine', $at, $at, null );
	}

	/**
	 * Save a build.
	 *
	 * @param array<string, mixed> $build The build sent.
	 */
	private function save( array $build, string $uuid = '', int $kit = self::KIT ): void {
		$this->acts()->act( SavedBuildHooks::SAVE, self::ANA, $uuid, 'Street', $kit, $build );
	}

	/**
	 * The last notice.
	 *
	 * @return array{0: string, 1: string}|null
	 */
	private function last(): ?array {
		return $this->notices[ count( $this->notices ) - 1 ] ?? null;
	}

	public function test_a_complete_build_is_saved_with_its_assembly_then_updated_where_it_was_opened_from_a_saved_one(): void {
		$this->save( array( 'picks' => self::COMPLETE ) );
		self::assertSame( array( 'The build is saved. It is listed below.', 'success' ), $this->last() );
		$row = array_values( $this->store->rows )[0] ?? null;
		self::assertSame( array( 'Street', true, 103 ), array( $row?->name, $row?->assembly, $row?->picks[ SlotKey::DECK ] ?? null ), 'assembly unless it is turned off' );
		$this->save(
			array(
				'picks'    => self::COMPLETE,
				'assembly' => '0',
			),
			$row->uuid ?? ''
		);
		self::assertSame( array( 'Your saved build is updated.', 'success' ), $this->last() );
		self::assertFalse( array_values( $this->store->rows )[0]?->assembly );
		self::assertCount( 1, $this->store->rows );
	}

	// #299 (D-2738): a build saved or updated with the shopper's own graphic says until when it is kept, after the
	// save's own words, asked by the customer and the build; one refused says nothing of it, nor one with none.
	public function test_saving_says_until_when_the_graphic_is_kept_after_its_own_words(): void {
		$asked = array();
		$acts  = new SavedBuildActs(
			fn(): SavedBuilds => $this->saved,
			$this->undo,
			function ( string $words, string $type ): void {
				$this->notices[] = array( $words, $type );
			},
			static function ( int $user, string $uuid ) use ( &$asked ): string {
				$asked[] = array( $user, $uuid );
				return 1 === count( $asked ) ? 'Kept until then.' : '';
			}
		);
		$acts->act( SavedBuildHooks::SAVE, self::ANA, '', 'Street', self::KIT, array( 'picks' => self::COMPLETE ) );
		$uuid = array_values( $this->store->rows )[0]->uuid ?? '';
		self::assertSame( array( array( 'The build is saved. It is listed below.', 'success' ), array( 'Kept until then.', 'success' ) ), $this->notices );
		self::assertSame( array( array( self::ANA, $uuid ) ), $asked );
		$acts->act( SavedBuildHooks::SAVE, self::ANA, $uuid, 'Street', self::KIT, array( 'picks' => self::COMPLETE ) );
		self::assertSame( array( 'Your saved build is updated.', 'success' ), $this->last(), 'nothing said where it has none' );
		self::assertCount( 2, $asked, 'asked on an update too' );
		$acts->act( SavedBuildHooks::SAVE, self::ANA, '', 'Street', self::KIT, array( 'picks' => array( SlotKey::DECK => '103' ) ) );
		self::assertCount( 2, $asked, 'not asked for a build not saved' );
	}

	/**
	 * The 1.9.0 release audit's COH-B3-6 (D-2344): the saved build reads assembly as the build's link reads it, on
	 * where the link says nothing of it, so a value that is neither on nor off is not taken for off.
	 */
	public function test_assembly_is_saved_as_the_link_reads_it(): void {
		foreach ( array( '1' => true, '0' => false, 'yes' => true, '' => true ) as $sent => $saved ) {
			$this->store->rows = array();
			$this->save( array( 'picks' => self::COMPLETE, 'assembly' => (string) $sent ) );
			self::assertSame( $saved, array_values( $this->store->rows )[0]?->assembly, (string) $sent );
			self::assertSame( $saved, BuildLink::read( array( 'assembly' => (string) $sent ) )->assembly ?? true, 'the link: ' . $sent );
		}
	}

	public function test_a_build_that_is_not_ready_or_whose_kit_saves_none_is_not_saved(): void {
		$this->save( array( 'picks' => array( SlotKey::DECK => '103' ) ) );
		self::assertSame( array( 'This build could not be saved: a part is missing or no longer fits. Open it in the builder to check it.', 'error' ), $this->last() );
		$this->save( array() );
		self::assertSame( 'error', $this->last()[1] ?? null, 'nothing sent' );
		$this->kits->add(
			901,
			Kit::fromDocuments(
				KitDocuments::slots(),
				KitDocuments::rules(),
				KitDocuments::presets(),
				KitDocuments::assembly(),
				null,
				null,
				array(
					'schema_version' => Fields::VERSION,
					'save_build'     => false,
				)
			),
			Shop::parts()
		);
		$this->save( array( 'picks' => self::COMPLETE ), '', 901 );
		self::assertSame( array( 'Builds of this kit are not saved.', 'error' ), $this->last() );
		self::assertSame( array(), $this->store->rows );
	}

	public function test_a_build_the_shop_cannot_write_or_one_past_the_most_says_so(): void {
		$this->store->refuse = true;
		$this->save( array( 'picks' => self::COMPLETE ) );
		self::assertSame( array( 'The shop could not save this build. Try again in a moment.', 'error' ), $this->last() );
		$this->store->refuse = false;
		for ( $i = 0; $i < SavedBuilds::MOST; ++$i ) {
			$this->store->rows[ 'u' . $i ] = self::build( 'u' . $i );
		}
		$this->save( array( 'picks' => self::COMPLETE ) );
		self::assertSame( array( 'You have 100 saved builds, the most you can keep. Delete one to save another.', 'error' ), $this->last() );
	}

	public function test_a_build_is_renamed_or_said_to_be_missing_or_unchanged(): void {
		$this->store->rows[ self::UUID ] = self::build();
		$this->acts()->act( SavedBuildHooks::RENAME, self::ANA, self::UUID, 'Park', 0, array() );
		self::assertSame( array( array( 'The build is renamed.', 'success' ) ), $this->notices );
		self::assertSame( 'Park', $this->store->rows[ self::UUID ]->name );
		self::assertNull( $this->undo->offer( self::ANA ), 'nothing is kept for Undo' );
		$this->acts()->act( SavedBuildHooks::RENAME, self::ANA, 'gone', 'Park', 0, array() );
		self::assertSame( array( 'That build is not among your saved builds.', 'error' ), $this->last() );
		$this->store->refuse = true;
		$this->acts()->act( SavedBuildHooks::RENAME, self::ANA, self::UUID, 'Bowl', 0, array() );
		self::assertSame( array( 'The shop could not change this build. It is as it was. Try again in a moment.', 'error' ), $this->last() );
		$this->acts()->act( SavedBuildHooks::DELETE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'The shop could not change this build. It is as it was. Try again in a moment.', 'error' ), $this->last() );
		self::assertArrayHasKey( self::UUID, $this->store->rows );
	}

	// The 1.14.0 whole read's FRT-215: a form the acts do not name was taken as a delete. Each is matched by name, and
	// one not among SavedBuildForm's does nothing and says nothing.
	public function test_a_form_that_is_none_of_the_four_deletes_nothing(): void {
		$this->store->rows[ self::UUID ] = self::build();
		$this->acts()->act( 'cbuild_some_other_build', self::ANA, self::UUID, '', 0, array() );
		self::assertArrayHasKey( self::UUID, $this->store->rows );
		self::assertSame( array(), $this->notices );
		self::assertSame( array( SavedBuildHooks::SAVE, SavedBuildHooks::RENAME, SavedBuildHooks::DELETE, SavedBuildHooks::RESTORE ), array_column( SavedBuildForm::cases(), 'value' ) );
	}

	public function test_a_deleted_build_is_kept_for_undo_and_brought_back_once(): void {
		$this->store->rows[ self::UUID ] = self::build();
		$this->acts()->act( SavedBuildHooks::DELETE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( array( 'The build is deleted.', 'success' ) ), $this->notices );
		self::assertSame( array(), $this->store->rows );
		$this->acts()->act( SavedBuildHooks::RESTORE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'The build is back in My builds.', 'success' ), $this->last() );
		self::assertArrayHasKey( self::UUID, $this->store->rows );
		self::assertNull( $this->undo->take( self::ANA, self::UUID ), 'Undo is spent' );
		$this->acts()->act( SavedBuildHooks::RESTORE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'The build is back in My builds.', 'success' ), $this->last(), 'pressed again' );
		self::assertCount( 3, $this->notices );
		$this->acts()->act( SavedBuildHooks::DELETE, self::ANA, 'gone', '', 0, array() );
		self::assertSame( array( 'That build is not among your saved builds.', 'error' ), $this->last() );
		self::assertNull( $this->undo->take( self::ANA, 'gone' ) );
	}

	public function test_undo_with_nothing_kept_no_session_no_room_or_no_write_says_so(): void {
		$this->acts()->act( SavedBuildHooks::RESTORE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'That build can no longer be brought back.', 'error' ), $this->last() );
		$this->store->rows[ self::UUID ] = self::build();
		$this->acts( false )->act( SavedBuildHooks::DELETE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'The build is deleted.', 'success' ), $this->last(), 'with no shop session' );
		$this->acts( false )->act( SavedBuildHooks::RESTORE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'That build can no longer be brought back.', 'error' ), $this->last() );
		$this->undo->keep( self::build() );
		$this->store->refuse = true;
		$this->acts()->act( SavedBuildHooks::RESTORE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'The shop could not save this build. Try again in a moment.', 'error' ), $this->last() );
		self::assertNotNull( $this->undo->take( self::ANA, self::UUID ), 'kept for another try' );
		$this->store->refuse = false;
		for ( $i = 0; $i < SavedBuilds::MOST; ++$i ) {
			$this->store->rows[ 'u' . $i ] = self::build( 'u' . $i );
		}
		$this->acts()->act( SavedBuildHooks::RESTORE, self::ANA, self::UUID, '', 0, array() );
		self::assertSame( array( 'You have 100 saved builds, the most you can keep. Delete one to save another.', 'error' ), $this->last() );
	}
}
