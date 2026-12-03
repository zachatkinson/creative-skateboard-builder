<?php
/**
 * A form control's ties to its words, printed inside its tag: `aria-describedby` to its note and its problem where
 * it has either, and `aria-invalid` where the server refused its value (the 1.6.0 audit's S6-5, D-1218). Every admin
 * form's controls print them here, so a control is tied to its words one way.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var string $cbuild_describes The IDs of the control's note and problem, a space between them; empty for none.
 * @var bool   $cbuild_invalid   Whether the server refused the control's value.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( '' !== $cbuild_describes ) : ?>
	aria-describedby="<?php echo esc_attr( $cbuild_describes ); ?>"
<?php endif; ?>
<?php if ( $cbuild_invalid ) : ?>
	aria-invalid="true"
<?php endif; ?>
