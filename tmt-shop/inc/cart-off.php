<?php
/**
 * Công tắc "Tắt giỏ hàng" (Tùy biến → Giỏ hàng & thanh toán), cho web chưa thông báo / đăng ký với Bộ Công Thương:
 * giá vẫn hiện, không ai đặt hàng được trên web. Nút mua thành "Yêu cầu báo giá" (plugin TMT Shop Tools, lưu ở Yêu cầu khách)
 * + Zalo / Gọi; trang giỏ, thanh toán chuyển về trang chủ; Lên cấu hình thành "Gửi cấu hình để báo giá".
 *
 * @package TMT_Shop
 */

defined( 'ABSPATH' ) || exit;

/** Đang tắt giỏ hàng? Theme, plugin và mọi mẫu chỉ hỏi qua hàm này. */
function tmt_cart_off() {
	return (bool) tmt_opt( 'checkout.cart_off' );
}

/** Không sản phẩm / loại nào mua được: chặn luôn cả link ?add-to-cart= và API giỏ của WooCommerce. */
add_filter( 'woocommerce_is_purchasable', 'tmt_cart_off_purchasable', 99 );
add_filter( 'woocommerce_variation_is_purchasable', 'tmt_cart_off_purchasable', 99 );
function tmt_cart_off_purchasable( $ok ) {
	return tmt_cart_off() ? false : $ok;
}
add_filter(
	'woocommerce_add_to_cart_validation',
	function ( $ok ) {
		if ( tmt_cart_off() ) {
			wc_add_notice( 'Web đang nhận yêu cầu báo giá, chưa đặt hàng trực tuyến. Bấm "Yêu cầu báo giá" hoặc gọi, nhắn Zalo cho tiệm nhé.', 'notice' );
			return false;
		}
		return $ok;
	},
	99
);

/** Trang giỏ / thanh toán: về trang chủ (giữ trang xem đơn cũ và trả tiền đơn cũ). */
add_action(
	'template_redirect',
	function () {
		if ( ! tmt_cart_off() || ! ( is_cart() || is_checkout() ) || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return;
		}
		if ( WC()->cart && ! WC()->cart->is_empty() ) {
			WC()->cart->empty_cart(); // Món còn sót từ lúc giỏ còn mở.
		}
		wp_safe_redirect( home_url( '/' ) );
		exit;
	},
	5
);

/** Hiệu ứng nút giỏ tắt theo (cart-fx.php đọc bộ lọc này). */
add_filter(
	'tmt_cart_fx',
	function ( $fx ) {
		return tmt_cart_off() ? array_merge( $fx, array( 'on' => false, 'product' => false, 'card' => false, 'count' => false ) ) : $fx;
	}
);
