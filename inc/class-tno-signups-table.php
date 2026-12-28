<?php
/**
 * Table of signups in the dashboard.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Tno_Signups_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( array( 'singular' => 'signup', 'plural' => 'signups', 'ajax' => false ) );
	}

	public function get_columns(): array {
		return array(
			'cb'         => '<input type="checkbox">',
			'contact'    => 'ایمیل / موبایل',
			'name'       => 'نام',
			'form'       => 'فرم',
			'created_at' => 'تاریخ',
			'sync'       => 'ارسال به سرویس',
		);
	}

	protected function get_sortable_columns(): array {
		return array( 'contact' => array( 'contact', false ), 'created_at' => array( 'created_at', true ) );
	}

	protected function get_bulk_actions(): array {
		return array( 'send' => 'ارسال به سرویس خبرنامه', 'delete' => 'حذف' );
	}

	public function prepare_items(): void {
		global $wpdb;
		$table  = tno_signups_table();
		$where  = tno_signups_where();
		$per    = $this->get_items_per_page( 'tno_signups_per_page', 20 );
		$by     = isset( $_GET['orderby'] ) && 'contact' === $_GET['orderby'] ? 'contact' : 'created_at'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$dir    = isset( $_GET['order'] ) && 'asc' === $_GET['order'] ? 'ASC' : 'DESC'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $where" ); // phpcs:ignore WordPress.DB.PreparedSQL
		$offset = ( $this->get_pagenum() - 1 ) * $per;

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'contact' );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $per ) );
		$this->items = $wpdb->get_results( "SELECT * FROM $table WHERE $where ORDER BY $by $dir, id $dir LIMIT " . (int) $per . ' OFFSET ' . (int) $offset ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	public function no_items(): void {
		echo 'عضویتی پیدا نشد.';
	}

	protected function extra_tablenav( $which ): void {
		if ( 'top' !== $which ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$now = static fn( string $key ): string => isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) : '';
		// phpcs:enable
		echo '<div class="alignleft actions">';
		foreach ( array( 'form' => array( 'همه فرم‌ها' ), 'state' => array( 'همه وضعیت‌ها' ) ) as $key => $first ) {
			echo '<select name="' . esc_attr( $key ) . '" aria-label="' . esc_attr( $first[0] ) . '"><option value="">' . esc_html( $first[0] ) . '</option>';
			foreach ( 'form' === $key ? tno_signup_forms() : tno_signup_states() as $value => $label ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $now( $key ), $value, false ), esc_html( $label ) );
			}
			echo '</select>';
		}
		foreach ( array( 'from' => 'از ۱۴۰۵/۰۱/۰۱', 'to' => 'تا ۱۴۰۵/۱۲/۲۹' ) as $key => $label ) {
			printf( '<input type="text" name="%s" value="%s" placeholder="%s" aria-label="%s" size="12" inputmode="numeric">', esc_attr( $key ), esc_attr( $now( $key ) ), esc_attr( $label ), esc_attr( 'from' === $key ? 'از تاریخ' : 'تا تاریخ' ) );
		}
		submit_button( 'فیلتر', '', 'filter_action', false );
		echo '</div>';
	}

	protected function column_cb( $item ): string {
		return '<input type="checkbox" name="signup[]" value="' . (int) $item->id . '" aria-label="' . esc_attr( 'انتخاب ' . $item->contact ) . '">';
	}

	protected function column_contact( $item ): string {
		$html = '<strong><bdi dir="ltr">' . esc_html( $item->contact ) . '</bdi></strong>';
		if ( $item->email && $item->phone ) {
			$html .= '<br><bdi dir="ltr">' . esc_html( $item->phone ) . '</bdi>';
		}
		$link = fn( string $action ): string => wp_nonce_url( tno_signups_url( array( 'action' => $action, 'signup' => (int) $item->id ) ), 'bulk-signups' );
		$acts = array();
		if ( tno_signup_route_ready( $item->form ) ) {
			$acts['send'] = '<a href="' . esc_url( $link( 'send' ) ) . '">ارسال به سرویس</a>';
		}
		if ( $item->user_id && get_userdata( (int) $item->user_id ) ) {
			$acts['user'] = '<a href="' . esc_url( get_edit_user_link( (int) $item->user_id ) ) . '">پروفایل کاربر</a>';
		}
		$acts['delete'] = '<a href="' . esc_url( $link( 'delete' ) ) . '" onclick="return confirm(\'این مورد حذف شود؟\')">حذف</a>';
		return $html . $this->row_actions( $acts );
	}

	protected function column_created_at( $item ): string {
		$time = (int) $item->created_at;
		return $time ? esc_html( tno_jalali_label( $time ) ) . '<br><small>' . esc_html( tno_fa_digits( tno_local_date( 'H:i', $time ) ) ) . '</small>' : 'نامشخص';
	}

	protected function column_form( $item ): string {
		$html = esc_html( tno_signup_forms()[ $item->form ] ?? $item->form );
		return $item->page ? $html . '<br><small><a href="' . esc_url( $item->page ) . '" target="_blank" rel="noopener">صفحه ثبت</a></small>' : $html;
	}

	protected function column_sync( $item ): string {
		$state = $item->sync ?: 'none';
		$html  = '<span class="tno-signup-state is-' . esc_attr( $state ) . '">' . esc_html( tno_signup_states()[ $state ] ?? $state ) . '</span>';
		return '' === $item->sync_note ? $html : $html . '<br><small>' . esc_html( $item->sync_note ) . '</small>';
	}

	protected function column_default( $item, $column_name ): string {
		$value = (string) ( $item->$column_name ?? '' );
		return '' === $value ? '-' : esc_html( $value );
	}
}
