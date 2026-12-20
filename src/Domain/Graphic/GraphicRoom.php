<?php
/**
 * Whether a session has room for another graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * A session keeps at most the shop's count of graphics, five by default; another replaces the oldest no order holds
 * (spec: Your own graphic, Rate). Where an order holds every one, the upload is refused.
 *
 * No method is left: 1.11.0's container still builds the class (`services.json`), so it stays, empty, until 1.13.0
 * (D-3686, D-3743).
 *
 * @since 1.9.0
 */
final class GraphicRoom {
}
