<?php
/** 師資：依單位分頁籤 */
class HK_Staff extends HK_Widget {
	protected string $id_ = 'staff'; protected string $name_ = '師資'; protected string $icon_ = 'eicon-person';
	protected function fields(): void {
		$o = [];
		foreach ( (array) get_terms( [ 'taxonomy' => 'hk_dept', 'hide_empty' => false ] ) as $t ) {
			if ( $t instanceof WP_Term ) {
				$o[ $t->slug ] = $t->name;
			}
		}
		$this->add_control( 'only', [ 'label' => '只顯示這些單位（不選就全部）', 'type' => \Elementor\Controls_Manager::SELECT2, 'multiple' => true, 'options' => $o ] );
		$this->pick( 'look', '樣式', [ 'card' => '精簡卡片', 'full' => '詳細資料（學歷、專長、信箱）' ], 'card' );
	}
	protected function body( array $s ): string {
		$terms = array_values( array_filter( (array) get_terms( [ 'taxonomy' => 'hk_dept', 'hide_empty' => true, 'orderby' => 'term_id' ] ), fn( $t ) => $t instanceof WP_Term && ( empty( $s['only'] ) || in_array( $t->slug, (array) $s['only'], true ) ) ) );
		if ( ! $terms ) {
			return '';
		}
		$cur  = hk_get( 'dept' );
		$cur  = in_array( $cur, wp_list_pluck( $terms, 'slug' ), true ) ? $cur : $terms[0]->slug;
		$here = hk_here();
		$h    = '';
		if ( count( $terms ) > 1 ) {
			$h .= '<div class="tabs" data-tabs><nav class="tabs-in" aria-label="' . ( hk_is_en() ? 'Schools' : '單位' ) . '">';
			foreach ( $terms as $i => $t ) {
				$h .= '<a href="' . esc_url( $i ? add_query_arg( 'dept', $t->slug, $here ) : $here ) . '" data-tab="' . esc_attr( $t->slug ) . '"' . ( $t->slug === $cur ? ' class="on" aria-current="true"' : '' ) . '>' . esc_html( $t->name ) . '</a>';
			}
			$h .= '</nav><div class="tabs-bar" aria-hidden="true" hidden><i></i></div></div>';
		}
		$list = get_posts( [ 'post_type' => 'hk_staff', 'numberposts' => 60, 'orderby' => 'menu_order title', 'order' => 'ASC', 'tax_query' => [ [ 'taxonomy' => 'hk_dept', 'field' => 'slug', 'terms' => $cur ] ] ] ); // phpcs:ignore
		$h   .= '<div class="part" data-part data-pager="none"><ul class="st' . ( 'full' === $s['look'] || in_array( count( $list ), [ 2, 4 ], true ) ? ' st-2' : '' ) . '">';
		foreach ( $list as $p ) {
			$m  = fn( $k ) => (string) get_post_meta( $p->ID, $k, true );
			if ( 'full' === $s['look'] ) {
				$en = hk_is_en();
				$h .= '<li class="st-f"><span class="st-i">' . hk_thumb( $p->ID, 'medium' ) . '</span><div class="st-b"><b>' . esc_html( $p->post_title ) . ( $m( 'hk_en' ) ? '<span class="nw" lang="en">' . esc_html( $en ? $m( 'hk_en' ) : '【' . $m( 'hk_en' ) . '】' ) . '</span>' : '' ) . '</b><small>' . esc_html( $m( 'hk_role' ) ) . '</small><dl>';
				foreach ( [ [ 'hk_degree', '學歷', 'Education' ], [ 'hk_subject', '研究領域', 'Research' ], [ 'hk_ext', '聯絡電話', 'Phone' ], [ 'hk_email', '聯絡信箱', 'Email' ] ] as [ $k, $zh, $e ] ) {
					$h .= $m( $k ) ? '<div><dt>' . ( $en ? $e : $zh ) . '</dt><dd>' . str_replace( '@', '@<wbr>', esc_html( $m( $k ) ) ) . '</dd></div>' : '';
				}
				$h .= '</dl></div></li>';
				continue;
			}
			$h .= '<li><span class="st-i">' . hk_thumb( $p->ID, 'medium' ) . '</span><span class="st-b"><small>' . esc_html( $m( 'hk_role' ) ) . '</small><b>' . esc_html( $p->post_title ) . '</b><span>' . esc_html( $m( 'hk_subject' ) ) . '</span>' . ( $m( 'hk_about' ) ? '<span class="st-a">' . hk_keep( $m( 'hk_about' ) ) . '</span>' : '' ) . ( $m( 'hk_ext' ) ? '<span class="st-e">' . ( hk_is_en() ? 'Ext. ' : '分機 ' ) . esc_html( $m( 'hk_ext' ) ) . '</span>' : '' ) . '</span></li>';
		}
		return $h . '</ul></div>';
	}
}
