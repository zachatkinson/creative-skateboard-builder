<?php
/**
 * How many graphics no order holds the site keeps, against how many it may.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The count the site's limit is held against (`graphic_site_count`, D-2220), read so the shop sees it coming: room
 * below four fifths of the limit, near from four fifths, full at the limit, when every upload that replaces none is
 * refused (Cowork's 1.9.0 review, #297, D-2732). Four fifths is the 80 % at which AWS Trusted Advisor's service limit
 * checks turn yellow, red at 100 %, and the threshold Google Cloud's quota guides alert at; as a share it scales with
 * the limit, two left at the least, 10, and 40 at the default, 200.
 *
 * @since 1.10.0
 */
final readonly class SiteCount {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param int $held  How many graphics no order holds the site keeps now.
	 * @param int $limit How many it may keep.
	 */
	public function __construct( public int $held, public int $limit ) {}

	/**
	 * Where the count stands.
	 *
	 * @since 1.10.0
	 */
	public function state(): SiteCountState {
		if ( $this->held >= $this->limit ) {
			return SiteCountState::Full;
		}
		return $this->held * 5 >= $this->limit * 4 ? SiteCountState::Near : SiteCountState::Room;
	}
}
