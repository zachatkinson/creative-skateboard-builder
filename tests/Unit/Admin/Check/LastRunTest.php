<?php
/**
 * The Catalogue check's last run, kept as codes and IDs and read back as findings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\CheckAnswer;
use CreativeBranding\SkateboardBuilder\Admin\Check\LastRun;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140): what is kept of a run is its findings' codes and IDs, and only a finding with a code of its
 * own is read back; the run's time and whether it is stale come with it.
 */
#[CoversClass( LastRun::class )]
#[CoversClass( CheckAnswer::class )]
final class LastRunTest extends TestCase {

	public function test_a_run_is_kept_as_its_time_and_its_findings_codes_and_ids(): void {
		$runs = self::runs();
		( new LastRun( $runs ) )->keep(
			new \DateTimeImmutable( '@1796500000' ),
			array(
				new CheckFinding( CatalogueCheck::DISAGREE, 12, 3, 'deck', 'deck_width', array( 'a' => '8' ) ),
				new CheckFinding( CatalogueCheck::LAYER_MISSING ),
			)
		);
		self::assertSame(
			array(
				1796500000,
				array(
					array(
						'code'   => CatalogueCheck::DISAGREE,
						'part'   => 12,
						'kit'    => 3,
						'slot'   => 'deck',
						'spec'   => 'deck_width',
						'values' => array( 'a' => '8' ),
					),
					array(
						'code'   => CatalogueCheck::LAYER_MISSING,
						'part'   => 0,
						'kit'    => 0,
						'slot'   => '',
						'spec'   => '',
						'values' => array(),
					),
				),
			),
			$runs->kept
		);
	}

	public function test_no_run_kept_is_none_read(): void {
		self::assertNull( ( new LastRun( self::runs() ) )->recalled() );
	}

	public function test_a_kept_run_is_read_back_as_its_findings_its_time_and_whether_it_is_stale(): void {
		$runs       = self::runs();
		$runs->last = array(
			'ran'      => 1796500000,
			'fresh'    => true,
			'findings' => array(
				array(
					'code'   => CatalogueCheck::DISAGREE,
					'part'   => 12,
					'kit'    => 3,
					'slot'   => 'deck',
					'spec'   => 'deck_width',
					'values' => array( 'a' => '8' ),
				),
			),
		);
		$read       = ( new LastRun( $runs ) )->recalled();
		self::assertNotNull( $read );
		self::assertEquals( array( new CheckFinding( CatalogueCheck::DISAGREE, 12, 3, 'deck', 'deck_width', array( 'a' => '8' ) ) ), $read['found'] );
		self::assertSame( array( 0 ), array_keys( $read['found'] ) );
		self::assertSame( 1796500000, $read['ran']?->getTimestamp() );
		self::assertFalse( $read['stale'] );
		$runs->last['fresh'] = false;
		self::assertTrue( ( new LastRun( $runs ) )->recalled()['stale'] ?? false, 'a run the catalogue has changed since is stale' );
	}

	public function test_a_kept_finding_with_no_code_is_dropped_and_what_is_not_its_type_is_nothing(): void {
		$runs       = self::runs();
		$runs->last = array(
			'ran'      => 1796500000,
			'fresh'    => true,
			'findings' => array(
				array( 'part' => 5 ),
				array( 'code' => '' ),
				array( 'code' => 7 ),
				array(
					'code'   => CatalogueCheck::LAYER_MISSING,
					'part'   => '12',
					'kit'    => '3',
					'slot'   => 4,
					'spec'   => 5,
					'values' => array(
						'kept' => 'yes',
						3      => 'a number names nothing',
						'n'    => 4,
					),
				),
				array(
					'code'   => CatalogueCheck::NOT_OFFERED,
					'values' => 'not a list',
				),
			),
		);
		self::assertEquals(
			array(
				new CheckFinding( CatalogueCheck::LAYER_MISSING, 0, 0, '', '', array( 'kept' => 'yes' ) ),
				new CheckFinding( CatalogueCheck::NOT_OFFERED ),
			),
			( new LastRun( $runs ) )->recalled()['found'] ?? null,
			'a list, in the order kept'
		);
	}

	public function test_an_answer_says_nothing_until_it_is_given(): void {
		$answer = new CheckAnswer();
		self::assertNull( $answer->found );
		self::assertNull( $answer->ran );
		self::assertFalse( $answer->stale );
		self::assertFalse( $answer->asked );
		self::assertNull( $answer->offered );
	}

	/**
	 * Runs kept in memory.
	 */
	private static function runs(): CheckRuns {
		return new class() implements CheckRuns {

			/**
			 * The last run kept.
			 *
			 * @var array{ran: int, findings: list<array<mixed>>, fresh: bool}|null
			 */
			public ?array $last = null;

			/**
			 * What keep() was given.
			 *
			 * @var array<mixed>
			 */
			public array $kept = array();

			public function last(): ?array {
				return $this->last;
			}

			public function keep( int $ran, array $findings ): void {
				$this->kept = array( $ran, $findings );
			}

			public function changed(): void {
			}
		};
	}
}
