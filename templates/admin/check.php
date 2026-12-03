<?php
/**
 * WooCommerce > Builder, Catalogue check.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{label: string, url: string, current: bool}>               $tabs  The page's tabs.
 * @var bool                                                                 $ran   Whether the check ran in this request.
 * @var int                                                                  $count  How many things it found that keep a part out, or offer it by the wrong figure.
 * @var list<array{kit: string, about: string, link: string, says: string, part: int}> $rows   Those, as far as the page lists.
 * @var int                                                                  $more   How many of those it does not list.
 * @var int                                                                  $unlaid How many parts the picture draws have no layer image.
 * @var list<array{kit: string, about: string, link: string, says: string, part: int}> $bare   Where each is offered, as far as the page lists (D-211).
 * @var int                                                                  $past   How many of those it does not list.
 * @var list<array{kit: string, about: string, link: string, says: string, part: int}> $alike  Variations that share a card, as far as the page lists (D-281).
 * @var int                                                                  $beyond How many of those it does not list.
 * @var list<array{kit: string, about: string, link: string, says: string, part: int}> $scene  Sizes only the 3D view assumes, as far as the page lists (D-532).
 * @var int                                                                  $drawn  How many of those it does not list.
 * @var list<array{kit: string, about: string, link: string, says: string, part: int}> $kept   Parts the shop keeps out of the builder, as far as the page lists (#116).
 * @var int                                                                  $aside  How many of those it does not list.
 * @var bool                                                                 $none  Whether the shop has no kit yet.
 * @var string                                                               $nonce The form's nonce action.
 * @var string                                                               $back  The tab's own address.
 * @var bool                                                                 $asked Whether a reindex was asked for in this request.
 * @var string                                                               $when  When the findings shown were made, as a sentence, or ''.
 * @var bool                                                                 $stale Whether they are the last run's and the catalogue changed since (D-790).
 * @var int                                                                  $others How many of the table's rows its Kind filter leaves out as it opens.
 * @var int|null                                                             $offered How many parts this request offered again, or null.
 * @var int                                                                  $left  How many parts picked this request left for the next press (D-803).
 * @var int                                                                  $most  The most parts one press offers again.
 * @var string                                                               $elsewhere The other host the 3D view's images are on, or ''.
 * @var string                                                               $offer The id of the button that offers the parts picked again.
 * @var \CreativeBranding\SkateboardBuilder\Admin\Form\Table|null             $table The kit's table of every finding, or null with none.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<?php
	// The check runs from the header's button, a form posted with its nonce: the page's first form, which holds the
	// nonce field's id (D-1020).
	$cbuild_header = array(
		'title'    => __( 'Builder', 'creative-skateboard-builder' ),
		'sentence' => __( 'Finds what keeps a part out of the builder: sources that disagree about a part, values that cannot be read, and background work that failed. It reads every part and changes nothing. It also lists, apart, the parts the picture draws that have no layer image.', 'creative-skateboard-builder' ),
		'crumbs'   => array(),
		'tabs'     => $tabs,
		'action'   => array(
			'label' => $ran ? __( 'Run the check again', 'creative-skateboard-builder' ) : __( 'Run the check', 'creative-skateboard-builder' ),
			'post'  => $back,
			'nonce' => $nonce,
			'do'    => 'check',
		),
	);
	require __DIR__ . '/builder-header.php';
	?>
	<?php if ( $none ) : ?>
		<p><?php esc_html_e( 'The shop has no kit yet. Once it has one, the check also lists each kit\'s parts that lack a spec, presets that no longer fit and slots with nothing in stock.', 'creative-skateboard-builder' ); ?></p>
	<?php endif; ?>

	<?php if ( '' !== $elsewhere ) : ?>
		<div class="notice notice-info inline">
			<p>
				<?php
				/* translators: %s: a host name, such as cdn.example.com. */
				echo esc_html( sprintf( __( 'The 3D view\'s images are on another host, %s. The view draws them, on the page and at real size, only where that host allows this shop to, and draws each part in its colour where it does not.', 'creative-skateboard-builder' ), $elsewhere ) );
				?>
			</p>
		</div>
	<?php endif; ?>
	<?php
	if ( null !== $offered ) {
		$cbuild_offered = 0 === $offered
			? __( 'None of the parts picked was kept out, so nothing changed.', 'creative-skateboard-builder' )
			/* translators: %s: a number of parts. */
			: sprintf( _n( '%s part is offered in the builder again.', '%s parts are offered in the builder again.', $offered, 'creative-skateboard-builder' ), number_format_i18n( $offered ) );
		if ( $left > 0 ) {
			$cbuild_offered .= ' ' . sprintf(
				/* translators: 1: a number of parts, 2: the most parts one press offers, such as 100. */
				_n( '%1$s more part picked was left for the next press: one press offers %2$s at most.', '%1$s more parts picked were left for the next press: one press offers %2$s at most.', $left, 'creative-skateboard-builder' ),
				number_format_i18n( $left ),
				number_format_i18n( $most )
			);
		}
		echo '<div class="notice notice-success inline" role="status"><p>' . esc_html( $cbuild_offered ) . '</p></div>';
	}
	?>

	<?php if ( $asked ) : ?>
		<div class="notice notice-success inline" role="status"><p><?php esc_html_e( 'Every part is being read again in the background, 100 at a time. Tools > Site Health shows how far it is.', 'creative-skateboard-builder' ); ?></p></div>
	<?php endif; ?>
	<?php
	// The admin styling research's Should 1 (D-1063): one notice, the result with when it ran and, where the catalogue
	// changed since, the stale run's sentence, not a notice each.
	if ( $ran ) {
		if ( 0 === $count && 0 === $unlaid && array() === $alike && array() === $scene ) {
			$cbuild_kind   = 'success';
			$cbuild_result = __( 'The check found nothing to fix.', 'creative-skateboard-builder' );
		} elseif ( 0 === $count ) {
			$cbuild_kind   = 'success';
			$cbuild_result = __( 'Nothing the check found keeps a part out of the builder.', 'creative-skateboard-builder' );
		} else {
			$cbuild_kind = 'warning';
			/* translators: %s: a number of findings. */
			$cbuild_result = sprintf( _n( 'The check found %s thing to fix.', 'The check found %s things to fix.', $count, 'creative-skateboard-builder' ), number_format_i18n( $count ) );
			if ( $others > 0 ) {
				$cbuild_result .= ' ' . sprintf(
					/* translators: %s: a number of findings. */
					_n( 'It also found %s note that keeps no part out, such as a part with no layer image.', 'It also found %s notes that keep no part out, such as parts with no layer image.', $others, 'creative-skateboard-builder' ),
					number_format_i18n( $others )
				);
			}
		}
		$cbuild_said = array( $cbuild_result, $when );
		if ( $stale ) {
			$cbuild_said[] = __( 'The catalogue has changed since this run, so some of what it found may be fixed, or new. Run the check again to see it as it is now.', 'creative-skateboard-builder' );
		}
		echo '<div class="notice notice-' . esc_attr( $cbuild_kind ) . ' inline" role="status">';
		foreach ( array_filter( $cbuild_said, static fn( string $said ): bool => '' !== $said ) as $cbuild_line ) {
			echo '<p>' . esc_html( $cbuild_line ) . '</p>';
		}
		echo '</div>';
	}
	?>
	<?php
	$cbuild_fix   = __( 'What to fix', 'creative-skateboard-builder' );
	$cbuild_lists = array(
		array( 'cbuild-found', __( 'What it found', 'creative-skateboard-builder' ), '', $rows, $more, $cbuild_fix ),
		array(
			'cbuild-unlaid',
			__( 'Parts with no layer image', 'creative-skateboard-builder' ),
			/* translators: %s: a number of parts. */
			sprintf( _n( '%s part the picture draws has no layer image. It is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.', '%s parts the picture draws have no layer image. Each is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.', $unlaid, 'creative-skateboard-builder' ), number_format_i18n( $unlaid ) ),
			$bare,
			$past,
			$cbuild_fix,
		),
		array(
			'cbuild-scene',
			__( 'Sizes the 3D view assumes', 'creative-skateboard-builder' ),
			__( 'These parts leave out a size the 3D view draws, so it draws the usual one. Each is still offered, and needs no fix. Fill the size in on its Part specs to draw the part as it is.', 'creative-skateboard-builder' ),
			$scene,
			$drawn,
			__( 'What it says', 'creative-skateboard-builder' ),
		),
		array(
			'cbuild-shared',
			__( 'Variations that share a card', 'creative-skateboard-builder' ),
			__( 'The builder shows a product\'s variations that share a photo and a layer image as one card, and asks for what tells them apart after the pick. Give a variation a photo of its own to give it a card of its own.', 'creative-skateboard-builder' ),
			$alike,
			$beyond,
			__( 'What it says', 'creative-skateboard-builder' ),
		),
		array(
			'cbuild-kept',
			__( 'Parts kept out of the builder', 'creative-skateboard-builder' ),
			__( 'Not offered in the builder is ticked on these parts, or on their product, so no kit offers them. They stay in the shop. Untick it on the part\'s Part specs to offer it again.', 'creative-skateboard-builder' ),
			$kept,
			$aside,
			__( 'What it says', 'creative-skateboard-builder' ),
		),
	);
	?>
	<?php if ( null !== $table ) : ?>
		<form method="post" action="<?php echo esc_url( $back ); ?>">
			<?php // The page's first form holds the field with the id; an id is not repeated. ?>
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( $nonce ) ); ?>" />
			<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::table( $table ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's mount: its attribute escaped and its JSON written with JSON_HEX_TAG. ?>
	<?php endif; ?>
	<?php foreach ( $ran ? $cbuild_lists : array() as list( $cbuild_id, $cbuild_heading, $cbuild_intro, $cbuild_rows, $cbuild_more, $cbuild_column ) ) : ?>
		<?php
		if ( array() === $cbuild_rows ) {
			continue;
		}
		// A list whose rows belong to no kit, as parts kept out of every kit, has no Kit column.
		$cbuild_kits = array() !== array_filter( array_column( $cbuild_rows, 'kit' ), static fn( string $kit ): bool => '' !== $kit );
		// Parts kept out on purpose can be picked and offered again, a box each (D-633).
		$cbuild_pick = 'cbuild-kept' === $cbuild_id;
		?>
		<h3 id="<?php echo esc_attr( $cbuild_id ); ?>"><?php echo esc_html( $cbuild_heading ); ?></h3>
		<?php if ( '' !== $cbuild_intro ) : ?>
			<p><?php echo esc_html( $cbuild_intro ); ?></p>
		<?php endif; ?>
		<div class="cbuild-scroll" role="region" aria-labelledby="<?php echo esc_attr( $cbuild_id ); ?>" tabindex="0">
			<table class="widefat striped">
				<thead>
					<tr>
						<?php if ( $cbuild_pick ) : ?>
							<th scope="col"><?php esc_html_e( 'Pick', 'creative-skateboard-builder' ); ?></th>
						<?php endif; ?>
						<th scope="col"><?php esc_html_e( 'Where', 'creative-skateboard-builder' ); ?></th>
						<?php if ( $cbuild_kits ) : ?>
							<th scope="col"><?php esc_html_e( 'Kit', 'creative-skateboard-builder' ); ?></th>
						<?php endif; ?>
						<th scope="col"><?php echo esc_html( $cbuild_column ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $cbuild_rows as $cbuild_row ) : ?>
						<tr>
							<?php if ( $cbuild_pick ) : ?>
								<td>
									<input type="checkbox" name="cbuild_parts[]" value="<?php echo esc_attr( (string) $cbuild_row['part'] ); ?>" id="cbuild-pick-<?php echo esc_attr( (string) $cbuild_row['part'] ); ?>" />
									<label for="cbuild-pick-<?php echo esc_attr( (string) $cbuild_row['part'] ); ?>" class="screen-reader-text"><?php echo esc_html( $cbuild_row['about'] ); ?></label>
								</td>
							<?php endif; ?>
							<td>
								<?php if ( '' !== $cbuild_row['link'] ) : ?>
									<a href="<?php echo esc_url( $cbuild_row['link'] ); ?>"><?php echo esc_html( $cbuild_row['about'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $cbuild_row['about'] ); ?>
								<?php endif; ?>
							</td>
							<?php if ( $cbuild_kits ) : ?>
								<td><?php echo esc_html( $cbuild_row['kit'] ); ?></td>
							<?php endif; ?>
							<td><?php echo esc_html( $cbuild_row['says'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if ( $cbuild_more > 0 ) : ?>
			<p>
				<?php
				/* translators: %s: how many more rows a list has than it shows. */
				echo esc_html( sprintf( _n( 'And %s more.', 'And %s more.', $cbuild_more, 'creative-skateboard-builder' ), number_format_i18n( $cbuild_more ) ) );
				?>
			</p>
		<?php endif; ?>
		<?php if ( $cbuild_pick ) : ?>
			<p><button type="submit" class="button" id="<?php echo esc_attr( $offer ); ?>" name="cbuild_action" value="offer"><?php esc_html_e( 'Offer in the builder again', 'creative-skateboard-builder' ); ?></button></p>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php if ( null !== $table ) : ?>
			<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's own closing tags. ?>
		</form>
	<?php endif; ?>
	<h2><?php esc_html_e( 'Read every part again', 'creative-skateboard-builder' ); ?></h2>
	<p><?php esc_html_e( 'The builder keeps an index of each part\'s specs and updates a part whenever it is saved. Use this when the index was not rebuilt, or stopped part way. It runs in the background, and parts keep what they held until they are reached.', 'creative-skateboard-builder' ); ?></p>
	<form method="post" action="<?php echo esc_url( $back ); ?>">
		<?php // The page's first form holds the field with the id; an id is not repeated. ?>
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( $nonce ) ); ?>" />
		<input type="hidden" name="cbuild_action" value="reindex" />
		<?php submit_button( __( 'Read every part again', 'creative-skateboard-builder' ), 'secondary', 'submit', true, array( 'id' => 'cbuild-reindex' ) ); ?>
	</form>
</div>
