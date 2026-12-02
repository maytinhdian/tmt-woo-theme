<?php
/**
 * Thẻ sản phẩm theo mẫu Figma (port app QĐ-115, 30/11/2026): hãng + nhãn tồn trên đầu, ảnh 120px, tên 19/26px Inter,
 * dòng tóm tắt thông số, vài dòng "nhãn ... giá trị", giá dưới vạch, nút theo trạng thái:
 * - nhiều loại (biến thể): nút tách "Chọn loại" + mũi tên mở danh sách các loại (popover, không bị khung trượt cắt);
 * - chưa có giá: "Báo giá" (không lặp chữ báo giá ở chỗ giá); bán ở nơi khác (External): tên nút nơi bán;
 * - có giá (kể cả tạm hết): "Thêm vào giỏ"; tắt giỏ hàng (tmt_cart_off): "Yêu cầu báo giá" nhưng vẫn hiện giá.
 * Zalo là nút icon riêng. Mọi lưới sản phẩm gọi tmt_product_card(), không tự viết thẻ khác.
 *
 * @package TMT_Shop
 */

defined( 'ABSPATH' ) || exit;

/** @var WC_Product $product */
$product  = $args['product'];
$url      = $product->get_permalink();
$name     = $product->get_name();
$specs    = tmt_product_specs( $product );
$tags     = array_slice( array_values( array_filter( $specs, function ( $s ) { return $s['select']; } ) ), 0, 3 );
$tag_keys = wp_list_pluck( $tags, 'key' );
$lines    = array();
foreach ( $specs as $s ) {
	if ( ! in_array( $s['key'], $tag_keys, true ) && count( $lines ) < 2 ) {
		$lines[] = array( $s['label'], $s['value'] );
	}
}
$brand = tmt_product_brand( $product );
if ( count( $lines ) < 2 && $brand ) {
	array_unshift( $lines, array( 'Hãng', $brand->name ) );
}
$external = $product->is_type( 'external' );
$warranty = $external ? 0 : tmt_warranty_months( $product );
if ( $warranty ) {
	$lines[] = array( 'Bảo hành', $warranty . ' tháng tại tiệm' );
}
$lines     = array_slice( $lines, 0, 3 );
$off       = tmt_opt( 'product.discount_badge' ) ? tmt_discount_percent( $product ) : 0;
$variable  = $product->is_type( 'variable' );
$no_price  = tmt_no_price( $product );
$cart_off  = function_exists( 'tmt_cart_off' ) && tmt_cart_off();
$zalo      = tmt_opt( 'product.show_zalo' ) ? tmt_zalo_url() : null;
$fx        = tmt_effects()['product'];
$images    = $product->get_gallery_image_ids();
$alt_image = 'swap' === $fx && $product->get_image_id() && $images ? wp_get_attachment_image_url( $images[0], 'tmt-card' ) : null;
$cat       = tmt_product_category( $product );
$in_stock  = $product->is_in_stock();
$has_quote = function_exists( 'tmt_req_quote_form' );
$quote_url = add_query_arg( 'bao-gia', 1, $url ) . '#bao-gia';
$uid       = 'sfpc-' . $product->get_id() . '-' . wp_rand( 1000, 99999 );
$icon_dir  = TMT_SHOP_URI . '/assets/img/card/';

// Các loại đang bán của sản phẩm nhiều loại: nhãn ngắn (giá trị thuộc tính) + link tới đúng loại.
$members = array();
$vline   = '';
if ( $variable ) {
	foreach ( $product->get_children() as $vid ) {
		$v = wc_get_product( $vid );
		if ( $v && 'publish' === $v->get_status() && ( $cart_off ? '' !== $v->get_price() : $v->is_purchasable() ) ) { // Tắt giỏ: vẫn liệt kê loại có giá.
			$members[] = array( 'label' => wc_get_formatted_variation( $v, true, false, false ), 'url' => $v->get_permalink() );
		}
	}
	$attrs = $product->get_variation_attributes();
	if ( $attrs ) {
		$first = array_key_first( $attrs );
		$vals  = array_map(
			function ( $v ) use ( $first ) {
				$t = taxonomy_exists( $first ) ? get_term_by( 'slug', $v, $first ) : null;
				return $t ? $t->name : $v;
			},
			array_values( $attrs[ $first ] )
		);
		$vline = wc_attribute_label( $first, $product ) . ': ' . implode( ' · ', $vals );
	}
}
$count    = count( $members );
$one_name = $variable && 1 === count( $product->get_variation_attributes() ) ? wc_attribute_label( array_key_first( $product->get_variation_attributes() ), $product ) : '';
?>
<div class="sf-pcard">
	<div class="sf-pcard-head">
		<span class="sf-pcard-brand"><?php echo esc_html( $brand ? $brand->name : ( $cat ? $cat->name : '' ) ); ?></span>
		<?php if ( $external ) : ?><span class="sf-stock-tag ext">Liên kết</span>
		<?php elseif ( $in_stock ) : ?><span class="sf-stock-tag ok">Còn hàng</span>
		<?php else : ?><span class="sf-stock-tag">Tạm hết</span><?php endif; ?>
	</div>
	<a href="<?php echo esc_url( $url ); ?>" class="sf-pcard-img" tabindex="-1" aria-hidden="true">
		<?php if ( $product->get_image_id() ) : ?>
			<?php echo wp_get_attachment_image( $product->get_image_id(), 'tmt-card', false, array( 'alt' => $name, 'loading' => 'lazy' ) ); ?>
			<?php if ( $alt_image ) : ?><img src="<?php echo esc_url( $alt_image ); ?>" alt="" loading="lazy" class="sf-pcard-alt"><?php endif; ?>
		<?php else : ?>
			<?php echo tmt_icon( tmt_category_icon( $cat ) ); // phpcs:ignore ?>
		<?php endif; ?>
		<?php if ( $off && ! $variable ) : ?><span class="sf-pcard-off">-<?php echo (int) $off; ?>%</span><?php endif; ?>
		<?php echo function_exists( 'tmt_km_badge' ) ? tmt_km_badge( $product ) : ''; // phpcs:ignore -- "Có quà" / "Mua kèm giảm" (plugin). ?>
	</a>
	<?php if ( 'actions' === $fx ) : ?>
		<?php /* Lối tắt cho chuột; bàn phím và trình đọc màn hình dùng nút bên dưới. */ ?>
		<div class="sf-pcard-quick" aria-hidden="true">
			<a href="<?php echo esc_url( $url ); ?>" tabindex="-1" title="Xem chi tiết"><i class="fa-solid fa-eye"></i></a>
			<?php if ( $zalo ) : ?><a href="<?php echo esc_url( $zalo ); ?>" target="_blank" rel="noopener" tabindex="-1" title="Hỏi qua Zalo"><i class="fa-solid fa-comment-dots"></i></a><?php endif; ?>
		</div>
	<?php endif; ?>
	<div class="sf-pcard-b">
		<div class="sf-pcard-title">
			<a href="<?php echo esc_url( $url ); ?>" class="sf-pcard-name"><?php echo esc_html( $name ); ?></a>
			<?php if ( $tags ) : ?><p class="sf-pcard-summary"><?php echo esc_html( implode( ' · ', wp_list_pluck( $tags, 'value' ) ) ); ?></p><?php endif; ?>
		</div>
		<?php if ( $variable && $vline ) : ?><div class="sf-pcard-vline"><span><?php echo esc_html( $vline ); ?></span><small><?php echo (int) max( $count, count( $product->get_children() ) ); ?> loại</small></div><?php endif; ?>
		<?php if ( $lines ) : ?>
			<dl class="sf-pcard-specs">
				<?php foreach ( $lines as $l ) : ?><div><dt><?php echo esc_html( $l[0] ); ?></dt><dd><?php echo esc_html( $l[1] ); ?></dd></div><?php endforeach; ?>
			</dl>
		<?php endif; ?>
		<div class="sf-pcard-pr">
			<?php if ( $no_price ) : ?>
				<?php /* Chưa có giá: nút Báo giá đã nói rõ, không lặp chữ ở chỗ giá (app QĐ-109/115). */ ?>
			<?php elseif ( $variable ) : ?>
				<?php
				$min = (float) $product->get_variation_price( 'min', true );
				$max = (float) $product->get_variation_price( 'max', true );
				?>
				<span class="sf-pcard-money"><span class="sf-price"><?php if ( $min !== $max ) : ?><small>Từ</small> <?php endif; ?><?php echo wp_kses_post( wc_price( $min ) ); ?></span></span>
			<?php else : ?>
				<span class="sf-pcard-money"><span class="sf-price"><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $product ) ) ); ?></span>
					<?php if ( $product->is_on_sale() && (float) $product->get_regular_price() > (float) $product->get_price() ) : ?><s class="sf-old"><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) ); ?></s><?php endif; ?>
				</span>
			<?php endif; ?>
		</div>
		<div class="sf-pcard-btns">
			<?php if ( $variable ) : ?>
				<div class="sf-pcard-split">
					<a href="<?php echo esc_url( $url ); ?>" class="sf-btn"><img src="<?php echo esc_url( $icon_dir . 'options.svg' ); ?>" alt="" width="18" height="18">Chọn loại</a>
					<?php if ( $count > 1 ) : ?>
						<button type="button" class="sf-pcard-toggle" popovertarget="<?php echo esc_attr( $uid ); ?>" aria-label="<?php echo esc_attr( 'Chọn loại ' . $name ); ?>"><img src="<?php echo esc_url( $icon_dir . 'chevron-down.svg' ); ?>" alt="" width="18" height="18"></button>
					<?php endif; ?>
				</div>
				<?php if ( $count > 1 ) : ?>
					<div id="<?php echo esc_attr( $uid ); ?>" class="sf-pcard-options" popover aria-label="<?php echo esc_attr( 'Các loại ' . $name ); ?>">
						<p class="sf-pcard-options-title"><?php echo esc_html( $one_name ? 'Chọn ' . mb_strtolower( $one_name ) : 'Chọn loại' ); ?></p>
						<?php foreach ( $members as $m ) : ?><a href="<?php echo esc_url( $m['url'] ); ?>"><strong><?php echo esc_html( $m['label'] ); ?></strong></a><?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php elseif ( $external ) : ?>
				<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" target="_blank" rel="sponsored nofollow noopener" class="sf-btn"><?php echo tmt_icon( 'open_in_new' ); // phpcs:ignore ?><?php echo esc_html( $product->single_add_to_cart_text() ); ?></a>
			<?php elseif ( ( $no_price || $cart_off ) && $has_quote ) : ?>
				<a href="<?php echo esc_url( $quote_url ); ?>" class="sf-btn sf-pcard-quote" rel="nofollow"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i><?php echo $no_price ? 'Báo giá' : 'Yêu cầu báo giá'; ?></a>
			<?php elseif ( $no_price || $cart_off || ! $product->is_purchasable() ) : ?>
				<a href="<?php echo esc_url( $zalo ? $zalo : $url ); ?>" class="sf-btn sf-pcard-quote"<?php echo $zalo ? ' target="_blank" rel="noopener"' : ''; ?>><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>Hỏi giá</a>
			<?php elseif ( function_exists( 'tmt_cart_fx' ) && tmt_cart_fx()['card'] && $product->supports( 'ajax_add_to_cart' ) ) : ?>
				<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-quantity="1" data-product_id="<?php echo (int) $product->get_id(); ?>" class="sf-btn sf-atc sf-atc-sm" data-sf-atc rel="nofollow" aria-label="<?php echo esc_attr( 'Thêm ' . $name . ' vào giỏ' ); ?>"><?php echo tmt_atc_inner( 'Thêm vào giỏ' ); // phpcs:ignore ?></a>
			<?php else : ?>
				<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-quantity="1" data-product_id="<?php echo (int) $product->get_id(); ?>" data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>" class="sf-btn add_to_cart_button<?php echo $product->supports( 'ajax_add_to_cart' ) ? ' ajax_add_to_cart' : ''; ?>" rel="nofollow" aria-label="<?php echo esc_attr( 'Thêm ' . $name . ' vào giỏ' ); ?>"><?php echo tmt_icon( 'add_shopping_cart' ); // phpcs:ignore ?>Thêm vào giỏ</a>
			<?php endif; ?>
			<?php if ( $zalo ) : ?>
				<a href="<?php echo esc_url( $zalo ); ?>" target="_blank" rel="noopener" class="sf-pcard-zalo" aria-label="<?php echo esc_attr( 'Hỏi về ' . $name . ' qua Zalo' ); ?>"><img src="<?php echo esc_url( $icon_dir . 'chat.svg' ); ?>" alt="" width="18" height="18"></a>
			<?php endif; ?>
		</div>
	</div>
</div>
