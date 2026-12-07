<?php
/**
 * What WordPress's privacy tools are answered for a customer.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Privacy\PrivacyAnswers;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryStoredSessions;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): an account's builds exported and erased on the first page alone, a session's copy reported kept,
 * and nothing for no account.
 */
#[CoversClass( PrivacyAnswers::class )]
final class PrivacyAnswersTest extends TestCase {

	private InMemorySavedBuilds $store;

	private InMemoryStoredSessions $sessions;

	private ErasedBuilds $erased;

	protected function setUp(): void {
		$this->store    = new InMemorySavedBuilds();
		$this->sessions = new InMemoryStoredSessions();
		$this->erased   = new ErasedBuilds( $this->store, $this->store, new FakeClock(), $this->sessions );
		$at             = new DateTimeImmutable( '2026-11-01' );
		foreach ( array( 'a' => 7, 'b' => 7, 'c' => 8 ) as $uuid => $user ) {
			$this->store->rows[ $uuid ] = new SavedBuild( $uuid, $user, 900, array( 'deck' => 101 ), true, 'Mine', $at, $at );
		}
	}

	/**
	 * The builds asked for.
	 *
	 * @param int|null $user The account.
	 * @param int      $page The page.
	 * @return array{data: list<mixed>, done: bool}
	 */
	private function exported( ?int $user, int $page ): array {
		$kits  = new InMemoryKits();
		$saved = new SavedBuilds( $this->store, new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() ), new CountingUuids(), new FakeClock(), new FakeLogger(), new FakeMoney(), $kits );
		return PrivacyAnswers::exported(
			static fn(): SavedBuilds => $saved,
			$user,
			$page,
			static fn( SavedBuild $build ): array => array(
				'group_id'          => 'g',
				'group_label'       => 'G',
				'group_description' => '',
				'item_id'           => $build->uuid,
				'data'              => array(),
			)
		);
	}

	public function test_an_accounts_builds_are_exported_one_item_each_on_the_first_page(): void {
		$first = $this->exported( 7, 1 );
		self::assertSame( array( 'a', 'b' ), array_column( $first['data'], 'item_id' ) );
		self::assertTrue( $first['done'] );
		self::assertSame(
			array(
				'data' => array(),
				'done' => true,
			),
			$this->exported( 7, 2 )
		);
		self::assertSame( array(), $this->exported( null, 1 )['data'] );
		self::assertSame( array(), PrivacyAnswers::exported( static fn(): never => self::fail( 'asked for no account' ), null, 1, static fn(): array => array() )['data'] );
	}

	public function test_an_accounts_builds_are_erased_on_the_first_page_and_a_sessions_copy_is_reported_kept(): void {
		self::assertSame(
			array(
				'items_removed'  => true,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			),
			PrivacyAnswers::erased( fn(): ErasedBuilds => $this->erased, 7, 1 )
		);
		self::assertSame( array( 'c' ), array_keys( $this->store->rows ) );
		self::assertFalse( PrivacyAnswers::erased( fn(): ErasedBuilds => $this->erased, 7, 1 )['items_removed'], 'none left' );
		$this->sessions->sessions[8][ UndoStore::KEY ] = array( 'build' => 'kept' );
		$kept = PrivacyAnswers::erased( fn(): ErasedBuilds => $this->erased, 8, 2 );
		self::assertSame( array( false, false, array() ), array( $kept['items_removed'], $kept['items_retained'], $kept['messages'] ), 'a later page' );
		self::assertSame( array( 'c' ), array_keys( $this->store->rows ) );
		$kept = PrivacyAnswers::erased( fn(): ErasedBuilds => $this->erased, 8, 1 );
		self::assertSame( array( true, true, array( 'A saved build this customer deleted recently stays in their shop session until the session ends. It can no longer be restored.' ) ), array( $kept['items_removed'], $kept['items_retained'], $kept['messages'] ) );
		$none = PrivacyAnswers::erased( static fn(): never => self::fail( 'asked for no account' ), null, 1 );
		self::assertSame( array( false, false ), array( $none['items_removed'], $none['items_retained'] ) );
	}
}
