<?php
/**
 * Trang 404 — ghi đè template-parts/content/error-404.php của Kadence.
 *
 * Trang vẫn trả mã 404: việc tự về trang chủ sau 10 giây làm bằng JavaScript
 * (assets/js/404.js), không bằng chuyển hướng phía máy chủ. Chuyển hướng 301/302
 * mọi URL hỏng về trang chủ thì Google coi là "soft 404" và giữ URL hỏng trong
 * báo cáo mãi; người đọc thì không hiểu vì sao mình bị đưa đi chỗ khác.
 *
 * Không có JavaScript: dòng đếm ngược không hiện (thuộc tính hidden), trang vẫn
 * đủ dùng với ô tìm kiếm và các lối đi tiếp.
 *
 * @package kadence-daquylucyen
 */

defined( 'ABSPATH' ) || exit;

$dql_404_loi_di = array();

foreach ( array( 'kien-thuc', 'phong-thuy', 'luc-yen' ) as $dql_404_slug ) {
	$dql_404_cat = get_category_by_slug( $dql_404_slug );

	if ( $dql_404_cat ) {
		$dql_404_loi_di[] = array(
			'ten' => $dql_404_cat->name,
			'url' => get_category_link( $dql_404_cat->term_id ),
		);
	}
}

$dql_404_tu_dien = post_type_exists( 'dql_thuat_ngu' ) ? get_post_type_archive_link( 'dql_thuat_ngu' ) : '';

if ( $dql_404_tu_dien ) {
	$dql_404_loi_di[] = array(
		'ten' => __( 'Từ điển đá quý', 'kadence-daquylucyen' ),
		'url' => $dql_404_tu_dien,
	);
}
?>
<section class="error dql-404">
	<div class="dql-container dql-container--narrow dql-404__in">

		<?php do_action( 'kadence_404_before_inner_content' ); ?>

		<p class="dql-404__ma" aria-hidden="true">404</p>

		<h1 class="dql-404__tieu-de"><?php esc_html_e( 'Không tìm thấy trang này', 'kadence-daquylucyen' ); ?></h1>

		<p class="dql-404__mo-ta">
			<?php esc_html_e( 'Đường dẫn có thể đã đổi, hoặc bài viết đã được gộp vào một bài khác. Bạn thử tìm lại bằng ô bên dưới, hoặc đi tiếp từ một chuyên mục.', 'kadence-daquylucyen' ); ?>
		</p>

		<div class="dql-404__dem" data-dql-404 data-giay="10" data-dich="<?php echo esc_url( home_url( '/' ) ); ?>" data-da-dung="<?php esc_attr_e( 'Đã dừng tự chuyển. Bạn cứ ở lại trang này.', 'kadence-daquylucyen' ); ?>" hidden>
			<p class="dql-404__dem-chu">
				<span data-dql-404-chu>
					<?php
					printf(
						/* translators: %s: số giây còn lại. */
						esc_html__( 'Tự chuyển về trang chủ sau %s giây.', 'kadence-daquylucyen' ),
						'<strong class="dql-404__so" data-dql-404-so>10</strong>'
					);
					?>
				</span>
				<span class="screen-reader-text" role="status" data-dql-404-bao></span>
			</p>
			<div class="dql-404__nut">
				<a class="dql-nut" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Về trang chủ ngay', 'kadence-daquylucyen' ); ?></a>
				<button type="button" class="dql-nut dql-nut--vien" data-dql-404-dung><?php esc_html_e( 'Ở lại trang này', 'kadence-daquylucyen' ); ?></button>
			</div>
		</div>

		<form role="search" method="get" class="dql-404__tim" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="dql-404-tim"><?php esc_html_e( 'Tìm kiếm trên website', 'kadence-daquylucyen' ); ?></label>
			<?php dql_the_icon( 'tim', array( 'class' => 'dql-404__tim-icon' ) ); ?>
			<input type="search" id="dql-404-tim" class="dql-404__tim-o" name="s" placeholder="<?php esc_attr_e( 'Tìm loại đá, mệnh, địa danh, thuật ngữ…', 'kadence-daquylucyen' ); ?>" />
			<button type="submit" class="dql-nut"><?php esc_html_e( 'Tìm', 'kadence-daquylucyen' ); ?></button>
		</form>

		<?php if ( $dql_404_loi_di ) : ?>
			<nav class="dql-404__loi-di" aria-label="<?php esc_attr_e( 'Đi tiếp', 'kadence-daquylucyen' ); ?>">
				<?php foreach ( $dql_404_loi_di as $dql_404_muc ) : ?>
					<a class="dql-chip" href="<?php echo esc_url( $dql_404_muc['url'] ); ?>"><?php echo esc_html( $dql_404_muc['ten'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php do_action( 'kadence_404_after_inner_content' ); ?>
	</div>
</section>
