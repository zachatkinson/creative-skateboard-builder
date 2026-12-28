<?php
/**
 * Tiles: each tile's line, its number inside its sentence.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\Overview\Tiles;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 diff audit's A-12: a tile's line was a plural with no number in it, the number drawn apart above it, so a
 * language whose forms turn on the number had none in front of its translator. The line now holds the number where
 * the translation puts it, drawn large there. OverviewScreenTest draws the four tiles in wp-env.
 */
final class TilesTest extends TestCase {

	public function test_the_number_is_drawn_where_the_line_puts_it(): void {
		$figure = '<span class="cbuild-overview__figure">2</span>';
		self::assertSame(
			$figure . ' orders wait for your review',
			Tiles::line(
				array(
					'figure' => '2',
					'line'   => '%s orders wait for your review',
				)
			)
		);
		self::assertSame(
			'Il y a ' . $figure . ' commandes',
			Tiles::line(
				array(
					'figure' => '2',
					'line'   => 'Il y a %1$s commandes',
				)
			),
			'a translation that numbers its placeholder'
		);
	}

	public function test_a_line_with_no_number_or_a_translation_without_one_is_its_words(): void {
		self::assertSame(
			'Not run yet',
			Tiles::line(
				array(
					'figure' => '',
					'line'   => 'Not run yet',
				)
			)
		);
		self::assertSame(
			'<span class="cbuild-overview__figure">3</span>commandes',
			Tiles::line(
				array(
					'figure' => '3',
					'line'   => 'commandes',
				)
			),
			'the number is not lost'
		);
	}

	public function test_the_words_and_the_number_are_escaped(): void {
		self::assertSame(
			'&lt;b&gt;<span class="cbuild-overview__figure">1 &amp; 2</span>&lt;/b&gt;',
			Tiles::line(
				array(
					'figure' => '1 & 2',
					'line'   => '<b>%s</b>',
				)
			)
		);
	}
}
