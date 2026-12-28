<?php
/**
 * A graphic as kept and its line on an order, for the unit tests that read both.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\Assert;

/**
 * One home for what the tests of an order's graphics build the same way (the duplication gate on the tests, D-2882),
 * where the tests built a `Graphic`, kept it or read its privacy each in their own words (the 1.11.0 release audit's
 * ALL-K5-2, ALL-K4-4 and ALL-K3-11).
 */
final class KeptGraphics {

	/**
	 * A PNG as kept, uploaded at one fixed moment unless a test gives its own, held by the orders given.
	 *
	 * @param string                 $token    Its token.
	 * @param string                 $owner    Its owner's key.
	 * @param int                    $width    Its width in pixels.
	 * @param int                    $height   Its height in pixels.
	 * @param int                    $bytes    Its file's size.
	 * @param list<int>              $held     The orders that hold it.
	 * @param DateTimeImmutable|null $uploaded When it was uploaded, or the fixed moment.
	 * @param int|null               $order    The order it is kept for, or the first that holds it.
	 */
	public static function png( string $token, string $owner, int $width, int $height, int $bytes, array $held = array(), ?DateTimeImmutable $uploaded = null, ?int $order = null ): Graphic {
		return new Graphic( $token, $owner, GraphicType::Png, $width, $height, $bytes, $uploaded ?? new DateTimeImmutable( '@1800000000' ), $order ?? $held[0] ?? 0, $held );
	}

	/**
	 * A shopper's own graphics over the fake store, its files, owners and removal the same store's (the 1.14.0 audit's
	 * TUNIT-30, where fourteen tests built it each in full).
	 *
	 * @param InMemoryGraphics  $graphics The files and the owners, and the records unless a store is given.
	 * @param GraphicStore|null $store    The records, where a test reads them from another store.
	 */
	public static function own( InMemoryGraphics $graphics, ?GraphicStore $store = null ): OwnGraphics {
		$store ??= $graphics;
		return new OwnGraphics( $store, $graphics, $graphics, new GraphicRemoval( $store, $graphics, new FakeLogger() ) );
	}

	/**
	 * A graphic kept in the fake store, with its file.
	 *
	 * @param InMemoryGraphics $graphics The store.
	 * @param Graphic          $graphic  The graphic.
	 */
	public static function keep( InMemoryGraphics $graphics, Graphic $graphic ): void {
		$graphics->records[ $graphic->token ]    = $graphic;
		$graphics->files[ $graphic->fileName() ] = 'bytes';
	}

	/**
	 * The graphics' privacy over the fake store, made when it is asked for, as the hook's closure builds it.
	 *
	 * @param InMemoryGraphics $graphics The store.
	 * @return \Closure(): GraphicPrivacy
	 */
	public static function privacy( InMemoryGraphics $graphics ): \Closure {
		return static fn(): GraphicPrivacy => new GraphicPrivacy( $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ), $graphics );
	}

	/**
	 * A deck's line as staff review it: a graphic placed at its centre, 8.5 inches wide and unturned, at 300 pixels an
	 * inch, on the deck given.
	 *
	 * @param int $width  The deck's width in micrometres.
	 * @param int $length Its length.
	 */
	public static function deckLine( int $width = 215900, int $length = 812800 ): GraphicLine {
		return new GraphicLine( str_repeat( 'a', 32 ), 1, 2, new Placement( 0, 0, 215900, 0 ), 300, $width, $length );
	}

	/**
	 * An order's item holding deckLine(), its review waiting and no print file: GraphicApprovalTest and LineRefusalTest
	 * each wrote it (the 1.11.0 release audit's ALL-K5-24).
	 *
	 * @param InMemoryGraphicReviews $reviews The reviews.
	 * @param int                    $order   The order.
	 * @param int                    $item    The item.
	 */
	public static function waiting( InMemoryGraphicReviews $reviews, int $order, int $item ): void {
		$reviews->orders[ $order ][ $item ] = array(
			'line'   => self::deckLine(),
			'review' => Review::pending(),
			'print'  => '',
		);
	}

	/**
	 * A deck's line as an order keeps it, the graphic placed at the deck's centre and unturned, at 300 pixels an inch.
	 *
	 * @param string $token  The graphic's token.
	 * @param int    $kit    The kit.
	 * @param int    $deck   The deck.
	 * @param int    $width  The deck's width in micrometres, the graphic's too.
	 * @param int    $height The deck's length in micrometres.
	 * @param Review $review The line's review.
	 * @param string $print  The print file's name, or empty.
	 * @return array{line: GraphicLine, review: Review, print: string}
	 */
	public static function line( string $token, int $kit, int $deck, int $width, int $height, Review $review, string $print = '' ): array {
		return array(
			'line'   => new GraphicLine( $token, $kit, $deck, new Placement( 0, 0, $width, 0 ), 300, $width, $height ),
			'review' => $review,
			'print'  => $print,
		);
	}

	/**
	 * The first four rows of a graphic's export item, as name and value.
	 *
	 * @param array<string, mixed> $item The export's item.
	 * @return list<array{string, string}>
	 */
	public static function facts( array $item ): array {
		return array_map( static fn( array $row ): array => array( $row['name'], $row['value'] ), array_slice( $item['data'], 0, 4 ) );
	}

	/**
	 * Those rows for the fixture's PNG, 2,700 by 9,900 pixels and 2 KB, under the file name given.
	 *
	 * @param string $file The file's name in the export.
	 * @return list<array{string, string}>
	 */
	public static function pngFacts( string $file ): array {
		return array(
			array( 'File in this export', 'uploaded-graphics/' . $file ),
			array( 'Type', 'image/png' ),
			array( 'Size in pixels', '2,700 by 9,900' ),
			array( 'File size', '2 KB' ),
		);
	}

	/**
	 * A waiting review approved, held to be one: a transition the review refuses fails the test rather than reading
	 * as waiting (the 1.11.0 release audit's ALL-K-7).
	 *
	 * @param int                    $by Who approves it.
	 * @param DateTimeImmutable|null $at When, a fixed moment unless given.
	 */
	public static function approved( int $by = 3, ?DateTimeImmutable $at = null ): Review {
		$review = Review::pending()->approve( $by, $at ?? new DateTimeImmutable( '@1800000000' ) );
		Assert::assertNotNull( $review, 'a waiting review is approved' );
		return $review;
	}

	/**
	 * A waiting review refused, held to be one (ALL-K-7).
	 *
	 * @param string                 $reason   Why.
	 * @param int                    $by       Who refuses it.
	 * @param DateTimeImmutable|null $at       When, a fixed moment unless given.
	 * @param bool                   $refunded Whether the deck was refunded.
	 */
	public static function refused( string $reason = 'No', int $by = 3, ?DateTimeImmutable $at = null, bool $refunded = true ): Review {
		$review = Review::pending()->refuse( $reason, $by, $at ?? new DateTimeImmutable( '@1800000000' ), $refunded );
		Assert::assertNotNull( $review, 'a waiting review is refused' );
		return $review;
	}
}
