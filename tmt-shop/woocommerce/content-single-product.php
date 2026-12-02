<?php
/**
 * Trang chi tiết sản phẩm theo mẫu Figma (port app QĐ-113/114, 29/11–02/12/2026): khung ảnh nền xanh nhạt (nhãn nhóm, nút
 * toàn màn hình, chú thích, dải ảnh nhỏ + đếm), tóm tắt (nhóm, tên 36px, mô tả ngắn, 3 thẻ thông số, mã SP, khung giá + tồn +
 * bảo hành, số lượng, Mua ngay + Hỏi giá, Thêm vào giỏ dạng link), dải cam kết toàn ngang, tab (Mô tả 2 cột kèm Thông số nổi
 * bật, Giới thiệu, Thông số, Đánh giá, Cùng loại; không JS thì đọc hết), thanh mua dính đáy trên điện thoại.
 * Chưa có giá / tắt giỏ hàng: "Yêu cầu báo giá" + "Hỏi qua Zalo" thay khung mua (chưa có giá thì không lặp chữ báo giá).
 * Nút mua dùng form của WooCommerce (hook woocommerce_single_product_summary) nên plugin thêm vào vẫn hiện.
 *
 * @package TMT_Shop
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

do_action( 'woocommerce_before_single_product' );
if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput
	return;
}

$tmt_eol      = function_exists( 'tmt_eol' ) && tmt_eol( $product ); // Ngừng kinh doanh (plugin TMT Shop Tools).
$tmt_quote    = false;
$tmt_images   = tmt_product_images( $product );
$tmt_specs    = tmt_product_specs( $product );
$tmt_brand    = tmt_product_brand( $product );
$tmt_cat      = tmt_product_category( $product );
$tmt_off      = tmt_opt( 'product.discount_badge' ) && ! $tmt_eol ? tmt_discount_percent( $product ) : 0;
$tmt_zalo     = tmt_opt( 'product.show_zalo' ) ? tmt_zalo_url() : null;
$tmt_warranty = $product->is_type( 'external' ) ? 0 : tmt_warranty_months( $product );
$tmt_desc     = trim( (string) $product->get_description() );
$tmt_intro    = function_exists( 'tmt_intro_blocks' ) ? tmt_intro_blocks( $product ) : array(); // Giới thiệu nâng cao (plugin).
$tmt_related  = wc_get_related_products( $product->get_id(), max( 0, (int) tmt_opt( 'product.related_count' ) ) );
$tmt_cart_off = function_exists( 'tmt_cart_off' ) && tmt_cart_off(); // Tắt giỏ hàng: chỉ báo giá (Tùy biến → Giỏ hàng).
// Mẫu Figma (port app QĐ-113/114): nhóm gốc → nhóm, mô tả ngắn, 3 thẻ thông số chính, phần mềm thì thẻ có icon.
$tmt_lineage  = $tmt_cat ? array_reverse( array_merge( array( $tmt_cat->term_id ), get_ancestors( $tmt_cat->term_id, 'product_cat' ) ) ) : array();
$tmt_lineage  = array_values( array_filter( array_map( function ( $id ) { $t = get_term( $id, 'product_cat' ); return $t && ! is_wp_error( $t ) ? $t : null; }, $tmt_lineage ) ) );
$tmt_soft     = (bool) array_filter( $tmt_lineage, function ( $t ) { return false !== strpos( $t->slug, 'phan-mem' ); } );
$tmt_key      = array_slice( $tmt_specs, 0, 3 );
$tmt_plain    = function ( $html ) { // Thẻ HTML thành khoảng trắng kẻo chữ hai đoạn dính nhau.
	return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( preg_replace( '/<[^>]+>/', ' $0 ', strip_shortcodes( (string) $html ) ) ) ) );
};
$tmt_short    = $tmt_plain( $product->get_short_description() );
$tmt_short    = wp_html_excerpt( '' !== $tmt_short ? $tmt_short : $tmt_plain( $tmt_desc ), 130, '…' );
$tmt_ico      = function ( $name ) {
	return '<span class="sf-product-icon" aria-hidden="true"><img src="' . esc_url( TMT_SHOP_URI . '/assets/img/product/' . $name . '.svg' ) . '" alt=""></span>';
};
$tmt_tabs     = array_filter(
	array(
		'mo-ta'      => '' !== $tmt_desc ? 'Mô tả sản phẩm' : null,
		'gioi-thieu' => $tmt_intro ? 'Giới thiệu' : null,
		'thong-so'   => $tmt_specs || $tmt_brand || $tmt_warranty ? 'Thông số kỹ thuật' : null,
		'danh-gia'   => comments_open() && wc_review_ratings_enabled() ? 'Đánh giá' : null,
		'cung-loai'  => $tmt_related ? 'Cùng loại' : null,
	)
);
// Dải cam kết toàn chiều ngang dưới hai cột: bảo hành + các dòng Tùy biến → Trang sản phẩm → Cam kết (tách "tiêu đề" và
// "chi tiết" ở chữ "bằng / khi / ở", giống app).
$tmt_perks = array();
if ( $tmt_warranty ) {
	$tmt_perks[] = array( 'shield', 'Bảo hành ' . $tmt_warranty . ' tháng', 'Tại tiệm' );
}
$tmt_perk_ico = array( 'warranty', 'install', 'delivery', 'support' );
foreach ( tmt_opt_lines( 'product.perks' ) as $i => $perk ) {
	$parts       = preg_split( '/\s+(?=bằng |khi |ở )/u', $perk, 2 );
	$tmt_perks[] = array( $tmt_perk_ico[ $i % 4 ], $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'sf-product sf-product-page', $product ); ?>>
	<?php tmt_promos( 'top' ); ?>
	<section class="sf-pd">
		<div class="sf-pd-col">
			<div class="sf-gal" data-gallery data-delay="4000">
				<div class="sf-gal-stage<?php echo $tmt_soft ? ' sf-gal-software' : ''; ?>">
					<?php if ( $tmt_lineage ) : ?><span class="sf-gal-category"><?php echo esc_html( $tmt_lineage[0]->name ); ?></span><?php endif; ?>
					<?php if ( $tmt_images ) : ?>
						<button type="button" class="sf-gal-full" data-gallery-full aria-label="Xem ảnh toàn màn hình"><?php echo $tmt_ico( 'expand' ); // phpcs:ignore ?></button>
					<?php endif; ?>
					<div class="sf-gal-main swiper" data-gallery-main>
						<?php if ( $tmt_off ) : ?><span class="sf-gal-off">GIẢM <?php echo (int) $tmt_off; ?>%</span><?php endif; ?>
						<div class="swiper-wrapper">
							<?php if ( $tmt_images ) : ?>
								<?php foreach ( $tmt_images as $i => $img ) : ?>
									<div class="swiper-slide" data-image-id="<?php echo (int) $img['id']; ?>">
										<div class="swiper-zoom-container"><img src="<?php echo esc_url( $img['src'] ); ?>" data-full="<?php echo esc_url( $img['full'] ); ?>" alt="<?php echo esc_attr( $product->get_name() . ( $i ? ' (ảnh ' . ( $i + 1 ) . ')' : '' ) ); ?>"<?php echo $i ? ' loading="lazy"' : ''; ?>></div>
									</div>
								<?php endforeach; ?>
							<?php else : ?>
								<div class="swiper-slide sf-gal-empty"><?php echo tmt_icon( tmt_category_icon( $tmt_cat ) ); // phpcs:ignore ?></div>
							<?php endif; ?>
						</div>
						<?php if ( count( $tmt_images ) > 1 ) : ?>
							<button type="button" class="sf-gal-nav prev" data-gallery-prev aria-label="Ảnh trước"><?php echo tmt_icon( 'chevron_left' ); // phpcs:ignore ?></button>
							<button type="button" class="sf-gal-nav next" data-gallery-next aria-label="Ảnh sau"><?php echo tmt_icon( 'chevron_right' ); // phpcs:ignore ?></button>
							<div class="sf-gal-dots" data-gallery-dots></div>
						<?php endif; ?>
						<button type="button" class="sf-gal-close" data-gallery-close aria-label="Đóng"><?php echo tmt_icon( 'close' ); // phpcs:ignore ?></button>
					</div>
					<div class="sf-gal-caption"><strong><?php the_title(); ?></strong><?php if ( $tmt_lineage ) : ?><small><?php echo esc_html( implode( ' › ', wp_list_pluck( $tmt_lineage, 'name' ) ) ); ?></small><?php endif; ?></div>
				</div>
				<?php if ( count( $tmt_images ) > 1 ) : ?>
					<div class="sf-gal-strip">
						<div class="sf-gal-thumbs swiper" data-gallery-thumbs>
							<div class="swiper-wrapper">
								<?php foreach ( $tmt_images as $img ) : ?>
									<div class="swiper-slide"><img src="<?php echo esc_url( $img['thumb'] ); ?>" alt="" loading="lazy"></div>
								<?php endforeach; ?>
							</div>
						</div>
						<span class="sf-gal-count" data-gallery-counter>1 / <?php echo count( $tmt_images ); ?></span>
					</div>
				<?php endif; ?>
			</div>
			<?php tmt_promos( 'gallery' ); ?>
		</div>
		<div class="sf-pd-col">
			<div class="sf-sum summary entry-summary">
				<div class="sf-sum-brand">
					<?php if ( $tmt_brand ) : ?><a href="<?php echo esc_url( get_term_link( $tmt_brand ) ); ?>"><?php echo esc_html( $tmt_brand->name ); ?></a><?php endif; ?>
					<?php if ( $tmt_cat ) : ?><a href="<?php echo esc_url( get_term_link( $tmt_cat ) ); ?>"><?php echo esc_html( $tmt_cat->name ); ?></a><?php endif; ?>
				</div>
				<h1 class="sf-sum-name product_title"><?php the_title(); ?></h1>
				<?php if ( '' !== $tmt_short ) : ?><p class="sf-sum-description"><?php echo esc_html( $tmt_short ); ?></p><?php endif; ?>
				<?php if ( $tmt_key ) : ?>
					<div class="sf-keyspecs">
						<?php foreach ( $tmt_key as $i => $s ) : ?>
							<div class="sf-keyspec"><span class="sf-keyspec-label"><?php echo $tmt_soft ? $tmt_ico( array( 'calendar', 'devices', 'account' )[ $i ] ) : ''; // phpcs:ignore ?><?php echo esc_html( $s['label'] ); ?></span><strong><?php echo esc_html( $s['value'] ); ?></strong></div>
						<?php endforeach; ?>
						<?php if ( count( $tmt_key ) < 3 && $tmt_warranty ) : ?>
							<div class="sf-keyspec"><span class="sf-keyspec-label">Bảo hành tại tiệm</span><strong><?php echo (int) $tmt_warranty; ?> tháng</strong></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( $tmt_eol ) : ?>
					<?php
					tmt_eol_box( $product );
					// Khung mua bị bỏ nên gọi riêng phần schema (WooCommerce gắn nó vào woocommerce_single_product_summary).
					if ( isset( WC()->structured_data ) ) {
						WC()->structured_data->generate_product_data();
					}
					?>
				<?php else : ?>
					<?php
					// Chưa nhập giá bán: nút "Yêu cầu báo giá" (plugin), khách để lại SĐT, tiệm gọi báo giá. Tắt giỏ hàng cũng vậy nhưng vẫn hiện giá.
					$tmt_quote = function_exists( 'tmt_req_quote_form' ) && ( $tmt_cart_off || ( function_exists( 'tmt_req_needs_quote' ) && tmt_req_needs_quote( $product ) ) );
					$tmt_ask   = tmt_no_price( $product );
					?>
					<p class="sf-selected-summary product_meta"><?php if ( $product->get_sku() || $product->is_type( 'variable' ) ) : ?>Mã sản phẩm: <span class="sku"><?php echo esc_html( $product->get_sku() ? $product->get_sku() : '—' ); ?></span><?php endif; ?></p>
					<?php tmt_promos( 'above_price' ); ?>
					<div class="sf-pricebox<?php echo $tmt_ask ? ' sf-pricebox-quote' : ''; ?>">
						<div class="sf-pricebox-in">
							<?php if ( ! $tmt_ask ) : ?>
								<div class="sf-pricebox-row price"><?php echo wp_kses_post( $product->get_price_html() ); ?><?php if ( $tmt_off ) : ?><span class="sf-off-pill">-<?php echo (int) $tmt_off; ?>%</span><?php endif; ?></div>
							<?php endif; ?>
							<?php if ( $product->is_in_stock() ) : ?>
								<span class="sf-stock-line ok"><i aria-hidden="true"></i><span><b>Còn hàng</b> tại tiệm</span></span>
							<?php elseif ( $tmt_ask || $tmt_cart_off ) : ?>
								<span class="sf-stock-line"><i aria-hidden="true"></i><span><b>Tạm hết</b></span></span>
							<?php else : ?>
								<span class="sf-stock-line"><i aria-hidden="true"></i><span><b>Tạm hết</b>, vẫn đặt được, tiệm gọi báo ngày có hàng</span></span>
							<?php endif; ?>
						</div>
						<?php if ( $tmt_warranty && ! $tmt_ask ) : ?><span class="sf-pricebox-wr">Bảo hành tại tiệm: <b><?php echo (int) $tmt_warranty; ?> tháng</b></span><?php endif; ?>
					</div>
					<?php tmt_promos( 'below_price' ); ?>
					<?php
					// Giá KM có hạn / giá nhóm khách / combo và quà tặng kèm đang chạy (plugin TMT Shop Tools).
					if ( function_exists( 'tmt_km_box' ) && ! $tmt_cart_off ) {
						tmt_km_box( $product );
					}
					if ( function_exists( 'tmt_gift_box' ) && ! $tmt_cart_off ) {
						tmt_gift_box( $product );
					}
					?>
					<?php if ( $tmt_quote ) : ?>
						<div class="sf-quote-actions">
							<?php tmt_req_quote_form( $product ); ?>
							<?php if ( $tmt_zalo ) : ?><a href="<?php echo esc_url( $tmt_zalo ); ?>" target="_blank" rel="noopener" class="sf-zalo"><?php echo $tmt_ico( 'chat' ); // phpcs:ignore ?>Hỏi qua Zalo</a><?php endif; ?>
						</div>
						<?php if ( $tmt_zalo ) : ?><p class="sf-sum-help"><?php echo $tmt_ico( 'support' ); // phpcs:ignore ?><?php echo $tmt_soft ? 'Cần chọn đúng gói? Tiệm sẽ tư vấn trước khi bạn đặt mua.' : 'Cần kiểm tra tương thích? Tiệm sẽ tư vấn trước khi bạn đặt mua.'; ?></p><?php endif; ?>
					<?php endif; ?>
					<div class="sf-buy-wrap<?php echo $tmt_quote ? ' is-quote' : ''; ?>" data-variant-style="<?php echo esc_attr( tmt_opt( 'product.variant_style' ) ); ?>" data-buy-hint="<?php echo esc_attr( $tmt_soft ? 'Cần chọn đúng gói? Hỏi tiệm trước khi mua.' : 'Cần kiểm tra tương thích? Hỏi tiệm trước khi mua.' ); ?>">
						<?php do_action( 'woocommerce_single_product_summary' ); ?>
					</div>
					<?php tmt_promos( 'below_buy' ); ?>
				<?php endif; ?>
				<?php if ( $tmt_eol && $tmt_zalo ) : ?>
					<a href="<?php echo esc_url( $tmt_zalo ); ?>" target="_blank" rel="noopener" class="sf-zalo sf-zalo-text"><?php echo $tmt_ico( 'chat' ); // phpcs:ignore ?>Hỏi qua Zalo</a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php if ( $tmt_perks && ! $tmt_eol ) : ?>
		<ul class="sf-perks" aria-label="Cam kết tại tiệm">
			<?php foreach ( $tmt_perks as $p ) : ?>
				<li><?php echo $tmt_ico( $p[0] ); // phpcs:ignore ?><div><strong><?php echo esc_html( $p[1] ); ?></strong><?php if ( '' !== $p[2] ) : ?><small><?php echo esc_html( ucfirst( $p[2] ) ); ?></small><?php endif; ?></div></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<div class="sf-detail-zone" data-product-details>
		<?php if ( count( $tmt_tabs ) > 1 ) : ?>
			<nav class="sf-tabs" aria-label="Các phần của trang">
				<?php $tmt_first = true; ?>
				<?php foreach ( $tmt_tabs as $id => $label ) : ?><a id="tab-<?php echo esc_attr( $id ); ?>" href="#<?php echo esc_attr( $id ); ?>"<?php echo $tmt_first ? ' class="on"' : ''; ?>><?php echo esc_html( $label ); ?></a><?php $tmt_first = false; ?><?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php if ( '' !== $tmt_desc ) : ?>
			<div class="sf-detail-panel" data-detail-panel="mo-ta">
				<section class="sf-overview" id="mo-ta">
					<div class="sf-overview-copy">
						<h2 class="sf-overview-title"><span class="visually-hidden">Mô tả sản phẩm: </span><?php the_title(); ?></h2>
						<div class="sf-desc entry-content"><?php the_content(); ?></div>
						<?php if ( $tmt_key ) : ?>
							<dl class="sf-overview-metrics"><?php foreach ( $tmt_key as $s ) : ?><div><dd><?php echo esc_html( $s['value'] ); ?></dd><dt><?php echo esc_html( $s['label'] ); ?></dt></div><?php endforeach; ?></dl>
						<?php endif; ?>
						<?php if ( $tmt_zalo ) : ?>
							<div class="sf-overview-help">
								<h3><?php echo $tmt_soft ? 'Chưa biết chọn gói nào phù hợp?' : 'Sản phẩm này có hợp với máy bạn?'; ?></h3>
								<p><?php echo $tmt_soft ? 'Trao đổi nhu cầu sử dụng với tiệm để được tư vấn trước khi mua.' : 'Gửi tiệm model máy hoặc cấu hình để được kiểm tra trước khi mua.'; ?></p>
								<a href="<?php echo esc_url( $tmt_zalo ); ?>" target="_blank" rel="noopener">Chat Zalo <span aria-hidden="true">↗</span></a>
							</div>
						<?php endif; ?>
					</div>
					<?php if ( $tmt_specs ) : ?>
						<aside class="sf-overview-specs" aria-label="Thông số nổi bật">
							<h3>Thông số nổi bật</h3>
							<table class="sf-spec"><tbody>
								<?php foreach ( array_slice( $tmt_specs, 0, 5 ) as $s ) : ?><tr><th scope="row"><?php echo esc_html( $s['label'] ); ?></th><td><?php echo esc_html( $s['value'] ); ?></td></tr><?php endforeach; ?>
							</tbody></table>
							<?php if ( count( $tmt_specs ) > 5 ) : ?><a class="sf-overview-specs-more" href="#thong-so" data-detail-link>Xem thêm thông số kỹ thuật <span aria-hidden="true">→</span></a><?php endif; ?>
						</aside>
					<?php endif; ?>
				</section>
				<?php tmt_promos( 'below_desc' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $tmt_intro ) : ?>
			<div class="sf-detail-panel" data-detail-panel="gioi-thieu">
				<?php get_template_part( 'template-parts/product/intro', null, array( 'blocks' => $tmt_intro, 'product' => $product, 'eol' => $tmt_eol ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( isset( $tmt_tabs['thong-so'] ) ) : ?>
			<div class="sf-detail-panel" data-detail-panel="thong-so">
				<section class="sf-panel" id="thong-so">
					<h2 class="sf-panel-h">Thông số kỹ thuật</h2>
					<table class="sf-spec">
						<tbody>
							<?php foreach ( $tmt_specs as $s ) : ?><tr><th scope="row"><?php echo esc_html( $s['label'] ); ?></th><td><?php echo esc_html( $s['value'] ); ?></td></tr><?php endforeach; ?>
							<?php if ( $tmt_brand ) : ?><tr><th scope="row">Hãng</th><td><?php echo esc_html( $tmt_brand->name ); ?></td></tr><?php endif; ?>
							<?php if ( $tmt_warranty ) : ?><tr><th scope="row">Bảo hành</th><td><?php echo (int) $tmt_warranty; ?> tháng tại tiệm</td></tr><?php endif; ?>
						</tbody>
					</table>
				</section>
				<?php if ( '' === $tmt_desc ) : ?><?php tmt_promos( 'below_desc' ); ?><?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( isset( $tmt_tabs['danh-gia'] ) ) : ?>
			<div class="sf-detail-panel" data-detail-panel="danh-gia">
				<section class="sf-panel" id="danh-gia"><?php comments_template(); ?></section>
			</div>
		<?php endif; ?>

		<?php do_action( 'woocommerce_after_single_product_summary' ); ?>

		<?php if ( $tmt_related ) : ?>
			<div class="sf-detail-panel" data-detail-panel="cung-loai">
				<section class="sf-related" id="cung-loai" data-carousel-wrap>
					<div class="sf-sec-head">
						<h2 class="sf-h2">Sản phẩm cùng loại</h2>
						<?php if ( count( $tmt_related ) > 2 ) : ?>
							<div class="d-flex gap-2">
								<button type="button" class="sf-round" data-carousel-prev aria-label="Sản phẩm trước"><?php echo tmt_icon( 'chevron_left' ); // phpcs:ignore ?></button>
								<button type="button" class="sf-round" data-carousel-next aria-label="Sản phẩm sau"><?php echo tmt_icon( 'chevron_right' ); // phpcs:ignore ?></button>
							</div>
						<?php endif; ?>
					</div>
					<div class="swiper" data-carousel>
						<div class="swiper-wrapper">
							<?php foreach ( $tmt_related as $rid ) : ?><div class="swiper-slide"><?php tmt_product_card( $rid ); ?></div><?php endforeach; ?>
						</div>
					</div>
				</section>
			</div>
		<?php endif; ?>
	</div>

	<div class="sf-mbuy" data-sf-bottom-bar>
		<?php if ( $tmt_zalo ) : ?>
			<a href="<?php echo esc_url( $tmt_zalo ); ?>" target="_blank" rel="noopener" class="z" aria-label="Hỏi qua Zalo"><?php echo tmt_icon( 'chat' ); // phpcs:ignore ?>Zalo</a>
		<?php endif; ?>
		<?php $tmt_alt = $tmt_eol ? tmt_eol_replacement( $product ) : null; ?>
		<?php if ( $tmt_alt ) : ?>
			<a href="<?php echo esc_url( $tmt_alt->get_permalink() ); ?>" class="sf-btn blue sf-mbuy-wide">Xem mẫu thay thế</a>
		<?php elseif ( $tmt_eol ) : // Ngừng bán, không có mẫu thay thế: không nút mua. ?>
		<?php elseif ( $tmt_quote ) : ?>
			<button type="button" class="sf-btn sf-mbuy-quote" data-quote-open><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>Yêu cầu báo giá</button>
		<?php elseif ( $product->is_purchasable() ) : ?>
			<?php if ( tmt_cart_fx()['product'] ) : ?>
				<button type="button" class="sf-btn sf-atc" data-sf-buy="add" data-sf-atc aria-label="Thêm giỏ"><?php echo tmt_atc_inner( 'Thêm giỏ' ); // phpcs:ignore ?></button>
			<?php else : ?>
				<button type="button" class="sf-btn" data-sf-buy="add"><?php echo tmt_icon( 'add_shopping_cart' ); // phpcs:ignore ?>Thêm giỏ</button>
			<?php endif; ?>
			<button type="button" class="sf-btn blue" data-sf-buy="now">Mua ngay</button>
		<?php elseif ( $tmt_zalo ) : ?>
			<a href="<?php echo esc_url( $tmt_zalo ); ?>" target="_blank" rel="noopener" class="sf-btn blue sf-mbuy-wide">Hỏi giá qua Zalo</a>
		<?php endif; ?>
	</div>
</div>
<?php
do_action( 'woocommerce_after_single_product' );
