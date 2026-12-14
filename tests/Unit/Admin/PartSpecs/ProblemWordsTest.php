<?php
/**
 * The Part specs panel's refusals of the maker's chart and of a deck's range, in words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\ProblemWords;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): SentencesTest holds a spec's refusal; these are the chart's three and the range's, which no unit
 * test ran.
 */
final class ProblemWordsTest extends TestCase {

	public function test_the_makers_chart_is_refused_for_a_size_it_lacks_for_being_gone_and_otherwise(): void {
		self::assertSame( 'The maker\'s chart was not saved: the chart has no size 8.0 now. Choose again.', ProblemWords::of( SpecWriter::TABLE, SpecWriter::SIZE_MISSING, '8.0' ) );
		self::assertSame( 'The maker\'s chart was not saved: that chart is no longer there. Choose again.', ProblemWords::of( SpecWriter::TABLE, SpecWriter::TABLE_MISSING, '8.0' ) );
		self::assertSame( 'The maker\'s chart was not saved. Choose again.', ProblemWords::of( SpecWriter::TABLE, SpecWriter::RANGE, '8.0' ) );
	}

	public function test_a_narrowest_deck_wider_than_the_widest_names_both(): void {
		self::assertSame(
			'Narrowest deck and Widest deck were not saved: the narrowest, 8.5 in, is wider than the widest, 8 in. Check the two widths.',
			ProblemWords::of( 'deck_min', SpecWriter::RANGE, "8.5\t8" )
		);
	}

	/**
	 * The 1.9.0 release audit's COH-B2-17 (D-2339): the two specs are named by their labels, not typed again.
	 */
	public function test_a_narrowest_deck_wider_than_the_widest_is_said_with_the_specs_labels(): void {
		self::assertStringStartsWith(
			Labels::spec( SpecKey::DeckMin ) . ' and ' . Labels::spec( SpecKey::DeckMax ) . ' were not saved',
			ProblemWords::of( 'deck_min', SpecWriter::RANGE, "8.5\t8" )
		);
		self::assertStringNotContainsString( 'Narrowest deck', (string) file_get_contents( dirname( __DIR__, 4 ) . '/src/Admin/PartSpecs/ProblemWords.php' ) );
	}
}
