<?php
/** 影片輪播：點封面在視窗裡播放，有字幕 */
class HK_Videos extends HK_Widget {
	protected string $id_ = 'videos'; protected string $name_ = '影片輪播'; protected string $icon_ = 'eicon-media-carousel';
	protected function fields(): void {
		$this->items( 'items', '影片', function ( $r ) {
			$this->text( 'title', '標題', '', $r );
			$this->text( 'time', '長度', '', $r );
			$this->img( 'poster', '封面', $r );
			$this->text( 'file', '影片網址（mp4 或 YouTube 內嵌網址）', '', $r );
			$this->text( 'vtt', '字幕檔網址（vtt）', '', $r );
		}, 'title' );
	}
	protected function body( array $s ): string {
		$h = '<div class="vd" data-rail><ul class="vd-l" tabindex="-1">';
		foreach ( $s['items'] ?: [] as $x ) {
			$h .= '<li><button type="button" class="vd-c" data-video="' . esc_url( hk_link( $x['file'] ) ) . '" data-vtt="' . esc_url( hk_link( $x['vtt'] ) ) . '" data-title="' . esc_attr( $x['title'] ) . '" aria-label="' . esc_attr( sprintf( hk_t( 'watch' ), $x['title'] ) ) . '"><span class="vd-i">' . $this->pic( $x['poster'], 'hk-card' ) . '<span class="pb"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5l11 7-11 7z"/></svg></span>' . ( $x['time'] ? '<span class="vd-n">' . esc_html( $x['time'] ) . '</span>' : '' ) . '</span><b>' . esc_html( $x['title'] ) . '</b></button></li>';
		}
		return $h . '</ul><button type="button" class="arw l" data-rail-go="-1" aria-label="' . esc_attr( hk_t( 'slidep' ) ) . '">' . hk_svg( 'left' ) . '</button><button type="button" class="arw r" data-rail-go="1" aria-label="' . esc_attr( hk_t( 'sliden' ) ) . '">' . hk_svg( 'right' ) . '</button></div>';
	}
}
