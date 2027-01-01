<?php
/** 行事曆：月曆＋清單，也可以匯出到手機日曆 */
defined( 'ABSPATH' ) || exit;

/** 某段時間內的活動，依開始日期排序 */
function hk_events( string $from, string $to ): array {
	$out = [];
	foreach ( get_posts( [ 'post_type' => 'hk_event', 'numberposts' => 400, 'meta_key' => 'hk_start', 'orderby' => 'meta_value', 'order' => 'ASC' ] ) as $p ) { // phpcs:ignore
		$s = (string) get_post_meta( $p->ID, 'hk_start', true );
		$e = (string) get_post_meta( $p->ID, 'hk_end', true ) ?: $s;
		if ( $s && $s <= $to && $e >= $from ) {
			$out[] = [ 'id' => $p->ID, 'title' => $p->post_title, 'start' => $s, 'end' => $e, 'place' => (string) get_post_meta( $p->ID, 'hk_place', true ), 'kind' => (string) get_post_meta( $p->ID, 'hk_kind', true ) ?: 'event' ];
		}
	}
	return $out;
}

function hk_range( string $s, string $e ): string {
	$a = strtotime( "$s 12:00" );
	$b = strtotime( "$e 12:00" );
	$w = [ '日', '一', '二', '三', '四', '五', '六' ];
	if ( hk_is_en() ) {
		return $s === $e ? gmdate( 'D j M', $a ) : gmdate( 'j M', $a ) . ' – ' . gmdate( 'j M', $b );
	}
	return $s === $e ? gmdate( 'n/j', $a ) . '（' . $w[ gmdate( 'w', $a ) ] . '）' : gmdate( 'n/j', $a ) . '－' . gmdate( 'n/j', $b );
}

function hk_month( string $ym, callable $url, bool $grid = true ): string {
	$ym    = preg_match( '/^20\d\d-(0[1-9]|1[0-2])$/', $ym ) ? $ym : wp_date( 'Y-m' );
	$first = strtotime( "$ym-01 12:00" );
	$days  = (int) gmdate( 't', $first );
	$lead  = (int) gmdate( 'w', $first );
	$ev    = hk_events( "$ym-01", "$ym-" . str_pad( (string) $days, 2, '0', STR_PAD_LEFT ) );
	$today = wp_date( 'Y-m-d' );
	$en    = hk_is_en();
	$wk    = $en ? [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ] : [ '日', '一', '二', '三', '四', '五', '六' ];
	$prev  = gmdate( 'Y-m', strtotime( '-1 month', $first ) );
	$next  = gmdate( 'Y-m', strtotime( '+1 month', $first ) );
	// 只能翻到有活動的月份，前後沒有資料就不給按
	$all   = hk_events( '2000-01-01', '2099-12-31' );
	$min   = min( array_merge( [ wp_date( 'Y-m' ) ], array_map( fn( $e ) => substr( $e['start'], 0, 7 ), $all ) ) );
	$max   = max( array_merge( [ wp_date( 'Y-m' ) ], array_map( fn( $e ) => substr( $e['end'], 0, 7 ), $all ) ) );
	$btn   = fn( $to, $label, $icon, $ok ) => $ok
		? '<a class="cb" rel="nofollow" href="' . esc_url( $url( $to ) ) . '" aria-label="' . esc_attr( hk_t( $label ) ) . '">' . hk_svg( $icon ) . '</a>'
		: '<span class="cb off" aria-hidden="true">' . hk_svg( $icon ) . '</span>';
	$name  = $en ? gmdate( 'F Y', $first ) : gmdate( 'Y', $first ) . ' 年 ' . gmdate( 'n', $first ) . ' 月';
	$h     = '<div class="cal" data-mon="' . esc_attr( $ym ) . '" data-max="' . esc_attr( $max ) . '"><div class="cal-h">' . $btn( $prev, 'pmonth', 'left', $prev >= $min ) . '<h3 aria-live="polite">' . esc_html( $name ) . '</h3>' . $btn( $next, 'nmonth', 'right', $next <= $max ) . '<ul class="cal-k">';
	foreach ( HK_KINDS as $k => $n ) {
		$h .= '<li class="k-' . $k . '">' . esc_html( $n[ $en ? 1 : 0 ] ) . '</li>';
	}
	$h .= '</ul></div>';
	$add = '<p class="cal-f"><a class="tlink" href="' . esc_url( add_query_arg( 'hk_ics', '1', home_url( '/' ) ) ) . '">' . hk_svg( 'date' ) . esc_html( hk_t( 'ics' ) ) . '</a></p></div>';
	if ( ! $grid ) {
		return $h . '<div class="cal-1">' . hk_agenda( $ev ) . '</div>' . $add;
	}
	$h .= '<div class="cal-2"><table class="cal-g"><caption class="sr">' . esc_html( $name ) . '</caption><thead><tr>';
	foreach ( $wk as $w ) {
		$h .= '<th scope="col">' . $w . '</th>';
	}
	$h .= '</tr></thead><tbody><tr>' . str_repeat( '<td class="x"></td>', $lead );
	for ( $d = 1; $d <= $days; $d++ ) {
		$ymd = $ym . '-' . str_pad( (string) $d, 2, '0', STR_PAD_LEFT );
		$h  .= '<td' . ( $ymd === $today ? ' class="now" aria-current="date"' : '' ) . '><span class="n">' . $d . '</span>';
		foreach ( $ev as $e ) {
			if ( $e['start'] <= $ymd && $e['end'] >= $ymd ) {
				$h .= '<span class="ev k-' . esc_attr( $e['kind'] ) . '">' . esc_html( $e['title'] ) . '</span>';
			}
		}
		$h .= '</td>';
		if ( 0 === ( $lead + $d ) % 7 && $d < $days ) {
			$h .= '</tr><tr>';
		}
	}
	$tail = ( 7 - ( $lead + $days ) % 7 ) % 7;
	$h   .= str_repeat( '<td class="x"></td>', $tail ) . '</tr></tbody></table>';
	$h   .= hk_agenda( $ev ) . '</div>' . $add;
	return $h;
}

function hk_agenda( array $ev ): string {
	if ( ! $ev ) {
		return '<p class="agenda none">' . esc_html( hk_t( 'noevent' ) ) . '</p>';
	}
	$h = '<ul class="agenda">';
	foreach ( $ev as $e ) {
		$h .= '<li class="k-' . esc_attr( $e['kind'] ) . '"><b>' . esc_html( hk_range( $e['start'], $e['end'] ) ) . '</b><span>' . hk_keep( $e['title'] ) . ( $e['place'] ? '<small>' . esc_html( $e['place'] ) . '</small>' : '' ) . '</span></li>';
	}
	return $h . '</ul>';
}

/** .ics：可以加進 Google、Apple、Outlook 日曆 */
add_action( 'template_redirect', function () {
	if ( '1' !== hk_get( 'hk_ics' ) ) {
		return;
	}
	$esc = fn( $s ) => str_replace( [ '\\', ',', ';', "\n" ], [ '\\\\', '\,', '\;', '\n' ], $s );
	$o   = [ 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Hechuan//School Calendar//' . ( hk_is_en() ? 'EN' : 'ZH' ), 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:' . $esc( get_bloginfo( 'name' ) ) ];
	foreach ( hk_events( '2000-01-01', '2099-12-31' ) as $e ) {
		array_push( $o, 'BEGIN:VEVENT', 'UID:hk-' . $e['id'] . '-' . get_current_blog_id() . '@hechuan', 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ), 'DTSTART;VALUE=DATE:' . str_replace( '-', '', $e['start'] ), 'DTEND;VALUE=DATE:' . gmdate( 'Ymd', strtotime( $e['end'] . ' +1 day 12:00' ) ), 'SUMMARY:' . $esc( $e['title'] ) );
		if ( $e['place'] ) {
			$o[] = 'LOCATION:' . $esc( $e['place'] );
		}
		$o[] = 'END:VEVENT';
	}
	$o[] = 'END:VCALENDAR';
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="hechuan-calendar.ics"' );
	echo implode( "\r\n", $o ) . "\r\n"; // phpcs:ignore
	exit;
} );
