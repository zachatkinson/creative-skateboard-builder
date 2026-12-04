<?php
/**
 * Two sentences, one after the other, as the page's language puts them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\EmptySearch;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S3-18 (D-1293): a search that lists nothing joined its two sentences with a space in code, which a
 * language that writes no space between sentences, such as Chinese or Japanese, cannot take out. The join is the
 * plugin's own translatable pattern, so a translation decides it; the test gives one with no space.
 */
final class SentenceJoinTest extends IntegrationTestCase {

	/**
	 * A translation that puts no space between two sentences.
	 *
	 * @param string $translation The translation.
	 * @param string $text        The msgid.
	 */
	public static function spaceless( string $translation, string $text ): string {
		return '%1$s %2$s' === $text ? '%1$s%2$s' : $translation;
	}

	public function test_a_search_that_lists_nothing_joins_its_sentences_as_the_translation_does(): void {
		$shelf = array(
			'query'     => 'Ponies',
			'sold_out'  => array(),
			'elsewhere' => array(
				array(
					'value' => '8in',
					'text'  => '8″',
				),
			),
			'widths'    => array(
				array(
					'value'    => '8.25in',
					'text'     => '8.25″',
					'selected' => true,
				),
			),
		);
		self::assertSame( 'No 8.25″ decks match Ponies. Ponies comes in 8″.', EmptySearch::found( $shelf, 'deck', array() )['text'], 'English puts a space between' );
		add_filter( 'gettext_creative-skateboard-builder', array( self::class, 'spaceless' ), 10, 2 );
		try {
			$found = EmptySearch::found( $shelf, 'deck', array() );
		} finally {
			remove_filter( 'gettext_creative-skateboard-builder', array( self::class, 'spaceless' ) );
		}
		self::assertSame( 'No 8.25″ decks match Ponies.Ponies comes in 8″.', $found['text'] );
	}
}
