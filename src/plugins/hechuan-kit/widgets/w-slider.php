<?php
/** 輪播：箭頭、圓點、暫停、滑動、鍵盤；文字是真的文字，縮放不會被切到 */
class HK_Slider extends HK_Widget {
	protected string $id_ = 'slider'; protected string $name_ = '輪播'; protected string $icon_ = 'eicon-slides'; protected bool $has_head = false;
	protected function fields(): void {
		$this->img( 'bg', '後面的背景圖' );
		$this->num( 'sec', '幾秒換一張', 6, 3, 20 );
		$this->items( 'slides', '投影片', function ( $r ) {
			$this->text( 'tag', '標籤', '', $r );
			$this->area( 'title', '標題（可換行）', '', $r );
			$this->area( 'text', '說明', '', $r );
			$this->text( 'b1', '按鈕一', '', $r );
			$this->link( 'l1', '按鈕一連結', $r );
			$this->text( 'b2', '按鈕二', '', $r );
			$this->link( 'l2', '按鈕二連結', $r );
			$this->img( 'image', '插圖', $r );
			$this->pick( 'side', '文字位置', [ 'right' => '右邊', 'left' => '左邊' ], 'right', $r );
		}, 'title' );
	}
	protected function body( array $s ): string {
		$list = $s['slides'] ?: [];
		$n    = count( $list );
		$bg   = $s['bg']['url'] ?? '';
		$h    = '<div class="sl" role="region" aria-roledescription="carousel" aria-label="' . ( hk_is_en() ? 'Highlights' : '重點消息' ) . '" data-sec="' . (int) $s['sec'] . '"' . ( $bg ? ' style="--bg:url(' . esc_url( $bg ) . ')"' : '' ) . '><div class="sl-t">';
		foreach ( $list as $i => $x ) {
			$h .= '<div class="sl-i s-' . esc_attr( $x['side'] ) . ( 0 === $i ? ' on' : '' ) . '" role="group" aria-roledescription="slide" aria-label="' . ( $i + 1 ) . ' / ' . $n . '"' . ( $i ? ' inert' : '' ) . '><div class="sl-p">' . $this->pic( $x['image'], 'full', '', 0 !== $i ) . '</div><div class="sl-x">';
			$h .= $x['tag'] ? '<span class="sl-tag">' . esc_html( $x['tag'] ) . '</span>' : '';
			$h .= '<h2>' . nl2br( esc_html( $x['title'] ) ) . '</h2>' . ( $x['text'] ? '<p>' . hk_keep( $x['text'] ) . '</p>' : '' ) . '<div class="sl-b">';
			foreach ( [ [ 'b1', 'l1', '' ], [ 'b2', 'l2', ' line' ] ] as [ $b, $l, $c ] ) {
				if ( $x[ $b ] ) {
					$h .= '<a class="btn' . $c . '" href="' . esc_url( hk_link( $x[ $l ] ) ) . '">' . esc_html( $x[ $b ] ) . ( $c ? '' : hk_svg( 'more' ) ) . '</a>';
				}
			}
			$h .= '</div></div></div>';
		}
		$h .= '</div>';
		$h .= $n > 1 ? $this->slide_nav( $n ) : '';
		return $h . '</div>';
	}
}
