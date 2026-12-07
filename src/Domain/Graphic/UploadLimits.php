<?php
/**
 * The shop's limits on a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function in_array;
use function is_array;
use function is_int;
use function is_string;

/**
 * The types a shop takes, the most bytes and pixels a file may have, and how many graphics one session keeps (spec:
 * Your own graphic, Uploads (A1)). JPEG and PNG, 10 MB, 30 megapixels and five by default (D-2079). Each limit but the
 * types is a setting, and `cbuild_graphic_limits` answers last: it may narrow the types and set each limit within its
 * range, never add a type. A file is held to them before it is decoded, from its size and its header alone.
 *
 * @since 1.9.0
 */
final readonly class UploadLimits {

	/**
	 * The settings' keys.
	 *
	 * @since 1.9.0
	 */
	public const string BYTES_KEY  = 'graphic_megabytes';
	public const string PIXELS_KEY = 'graphic_megapixels';
	public const string COUNT_KEY  = 'graphic_count';

	/**
	 * A megabyte, as WordPress's own sizes count it, and a megapixel.
	 *
	 * @since 1.9.0
	 */
	public const int MEGABYTE  = 1048576;
	public const int MEGAPIXEL = 1000000;

	/**
	 * Each setting's default, least and most.
	 *
	 * @since 1.9.0
	 */
	public const int MEGABYTES_DEFAULT  = 10;
	public const int MEGABYTES_MIN      = 1;
	public const int MEGABYTES_MAX      = 50;
	public const int MEGAPIXELS_DEFAULT = 30;
	public const int MEGAPIXELS_MIN     = 1;
	public const int MEGAPIXELS_MAX     = 100;
	public const int COUNT_DEFAULT      = 5;
	public const int COUNT_MIN          = 1;
	public const int COUNT_MAX          = 20;

	/**
	 * Constructor.
	 *
	 * @param list<GraphicType> $types  The types the shop takes.
	 * @param int               $bytes  The most bytes a file may have.
	 * @param int               $pixels The most pixels its header may claim.
	 * @param int               $count  How many graphics a session keeps.
	 */
	private function __construct( public array $types, public int $bytes, public int $pixels, public int $count ) {}

	/**
	 * From the settings.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		$stored = is_array( $stored ) ? $stored : array();
		return new self(
			GraphicType::cases(),
			( self::whole( $stored[ self::BYTES_KEY ] ?? null, self::MEGABYTES_MIN, self::MEGABYTES_MAX ) ?? self::MEGABYTES_DEFAULT ) * self::MEGABYTE,
			( self::whole( $stored[ self::PIXELS_KEY ] ?? null, self::MEGAPIXELS_MIN, self::MEGAPIXELS_MAX ) ?? self::MEGAPIXELS_DEFAULT ) * self::MEGAPIXEL,
			self::whole( $stored[ self::COUNT_KEY ] ?? null, self::COUNT_MIN, self::COUNT_MAX ) ?? self::COUNT_DEFAULT
		);
	}

	/**
	 * A whole number within a range, or null.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $value The value.
	 * @param int   $least The least it may be.
	 * @param int   $most  The most it may be.
	 */
	public static function whole( mixed $value, int $least, int $most ): ?int {
		return is_int( $value ) && $value >= $least && $value <= $most ? $value : null;
	}

	/**
	 * The same, with what `cbuild_graphic_limits` answered: each part of the answer that is not a limit keeps this one's.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $answer The filter's answer, shaped as `toArray()`.
	 */
	public function filtered( mixed $answer ): self {
		$answer = is_array( $answer ) ? $answer : array();
		$types  = array();
		foreach ( is_array( $answer['types'] ?? null ) ? $answer['types'] : array() as $name ) {
			$type = is_string( $name ) ? GraphicType::tryFrom( $name ) : null;
			if ( null !== $type && ! in_array( $type, $types, true ) ) {
				$types[] = $type;
			}
		}
		return new self(
			array() === $types ? $this->types : $types,
			self::whole( $answer['bytes'] ?? null, 1, self::MEGABYTES_MAX * self::MEGABYTE ) ?? $this->bytes,
			self::whole( $answer['pixels'] ?? null, 1, self::MEGAPIXELS_MAX * self::MEGAPIXEL ) ?? $this->pixels,
			self::whole( $answer['count'] ?? null, self::COUNT_MIN, self::COUNT_MAX ) ?? $this->count
		);
	}

	/**
	 * As `cbuild_graphic_limits` is given them.
	 *
	 * @since 1.9.0
	 *
	 * @return array{types: list<string>, bytes: int, pixels: int, count: int}
	 */
	public function toArray(): array {
		$types = array();
		foreach ( $this->types as $type ) {
			$types[] = $type->value;
		}
		return array(
			'types'  => $types,
			'bytes'  => $this->bytes,
			'pixels' => $this->pixels,
			'count'  => $this->count,
		);
	}

	/**
	 * The type of a file within every limit, from its size and what its header says. The size comes first, as the
	 * cheapest; the pixels last, so a header that claims too many is refused before anything is decoded.
	 *
	 * @since 1.9.0
	 *
	 * @param int           $bytes  The file's size.
	 * @param GraphicHeader $header What its content and header say.
	 * @throws GraphicRefused Where it is refused, with the reason.
	 */
	public function accepted( int $bytes, GraphicHeader $header ): GraphicType {
		$checked = $this->checked( $bytes, $header );
		if ( $checked instanceof UploadRefusal ) {
			// Made apart from the throw: Plugin Check reads an argument to `throw` as output to be escaped.
			$refused = GraphicRefused::because( $checked );
			throw $refused;
		}
		return $checked;
	}

	/**
	 * The type an upload's content is, or why it is refused, the cheapest check first.
	 *
	 * @param int           $bytes  The file's size.
	 * @param GraphicHeader $header What its content and header say.
	 */
	private function checked( int $bytes, GraphicHeader $header ): GraphicType|UploadRefusal {
		$type = $header->type;
		if ( $bytes <= 0 ) {
			return UploadRefusal::Missing;
		}
		if ( $bytes > $this->bytes ) {
			return UploadRefusal::Bytes;
		}
		if ( ! in_array( $type, $this->types, true ) ) {
			return UploadRefusal::Type;
		}
		if ( $header->width <= 0 || $header->height <= 0 ) {
			return UploadRefusal::Unreadable;
		}
		if ( $header->width * $header->height > $this->pixels ) {
			return UploadRefusal::Pixels;
		}
		return $type;
	}
}
