<?php
/**
 * Keyword pool more data template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$keyword_pool_more_data_single_html = wtai_get_keyword_pool_more_data_single_html( $keyword_data );

$is_manual = $keyword_data['is_manual'];

$addtl_class = '';
if ( $is_manual ) {
	$addtl_class = ' wtai-keyword-pool-more-data-manual-wrap ';
}
?>

<div class="wtai-keyword-pool-more-data-wrap wtai-keyword-pool-more-data-wrap-<?php echo esc_attr( $keyword_index ); ?> <?php echo esc_attr( $addtl_class ); ?>"
	data-index="<?php echo esc_attr( $keyword_index ); ?>" >
	<div class="wtai-keyword-pool-more-data-inner-wrap" >
		<?php
		echo wp_kses( $keyword_pool_more_data_single_html, wtai_kses_allowed_html() );
		?>
	</div>
</div>