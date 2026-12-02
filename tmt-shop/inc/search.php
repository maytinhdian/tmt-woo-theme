<?php
/**
 * Tìm sản phẩm (port app QĐ-049, 24/11/2026):
 * - Tìm bỏ dấu, không theo thứ tự chữ: mỗi sản phẩm có meta `_tmt_search` = tên + mã SKU (cả SKU các loại) đã gập
 *   (bỏ dấu, đ = d, chữ thường); ô tìm sản phẩm chỉ so tên + mã, mỗi chữ khách gõ phải khớp.
 * - Gợi ý khi gõ ở ô tìm đầu trang: REST GET tmt/v1/goi-y?q= trả {html}; assets/js/search.js đặt khung dưới ô.
 *   Từ gợi ý, 5 sản phẩm (bán chạy trước), nhóm hàng + bài Mẹo vặt khớp; không thấy thì nhóm hàng + Zalo.
 *   Không đưa số tồn ra trình duyệt.
 *
 * @package TMT_Shop
 */

defined( 'ABSPATH' ) || exit;

/** Gập chữ để so: bỏ dấu tiếng Việt (đ = d), chữ thường, gom khoảng trắng. */
function tmt_fold( $text ) {
	$text = remove_accents( wp_strip_all_tags( (string) $text ) );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/** Các chữ khách gõ (đã gập), tối đa 8 chữ. */
function tmt_search_words( $term ) {
	$words = preg_split( '/\s+/u', tmt_fold( $term ) );
	return array_slice( array_values( array_filter( array_unique( $words ), 'strlen' ) ), 0, 8 );
}

/* ---------- Chỉ mục tìm (_tmt_search) ---------- */

function tmt_search_index_product( $product_id ) {
	$p = wc_get_product( $product_id );
	if ( ! $p || $p->is_type( 'variation' ) ) {
		return;
	}
	$parts = array( $p->get_name(), $p->get_sku() );
	if ( $p->is_type( 'variable' ) ) {
		foreach ( $p->get_children() as $vid ) {
			$parts[] = get_post_meta( $vid, '_sku', true );
		}
	}
	update_post_meta( $p->get_id(), '_tmt_search', tmt_fold( implode( ' ', array_filter( $parts ) ) ) );
}

add_action( 'woocommerce_update_product', 'tmt_search_index_product', 20 );
add_action( 'woocommerce_new_product', 'tmt_search_index_product', 20 );
add_action(
	'woocommerce_save_product_variation',
	function ( $vid ) {
		tmt_search_index_product( wp_get_post_parent_id( $vid ) );
	},
	20
);

/** Lần đầu cài bản có tìm bỏ dấu (hoặc khi đổi cách gập): đánh chỉ mục mọi sản phẩm, mỗi lượt 300 cái. */
add_action(
	'init',
	function () {
		if ( (int) get_option( 'tmt_search_index', 0 ) >= 1 || wp_doing_ajax() ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 300,
				'fields'         => 'ids',
				'meta_query'     => array( array( 'key' => '_tmt_search', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $ids as $id ) {
			tmt_search_index_product( $id );
		}
		if ( count( $ids ) < 300 ) {
			update_option( 'tmt_search_index', 1, true );
		}
	},
	30
);

/* ---------- Tìm sản phẩm bỏ dấu ---------- */

add_filter(
	'posts_search',
	function ( $search, $q ) {
		$type = (array) $q->get( 'post_type' );
		if ( is_admin() || '' === trim( (string) $q->get( 's' ) ) || array( 'product' ) !== array_values( array_filter( $type ) ) ) {
			return $search;
		}
		global $wpdb;
		$and = array();
		foreach ( tmt_search_words( $q->get( 's' ) ) as $w ) {
			$like  = '%' . $wpdb->esc_like( $w ) . '%';
			$and[] = $wpdb->prepare(
				"( {$wpdb->posts}.post_title LIKE %s OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} tmt_s WHERE tmt_s.post_id = {$wpdb->posts}.ID AND tmt_s.meta_key = '_tmt_search' AND tmt_s.meta_value LIKE %s ) )",
				$like,
				$like
			);
		}
		return $and ? ' AND ' . implode( ' AND ', $and ) . ' ' : $search;
	},
	20,
	2
);

/* ---------- Gợi ý khi gõ ---------- */

/** Sản phẩm khớp (bán chạy trước), tổng số khớp. */
function tmt_suggest_query( $term, $limit = 30 ) {
	$tax = array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'exclude-from-search' ),
			'operator' => 'NOT IN',
		),
	);
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$tax[0]['terms'][] = 'outofstock';
	}
	$q = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => $limit,
			'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- LEFT JOIN: hàng chưa có total_sales vẫn ra
				'relation' => 'OR',
				'sold'     => array( 'key' => 'total_sales', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ),
				array( 'key' => 'total_sales', 'compare' => 'NOT EXISTS' ),
			),
			'orderby'        => array( 'sold' => 'DESC', 'title' => 'ASC' ),
			'no_found_rows'  => false,
		)
	);
	$products = array_values( array_filter( array_map( 'wc_get_product', $q->posts ) ) );
	return array( $products, (int) $q->found_posts );
}

/**
 * Từ gợi ý = chữ khách gõ + một chữ kế tiếp lấy từ tên hàng khớp ("ssd" → "ssd kingston"), tối đa 4, không lặp.
 *
 * @param string[] $names Tên hàng khớp, theo thứ tự bán chạy.
 */
function tmt_suggest_terms( $term, array $names, $max = 4 ) {
	$words = tmt_search_words( $term );
	if ( ! $words ) {
		return array();
	}
	$base = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $term ), 'UTF-8' ) : strtolower( trim( $term ) );
	$out  = array();
	foreach ( $names as $name ) {
		$parts = preg_split( '/\s+/u', trim( $name ) );
		$last  = -1;
		foreach ( $parts as $i => $w ) {
			$f = tmt_fold( $w );
			foreach ( $words as $q ) {
				if ( false !== strpos( $f, $q ) ) {
					$last = max( $last, $i );
				}
			}
		}
		$next = isset( $parts[ $last + 1 ] ) ? trim( $parts[ $last + 1 ], ',.;()' ) : '';
		if ( $last < 0 || ( function_exists( 'mb_strlen' ) ? mb_strlen( $next ) : strlen( $next ) ) < 2 ) {
			continue;
		}
		$s   = $base . ' ' . ( function_exists( 'mb_strtolower' ) ? mb_strtolower( $next, 'UTF-8' ) : strtolower( $next ) );
		$key = tmt_fold( $s );
		if ( ! isset( $out[ $key ] ) && tmt_fold( $term ) !== $key ) {
			$out[ $key ] = $s;
		}
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return array_values( $out );
}

/** Tô đậm chữ khớp (so bỏ dấu, giữ chữ gốc). Trả HTML đã escape. */
function tmt_suggest_mark( $text, $term ) {
	$words = tmt_search_words( $term );
	$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$fold  = array_map( 'tmt_fold', $chars );
	$hit   = array_fill( 0, count( $chars ), false );
	$flat  = implode( '', array_map( function ( $c ) { return '' === $c ? ' ' : mb_substr( $c, 0, 1 ); }, $fold ) );
	foreach ( $words as $w ) {
		$len = mb_strlen( $w );
		$off = 0;
		while ( $len && false !== ( $pos = mb_strpos( $flat, $w, $off ) ) ) {
			for ( $i = $pos; $i < $pos + $len; $i++ ) {
				$hit[ $i ] = true;
			}
			$off = $pos + $len;
		}
	}
	$html = '';
	$open = false;
	foreach ( $chars as $i => $c ) {
		if ( $hit[ $i ] && ! $open ) {
			$html .= '<mark>';
			$open  = true;
		} elseif ( ! $hit[ $i ] && $open ) {
			$html .= '</mark>';
			$open  = false;
		}
		$html .= esc_html( $c );
	}
	return $html . ( $open ? '</mark>' : '' );
}

/** Giá ngắn cho dòng gợi ý (cùng cách thẻ sản phẩm: chưa có giá = Liên hệ báo giá, nhiều loại = Từ ...). */
function tmt_suggest_price( WC_Product $p ) {
	if ( tmt_no_price( $p ) ) {
		return '<b class="is-ask">Liên hệ báo giá</b>';
	}
	if ( $p->is_type( 'variable' ) ) {
		$min = (float) $p->get_variation_price( 'min', true );
		$max = (float) $p->get_variation_price( 'max', true );
		return '<b>' . ( $min !== $max ? '<small>Từ</small> ' : '' ) . wp_strip_all_tags( wc_price( $min ) ) . '</b>';
	}
	$html = '<b>' . wp_strip_all_tags( wc_price( wc_get_price_to_display( $p ) ) ) . '</b>';
	if ( $p->is_on_sale() && (float) $p->get_regular_price() > (float) $p->get_price() ) {
		$html .= '<s>' . wp_strip_all_tags( wc_price( wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ) ) ) ) . '</s>';
	}
	return $html;
}

function tmt_suggest_html( $term ) {
	list( $matches, $total ) = tmt_suggest_query( $term );
	$all      = add_query_arg( array( 's' => $term, 'post_type' => 'product' ), home_url( '/' ) );
	$term_url = function ( $t ) {
		return add_query_arg( array( 's' => $t, 'post_type' => 'product' ), home_url( '/' ) );
	};
	$ico      = function ( $n ) {
		return tmt_icon( $n );
	};
	ob_start();
	echo '<div class="sfs-box" role="listbox" aria-label="Gợi ý tìm">';
	if ( ! $matches ) {
		echo '<div class="sfs-none"><p>Không thấy “<b>' . esc_html( $term ) . '</b>”. Thử bớt chữ, hay xem nhóm hàng:</p><div class="sfs-chips">';
		$cats = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'number' => 6, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		foreach ( is_wp_error( $cats ) ? array() : $cats as $c ) {
			echo '<a href="' . esc_url( get_term_link( $c ) ) . '" class="sfs-chip" data-sfs-item>' . $ico( 'category' ) . esc_html( $c->name ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
		$zalo = tmt_zalo_url();
		if ( $zalo ) {
			echo '<a href="' . esc_url( $zalo ) . '" target="_blank" rel="noopener" class="sfs-zalo" data-sfs-item>' . $ico( 'chat' ) . 'Hỏi tiệm qua Zalo</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	} else {
		foreach ( tmt_suggest_terms( $term, array_map( function ( $p ) { return $p->get_name(); }, $matches ) ) as $t ) {
			echo '<a href="' . esc_url( $term_url( $t ) ) . '" class="sfs-row sfs-term" role="option" data-sfs-item>' . $ico( 'search' ) . '<span>' . tmt_suggest_mark( $t, $term ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<div class="sfs-sec"><span>Sản phẩm</span>';
		if ( $total > 5 ) {
			echo '<a href="' . esc_url( $all ) . '">Xem tất cả ' . (int) $total . ' →</a>';
		}
		echo '</div>';
		foreach ( array_slice( $matches, 0, 5 ) as $i => $p ) {
			$cat  = tmt_product_category( $p );
			$img  = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : '';
			$sold = (int) $p->get_total_sales();
			echo '<a href="' . esc_url( $p->get_permalink() ) . '" class="sfs-row sfs-prod" role="option" data-sfs-item>';
			echo '<span class="sfs-img">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" width="44" height="44">' : $ico( 'image' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<span class="sfs-t"><b>' . tmt_suggest_mark( $p->get_name(), $term ) . '</b><small>' . esc_html( $cat ? $cat->name : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $p->is_type( 'variable' ) && count( $p->get_children() ) > 1 ) {
				echo ' · ' . (int) count( $p->get_children() ) . ' loại';
			}
			if ( $p->is_type( 'external' ) ) {
				echo '<span class="sfs-tag">' . esc_html( $p->get_button_text() ) . '</span>';
			} elseif ( ! $p->is_in_stock() ) {
				echo '<span class="sfs-tag">Tạm hết</span>';
			}
			if ( $i < 2 && $sold > 0 ) {
				echo '<span class="sfs-tag is-hot">Bán chạy</span>';
			}
			echo '</small></span><span class="sfs-price">' . tmt_suggest_price( $p ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		// Nhóm hàng có nhiều hàng khớp nhất + bài Mẹo vặt khớp.
		$count = array();
		foreach ( $matches as $p ) {
			$c = tmt_product_category( $p );
			if ( $c ) {
				$count[ $c->term_id ] = isset( $count[ $c->term_id ] ) ? array( $c, $count[ $c->term_id ][1] + 1 ) : array( $c, 1 );
			}
		}
		uasort( $count, function ( $a, $b ) { return $b[1] - $a[1]; } );
		$posts = get_posts( array( 'post_type' => 'post', 's' => $term, 'posts_per_page' => 2, 'ignore_sticky_posts' => true ) );
		if ( $count || $posts ) {
			echo '<div class="sfs-sec"><span>Nhóm hàng &amp; Mẹo vặt</span></div><div class="sfs-chips">';
			foreach ( array_slice( $count, 0, 4 ) as $row ) {
				echo '<a href="' . esc_url( get_term_link( $row[0] ) ) . '" class="sfs-chip" data-sfs-item>' . $ico( 'category' ) . esc_html( $row[0]->name ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			foreach ( $posts as $post ) {
				echo '<a href="' . esc_url( get_permalink( $post ) ) . '" class="sfs-chip" data-sfs-item>' . $ico( 'lightbulb' ) . esc_html( wp_trim_words( get_the_title( $post ), 8 ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}
	}
	echo '<div class="sfs-foot"><span class="sfs-keys"><kbd>↑</kbd><kbd>↓</kbd> chọn · <kbd>↵</kbd> mở · <kbd>Esc</kbd> đóng</span><a href="' . esc_url( $all ) . '" data-sfs-item>Tìm “' . esc_html( $term ) . '” →</a></div>';
	echo '</div>';
	return ob_get_clean();
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tmt/v1',
			'/goi-y',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'q' => array( 'type' => 'string', 'default' => '' ) ),
				'callback'            => function ( WP_REST_Request $r ) {
					$q = trim( wp_strip_all_tags( (string) $r['q'] ) );
					$q = function_exists( 'mb_substr' ) ? mb_substr( $q, 0, 100 ) : substr( $q, 0, 100 );
					if ( ( function_exists( 'mb_strlen' ) ? mb_strlen( $q ) : strlen( $q ) ) < 2 ) {
						return new WP_REST_Response( null, 204 );
					}
					$res = new WP_REST_Response( array( 'html' => tmt_suggest_html( $q ) ) );
					$res->header( 'Cache-Control', 'public, max-age=300' );
					return $res;
				},
			)
		);
	}
);
