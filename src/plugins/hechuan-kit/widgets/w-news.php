<?php
/** 分類公告：頁籤、分頁、載入更多。頁籤和頁數寫在網址，換頁、返回、從別頁點進來都會停在原本的位置 */
class HK_News extends HK_Widget {
	protected string $id_ = 'news'; protected string $name_ = '分類公告'; protected string $icon_ = 'eicon-tabs';
	/** 大方塊頁籤沒有另外選圖示時，依分類自動配 */
	private const ICONS = [ 'notice' => 'horn', 'office' => 'office', 'gazette' => 'paper', 'honor' => 'medal', 'result' => 'cap', 'grant' => 'coin', '@calendar' => 'calendar' ];
	protected function fields(): void {
		$this->items( 'tabs', '頁籤', function ( $r ) {
			$this->text( 'label', '頁籤文字', '', $r );
			$this->pick( 'cat', '分類', [ '*' => '全部公告', '@calendar' => '行事曆', '@link' => '連到其他頁面' ] + $this->cats(), '*', $r );
			$this->link( 'link', '連到哪裡（分類選「連到其他頁面」時）', $r );
			$this->text( 'en', '英文小標（列表上方的大標題用）', '', $r );
			$this->pick( 'icon', '圖示（頁籤樣式選「大方塊」時）', [ '' => '依分類自動選' ] + hk_glyphs(), '', $r );
		}, 'label' );
		$this->pick( 'look', '頁籤樣式', [ 'line' => '一般頁籤', 'cards' => '大方塊（首頁用）' ], 'line' );
		$this->pick( 'style', '排法', [ 'mix' => '兩張卡片加列表', 'brief' => '兩欄簡短列表', 'cards' => '卡片', 'rows' => '列表' ], 'rows' );
		$this->pick( 'heading', '列表上方顯示分類大標題', [ '' => '不要', 'yes' => '要' ], '' );
		$this->num( 'count', '一次幾則', 6, 1, 24 );
		$this->pick( 'pager', '換頁方式', [ 'none' => '不換頁', 'pages' => '頁碼', 'more' => '載入更多' ], 'none' );
	}
	protected function body( array $s ): string {
		$tabs = $s['tabs'] ?: [ [ 'label' => hk_t( 'every' ), 'cat' => '*' ] ];
		$here = hk_here();
		$want = hk_get( 'tab' );
		$cur  = $tabs[0];
		foreach ( $tabs as $t ) {
			if ( '' !== $want && $want === $this->slug( $t['cat'] ) ) {
				$cur = $t;
			}
		}
		$slug = $this->slug( $cur['cat'] );
		$url  = fn( $tab, $pg = 1 ) => add_query_arg( array_filter( [ 'tab' => $tab === $this->slug( $tabs[0]['cat'] ) ? null : $tab, 'pg' => $pg > 1 ? $pg : null ] ), $here );
		$h    = '';
		if ( count( $tabs ) > 1 ) {
			$big = 'cards' === $s['look'];
			$h  .= '<div class="tabs' . ( $big ? ' tabs-big n' . count( $tabs ) : '' ) . '" data-tabs><nav class="tabs-in" aria-label="' . ( hk_is_en() ? 'Categories' : '公告分類' ) . '">';
			foreach ( $tabs as $t ) {
				$k  = $this->slug( $t['cat'] );
				$to = '@link' === $t['cat'] ? hk_link( $t['link'] ?? '' ) : $url( $k );
				$h .= '<a href="' . esc_url( $to ) . '"' . ( '@link' === $t['cat'] ? '' : ' data-tab="' . esc_attr( $k ) . '"' ) . ( $k === $slug ? ' class="on" aria-current="true"' : '' ) . '>' . ( $big ? hk_glyph( ( $t['icon'] ?? '' ) ?: ( self::ICONS[ $t['cat'] ] ?? 'chat' ) ) : '' ) . '<span>' . esc_html( $t['label'] ) . '</span></a>';
			}
			$h .= '</nav><div class="tabs-bar" aria-hidden="true" hidden><i></i></div></div>';
		}
		$h .= '<div class="part" data-part data-pager="' . esc_attr( $s['pager'] ) . '">';
		if ( $s['heading'] ) {
			$h .= '<div class="ti ti-c"><h2>' . esc_html( $cur['label'] ) . '</h2>' . ( $cur['en'] ? '<p class="en" lang="en">' . esc_html( $cur['en'] ) . '</p>' : '' ) . '</div>';
		}
		if ( '@calendar' === $cur['cat'] ) {
			return $h . hk_month( hk_get( 'mon' ), fn( $m ) => add_query_arg( [ 'tab' => 'calendar', 'mon' => $m ], $here ), 'brief' !== $s['style'] ) . '</div>';
		}
		$pg = 'none' === $s['pager'] ? 1 : max( 1, (int) hk_get( 'pg' ) );
		$a  = [ 'post_type' => 'post', 'posts_per_page' => (int) $s['count'], 'paged' => $pg, 'ignore_sticky_posts' => true, 'no_found_rows' => 'none' === $s['pager'] ];
		if ( '*' === $cur['cat'] ) {
			$a['tax_query'] = [ [ 'taxonomy' => 'category', 'field' => 'slug', 'terms' => [ 'album', 'life' ], 'operator' => 'NOT IN' ] ]; // phpcs:ignore
		} else {
			$a['category_name'] = $cur['cat'];
		}
		$q   = new WP_Query( $a );
		$ids = wp_list_pluck( $q->posts, 'ID' );
		if ( ! $ids ) {
			return $h . '<p class="none">' . esc_html( hk_t( 'none' ) ) . '</p></div>';
		}
		if ( 'mix' === $s['style'] ) {
			$h .= '<div class="mix">';
			foreach ( $ids as $i => $id ) {
				$h .= $i < 2 ? hk_card( $id ) : ( 2 === $i ? '<ul class="mix-l">' : '' ) . '<li>' . hk_row( $id ) . '</li>';
			}
			return $h . ( count( $ids ) > 2 ? '</ul>' : '' ) . '</div></div>';
		}
		$h .= '<ul class="' . ( [ 'cards' => 'gr', 'brief' => 'brief' ][ $s['style'] ] ?? 'rows' ) . '" data-list>';
		foreach ( $ids as $id ) {
			$h .= '<li>' . ( [ 'cards' => 'hk_card', 'brief' => 'hk_brief' ][ $s['style'] ] ?? 'hk_row' )( $id ) . '</li>';
		}
		$h .= '</ul>';
		if ( 'pages' === $s['pager'] ) {
			$h .= hk_pager( $pg, (int) $q->max_num_pages, fn( $n ) => $url( $slug, $n ) );
		} elseif ( 'more' === $s['pager'] && $pg < $q->max_num_pages ) {
			$h .= '<p class="center"><a class="btn line" data-more href="' . esc_url( $url( $slug, $pg + 1 ) ) . '">' . esc_html( hk_t( 'more' ) ) . '</a></p>';
		}
		return $h . '</div>';
	}
	private function slug( string $cat ): string {
		return [ '*' => 'all', '@calendar' => 'calendar', '@link' => '' ][ $cat ] ?? $cat;
	}
}
