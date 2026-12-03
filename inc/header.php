<?php
/**
 * Dải chuyên mục dưới header, và vài thứ cắm vào header của Kadence.
 *
 * Dải "Khám phá": một hàng chip có huy hiệu đá, mỗi chip là một chuyên mục
 * cấp lá (Đá quý, Kiểm định, Du lịch…), không phải chuyên mục cha. Lấy cảm hứng từ thanh "trending" của các theme tạp chí, nhưng ở đây dẫn
 * bằng CHỦ ĐỀ chứ không bằng bài — đúng nguyên tắc "cổng kiến thức" của site.
 * Đây cũng là nơi người đọc thấy ngay site viết về cả Lục Yên: văn hóa, du
 * lịch, ẩm thực… không chỉ đá quý.
 *
 * Header của Kadence giữ nguyên (header builder vẫn hoạt động). Dải này cắm
 * vào action 'kadence_after_header', nằm ngay dưới header, trước nội dung.
 *
 * @package kadence-daquylucyen
 */

defined( 'ABSPATH' ) || exit;

/**
 * Các chip trên dải, theo slug — đúng danh sách và thứ tự thiết kế bản 1.
 *
 * Chỉ chuyên mục có trong danh sách mới lên dải. Chuyên mục khác (Đá bán quý,
 * Tư vấn…) vẫn có trong menu chính; đưa hết lên đây thì dải dài quá màn hình.
 *
 * @return string[]
 */
function dql_strip_order() {
	return apply_filters(
		'dql_strip_order',
		array( 'da-quy', 'phong-thuy', 'kiem-dinh', 'trang-suc', 'van-hoa', 'du-lich', 'am-thuc', 'cho-da-quy', 'lich-su' )
	);
}

/**
 * Tên ngắn của chip, theo slug — bản 1 vẽ "Phong thủy", "Chợ đá" chứ không
 * phải tên đầy đủ "Phong thủy & hợp mệnh", "Chợ đá quý".
 *
 * Chuyên mục không có trong danh sách hiện tên đầy đủ.
 *
 * @return string[]
 */
function dql_strip_labels() {
	return apply_filters(
		'dql_strip_labels',
		array(
			'phong-thuy' => __( 'Phong thủy', 'kadence-daquylucyen' ),
			'van-hoa'    => __( 'Văn hóa', 'kadence-daquylucyen' ),
			'lich-su'    => __( 'Lịch sử', 'kadence-daquylucyen' ),
			'dia-chat'   => __( 'Địa chất', 'kadence-daquylucyen' ),
			'cho-da-quy' => __( 'Chợ đá', 'kadence-daquylucyen' ),
			'lang-nghe'  => __( 'Làng nghề', 'kadence-daquylucyen' ),
			'san-vat'    => __( 'Sản vật', 'kadence-daquylucyen' ),
			'tu-van'     => __( 'Tư vấn', 'kadence-daquylucyen' ),
		)
	);
}

/**
 * Các chuyên mục hiện trên dải.
 *
 * Chuyên mục cấp lá (không có con) có bài và nằm trong dql_strip_order().
 * Chuyên mục cha như "Kiến thức đá quý" hay "Lục Yên" đã có trong menu chính;
 * dải đưa người đọc thẳng tới chủ đề cụ thể. Mục nào chưa có bài thì chưa hiện,
 * có bài đầu tiên là tự lên đúng chỗ.
 *
 * @return WP_Term[]
 */
function dql_strip_terms() {
	static $cache = null;

	if ( null !== $cache ) {
		return $cache;
	}

	$mac_dinh = dql_uncategorized_id();
	$tat_ca   = get_categories(
		array(
			'hide_empty' => true,
			'exclude'    => array( $mac_dinh ),
		)
	);
	$co_con   = array_map( 'intval', wp_list_pluck( get_categories( array( 'hide_empty' => false ) ), 'parent' ) );
	$thu_tu   = array_flip( dql_strip_order() );

	$co_bai = array();

	foreach ( $tat_ca as $t ) {
		if ( isset( $thu_tu[ $t->slug ] ) && ! in_array( (int) $t->term_id, $co_con, true ) ) {
			$co_bai[] = array( $t, (int) $t->count );
		}
	}

	usort(
		$co_bai,
		function ( $a, $b ) use ( $thu_tu ) {
			return $thu_tu[ $a[0]->slug ] <=> $thu_tu[ $b[0]->slug ];
		}
	);

	$cache = array_map(
		function ( $item ) {
			return $item[0];
		},
		array_slice( $co_bai, 0, 10 )
	);

	return $cache;
}

/**
 * Dải có hiện ở trang này không.
 *
 * @return bool
 */
function dql_strip_visible() {
	$mode = get_theme_mod( 'dql_strip', 'all' );

	if ( 'off' === $mode ) {
		return false;
	}

	if ( 'home' === $mode ) {
		return is_front_page();
	}

	// Không hiện ở trang 404 và trang tìm kiếm: hai trang đó đã có khối gợi ý
	// chuyên mục riêng của chúng.
	return ! is_404() && ! is_search();
}

/**
 * In dải chuyên mục.
 */
function dql_strip_render() {
	if ( ! dql_strip_visible() ) {
		return;
	}

	$terms = dql_strip_terms();

	if ( count( $terms ) < 2 ) {
		return;
	}

	$current = 0;

	// Chip là chuyên mục cấp lá, nên tô sáng đúng chuyên mục đang xem (hoặc
	// chuyên mục của bài). Ở trang chuyên mục cha thì không chip nào sáng.
	if ( is_category() ) {
		$obj = get_queried_object();

		if ( $obj && ! is_wp_error( $obj ) ) {
			$current = (int) $obj->term_id;
		}
	} elseif ( is_singular( 'post' ) ) {
		$chinh = dql_post_main_category();

		if ( $chinh ) {
			$current = (int) $chinh->term_id;
		}
	}
	?>
	<nav class="dql-strip" aria-label="<?php esc_attr_e( 'Khám phá theo chủ đề', 'kadence-daquylucyen' ); ?>">
		<div class="dql-container dql-strip__in">
			<span class="dql-strip__nhan"><?php esc_html_e( 'Khám phá', 'kadence-daquylucyen' ); ?></span>
			<?php foreach ( $terms as $t ) : ?>
				<a
					class="dql-chip dql-chip--gem<?php echo $current === (int) $t->term_id ? ' is-current' : ''; ?>"
					href="<?php echo esc_url( get_category_link( $t->term_id ) ); ?>"
					<?php echo $current === (int) $t->term_id ? ' aria-current="true"' : ''; ?>
				>
					<?php dql_the_category_badge( $t, 'nho' ); ?>
					<span><?php echo esc_html( dql_strip_labels()[ $t->slug ] ?? $t->name ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</nav>
	<?php
}
add_action( 'kadence_after_header', 'dql_strip_render', 5 );

/**
 * Ẩn khỏi menu những chuyên mục chưa có bài.
 *
 * Menu dựng sẵn đủ chuyên mục con của "Lục Yên" để khỏi sửa menu mỗi khi một
 * chuyên mục có bài đầu tiên; mục nào còn rỗng thì không in ra, khỏi dẫn người
 * đọc tới trang trống. Mục con của mục bị ẩn cũng ẩn theo.
 *
 * @param WP_Post[] $items Các mục menu.
 * @return WP_Post[]
 */
function dql_menu_hide_empty_categories( $items ) {
	$an = array();

	foreach ( $items as $item ) {
		if ( 'taxonomy' !== $item->type || 'category' !== $item->object ) {
			continue;
		}

		if ( ! dql_category_deep_count( get_term( (int) $item->object_id, 'category' ) ) ) {
			$an[ (int) $item->ID ] = true;
		}
	}

	if ( ! $an ) {
		return $items;
	}

	// Lặp tới khi không còn mục nào có cha bị ẩn — menu có thể nhiều cấp.
	do {
		$them = false;

		foreach ( $items as $item ) {
			if ( ! isset( $an[ (int) $item->ID ] ) && isset( $an[ (int) $item->menu_item_parent ] ) ) {
				$an[ (int) $item->ID ] = true;
				$them                  = true;
			}
		}
	} while ( $them );

	$items = array_values(
		array_filter(
			$items,
			function ( $item ) use ( $an ) {
				return ! isset( $an[ (int) $item->ID ] );
			}
		)
	);

	// WordPress gắn class 'menu-item-has-children' TRƯỚC filter này. Mục cha
	// mất hết con thì phải gỡ class, không thì vẫn hiện mũi tên thả xuống rỗng.
	$con_cua = array_map( 'intval', wp_list_pluck( $items, 'menu_item_parent' ) );

	foreach ( $items as $item ) {
		if ( ! in_array( (int) $item->ID, $con_cua, true ) ) {
			$item->classes = array_diff( (array) $item->classes, array( 'menu-item-has-children' ) );
		}
	}

	return $items;
}
add_filter( 'wp_nav_menu_objects', 'dql_menu_hide_empty_categories' );

/**
 * Dải tiến độ đọc ở đầu trang bài viết.
 *
 * Chỉ in khung; assets/js/ui.js cập nhật chiều rộng theo vị trí cuộn. Không có
 * JS thì phần tử rỗng 2px — không ai thấy.
 */
function dql_progress_render() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	echo '<div class="dql-progress" aria-hidden="true"><span class="dql-progress__bar" data-dql-progress></span></div>';
}
add_action( 'kadence_after_header', 'dql_progress_render', 4 );

/**
 * Nút "Lên đầu trang" nổi ở góc phải dưới — chỉ màn hình desktop.
 *
 * Viền nút chạy theo tỉ lệ trang đã cuộn (assets/js/ui.js). Nút hiện khi đã
 * cuộn quá nửa màn hình. Điện thoại và tablet không hiện nút này (CSS ẩn):
 * nút nổi che nội dung trên màn nhỏ, và footer đã có liên kết "Lên đầu trang".
 *
 * Là <button>, không phải liên kết neo: Kadence tự bắt mọi liên kết "#…" cùng
 * trang để cuộn và đẩy "#wrapper" lên thanh địa chỉ. Nút chỉ hiện khi JS bật
 * class is-hien, nên không cần đường lui không-JS — footer đã có liên kết neo.
 */
function dql_len_dau_render() {
	?>
	<button type="button" class="dql-len-dau" data-dql-len-dau aria-label="<?php esc_attr_e( 'Lên đầu trang', 'kadence-daquylucyen' ); ?>">
		<svg class="dql-len-dau__vien" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
			<rect class="dql-len-dau__ray" x="1" y="1" width="46" height="46" rx="12" />
			<rect class="dql-len-dau__chay" x="1" y="1" width="46" height="46" rx="12" pathLength="100" data-dql-len-dau-chay />
		</svg>
		<?php dql_the_icon( 'len', array( 'stroke' => 2 ) ); ?>
	</button>
	<?php
}
add_action( 'wp_footer', 'dql_len_dau_render' );

/**
 * Nút tìm kiếm và nút đổi chế độ trên header điện thoại, đứng trước nút menu.
 *
 * Header điện thoại của Kadence là một bộ dựng riêng, không lấy phần tử từ
 * header desktop — trước đây trên điện thoại chỉ còn logo và nút menu. In bằng
 * code thay vì kéo phần tử trong Customizer để production và Local giống nhau
 * mà không phải sửa database.
 *
 * Ưu tiên 5: chạy trước Kadence (10), nên hai nút nằm bên trái nút menu.
 * Nút tìm kiếm dùng luôn hàm của Kadence, nên mở đúng ngăn kéo tìm kiếm của
 * Kadence (hàm tự gắn ngăn kéo vào footer nếu header desktop chưa có).
 *
 * @param string $row    Hàng header.
 * @param string $column Cột trong hàng.
 */
function dql_mobile_header_nut( $row, $column ) {
	if ( 'main' !== $row || 'right' !== $column || ! function_exists( '\Kadence\kadence' ) ) {
		return;
	}

	$co_san = \Kadence\kadence()->option( 'header_mobile_items' );
	$co_san = isset( $co_san['main']['main_right'] ) && is_array( $co_san['main']['main_right'] ) ? $co_san['main']['main_right'] : array();
	$tim    = ! in_array( 'search', $co_san, true ) && function_exists( '\Kadence\header_search' );
	$nen    = dql_dark_mode_button();

	if ( ! $tim && ! $nen ) {
		return;
	}

	echo '<div class="site-header-item dql-hd-nut">';

	if ( $tim ) {
		\Kadence\header_search();
	}

	echo $nen; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nút do theme dựng, đã escape bên trong.
	echo '</div>';
}
add_action( 'kadence_render_mobile_header_column', 'dql_mobile_header_nut', 5, 2 );

/**
 * Chuỗi cho JavaScript giao diện.
 *
 * @return array
 */
function dql_ui_strings() {
	return array(
		'doiNen'      => __( 'Đổi chế độ sáng / tối', 'kadence-daquylucyen' ),
		'batSang'     => __( 'Bật chế độ sáng', 'kadence-daquylucyen' ),
		'batToi'      => __( 'Bật chế độ tối', 'kadence-daquylucyen' ),
		'coCheDoToi'  => dql_dark_mode_on(),
		'nutDoiNen'   => dql_dark_mode_button(),
		'lenDauTrang' => __( 'Lên đầu trang', 'kadence-daquylucyen' ),
	);
}

/**
 * Logo đầu trang: không tải lười, và báo đúng khổ hiển thị.
 *
 * - LiteSpeed thay ảnh bằng khung SVG rồi chờ JS mới tải ảnh thật: logo nằm
 *   ngay đầu màn hình nên chậm thấy rõ. data-no-lazy bảo LiteSpeed bỏ qua.
 * - sizes mặc định của WordPress là khổ file gốc (1200px), trình duyệt tải
 *   bản 1200px cho một logo chỉ rộng tối đa 165px (Customizer: 165 / 150 /
 *   135px). Báo đúng khổ thì trình duyệt chọn bản 300px hoặc 768px.
 *
 * Kadence in logo bằng wp_get_attachment_image() với class custom-logo.
 *
 * @param array $attr Thuộc tính thẻ img.
 * @return array
 */
function dql_logo_khong_tai_luoi( $attr ) {
	if ( empty( $attr['class'] ) || false === strpos( $attr['class'], 'custom-logo' ) ) {
		return $attr;
	}

	$attr['data-no-lazy'] = '1';
	unset( $attr['loading'] );

	if ( false === strpos( $attr['class'], 'svg-logo-image' ) ) {
		$attr['sizes'] = '(max-width: 767px) 135px, (max-width: 1024px) 150px, 165px';
	}

	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'dql_logo_khong_tai_luoi', 20 );

/**
 * Không để logo giành fetchpriority="high".
 *
 * WordPress cho fetchpriority="high" vào ảnh "lớn" đầu tiên của trang, xét
 * theo khổ file gốc (logo 1200×231). Logo đứng trước mọi ảnh nên luôn ăn suất
 * đó, trong khi ảnh lớn thật (LCP) phía dưới mất ưu tiên. Trả kết quả sớm cho
 * riêng logo thì WordPress bỏ qua cả bước tính lẫn bước đánh dấu "đã dùng suất
 * high", và ảnh lớn kế tiếp nhận đúng suất ấy.
 *
 * @param array|false $thuoc_tinh Kết quả đã có, false nếu chưa ai tính.
 * @param string      $the        Tên thẻ.
 * @param array       $attr       Thuộc tính đang có của thẻ.
 * @return array|false
 */
function dql_logo_khong_uu_tien( $thuoc_tinh, $the, $attr ) {
	if ( 'img' === $the && ! empty( $attr['class'] ) && false !== strpos( $attr['class'], 'custom-logo' ) ) {
		return array( 'decoding' => 'async' );
	}

	return $thuoc_tinh;
}
add_filter( 'pre_wp_get_loading_optimization_attributes', 'dql_logo_khong_uu_tien', 10, 3 );
