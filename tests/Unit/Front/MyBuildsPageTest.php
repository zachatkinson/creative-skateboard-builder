<?php
/**
 * My builds' page: the list, the compare it offers, Undo and the start, and the compare asked for.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\BuildPartsMeta;
use CreativeBranding\SkateboardBuilder\Front\CompareForm;
use CreativeBranding\SkateboardBuilder\Front\CompareView;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsPage;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): what `MyBuildsPage` decides, with each piece it asks standing in for My builds' view, its compare,
 * its Undo and its start. MyBuildsListTest, SavedBuildChangesTest and CompareBuildsTest draw the page in wp-env.
 */
final class MyBuildsPageTest extends TestCase {

	private const string ACTION = 'https://shop.test/my-account/my-builds/';

	private const string ONE = 'a0000000-0000-4000-8000-000000000001';

	private const string TWO = 'a0000000-0000-4000-8000-000000000002';

	/**
	 * The request as it was before each test.
	 *
	 * @var array<mixed>
	 */
	private array $before;

	protected function setUp(): void {
		$this->before = $_GET;
		$_GET         = array();
	}

	protected function tearDown(): void {
		$_GET = $this->before;
	}

	private static function build( string $uuid ): SavedBuild {
		$at = new DateTimeImmutable( '2026-11-01' );
		return new SavedBuild( $uuid, 7, 900, array( 'deck' => 101 ), true, '', $at, $at );
	}

	/**
	 * My builds' view, listing these rows for customer 7 and naming a build by its UUID.
	 *
	 * @param list<array<string, mixed>> $rows The rows.
	 */
	private static function view( array $rows ): \Closure {
		return static fn(): object => new class( $rows ) {
			/**
			 * @param list<array<string, mixed>> $rows The rows.
			 */
			public function __construct( private array $rows ) {}

			/**
			 * @return list<array<string, mixed>>
			 */
			public function rows( int $user ): array {
				return 7 === $user ? $this->rows : array();
			}

			public function name( SavedBuild $build ): string {
				return 'Named ' . $build->uuid;
			}
		};
	}

	/**
	 * Undo, offering this build to customer 7.
	 */
	private static function undo( ?SavedBuild $gone ): \Closure {
		return static fn(): object => new class( $gone ) {
			public function __construct( private ?SavedBuild $gone ) {}

			public function offer( int $user ): ?SavedBuild {
				return 7 === $user ? $this->gone : null;
			}
		};
	}

	private static function start(): \Closure {
		return static fn(): object => new class() {
			public function of(): string {
				return 'https://shop.test/kit/';
			}
		};
	}

	/**
	 * A compare that answers with the builds asked of customer 7's.
	 */
	private static function compare(): \Closure {
		return static fn(): object => new class() {
			/**
			 * @param list<string> $uuids The builds asked for.
			 * @return array<string, mixed>
			 */
			public function table( int $user, array $uuids ): array {
				return array(
					'builds' => 7 === $user ? array_map( static fn( string $uuid ): array => array( 'uuid' => $uuid ), $uuids ) : array(),
					'more'   => false,
				);
			}
		};
	}

	public function test_the_list_offers_compare_for_two_builds_or_more_where_the_page_compares(): void {
		$rows   = array( array( 'uuid' => self::ONE ), array( 'uuid' => self::TWO ) );
		$listed = ( new MyBuildsPage( self::view( $rows ), self::compare(), self::undo( null ), self::start() ) )->listed( 7, self::ACTION );
		self::assertSame(
			array(
				'rows'    => $rows,
				'compare' => CompareForm::of( self::ACTION ),
				'undo'    => null,
				'start'   => null,
			),
			$listed
		);
		self::assertNull( ( new MyBuildsPage( self::view( array_slice( $rows, 0, 1 ) ), self::compare(), self::undo( null ), self::start() ) )->listed( 7, self::ACTION )['compare'], 'one build' );
		self::assertNull( ( new MyBuildsPage( self::view( $rows ), null, self::undo( null ), self::start() ) )->listed( 7, self::ACTION )['compare'], 'a page with no compare' );
	}

	public function test_the_list_offers_undo_for_the_build_just_deleted_and_the_start_when_it_is_empty(): void {
		$listed = ( new MyBuildsPage( self::view( array() ), null, self::undo( self::build( self::ONE ) ), self::start() ) )->listed( 7, self::ACTION );
		self::assertSame(
			array(
				'uuid' => self::ONE,
				'name' => 'Named ' . self::ONE,
			),
			$listed['undo']
		);
		self::assertSame( 'https://shop.test/kit/', $listed['start'] );
		self::assertNull( ( new MyBuildsPage( self::view( array() ), null, static fn(): ?object => null, null ) )->listed( 7, self::ACTION )['start'], 'no start, and no Undo' );
		self::assertNull( ( new MyBuildsPage( self::view( array( array( 'uuid' => self::ONE ) ) ), null, self::undo( null ), self::start() ) )->listed( 7, self::ACTION )['start'], 'a list with a build' );
	}

	public function test_the_compare_asked_for_is_the_table_and_what_it_refuses(): void {
		$page = new MyBuildsPage( self::view( array() ), self::compare(), self::undo( null ), self::start() );
		self::assertNull( $page->compared( 7 ), 'none asked for' );
		$_GET[ CompareView::PARAM ] = array( self::ONE, self::TWO );
		$compared                   = $page->compared( 7 );
		self::assertSame( array( self::ONE, self::TWO ), array_column( $compared['table']['builds'] ?? array(), 'uuid' ) );
		self::assertNotNull( $compared );
		self::assertArrayHasKey( 'said', $compared );
		self::assertNull( $compared['said'], 'two builds are compared' );
		self::assertSame( 'Choose two or more of your saved builds to compare.', $page->compared( 8 )['said'] ?? null );
		$never = static fn(): never => throw new LogicException( 'no compare is asked' );
		self::assertNull( ( new MyBuildsPage( self::view( array() ), null, $never, null ) )->compared( 7 ), 'a page with no compare' );
	}

	public function test_the_parts_of_each_build_and_their_parents_are_read_together(): void {
		$meta = new class() implements ProductMeta {
			/**
			 * @var list<list<int>>
			 */
			public array $primed = array();

			public function prime( int ...$products ): void {
				throw new LogicException( 'their parents too' );
			}

			public function primeWithParents( int ...$products ): void {
				$this->primed[] = $products;
			}
		};
		$at   = new DateTimeImmutable( '2026-11-01' );
		BuildPartsMeta::prime(
			$meta,
			array(
				new SavedBuild( self::ONE, 7, 900, array( 'deck' => 101, 'wheels' => 301 ), true, '', $at, $at ),
				new SavedBuild( self::TWO, 7, 901, array( 'deck' => 102 ), true, '', $at, $at ),
			)
		);
		self::assertSame( array( array( 900, 101, 301, 901, 102 ) ), $meta->primed );
		BuildPartsMeta::prime( null, array( self::build( self::ONE ) ) );
		BuildPartsMeta::prime( $meta, array() );
		self::assertSame( array( array( 900, 101, 301, 901, 102 ), array() ), $meta->primed, 'none without the meta, and nothing to read' );
	}
}
