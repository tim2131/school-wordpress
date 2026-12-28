<?php
/** 網站導覽：直接讀主選單，選單改了這裡就跟著改 */
class HK_Sitemap extends HK_Widget {
	protected string $id_ = 'sitemap'; protected string $name_ = '網站導覽'; protected string $icon_ = 'eicon-site-map'; protected bool $has_head = false;
	protected function fields(): void {
		$this->add_control( 'tip', [ 'type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => '內容來自「外觀 → 選單」的主選單和頁尾選單。', 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info' ] );
	}
	protected function body( array $s ): string {
		$locs = get_nav_menu_locations();
		$tree = [];
		foreach ( [ 'main', 'footer' ] as $loc ) {
			foreach ( empty( $locs[ $loc ] ) ? [] : (array) wp_get_nav_menu_items( $locs[ $loc ] ) as $i ) {
				$tree[ $loc ][ (int) $i->menu_item_parent ][] = $i;
			}
		}
		$link = fn( $i ) => '<a href="' . esc_url( $i->url ) . '">' . esc_html( $i->title ) . '</a>';
		$h    = '<div class="sm">';
		foreach ( $tree['main'][0] ?? [] as $top ) {
			$h .= '<section><h2>' . $link( $top ) . '</h2>';
			if ( ! empty( $tree['main'][ $top->ID ] ) ) {
				$h .= '<ul>' . implode( '', array_map( fn( $i ) => '<li>' . $link( $i ) . '</li>', $tree['main'][ $top->ID ] ) ) . '</ul>';
			}
			$h .= '</section>';
		}
		if ( ! empty( $tree['footer'][0] ) ) {
			$h .= '<section><h2><span>' . ( hk_is_en() ? 'More' : '其他' ) . '</span></h2><ul>' . implode( '', array_map( fn( $i ) => '<li>' . $link( $i ) . '</li>', $tree['footer'][0] ) ) . '</ul></section>';
		}
		return $h . '</div>';
	}
}
