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
	private const int LEAST = 25400;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param string    $token     The graphic's token.
	 * @param int       $kit       The kit product's ID.
	 * @param int       $deck      The deck's part ID.
	 * @param Placement $placement The placement, checked on the deck.
	 * @param int       $dpi       Its resolution at that size.
	 * @param int       $width     The deck's width, rail to rail, in micrometres.
	 * @param int       $length    Its length, nose to tail.
	 */
	public function __construct( public string $token, public int $kit, public int $deck, public Placement $placement, public int $dpi, public int $width, public int $length ) {}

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
		return new self( $token, $kit, $deck, $placed->placement, $placed->dpi, $size->width, $size->length );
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
		return new self( $token, $whole['kit'], $whole['deck'], $placement, $whole['dpi'], $whole['width'], $whole['length'] );
	}

	/**
	 * The deck, as the line keeps it: no holes, which the print file has no need of.
	 *
	 * @since 1.10.0
	 *
	 * @param int $reach How far the bleed reaches past the cut line, in micrometres: the shop's, for staff's proof
	 *                   (D-2511); 1/8 in where not given.
	 */
	public function size( int $reach = DeckSize::BLEED ): DeckSize {
		return new DeckSize( $this->width, $this->length, array(), $reach );
	}

	/**
	 * As it is stored.
	 *
	 * @since 1.10.0
	 *
	 * @return array{token: string, kit: int, deck: int, at: string, dpi: int, width: int, length: int}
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
		);
	}
}
