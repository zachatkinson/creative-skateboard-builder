<?php
/**
 * A shopper's own graphic as the deck's cart and order line carry it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * What the deck's own line keeps of the graphic on it, from the cart to the print file (D-2205): the graphic's token,
 * the kit and the deck, the placement, its resolution at that size, and the deck's width and length, so that a deck
 * changed in the catalogue later prints as it was ordered.
 *
 * @since 1.10.0
 */
final readonly class GraphicLine {

	/**
	 * The fewest micrometres a deck's width or length may be: 1 in.
	 */
	private const int LEAST = ArtSize::INCH;

	/**
	 * The most truck holes a line keeps; more are read as none.
	 */
	private const int MOST_HOLES = 16;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param string                $token     The graphic's token.
	 * @param int                   $kit       The kit product's ID.
	 * @param int                   $deck      The deck's part ID.
	 * @param Placement             $placement The placement, checked on the deck.
	 * @param int                   $dpi       Its resolution at that size.
	 * @param int                   $width     The deck's width, rail to rail, in micrometres.
	 * @param int                   $length    Its length, nose to tail.
	 * @param list<array{int, int}> $holes Its truck holes as sold, across and along from its middle, which staff's
	 *                                     proof draws as the shopper's did (walkthrough D-8, D-2827).
	 */
	public function __construct( public string $token, public int $kit, public int $deck, public Placement $placement, public int $dpi, public int $width, public int $length, public array $holes = array() ) {}

	/**
	 * The line of a graphic placed on a deck.
	 *
	 * @since 1.10.0
	 *
	 * @param int       $kit    The kit product's ID.
	 * @param int       $deck   The deck's part ID.
	 * @param string    $token  The graphic's token.
	 * @param PlacedArt $placed The placement, checked.
	 * @param DeckSize  $size   The deck.
	 */
	public static function of( int $kit, int $deck, string $token, PlacedArt $placed, DeckSize $size ): self {
		return new self( $token, $kit, $deck, $placed->placement, $placed->dpi, $size->width, $size->length, $size->holes );
	}

	/**
	 * A line as stored, or null where any of it is wrong.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $stored The stored array.
	 */
	public static function read( mixed $stored ): ?self {
		if ( ! is_array( $stored ) ) {
			return null;
		}
		$token     = $stored['token'] ?? null;
		$placement = Placement::read( $stored['at'] ?? null );
		$whole     = array();
		foreach ( array( 'kit', 'deck', 'dpi', 'width', 'length' ) as $key ) {
			$value = $stored[ $key ] ?? null;
			if ( ! is_int( $value ) || $value < 1 ) {
				return null;
			}
			$whole[ $key ] = $value;
		}
		if ( ! is_string( $token ) || ! GraphicToken::is( $token ) || null === $placement || $whole['width'] < self::LEAST || $whole['length'] < self::LEAST ) {
			return null;
		}
		return new self( $token, $whole['kit'], $whole['deck'], $placement, $whole['dpi'], $whole['width'], $whole['length'], self::holes( $stored['holes'] ?? null ) );
	}

	/**
	 * The holes as stored: a list of pairs of whole numbers, at most `MOST_HOLES`; none where any of it is wrong, or
	 * for a line kept before them.
	 *
	 * @param mixed $stored The stored list.
	 * @return list<array{int, int}>
	 */
	private static function holes( mixed $stored ): array {
		if ( ! is_array( $stored ) || ! array_is_list( $stored ) || count( $stored ) > self::MOST_HOLES ) {
			return array();
		}
		$holes = array();
		foreach ( $stored as $hole ) {
			if ( ! is_array( $hole ) || ! array_is_list( $hole ) || 2 !== count( $hole ) || ! is_int( $hole[0] ) || ! is_int( $hole[1] ) ) {
				return array();
			}
			$holes[] = array( $hole[0], $hole[1] );
		}
		return $holes;
	}

	/**
	 * The deck, as the line keeps it, with its truck holes as sold, so staff's proof draws them as the shopper's did
	 * (walkthrough D-8, D-2827).
	 *
	 * @since 1.10.0
	 *
	 * @param int $reach How far the bleed reaches past the cut line, in micrometres: the shop's, for staff's proof
	 *                   (D-2511); 1/8 in where not given.
	 */
	public function size( int $reach = DeckSize::BLEED ): DeckSize {
		return new DeckSize( $this->width, $this->length, $this->holes, $reach );
	}

	/**
	 * As it is stored.
	 *
	 * @since 1.10.0
	 *
	 * @return array{token: string, kit: int, deck: int, at: string, dpi: int, width: int, length: int, holes: list<array{int, int}>}
	 */
	public function toArray(): array {
		return array(
			'token'  => $this->token,
			'kit'    => $this->kit,
			'deck'   => $this->deck,
			'at'     => $this->placement->written(),
			'dpi'    => $this->dpi,
			'width'  => $this->width,
			'length' => $this->length,
			'holes'  => $this->holes,
		);
	}
}
