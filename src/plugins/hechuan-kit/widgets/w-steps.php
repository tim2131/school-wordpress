<?php
/** 步驟／年表：入學流程、校史 */
class HK_Steps extends HK_Widget {
	protected string $id_ = 'steps'; protected string $name_ = '步驟與年表'; protected string $icon_ = 'eicon-time-line';
	protected function fields(): void {
		$this->pick( 'style', '排法', [ 'flow' => '橫向步驟', 'years' => '直向年表' ], 'flow' );
		$this->items( 'items', '項目', function ( $r ) {
			$this->text( 'mark', '日期或年份', '', $r );
			$this->text( 'title', '標題', '', $r );
			$this->area( 'text', '說明', '', $r );
		}, 'title' );
	}
	protected function body( array $s ): string {
		$h = '<ol class="sp sp-' . esc_attr( $s['style'] ) . '">';
		foreach ( $s['items'] ?: [] as $x ) {
			$h .= '<li><em>' . esc_html( $x['mark'] ) . '</em><b>' . esc_html( $x['title'] ) . '</b>' . ( $x['text'] ? '<span>' . hk_keep( $x['text'] ) . '</span>' : '' ) . '</li>';
		}
		return $h . '</ol>';
	}
}
