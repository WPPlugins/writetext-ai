<?php
/**
 * Product children products template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<div class="wtai-children-products-wrap postbox wtai-metabox wtai-children-products" >
	<div class="postbox-header">
		<h2 class="hndle ui-sortable-handle">
			<span class="wtai-mb-headline wtai-product-type-child-headline" >
				<?php echo wp_kses_post( $headline_txt ); ?>
			</span>
		</h2>

		<div class="wtai-tooltip">
			<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
			<div class="wtai-tooltiptext"><div class="wtai-tooltip-arrow"></div>

			<div class="wtai-tooltip-txt-content"><?php echo wp_kses_post( $tooltip_txt_content ); ?></div>
			</div>
		</div>
		<div class="handle-actions hide-if-no-js"><a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a></div>
	</div>

	<div class="postbox-content inside" >
		<div class="wtai-product-type-items-container-wrap" >
			<?php
			if ( $children_products ) {
				?>
				<div class="wtai-product-type-list-items-wrap" >
				<?php
				foreach ( $children_products as $child_product ) {
					?>
				<div class="wtai-product-type-list-item" >
					<div class="wtai-product-type-list-item-title" >
						<?php echo wp_kses_post( $child_product['name'] ); ?>
					</div>

					<div class="wtai-product-type-list-item-info-wrap" >
						<div class="wtai-product-type-list-item-info-item">
							<span class="wtai-product-type-list-item-info-item-label wtai-product-type-list-item-info-item-label-name">
								<?php echo wp_kses_post( $child_product['name'] ); ?>
							</span>
						</div>
						<div class="wtai-product-type-list-item-info-item">
							<span class="wtai-product-type-list-item-info-item-label">
								<?php echo wp_kses_post( __( 'SKU', 'writetext-ai' ) ); ?>
							</span>
							<span class="wtai-product-type-list-item-info-item-value">
								<?php echo wp_kses_post( $child_product['sku'] ); ?>
							</span>
						</div>

						<div class="wtai-product-type-list-item-info-item">
							<span class="wtai-product-type-list-item-info-item-label">
								<?php
								if ( 'variable' === $product_type ) {
									echo wp_kses_post( __( 'Variation ID', 'writetext-ai' ) );
								} else {
									echo wp_kses_post( __( 'Product ID', 'writetext-ai' ) );
								}
								?>
							</span>
							<span class="wtai-product-type-list-item-info-item-value">
								<?php echo wp_kses_post( $child_product['ID'] ); ?>
							</span>
						</div>
					</div>
				</div>
					<?php
				}
				?>
				</div>
				<?php
			} else {
				echo '<div class="wtai-product-type-empty-message" >' . wp_kses_post( $empty_message ) . '</div>';
			}
			?>
			</div>
		</div>
	</div>
</div>