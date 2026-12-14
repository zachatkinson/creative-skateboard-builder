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
 * The types a shop takes, the most bytes and pixels a file may have, how many graphics one shopper keeps (an account,
 * or a visitor's session), how many one address may upload in an hour and how many no order holds the site keeps (spec:
 * Your own graphic, Uploads (A1)). JPEG and PNG, 25 MB, 50 megapixels, five, 30 an hour and 200 by default (D-2079,
 * D-2220; the bytes and the pixels from 1.10.0, the owner's, D-3080). Each limit but the types is a setting, and `cbuild_graphic_limits` answers last: it may narrow the types and
 * set each limit within its range, never add a type. A file is held to them before it is decoded, from its size and its
 * header alone.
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
	public const string HOURLY_KEY = 'graphic_hourly';
	public const string SITE_KEY   = 'graphic_site_count';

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
	public const int MEGABYTES_DEFAULT  = 25;
	public const int MEGABYTES_MIN      = 1;
	public const int MEGABYTES_MAX      = 50;
	public const int MEGAPIXELS_DEFAULT = 50;
	public const int MEGAPIXELS_MIN     = 1;
	public const int MEGAPIXELS_MAX     = 100;
	public const int COUNT_DEFAULT      = 5;
	public const int COUNT_MIN          = 1;
	public const int COUNT_MAX          = 20;
	public const int HOURLY_DEFAULT     = 30;
	public const int HOURLY_MIN         = 1;
	public const int HOURLY_MAX         = 500;
	public const int SITE_DEFAULT       = 200;
	public const int SITE_MIN           = 10;
	public const int SITE_MAX           = 10000;

	/**
	 * Constructor.
	 *
	 * @param list<GraphicType> $types  The types the shop takes.
	 * @param int               $bytes  The most bytes a file may have.
	 * @param int               $pixels The most pixels its header may claim.
	 * @param int               $count  How many graphics one shopper keeps: an account, or a visitor's session.
	 * @param int               $hourly How many graphics one address may upload in an hour.
	 * @param int               $site   How many graphics no order holds the site keeps.
	 * @param int|null          $memory The most pixels the request's memory leaves room for, where it is fewer than
	 *                                  `$pixels` (`inMemory()`, D-2238); null where the memory does not hold the cap.
	 */
	private function __construct( public array $types, public int $bytes, public int $pixels, public int $count, public int $hourly, public int $site, public ?int $memory = null ) {}

	/**
	 * From the settings.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		// Each setting in its range or its default, by `GraphicSettings`' one table (COH-11, D-2294).
		$values = GraphicSettings::read( $stored )->values;
		return new self(
			GraphicType::cases(),
			$values[ self::BYTES_KEY ] * self::MEGABYTE,
			$values[ self::PIXELS_KEY ] * self::MEGAPIXEL,
			$values[ self::COUNT_KEY ],
			$values[ self::HOURLY_KEY ],
			$values[ self::SITE_KEY ]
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
			self::whole( $answer['count'] ?? null, self::COUNT_MIN, self::COUNT_MAX ) ?? $this->count,
			self::whole( $answer['hourly'] ?? null, self::HOURLY_MIN, self::HOURLY_MAX ) ?? $this->hourly,
			self::whole( $answer['site'] ?? null, self::SITE_MIN, self::SITE_MAX ) ?? $this->site,
			$this->memory
		);
	}

	/**
	 * The same, with no more bytes than the host takes in one upload: a shop's setting above the host's limit would be a
	 * promise PHP breaks before the plugin sees the file, so the words name the host's (audit #4, spec review S2,
	 * D-2222). A host that names no limit (0 or less) leaves the setting.
	 *
	 * @since 1.9.0
	 *
	 * @param int $host The most bytes the host takes in one upload: WordPress's `wp_max_upload_size()`.
	 */
	public function within( int $host ): self {
		return $host > 0 && $host < $this->bytes ? new self( $this->types, $host, $this->pixels, $this->count, $this->hourly, $this->site, $this->memory ) : $this;
	}

	/**
	 * The same, with no more pixels than the request's memory leaves room for, where that is fewer than the setting's:
	 * GD's, from `GdMemory::pixels()` (D-2238). Null, as under Imagick or with no memory limit, leaves the setting.
	 *
	 * @since 1.9.0
	 *
	 * @param int|null $room The most pixels the memory takes, or null.
	 */
	public function inMemory( ?int $room ): self {
		return null !== $room && $room < $this->pixels ? new self( $this->types, $this->bytes, $this->pixels, $this->count, $this->hourly, $this->site, $room ) : $this;
	}

	/**
	 * The most pixels an image may have here: the setting's, or fewer where the memory holds it (D-2238).
	 *
	 * @since 1.9.0
	 */
	public function most(): int {
		return $this->memory ?? $this->pixels;
	}

	/**
	 * Whether the memory holds the pixels below a megapixel, too few to name as the shop's size (D-2240).
	 *
	 * @since 1.9.0
	 */
	public function starved(): bool {
		return null !== $this->memory && $this->memory < GdMemory::FLOOR;
	}

	/**
	 * As `cbuild_graphic_limits` is given them.
	 *
	 * @since 1.9.0
	 *
	 * @return array{types: list<string>, bytes: int, pixels: int, count: int, hourly: int, site: int}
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
			'hourly' => $this->hourly,
			'site'   => $this->site,
		);
	}

	/**
	 * Whether the site keeps as many graphics no order holds as it may, so a new one that replaces none is refused.
	 *
	 * @since 1.9.0
	 *
	 * @param int $unordered How many graphics no order holds the site keeps now.
	 */
	public function siteFull( int $unordered ): bool {
		// One rule with the settings' count, which says Full by it too (the lane audit's should-fix 4, D-2742).
		return SiteCountState::Full === ( new SiteCount( $unordered, $this->site ) )->state();
	}

	/**
	 * Whether the site keeps more graphics no order holds than it may, counted with a new one already recorded, so the
	 * new one is taken back out (SEC-4, D-2298).
	 *
	 * @since 1.9.0
	 *
	 * @param int $unordered How many graphics no order holds the site keeps, the new one among them.
	 */
	public function pastSite( int $unordered ): bool {
		return $unordered > $this->site;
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
		if ( $header->width * $header->height > $this->most() ) {
			return $this->starved() ? UploadRefusal::MemoryShort : UploadRefusal::Memory;
		}
		return $type;
	}
}
