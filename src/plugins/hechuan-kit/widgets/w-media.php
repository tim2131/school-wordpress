<?php
/** 影音專區：左邊相片輪播，右邊精彩短片 */
class HK_Media extends HK_Widget {
	protected string $id_ = 'media'; protected string $name_ = '相片與影片'; protected string $icon_ = 'eicon-gallery-justified';
	protected function fields(): void {
		$this->text( 'lt', '左邊標題', '相片集錦' );
		$this->num( 'sec', '相片幾秒換一張', 5, 3, 20 );
		$this->items( 'photos', '相片', function ( $r ) {
			$this->img( 'image', '相片', $r );
			$this->text( 'cap', '說明', '', $r );
		}, 'cap' );
		$this->text( 'rt', '右邊標題', '精彩短片' );
		$this->items( 'videos', '影片', function ( $r ) {
			$this->text( 'title', '標題', '', $r );
			$this->text( 'date', '日期', '', $r );
			$this->img( 'poster', '封面', $r );
			$this->text( 'file', '影片網址（mp4 或 YouTube 內嵌網址）', '', $r );
			$this->text( 'vtt', '字幕檔網址（vtt）', '', $r );
		}, 'title' );
	}
	protected function body( array $s ): string {
		$list = $s['photos'] ?: [];
		$n    = count( $list );
		$h    = '<div class="md"><div class="md-l"><h3>' . esc_html( $s['lt'] ) . '</h3><div class="sl ph" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( $s['lt'] ) . '" data-sec="' . (int) $s['sec'] . '"><div class="sl-t">';
		foreach ( $list as $i => $x ) {
			$h .= '<figure class="sl-i' . ( $i ? '' : ' on' ) . '" role="group" aria-roledescription="slide" aria-label="' . ( $i + 1 ) . ' / ' . $n . '"' . ( $i ? ' inert' : '' ) . '>' . $this->pic( $x['image'], 'large', (string) $x['cap'] ) . ( $x['cap'] ? '<figcaption>' . esc_html( $x['cap'] ) . '</figcaption>' : '' ) . '</figure>';
		}
		$h .= '</div>' . ( $n > 1 ? $this->slide_nav( $n ) : '' ) . '</div></div><div class="md-r"><h3>' . esc_html( $s['rt'] ) . '</h3><ul>';
		foreach ( $s['videos'] ?: [] as $x ) {
			$h .= '<li><button type="button" class="vd-c" data-video="' . esc_url( hk_link( $x['file'] ) ) . '" data-vtt="' . esc_url( hk_link( $x['vtt'] ) ) . '" data-title="' . esc_attr( $x['title'] ) . '" aria-label="' . esc_attr( sprintf( hk_t( 'watch' ), $x['title'] ) ) . '"><span class="vd-i">' . $this->pic( $x['poster'], 'large' ) . '<span class="pb"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5l11 7-11 7z"/></svg></span></span><b>' . esc_html( $x['title'] ) . '</b>' . ( $x['date'] ? '<small>' . esc_html( $x['date'] ) . '</small>' : '' ) . '</button></li>';
		}
		return $h . '</ul></div></div>';
	}
}
