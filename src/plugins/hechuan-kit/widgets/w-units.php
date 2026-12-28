<?php
/** 單位卡片：國中部、高中部、高職部 */
class HK_Units extends HK_Widget {
	protected string $id_ = 'units'; protected string $name_ = '單位卡片'; protected string $icon_ = 'eicon-columns';
	protected function fields(): void {
		$this->items( 'items', '單位', function ( $r ) {
			$this->text( 'title', '名稱', '', $r );
			$this->text( 'text', '說明', '', $r );
			$this->text( 'meta', '重點數字', '', $r );
			$this->img( 'image', '圖片（可以不放）', $r );
			$this->link( 'link', '連結', $r );
		}, 'title' );
	}
	protected function body( array $s ): string {
		$n = count( $s['items'] ?: [] );
		$h = '<ul class="un un-' . ( 0 === $n % 3 ? 3 : min( 4, $n ) ) . '">';
		foreach ( $s['items'] ?: [] as $x ) {
			$u  = hk_link( $x['link'] );
			$p  = $this->pic( $x['image'], 'hk-card' );
			$h .= '<li>' . ( $u ? '<a href="' . esc_url( $u ) . '">' : '<div class="as-a">' ) . ( $p ? '<span class="un-img">' . $p . '</span>' : '' ) . '<span class="un-b"><b>' . esc_html( $x['title'] ) . '</b><span>' . hk_keep( $x['text'] ) . '</span>' . ( $x['meta'] ? '<em>' . esc_html( $x['meta'] ) . '</em>' : '' ) . ( $u ? '<i class="go" aria-hidden="true">' . hk_svg( 'more' ) . '</i>' : '' ) . '</span>' . ( $u ? '</a>' : '</div>' ) . '</li>';
		}
		return $h . '</ul>';
	}
}
