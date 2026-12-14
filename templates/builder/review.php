<?php
/**
 * The review (spec: Review and add to cart): the build by slot with a fit tick and a Change link each; assembly with
 * its fee and lead time, the arrival date, the total and the returns notice, all before Add to cart, which posts to
 * WooCommerce's own handler. With JavaScript, the store adds it through the Store API and says so here (D-155).
 * The build's link sits under it to copy, as a field without JavaScript and with a Copy link button with it (D-156).
 *
 * @var bool|null $graphic Whether the kit offers the shopper's own graphic, so the proof's markup is drawn (#304,
 *                         D-2824); from builder.php, unset by 1.9.0's caller during an update, which draws it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<section class="cbuild-review" data-wp-interactive="creative-skateboard-builder" data-wp-bind--hidden="!state.view.isReview">
	<h3 class="cbuild-review__heading screen-reader-text" data-wp-text="state.view.review.heading"></h3>
	<?php // The same board for less (#135, D-397): every slot but the deck at its cheapest that fits, in one press. ?>
	<p class="cbuild-review__board" data-wp-bind--hidden="!state.view.board.shown">
		<a class="cbuild-button cbuild-swap cbuild-swap--board" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--id="state.view.board.id" data-wp-bind--href="state.view.board.url" data-wp-text="state.view.board.text"></a>
	</p>
	<ul class="cbuild-review__items">
		<template data-wp-each--item="state.view.review.items" data-wp-each-key="context.item.key">
			<li data-wp-bind--class="context.item.classes">
				<?php // The part's thumbnail, its card's picture (#132, D-403): decorative, since its name is beside it. A row with none keeps the place. ?>
				<span class="cbuild-review__thumb"><img data-wp-bind--class="context.item.photoClasses" alt="" loading="lazy" decoding="async" data-wp-bind--hidden="!context.item.hasImage" data-wp-bind--src="context.item.src" data-wp-bind--srcset="context.item.srcset" data-wp-bind--sizes="context.item.sizes" data-wp-bind--width="context.item.width" data-wp-bind--height="context.item.height"></span>
				<span class="cbuild-review__slot" data-wp-text="context.item.label"></span>
				<span class="cbuild-review__name" data-wp-text="context.item.name"></span>
				<span class="cbuild-review__fit" data-wp-text="context.item.fit"></span>
				<span class="cbuild-review__amount" data-wp-text="context.item.amount"></span>
				<a class="cbuild-button cbuild-review__change" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="context.item.url" data-wp-bind--aria-label="context.item.change" data-wp-text="context.item.text"></a>
				<?php // The slot's smart swaps, under its row (#135, D-397): links, so they work without the script. ?>
				<span class="cbuild-review__swaps" data-wp-bind--hidden="!context.item.hasSwaps">
					<template data-wp-each--swap="context.item.swaps" data-wp-each-key="context.swap.id">
						<a class="cbuild-swap" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--id="context.swap.id" data-wp-bind--href="context.swap.url" data-wp-text="context.swap.text"></a>
					</template>
				</span>
			</li>
		</template>
	</ul>
	<?php // For a rider who wants risers when nothing asks for them (spec: The review, D-246). ?>
	<a class="cbuild-button cbuild-review__add" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--hidden="!state.view.review.addRisers.shown" data-wp-bind--href="state.view.review.addRisers.url" data-wp-text="state.view.review.addRisers.text"></a>
	<?php // From 1.5.0 a kit that never assembles says nothing of it, and one that decides it offers no toggle (the options audit's B6, D-651). ?>
	<div class="cbuild-review__assembly" data-wp-bind--hidden="!state.view.review.hasAssembly">
		<p data-wp-text="state.view.review.assembly"></p>
		<form class="cbuild-review__toggle" method="get" data-wp-bind--hidden="!state.view.summary.toggle.shown" data-wp-on--submit="actions.submit" data-wp-bind--action="state.view.action">
			<?php
			$cbuild_carry = array( 'state.view.carry', 'state.view.summary.toggle.fields' );
			require __DIR__ . '/carry.php';
			?>
			<button class="cbuild-button" type="submit" data-wp-text="state.view.summary.toggle.text"></button>
		</form>
	</div>
	<p class="cbuild-review__lead" data-wp-bind--hidden="!state.view.review.hasLead" data-wp-text="state.view.review.lead"></p>
	<p class="cbuild-review__arrival" data-wp-bind--hidden="!state.view.review.hasArrival" data-wp-text="state.view.review.arrival"></p>
	<?php // The proof, only for a kit that offers the shopper's own graphic, as the editor is (#304; D-2824). ?>
	<?php if ( $graphic ?? true ) : ?>
		<?php require __DIR__ . '/proof.php'; ?>
	<?php endif; ?>
	<p class="cbuild-review__total" data-wp-text="state.view.review.total"></p>
	<p class="cbuild-review__notice" data-wp-bind--hidden="!state.view.review.hasNotice" data-wp-text="state.view.review.notice"></p>
	<?php // Edit build's word that saving replaces the build in the cart, hidden for a build not in it (the 1.11.0 audit's ALL-D-15). ?>
	<p class="cbuild-review__replaces" data-wp-bind--hidden="!state.view.review.replacing" data-wp-text="state.view.review.replaces"></p>
	<form class="cbuild-review__form" id="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields::REVIEW_FORM ); ?>" method="post" data-wp-on--submit="actions.add" data-wp-bind--action="state.view.review.action">
		<?php
		$cbuild_carry = array( 'state.view.review.fields' );
		require __DIR__ . '/carry.php';
		?>
		<?php
		// The confirmations, in words, where a graphic of the shopper's own is placed (A3, D-2204): fields of this form,
		// so they go with the build with or without the script, and the server checks each. Shut, and so none sent or
		// required, where there is no graphic.
		?>
		<fieldset class="cbuild-proof__confirm" data-wp-bind--hidden="!state.view.proof.shown" data-wp-bind--disabled="!state.view.proof.shown">
			<legend class="cbuild-proof__legend"><?php esc_html_e( 'Before you add your own graphic', 'creative-skateboard-builder' ); ?></legend>
			<label class="cbuild-proof__check"><input type="checkbox" value="1" required data-wp-bind--name="state.view.proof.fields.proof"> <?php esc_html_e( 'I checked the proof: where my graphic sits, what the cut line trims and how white prints.', 'creative-skateboard-builder' ); ?></label>
			<label class="cbuild-proof__check"><input type="checkbox" value="1" required data-wp-bind--name="state.view.proof.fields.rights"> <?php esc_html_e( 'I own this graphic, or I have permission to print it.', 'creative-skateboard-builder' ); ?></label>
			<?php // From 1.11.0 the third, only where the graphic may print a little soft: shut, so neither sent nor required, where it prints sharp (#323, D-3171, D-3182). ?>
			<label class="cbuild-proof__check" data-wp-bind--hidden="!state.view.proof.soft"><input type="checkbox" value="1" required data-wp-bind--disabled="!state.view.proof.soft" data-wp-bind--name="state.view.proof.fields.soft"> <?php esc_html_e( 'I have seen that this image may print a little soft, and I want it printed as it is.', 'creative-skateboard-builder' ); ?></label>
		</fieldset>
		<button class="cbuild-button cbuild-button--primary" type="submit" data-wp-bind--disabled="!state.view.review.addable" data-wp-text="state.view.review.add"></button>
	</form>
	<?php // From 1.5.0 the kit may leave the build's link out (the options audit's S2, D-650). ?>
	<div class="cbuild-share" data-wp-bind--hidden="!state.view.review.shares">
		<label class="cbuild-share__label" for="cbuild-share-link" data-wp-text="state.view.review.share"></label>
		<input class="cbuild-share__link" id="cbuild-share-link" type="url" dir="ltr" readonly data-wp-bind--value="state.view.review.link">
		<button class="cbuild-button cbuild-share__copy" type="button" data-wp-bind--hidden="!state.canCopy" data-wp-on--click="actions.copy" data-wp-text="state.view.review.copy"></button>
	</div>
	<?php // Save build (D-217): a form to My builds for a signed-in customer, with no script of its own; a link to sign in, which comes back here, for anyone else. From 1.5.0 the kit may leave both out (S1, D-650). ?>
	<div data-wp-bind--hidden="!state.view.review.saves">
		<form class="cbuild-save" method="post" data-wp-bind--action="state.account.action" data-wp-bind--hidden="!state.account.signedIn">
			<?php
			$cbuild_carry = array( 'state.view.review.saveFields' );
			require __DIR__ . '/carry.php';
			?>
			<input type="hidden" name="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::FIELD ); ?>" value="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::SAVE ); ?>">
			<input type="hidden" name="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::NONCE ); ?>" data-wp-bind--value="state.account.nonce">
			<input type="hidden" name="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::UUID ); ?>" data-wp-bind--value="state.account.saved">
			<label class="cbuild-save__label" for="cbuild-save-name" data-wp-text="state.view.review.saveName"></label>
			<input class="cbuild-save__name" id="cbuild-save-name" type="text" maxlength="<?php echo esc_attr( (string) \CreativeBranding\SkateboardBuilder\Service\SavedBuilds::NAME ); ?>" name="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::NAME ); ?>">
			<button class="cbuild-button" type="submit" data-wp-bind--disabled="!state.view.review.ready" data-wp-text="state.view.review.save"></button>
		</form>
		<p class="cbuild-save__sign-in" data-wp-bind--hidden="state.account.signedIn">
			<a rel="nofollow" data-wp-bind--href="state.view.review.signIn" data-wp-text="state.view.review.signInText"></a>
		</p>
	</div>
	<p class="cbuild-review__added" tabindex="-1" data-wp-bind--hidden="!state.added">
		<span data-wp-text="state.view.review.added"></span>
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'creative-skateboard-builder' ); ?></a>
	</p>
</section>
