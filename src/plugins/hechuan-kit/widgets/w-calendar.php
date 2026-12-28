<?php
/** 行事曆：後台輸入活動就會出現；也可以改接 Google 日曆 */
class HK_Calendar extends HK_Widget {
	protected string $id_ = 'calendar'; protected string $name_ = '行事曆'; protected string $icon_ = 'eicon-calendar';
	protected function fields(): void {
		$this->text( 'google', 'Google 日曆的內嵌網址（留空就用後台的行事曆）' );
	}
	protected function body( array $s ): string {
		$g = (string) $s['google'];
		if ( str_starts_with( $g, 'https://calendar.google.com/calendar/embed' ) ) {
			return '<div class="gcal"><iframe loading="lazy" title="' . esc_attr( hk_t( 'cal' ) ) . '" data-src="' . esc_url( $g ) . '"></iframe></div>';
		}
		$here = hk_here();
		return '<div class="part" data-part data-pager="none">' . hk_month( hk_get( 'mon' ), fn( $m ) => add_query_arg( 'mon', $m, $here ) ) . '</div>';
	}
}
