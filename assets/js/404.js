/**
 * Trang 404: đếm ngược rồi tự về trang chủ.
 *
 * - Dừng hẳn khi người đọc bấm "Ở lại trang này", hoặc bắt đầu gõ vào ô tìm
 *   kiếm / bấm vào một lối đi khác: họ đang tự tìm đường, đừng kéo họ đi.
 * - Tab bị ẩn thì không đếm: quay lại tab vẫn còn đủ thời gian để đọc.
 * - location.replace: trang 404 không nằm lại trong lịch sử, nút Back không
 *   đưa người đọc quay về đúng trang hỏng.
 *
 * Người đọc trình đọc màn hình chỉ nghe thông báo lúc dừng, không nghe từng
 * giây — vùng đếm số không phải vùng live.
 */
( function () {
	'use strict';

	var hop = document.querySelector( '[data-dql-404]' );

	if ( ! hop ) {
		return;
	}

	var so = hop.querySelector( '[data-dql-404-so]' );
	var chu = hop.querySelector( '[data-dql-404-chu]' );
	var bao = hop.querySelector( '[data-dql-404-bao]' );
	var nutDung = hop.querySelector( '[data-dql-404-dung]' );
	var dich = hop.getAttribute( 'data-dich' ) || '/';
	var conLai = parseInt( hop.getAttribute( 'data-giay' ), 10 ) || 10;
	var hen = null;

	function dung() {
		if ( ! hen ) {
			return;
		}

		window.clearInterval( hen );
		hen = null;

		var loi = hop.getAttribute( 'data-da-dung' ) || 'Đã dừng tự chuyển.';
		chu.textContent = loi;
		bao.textContent = loi;
		nutDung.hidden = true;
	}

	function nhip() {
		if ( document.hidden ) {
			return;
		}

		conLai -= 1;

		if ( conLai <= 0 ) {
			window.clearInterval( hen );
			hen = null;
			window.location.replace( dich );
			return;
		}

		so.textContent = String( conLai );
	}

	hop.hidden = false;
	so.textContent = String( conLai );
	hen = window.setInterval( nhip, 1000 );

	nutDung.addEventListener( 'click', dung );

	var trang = hop.closest( '.dql-404' ) || document;
	var oTim = trang.querySelector( 'input[type="search"]' );

	if ( oTim ) {
		oTim.addEventListener( 'input', dung );
		oTim.addEventListener( 'focus', dung );
	}

	trang.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( 'a' );

		if ( a && ! hop.contains( a ) ) {
			dung();
		}
	} );
}() );
