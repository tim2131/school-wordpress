<?php
/** 快速入口：斜切色塊上的卡片 */
class HK_Quick extends HK_Widget {
	protected string $id_ = 'quick'; protected string $name_ = '快速入口'; protected string $icon_ = 'eicon-info-box'; protected bool $has_head = false;
	protected function fields(): void {
		$this->items( 'items', '卡片', function ( $r ) {
			$this->pick( 'icon', '圖示', hk_glyphs(), 'school', $r );
			$this->text( 'title', '標題', '', $r );
			$this->text( 'text', '說明', '', $r );
			$this->link( 'link', '連結', $r );
		}, 'title' );
	}
	protected function body( array $s ): string {
		$h = '<div class="wrap"><ul class="qk">';
		foreach ( $s['items'] ?: [] as $x ) {
			$h .= '<li><a href="' . esc_url( hk_link( $x['link'] ) ) . '">' . hk_glyph( $x['icon'] ) . '<b>' . esc_html( $x['title'] ) . '</b><span>' . hk_keep( $x['text'] ) . '</span></a></li>';
		}
		return $h . '</ul></div>';
	}
}
