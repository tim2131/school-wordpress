<?php
/** 聯絡表單：送到後台的收件匣 */
class HK_Form extends HK_Widget {
	protected string $id_ = 'form'; protected string $name_ = '聯絡表單'; protected string $icon_ = 'eicon-form-horizontal';
	protected function fields(): void {
		$this->area( 'topics', '想問什麼（每行一個）' );
		$this->pick( 'date', '日期欄位', [ '' => '不要', 'yes' => '要（預約參觀）' ], 'yes' );
		$this->text( 'thanks', '送出後的文字' );
	}
	protected function body( array $s ): string {
		$en = hk_is_en() ? 1 : 0;
		$l  = fn( $k ) => HK_FORM_FIELDS[ $k ][ $en ];
		$i  = $this->get_id();
		$rq = '<span class="rq" aria-hidden="true">*</span>';
		$f  = fn( $k, $in, $r = false ) => '<p class="f f-' . $k . '"><label for="' . "$k-$i" . '">' . esc_html( $l( $k ) ) . ( $r ? $rq : '' ) . '</label>' . $in . '<span class="er" id="er-' . "$k-$i" . '" hidden></span></p>';
		$h  = '<form class="fm" data-form novalidate action="' . esc_url( rest_url( 'hk/v1/contact' ) ) . '" data-ok="' . esc_attr( $s['thanks'] ?: ( $en ? 'Thank you. We will reply within two working days.' : '收到了，我們會在兩個工作天內回覆。' ) ) . '" data-wait="' . ( $en ? 'Sending…' : '送出中…' ) . '" data-fail="' . esc_attr( hk_form_error( 'fail' ) ) . '">';
		$h .= $f( 'name', '<input id="name-' . $i . '" name="name" autocomplete="name" maxlength="60" required aria-describedby="er-name-' . $i . '">', true );
		$h .= $f( 'email', '<input id="email-' . $i . '" name="email" type="email" autocomplete="email" inputmode="email" maxlength="120" required aria-describedby="er-email-' . $i . '">', true );
		$t  = array_filter( array_map( 'trim', explode( "\n", (string) $s['topics'] ) ) );
		if ( $t ) {
			$h .= $f( 'topic', '<select id="topic-' . $i . '" name="topic">' . implode( '', array_map( fn( $x ) => '<option>' . esc_html( $x ) . '</option>', $t ) ) . '</select>' );
		}
		if ( $s['date'] ) {
			$h .= $f( 'date', '<input id="date-' . $i . '" name="date" type="date" min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '">' );
		}
		$h .= $f( 'text', '<textarea id="text-' . $i . '" name="text" rows="5" maxlength="1500" required aria-describedby="er-text-' . $i . '"></textarea>', true );
		$h .= '<p class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></p>';
		$h .= '<p class="f-go"><button class="btn" type="submit">' . ( $en ? 'Send' : '送出' ) . hk_svg( 'more' ) . '</button><span class="fm-s" role="status" aria-live="polite"></span></p>';
		return $h . '</form>';
	}
}
