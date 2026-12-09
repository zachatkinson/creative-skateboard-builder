<?php
/**
 * A shopper's graphic, as kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use DateTimeImmutable;

/**
 * What the plugin keeps of an upload (spec: Your own graphic, Storage): its token, owner, type, pixels, bytes and when
 * it came, and the order that holds it, if one does. The file itself is the re-encoded image, named by the token, with a
 * display copy beside it (`GraphicFile`).
 *
 * @since 1.9.0
 */
final readonly class Graphic {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param string             $token    Its token (`GraphicToken`).
	 * @param string             $owner    Its owner's key (`GraphicOwner`).
	 * @param GraphicType        $type     The type it was saved as.
	 * @param int                $width    Its width in pixels.
	 * @param int                $height   Its height in pixels.
	 * @param int                $bytes    The saved file's size.
	 * @param DateTimeImmutable  $uploaded When it came, in UTC.
	 * @param int                $order    The order that holds it, or 0: from 1.10.0 the first of `$orders`.
	 * @param list<int>          $orders   From 1.10.0, every order still going that holds it (D-2507); empty where none
	 *                                     does, or where it was kept before 1.10.0, when `$order` alone was.
	 * @param ?DateTimeImmutable $released From 1.10.0, when the last order holding it let it go, by its end or a refusal
	 *                                    (D-2448, D-2496), in UTC; null where none has.
	 */
	public function __construct( public string $token, public string $owner, public GraphicType $type, public int $width, public int $height, public int $bytes, public DateTimeImmutable $uploaded, public int $order, public array $orders = array(), public ?DateTimeImmutable $released = null ) {}

	/**
	 * Whether an order holds it.
	 *
	 * @since 1.9.0
	 */
	public function ordered(): bool {
		return $this->order > 0;
	}

	/**
	 * Its file's name in the private folder: the token and the type's ending, nothing from the request.
	 *
	 * @since 1.9.0
	 */
	public function fileName(): string {
		return GraphicFile::printed( $this->token, $this->type );
	}

	/**
	 * Its display copy's names in the private folder, by the type each is (PERF-3, D-2297): one of them is there, or
	 * none where the copy could not be saved.
	 *
	 * @since 1.9.0
	 *
	 * @return array<string, string>
	 */
	public function views(): array {
		return GraphicFile::views( $this->token, $this->type );
	}

	/**
	 * Every name its files may have: the print file's, then the display copy's. A path that deletes a graphic deletes
	 * each (PERF-3, D-2297).
	 *
	 * @since 1.9.0
	 *
	 * @return list<string>
	 */
	public function files(): array {
		return GraphicFile::all( $this->token, $this->type );
	}
}
