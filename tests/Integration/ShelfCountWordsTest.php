<?php
/**
 * The step's counts, worded as the page's language counts.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShelfView;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S14-4: "Show %s more" says a count, so it goes through `_n()`, where a language with more than
 * one plural form can word it. English's two forms are the same, so the test reads what WordPress was asked.
 */
final class ShelfCountWordsTest extends IntegrationTestCase {

	/**
	 * The plural strings WordPress was asked for, with their counts.
	 *
	 * @var list<array{0: string, 1: int}>
	 */
	private array $asked = array();

	public function set_up(): void {
		parent::set_up();
		add_filter( 'ngettext_creative-skateboard-builder', array( $this, 'spy' ), 10, 4 );
	}

	public function tear_down(): void {
		remove_filter( 'ngettext_creative-skateboard-builder', array( $this, 'spy' ) );
		parent::tear_down();
	}

	/**
	 * Notes a plural string WordPress was asked for.
	 *
	 * @param string $translation The translation.
	 * @param string $single      The singular.
	 * @param string $plural      The plural.
	 * @param int    $number      The count.
	 */
	public function spy( string $translation, string $single, string $plural, int $number ): string {
		$this->asked[] = array( $single, $number );
		return $translation;
	}

	public function test_the_old_lists_show_more_counts_through_n(): void {
		$more = ShelfView::more(
			array(
				'matching' => 25,
				'more'     => 48,
			),
			24
		);
		self::assertSame( 'Show 1 more', $more['text'] );
		self::assertContains( array( 'Show %s more', 1 ), $this->asked );
	}

	public function test_the_shelfs_show_more_counts_through_n(): void {
		$more = ShelfView::page(
			array(
				'matching' => 44,
				'more'     => 30,
			),
			30,
			BuildLink::read( array() )
		);
		self::assertSame( 'Show 14 more', $more['text'] );
		self::assertContains( array( 'Show %s more', 14 ), $this->asked );
	}
}
