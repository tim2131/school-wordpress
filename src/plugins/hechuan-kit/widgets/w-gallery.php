<?php
/** 自動相簿：讀「相簿」分類的文章，編輯器裡可以拖拉排序 */
class HK_Gallery extends HK_Widget {
	protected string $id_ = 'gallery'; protected string $name_ = '自動相簿'; protected string $icon_ = 'eicon-gallery-grid';
	protected function fields(): void {
		$this->num( 'count', '一頁幾本', 12, 1, 48 );
		$this->pick( 'pager', '分頁', [ '' => '不要（首頁用）', 'yes' => '要（相簿頁用）' ], '' );
		$this->add_control( 'tip', [ 'type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => '在右邊的畫面按住相簿就能拖拉排序，放開會自動儲存。首頁和相簿頁用同一個順序。', 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info' ] );
	}
	protected function body( array $s ): string {
		$ids = hk_album_ids();
		$per = max( 1, (int) $s['count'] );
		$max = (int) ceil( count( $ids ) / $per );
		$pg  = $s['pager'] ? min( max( 1, (int) hk_get( 'pg' ) ), max( 1, $max ) ) : 1;
		$now = array_slice( $ids, ( $pg - 1 ) * $per, $per );
		if ( ! $now ) {
			return '<p class="none">' . esc_html( hk_t( 'none' ) ) . '</p>';
		}
		$here = hk_here();
		return '<div class="part" data-part data-pager="pages"><ul class="ga">' . implode( '', array_map( 'hk_album_card', $now ) ) . '</ul>' . ( $s['pager'] ? hk_pager( $pg, $max, fn( $n ) => $n > 1 ? add_query_arg( 'pg', $n, $here ) : $here ) : '' ) . '</div>';
	}
}
