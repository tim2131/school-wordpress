<?php
/** 圖文段落 */
class HK_Text extends HK_Widget {
	protected string $id_ = 'text'; protected string $name_ = '圖文段落'; protected string $icon_ = 'eicon-image-before-after';
	protected function fields(): void {
		$this->add_control( 'text', [ 'label' => '內容', 'type' => \Elementor\Controls_Manager::WYSIWYG ] );
		$this->img( 'image', '圖片（可以不放）' );
		$this->text( 'alt', '圖片說明' );
		$this->pick( 'side', '圖片位置', [ 'right' => '右邊', 'left' => '左邊' ], 'right' );
		$this->pick( 'size', '圖片大小', [ '' => '一般', 'small' => '小（人像）' ], '' );
	}
	protected function body( array $s ): string {
		$p = $this->pic( $s['image'], 'large', (string) $s['alt'] );
		return '<div class="tx' . ( $p ? ' tx-' . esc_attr( $s['side'] ) . ( $s['size'] ? ' tx-small' : '' ) : '' ) . '"><div class="prose">' . hk_rich( (string) $s['text'] ) . '</div>' . ( $p ? '<figure>' . $p . '</figure>' : '' ) . '</div>';
	}
}
