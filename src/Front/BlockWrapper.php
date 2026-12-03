<?php
/**
 * The builder block's root, with the classes and style WordPress gives the block (C-81, D-1284).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_HTML_Tag_Processor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The builder block's root, with the classes and style WordPress gives the block.
 *
 * @since 1.7.0
 */
final class BlockWrapper {

	/**
	 * The builder with the block's own classes and style on its root: its alignment, full unless the editor chose
	 * otherwise, its spacing, colours and font size, as WordPress gives every block that supports them
	 * (`get_block_wrapper_attributes()`, wp-includes/class-wp-block-supports.php:203; D-283). Until 1.0.0 they were
	 * left off.
	 *
	 * @param string $html The builder.
	 */
	public static function wrap( string $html ): string {
		$given = new WP_HTML_Tag_Processor( '<div ' . get_block_wrapper_attributes() . '>' );
		$root  = new WP_HTML_Tag_Processor( $html );
		if ( ! $given->next_tag() || ! $root->next_tag( array( 'class_name' => 'cbuild' ) ) ) {
			return $html;
		}
		foreach ( $given->class_list() as $name ) {
			$root->add_class( $name );
		}
		$style = Cast::str( $given->get_attribute( 'style' ) );
		if ( '' !== $style ) {
			$root->set_attribute( 'style', trim( Cast::str( $root->get_attribute( 'style' ) ) . ';' . $style, ';' ) );
		}
		return $root->get_updated_html();
	}
}
