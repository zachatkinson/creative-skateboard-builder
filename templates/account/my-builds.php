<?php
/**
 * My builds, in My account (roadmap, milestone 8): each saved build's picture, name, total today and the date it was
 * saved, with Open, Rename and Delete. Rename and Delete are forms with a nonce each, posted to this page, so they work
 * without JavaScript (D-217). WooCommerce's own table classes, so the theme styles it as it styles Orders.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{uuid: string, name: string, picture: string|null, photo: string, total: string, ready: bool, saved: string, open: string|null, graphic?: string}> $rows
 * @var string $action Where the forms post: this page.
 * @var array{uuid: string, name: string}|null $undo The build just deleted, which Undo puts back from the server's copy (D-231).
 * @var array{action: string, fields: array<string, string>}|null $compare Where the compare's form is sent, by GET so it works without JavaScript, with the fields that keep its address's query; null where there is no compare or fewer than two builds (#136, D-411).
 * @var string|null $said Why a compare asked for was not shown, or null.
 * @var string|null $start With nothing saved, the builder the empty state links to; null where no kit is open (S11-21).
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use CreativeBranding\SkateboardBuilder\Front\CompareView;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildNonce;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Words\ListWords;

?>
<?php if ( null !== $said ) : ?>
	<p class="cbuild-compare__said"><?php echo esc_html( $said ); ?></p>
<?php endif; ?>
<?php if ( null !== $undo ) : ?>
	<?php /* A form that puts the build back, without JavaScript, for `UndoStore::MINUTES` after the Delete. It names the build; the build itself is the session's copy (Cowork's 0.8.0 review, F3; D-231, D-275). */ ?>
	<form class="cbuild-my-builds__undo" method="post" action="<?php echo esc_url( $action ); ?>">
		<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::FIELD ); ?>" value="<?php echo esc_attr( SavedBuildHooks::RESTORE ); ?>">
		<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::UUID ); ?>" value="<?php echo esc_attr( $undo['uuid'] ); ?>">
		<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::NONCE ); ?>" value="<?php echo esc_attr( wp_create_nonce( SavedBuildNonce::action( SavedBuildHooks::RESTORE, $undo['uuid'] ) ) ); ?>">
		<?php // Its own sentence, since a theme can move WooCommerce's notice far from it (Cowork's review of 0.9.0, F1). ?>
		<p class="cbuild-my-builds__deleted">
			<?php
			echo esc_html(
				ListWords::sentencesOf(
					array(
						/* translators: %s: the deleted build's name. */
						sprintf( __( '%s is deleted.', 'creative-skateboard-builder' ), $undo['name'] ),
						/* translators: %s: a number of minutes, such as 15. */
						sprintf( _n( 'You can undo this for %s minute.', 'You can undo this for %s minutes.', UndoStore::MINUTES, 'creative-skateboard-builder' ), number_format_i18n( UndoStore::MINUTES ) ),
					)
				)
			);
			?>
		</p>
		<button type="submit" class="button" aria-label="<?php /* translators: %s: the deleted build's name. */ echo esc_attr( sprintf( __( 'Undo deleting %s', 'creative-skateboard-builder' ), $undo['name'] ) ); ?>"><?php esc_html_e( 'Undo', 'creative-skateboard-builder' ); ?></button>
	</form>
<?php endif; ?>
<?php if ( array() === $rows ) : ?>
	<p class="cbuild-my-builds__none">
		<?php esc_html_e( 'You have no saved builds yet. Save one from the review step of the builder, and it waits for you here.', 'creative-skateboard-builder' ); ?>
		<?php if ( null !== $start ) : ?>
			<a href="<?php echo esc_url( $start ); ?>"><?php esc_html_e( 'Start a build', 'creative-skateboard-builder' ); ?></a>
		<?php endif; ?>
	</p>
<?php else : ?>
	<?php /* The table's own frame, whose width the rules read, so its rows stack where the account's column is narrow (D-528). */ ?>
<div class="cbuild-my-builds__frame">
<table class="cbuild-my-builds shop_table shop_table_responsive">
	<thead>
		<tr>
			<th scope="col"><?php esc_html_e( 'Build', 'creative-skateboard-builder' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Total today', 'creative-skateboard-builder' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Saved', 'creative-skateboard-builder' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Actions', 'creative-skateboard-builder' ); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ( $rows as $cbuild_row ) : ?>
		<?php $cbuild_id = 'cbuild-build-' . $cbuild_row['uuid']; ?>
		<?php /* Each control is named for its build, so a screen reader's list of them is not a column of Deletes. */ ?>
		<tr class="cbuild-my-builds__build">
			<th scope="row" data-title="<?php esc_attr_e( 'Build', 'creative-skateboard-builder' ); ?>">
				<?php if ( null !== $cbuild_row['picture'] ) : ?>
					<img class="cbuild-my-builds__picture" src="<?php echo esc_url( $cbuild_row['picture'] ); ?>" alt="" width="96" height="96" loading="lazy" decoding="async">
				<?php else : ?>
					<?php echo wp_kses_post( $cbuild_row['photo'] ); ?>
				<?php endif; ?>
				<span class="cbuild-my-builds__name" id="<?php echo esc_attr( $cbuild_id ); ?>"><?php echo esc_html( $cbuild_row['name'] ); ?></span>
				<?php
				// The shopper's own graphic, kept with the build (D-2268): an optional key, as the previous release's template
				// declares it, which the update checks take for its caller's type (D-2584).
				$cbuild_graphic = $cbuild_row['graphic'] ?? '';
				?>
				<?php if ( '' !== $cbuild_graphic ) : ?>
					<span class="cbuild-my-builds__graphic"><?php echo esc_html( $cbuild_graphic ); ?></span>
				<?php endif; ?>
			</th>
			<td data-title="<?php esc_attr_e( 'Total today', 'creative-skateboard-builder' ); ?>">
				<?php if ( $cbuild_row['ready'] ) : ?>
					<?php echo esc_html( $cbuild_row['total'] ); ?>
				<?php else : ?>
					<?php echo esc_html( \CreativeBranding\SkateboardBuilder\Words\SavedWords::changed() ); ?>
				<?php endif; ?>
			</td>
			<td data-title="<?php esc_attr_e( 'Saved', 'creative-skateboard-builder' ); ?>"><?php echo esc_html( $cbuild_row['saved'] ); ?></td>
			<td data-title="<?php esc_attr_e( 'Actions', 'creative-skateboard-builder' ); ?>">
				<?php /* With the actions, not the build's header cell, which WooCommerce's small-screen styles hide on a phone. */ ?>
				<?php if ( null !== $compare ) : ?>
					<span class="cbuild-my-builds__pick">
						<input type="checkbox" id="<?php echo esc_attr( $cbuild_id . '-compare' ); ?>" name="<?php echo esc_attr( CompareView::PARAM ); ?>[]" value="<?php echo esc_attr( $cbuild_row['uuid'] ); ?>" form="cbuild-compare" aria-label="<?php /* translators: %s: the saved build's name. */ echo esc_attr( sprintf( __( 'Compare %s', 'creative-skateboard-builder' ), $cbuild_row['name'] ) ); ?>">
						<label for="<?php echo esc_attr( $cbuild_id . '-compare' ); ?>"><?php esc_html_e( 'Compare', 'creative-skateboard-builder' ); ?></label>
					</span>
				<?php endif; ?>
				<?php if ( null !== $cbuild_row['open'] ) : ?>
					<a class="button cbuild-my-builds__open" rel="nofollow" href="<?php echo esc_url( $cbuild_row['open'] ); ?>" aria-label="<?php /* translators: %s: the saved build's name. */ echo esc_attr( sprintf( __( 'Open %s', 'creative-skateboard-builder' ), $cbuild_row['name'] ) ); ?>"><?php esc_html_e( 'Open', 'creative-skateboard-builder' ); ?></a>
				<?php else : ?>
					<span class="cbuild-my-builds__gone"><?php echo esc_html( \CreativeBranding\SkateboardBuilder\Words\SavedWords::gone() ); ?></span>
				<?php endif; ?>
				<form class="cbuild-my-builds__rename" method="post" action="<?php echo esc_url( $action ); ?>">
					<label for="<?php echo esc_attr( $cbuild_id . '-name' ); ?>"><?php esc_html_e( 'Name', 'creative-skateboard-builder' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $cbuild_id . '-name' ); ?>" name="<?php echo esc_attr( SavedBuildHooks::NAME ); ?>" value="<?php echo esc_attr( $cbuild_row['name'] ); ?>" maxlength="<?php echo esc_attr( (string) \CreativeBranding\SkateboardBuilder\Service\SavedBuilds::NAME ); ?>" aria-label="<?php /* translators: %s: the saved build's name. */ echo esc_attr( sprintf( __( 'Name of %s', 'creative-skateboard-builder' ), $cbuild_row['name'] ) ); ?>">
					<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::FIELD ); ?>" value="<?php echo esc_attr( SavedBuildHooks::RENAME ); ?>">
					<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::UUID ); ?>" value="<?php echo esc_attr( $cbuild_row['uuid'] ); ?>">
					<?php /* A nonce field each, without wp_nonce_field()'s id, which every row would repeat. */ ?>
					<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::NONCE ); ?>" value="<?php echo esc_attr( wp_create_nonce( SavedBuildNonce::action( SavedBuildHooks::RENAME, $cbuild_row['uuid'] ) ) ); ?>">
					<button type="submit" class="button" aria-label="<?php /* translators: %s: the saved build's name. */ echo esc_attr( sprintf( __( 'Rename %s', 'creative-skateboard-builder' ), $cbuild_row['name'] ) ); ?>"><?php esc_html_e( 'Rename', 'creative-skateboard-builder' ); ?></button>
				</form>
				<form class="cbuild-my-builds__delete" method="post" action="<?php echo esc_url( $action ); ?>">
					<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::FIELD ); ?>" value="<?php echo esc_attr( SavedBuildHooks::DELETE ); ?>">
					<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::UUID ); ?>" value="<?php echo esc_attr( $cbuild_row['uuid'] ); ?>">
					<?php /* A nonce field each, without wp_nonce_field()'s id, which every row would repeat. */ ?>
					<input type="hidden" name="<?php echo esc_attr( SavedBuildHooks::NONCE ); ?>" value="<?php echo esc_attr( wp_create_nonce( SavedBuildNonce::action( SavedBuildHooks::DELETE, $cbuild_row['uuid'] ) ) ); ?>">
					<button type="submit" class="button" aria-label="<?php /* translators: %s: the saved build's name. */ echo esc_attr( sprintf( __( 'Delete %s', 'creative-skateboard-builder' ), $cbuild_row['name'] ) ); ?>"><?php esc_html_e( 'Delete', 'creative-skateboard-builder' ); ?></button>
				</form>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
</div>
	<?php if ( null !== $compare ) : ?>
		<form id="cbuild-compare" class="cbuild-my-builds__compare" method="get" action="<?php echo esc_url( $compare['action'] ); ?>">
			<?php foreach ( $compare['fields'] as $cbuild_key => $cbuild_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $cbuild_key ); ?>" value="<?php echo esc_attr( $cbuild_value ); ?>">
			<?php endforeach; ?>
			<p id="cbuild-compare-hint">
				<?php
				/* translators: %s: the most builds compared at once, such as 3. */
				echo esc_html( sprintf( _n( 'Tick up to %s build, then compare them side by side at today\'s prices.', 'Tick up to %s builds, then compare them side by side at today\'s prices.', CompareView::MOST, 'creative-skateboard-builder' ), number_format_i18n( CompareView::MOST ) ) );
				?>
			</p>
			<button type="submit" class="button" aria-describedby="cbuild-compare-hint"><?php esc_html_e( 'Compare the ticked builds', 'creative-skateboard-builder' ); ?></button>
		</form>
	<?php endif; ?>
<?php endif; ?>
