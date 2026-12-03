<?php
/**
 * A card's head, in its label (the 1.6.0 audit's S6-4): the part's photo, its brand, its name and its look, bound to
 * `context.option`. The step's cards and the sold-out fold's share it; the fold's card is a deliberate subset after it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<img class="cbuild-card__photo" alt="" loading="lazy" decoding="async" data-wp-class--cbuild-card__photo--drawn="context.option.drawn" data-wp-bind--hidden="!context.option.hasImage" data-wp-bind--src="context.option.src" data-wp-bind--srcset="context.option.srcset" data-wp-bind--sizes="context.option.sizes" data-wp-bind--width="context.option.width" data-wp-bind--height="context.option.height">
<span class="cbuild-card__brand" data-wp-bind--id="context.option.brandId" data-wp-bind--hidden="!context.option.hasBrand" data-wp-text="context.option.brand"></span>
<span class="cbuild-card__name" data-wp-text="context.option.name"></span>
<span class="cbuild-card__look" data-wp-bind--hidden="!context.option.hasLook" data-wp-text="context.option.look"></span>
