<?php
/** 手風琴：修業規則、入學管道、常見問題 */
class HK_Accordion extends HK_Widget {
	protected string $id_ = 'accordion'; protected string $name_ = '手風琴'; protected string $icon_ = 'eicon-accordion';
	protected function fields(): void {
		$this->pick( 'open', '一開始', [ 'first' => '打開第一個', 'none' => '全部收起來' ], 'first' );
		$this->pick( 'look', '樣式', [ 'list' => '一欄', 'duo' => '兩欄，每項上面有標題' ], 'list' );
		$this->items( 'items', '項目', function ( $r ) {
			$this->text( 'title', '標題', '', $r );
			$this->text( 'label', '收合列的文字（兩欄樣式用）', '', $r );
			$r->add_control( 'text', [ 'label' => '內容', 'type' => \Elementor\Controls_Manager::WYSIWYG ] );
		}, 'title' );
	}
	protected function body( array $s ): string {
		$duo = 'duo' === $s['look'];
		$h   = '<div class="ac' . ( $duo ? ' ac-duo' : '' ) . '">';
		foreach ( $s['items'] ?: [] as $i => $x ) {
			$h .= $duo ? '<div class="ac-g"><h3>' . esc_html( $x['title'] ) . '</h3>' : '';
			$h .= '<details' . ( 0 === $i && 'first' === $s['open'] ? ' open' : '' ) . '><summary>' . esc_html( $duo ? ( $x['label'] ?: $x['title'] ) : $x['title'] ) . '</summary><div class="ac-b prose">' . hk_rich( (string) $x['text'] ) . '</div></details>' . ( $duo ? '</div>' : '' );
		}
		return $h . '</div>';
	}
}
