<?php
/** 文章卡片：指定分類的最新幾則 */
class HK_Posts extends HK_Widget {
	protected string $id_ = 'posts'; protected string $name_ = '文章卡片'; protected string $icon_ = 'eicon-post-list';
	protected function fields(): void {
		$this->pick( 'cat', '分類', $this->cats(), 'life' );
		$this->num( 'count', '幾則', 3, 1, 12 );
		$this->pick( 'slash', '斜切色塊', [ '' => '不要', 'yes' => '要' ], '' );
	}
	protected function body( array $s ): string {
		$h = '<ul class="gr">';
		foreach ( get_posts( [ 'category_name' => $s['cat'], 'numberposts' => (int) $s['count'], 'fields' => 'ids' ] ) as $id ) {
			$h .= '<li>' . hk_card( $id ) . '</li>';
		}
		return $h . '</ul>' . ( $s['slash'] ? '<span class="slash" aria-hidden="true"></span>' : '' );
	}
}
