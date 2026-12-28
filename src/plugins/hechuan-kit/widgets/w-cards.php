<?php
/** 圖片卡片：箭頭標題加一排圖片入口 */
class HK_Cards extends HK_Widget {
	protected string $id_ = 'cards'; protected string $name_ = '圖片卡片'; protected string $icon_ = 'eicon-image-box'; protected bool $has_head = false;
	protected function fields(): void {
		$this->text( 'title', '標題（不填就只有圖片）' );
		$this->text( 'sub', '小標' );
		$this->text( 'more_text', '按鈕文字' );
		$this->link( 'more_link', '按鈕連結' );
		$this->items( 'items', '卡片', function ( $r ) {
			$this->text( 'label', '文字', '', $r );
			$this->img( 'image', '圖片', $r );
			$this->link( 'link', '連結', $r );
		}, 'label' );
	}
	protected function body( array $s ): string {
		$h = '<div class="cta' . ( $s['title'] ? ' with-t' : '' ) . '">';
		if ( $s['title'] ) {
			$u  = hk_link( $s['more_link'] );
			$h .= '<div class="cta-t"><h2>' . esc_html( $s['title'] ) . '</h2>' . ( $s['sub'] ? '<p class="en">' . esc_html( $s['sub'] ) . '</p>' : '' ) . ( $u ? '<a class="btn round" href="' . esc_url( $u ) . '">' . esc_html( $s['more_text'] ?: hk_t( 'all' ) ) . hk_svg( 'more' ) . '</a>' : '' ) . '</div>';
		}
		$h .= '<ul class="cta-l n' . count( $s['items'] ?: [] ) . '">';
		foreach ( $s['items'] ?: [] as $x ) {
			$h .= '<li><a href="' . esc_url( hk_link( $x['link'] ) ) . '"><span class="cta-i">' . $this->pic( $x['image'], 'large' ) . '</span><span class="cta-b"><b>' . esc_html( $x['label'] ) . '</b><em aria-hidden="true">' . esc_html( hk_t( 'view' ) ) . hk_svg( 'more' ) . '</em></span></a></li>';
		}
		return $h . '</ul></div>';
	}
}
