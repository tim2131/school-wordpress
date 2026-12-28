<?php
/** 所有元件的共同部分：左標題、右內容的版型，以及欄位的簡寫 */
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;
use Elementor\Repeater;
use Elementor\Utils;

abstract class HK_Widget extends \Elementor\Widget_Base {
	protected string $id_    = '';
	protected string $name_  = '';
	protected string $icon_  = 'eicon-posts-grid';
	protected bool $has_head = true;

	public function get_name() {
		return 'hk-' . $this->id_;
	}
	public function get_title() {
		return $this->name_;
	}
	public function get_icon() {
		return $this->icon_;
	}
	public function get_categories() {
		return [ 'hechuan' ];
	}
	public function get_keywords() {
		return [ 'school', '學校', $this->name_ ];
	}

	abstract protected function fields(): void;
	abstract protected function body( array $s ): string;

	protected function register_controls() {
		if ( $this->has_head ) {
			$this->start_controls_section( 'head', [ 'label' => '標題' ] );
			$this->text( 'title', '標題' );
			$this->text( 'sub', '小標' );
			$this->text( 'more_text', '按鈕文字' );
			$this->link( 'more_link', '按鈕連結' );
			$this->add_control( 'layout', [ 'label' => '標題位置', 'type' => C::SELECT, 'default' => 'side', 'options' => [ 'side' => '左邊', 'top' => '上面' ] ] );
			$this->end_controls_section();
		}
		$this->start_controls_section( 'main', [ 'label' => '內容' ] );
		$this->fields();
		$this->end_controls_section();
	}

	protected function text( string $k, string $l, string $d = '', $to = null ): void {
		( $to ?? $this )->add_control( $k, [ 'label' => $l, 'type' => C::TEXT, 'default' => $d, 'label_block' => true ] );
	}
	protected function area( string $k, string $l, string $d = '', $to = null, string $help = '' ): void {
		( $to ?? $this )->add_control( $k, [ 'label' => $l, 'type' => C::TEXTAREA, 'default' => $d, 'rows' => 4, 'description' => $help ] );
	}
	protected function link( string $k, string $l, $to = null ): void {
		( $to ?? $this )->add_control( $k, [ 'label' => $l, 'type' => C::URL, 'default' => [ 'url' => '' ], 'options' => [ 'url', 'is_external' ] ] );
	}
	protected function img( string $k, string $l, $to = null ): void {
		( $to ?? $this )->add_control( $k, [ 'label' => $l, 'type' => C::MEDIA, 'default' => [ 'url' => '' ] ] );
	}
	protected function num( string $k, string $l, int $d, int $min = 1, int $max = 60 ): void {
		$this->add_control( $k, [ 'label' => $l, 'type' => C::NUMBER, 'default' => $d, 'min' => $min, 'max' => $max ] );
	}
	protected function pick( string $k, string $l, array $o, string $d, $to = null, array $x = [] ): void {
		( $to ?? $this )->add_control( $k, [ 'label' => $l, 'type' => C::SELECT, 'default' => $d, 'options' => $o ] + $x );
	}
	protected function items( string $k, string $l, callable $fn, string $title ): void {
		$r = new Repeater();
		$fn( $r );
		$this->add_control( $k, [ 'label' => $l, 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ ' . $title . ' }}}', 'prevent_empty' => false ] );
	}
	protected function cats(): array {
		$o = [];
		foreach ( get_categories( [ 'hide_empty' => false ] ) as $c ) {
			$o[ $c->slug ] = $c->name;
		}
		return $o;
	}

	/** 圖片：媒體庫的圖用 srcset，沒有就輸出網址 */
	protected function pic( $m, string $size = 'large', string $alt = '', bool $lazy = true ): string {
		$id = (int) ( $m['id'] ?? 0 );
		if ( $id ) {
			return wp_get_attachment_image( $id, $size, false, [ 'alt' => $alt, 'loading' => $lazy ? 'lazy' : 'eager' ] + ( $lazy ? [] : [ 'fetchpriority' => 'high' ] ) );
		}
		return empty( $m['url'] ) ? '' : '<img src="' . esc_url( $m['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="' . ( $lazy ? 'lazy' : 'eager' ) . '">';
	}

	/** 輪播的箭頭、圓點、暫停 */
	protected function slide_nav( int $n ): string {
		$h  = '<button type="button" class="arw l" data-go="-1" aria-label="' . esc_attr( hk_t( 'slidep' ) ) . '">' . hk_svg( 'left' ) . '</button><button type="button" class="arw r" data-go="1" aria-label="' . esc_attr( hk_t( 'sliden' ) ) . '">' . hk_svg( 'right' ) . '</button><div class="dots">';
		for ( $i = 0; $i < $n; $i++ ) {
			$h .= '<button type="button" data-to="' . $i . '" aria-label="' . esc_attr( sprintf( hk_t( 'goto' ), $i + 1 ) ) . '"' . ( $i ? '' : ' aria-current="true"' ) . '></button>';
		}
		$h .= '<button type="button" class="pz" aria-pressed="false" data-pause="' . esc_attr( hk_t( 'pause' ) ) . '" data-play="' . esc_attr( hk_t( 'play' ) ) . '" aria-label="' . esc_attr( hk_t( 'pause' ) ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="pa" d="M6 4h4v16H6zM14 4h4v16h-4z"/><path class="pl" d="M7 4l13 8-13 8z"/></svg></button></div>';
		return $h;
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$body = $this->body( $s );
		if ( ! $this->has_head || empty( $s['title'] ) ) {
			echo '<div class="hk-' . esc_attr( $this->id_ ) . '" data-hk="' . esc_attr( $this->get_id() ) . '">' . $body . '</div>'; // phpcs:ignore
			return;
		}
		$more = hk_link( $s['more_link'] ?? '' );
		echo '<section class="hk-' . esc_attr( $this->id_ ) . ' sec ' . ( 'top' === ( $s['layout'] ?? '' ) ? 'sec-top' : 'sec-side' ) . '" data-hk="' . esc_attr( $this->get_id() ) . '"><div class="ti"><h2>' . esc_html( $s['title'] ) . '</h2>' . ( $s['sub'] ? '<p class="en" lang="en">' . esc_html( $s['sub'] ) . '</p>' : '' ) . ( $more ? '<a class="btn line" href="' . esc_url( $more ) . '">' . esc_html( $s['more_text'] ?: hk_t( 'all' ) ) . hk_svg( 'more' ) . '</a>' : '' ) . '</div><div class="bd">' . $body . '</div></section>'; // phpcs:ignore
	}
}
