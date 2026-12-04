<?php
/**
 * The hidden fields a form carries (the 1.6.0 audit's S6-17): for each list in `$cbuild_carry`, a path in the store's
 * state or a context, a hidden input for each of its fields' name and value. One partial, so every form of the builder
 * carries its fields alike.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<string> $cbuild_carry The lists of fields, each a path the Interactivity API reads.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

foreach ( $cbuild_carry as $cbuild_fields ) :
	?>
	<template data-wp-each--field="<?php echo esc_attr( $cbuild_fields ); ?>">
		<input type="hidden" data-wp-bind--name="context.field.name" data-wp-bind--value="context.field.value">
	</template>
	<?php
endforeach;
