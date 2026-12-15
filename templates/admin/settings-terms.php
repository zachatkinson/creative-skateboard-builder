<?php
/**
 * One group of the shop's terms, at WooCommerce > Settings > Builder: a row of WooCommerce's settings table for each
 * field, its label in the heading cell and its note and its problem beside the control.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array<string, mixed>> $rows The fields: `id`, `name`, `label`, `type` (`text`, `select`, `checkbox` or
 *                                       `textarea`), `value`, `note`, `problem`, and where it has them `capped`
 *                                       (what the site's upload limit holds it to, D-2486), `kept` (how many
 *                                       graphics the site keeps, D-2732), `options`, `max`, `mode` and, from 1.11.0, `placeholder` (#353, D-3274).
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( $rows as $cbuild_row ) :
	$cbuild_id        = is_string( $cbuild_row['id'] ) ? $cbuild_row['id'] : '';
	$cbuild_name      = is_string( $cbuild_row['name'] ) ? $cbuild_row['name'] : '';
	$cbuild_label     = is_string( $cbuild_row['label'] ) ? $cbuild_row['label'] : '';
	$cbuild_value     = is_string( $cbuild_row['value'] ) ? $cbuild_row['value'] : '';
	$cbuild_note      = is_string( $cbuild_row['note'] ) ? $cbuild_row['note'] : '';
	$cbuild_problem   = is_string( $cbuild_row['problem'] ) ? $cbuild_row['problem'] : '';
	$cbuild_capped    = is_string( $cbuild_row['capped'] ?? null ) ? $cbuild_row['capped'] : '';
	$cbuild_kept      = is_string( $cbuild_row['kept'] ?? null ) ? $cbuild_row['kept'] : '';
	$cbuild_max       = is_int( $cbuild_row['max'] ?? null ) ? $cbuild_row['max'] : 0;
	$cbuild_holder    = is_string( $cbuild_row['placeholder'] ?? null ) ? $cbuild_row['placeholder'] : '';
	$cbuild_options   = is_array( $cbuild_row['options'] ?? null ) ? $cbuild_row['options'] : array();
	$cbuild_describes = \CreativeBranding\SkateboardBuilder\Admin\Described::by( '' !== $cbuild_note ? $cbuild_id . '-note' : '', '' !== $cbuild_kept ? $cbuild_id . '-kept' : '', '' !== $cbuild_capped ? $cbuild_id . '-capped' : '', '' !== $cbuild_problem ? $cbuild_id . '-problem' : '' );
	?>
	<tr>
		<th scope="row" class="titledesc"><label for="<?php echo esc_attr( $cbuild_id ); ?>"><?php echo esc_html( $cbuild_label ); ?></label></th>
		<td class="forminp">
			<?php if ( 'select' === $cbuild_row['type'] ) : ?>
				<select
					id="<?php echo esc_attr( $cbuild_id ); ?>"
					name="<?php echo esc_attr( $cbuild_name ); ?>"
					<?php
					$cbuild_invalid = '' !== $cbuild_problem;
					require __DIR__ . '/field.php';
					?>
				>
					<?php foreach ( $cbuild_options as $cbuild_key => $cbuild_option ) : ?>
						<option value="<?php echo esc_attr( (string) $cbuild_key ); ?>" <?php selected( $cbuild_value, (string) $cbuild_key ); ?>><?php echo esc_html( is_string( $cbuild_option ) ? $cbuild_option : '' ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'checkbox' === $cbuild_row['type'] ) : ?>
				<input
					type="checkbox"
					id="<?php echo esc_attr( $cbuild_id ); ?>"
					name="<?php echo esc_attr( $cbuild_name ); ?>"
					value="1"
					<?php
					checked( '' !== $cbuild_value );
					$cbuild_invalid = '' !== $cbuild_problem;
					require __DIR__ . '/field.php';
					?>
				/>
			<?php elseif ( 'textarea' === $cbuild_row['type'] ) : ?>
				<textarea
					id="<?php echo esc_attr( $cbuild_id ); ?>"
					name="<?php echo esc_attr( $cbuild_name ); ?>"
					class="large-text"
					rows="4"
					<?php if ( $cbuild_max > 0 ) : ?>
						maxlength="<?php echo esc_attr( (string) $cbuild_max ); ?>"
					<?php endif; ?>
					<?php if ( '' !== $cbuild_holder ) : ?>
						placeholder="<?php echo esc_attr( $cbuild_holder ); ?>"
					<?php endif; ?>
					<?php
					$cbuild_invalid = '' !== $cbuild_problem;
					require __DIR__ . '/field.php';
					?>
				><?php echo esc_textarea( $cbuild_value ); ?></textarea>
			<?php else : ?>
				<input
					type="text"
					id="<?php echo esc_attr( $cbuild_id ); ?>"
					name="<?php echo esc_attr( $cbuild_name ); ?>"
					value="<?php echo esc_attr( $cbuild_value ); ?>"
					class="regular-text"
					autocomplete="off"
					<?php if ( $cbuild_max > 0 ) : ?>
						maxlength="<?php echo esc_attr( (string) $cbuild_max ); ?>"
					<?php endif; ?>
					<?php if ( in_array( $cbuild_row['mode'] ?? '', array( 'numeric', 'decimal' ), true ) ) : ?>
						inputmode="<?php echo esc_attr( (string) $cbuild_row['mode'] ); ?>"
					<?php endif; ?>
					<?php
					$cbuild_invalid = '' !== $cbuild_problem;
					require __DIR__ . '/field.php';
					?>
				/>
			<?php endif; ?>
			<?php if ( '' !== $cbuild_note ) : ?>
				<p class="description" id="<?php echo esc_attr( $cbuild_id ); ?>-note"><?php echo esc_html( $cbuild_note ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $cbuild_kept ) : ?>
				<p class="description" id="<?php echo esc_attr( $cbuild_id ); ?>-kept"><?php echo esc_html( $cbuild_kept ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $cbuild_capped ) : ?>
				<div class="notice notice-warning inline" id="<?php echo esc_attr( $cbuild_id ); ?>-capped"><p><?php echo esc_html( $cbuild_capped ); ?></p></div>
			<?php endif; ?>
			<?php if ( '' !== $cbuild_problem ) : ?>
				<div class="notice notice-error inline" id="<?php echo esc_attr( $cbuild_id ); ?>-problem"><p><?php echo esc_html( $cbuild_problem ); ?></p></div>
			<?php endif; ?>
		</td>
	</tr>
<?php endforeach; ?>
