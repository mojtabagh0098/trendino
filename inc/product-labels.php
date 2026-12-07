<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'tno_register_product_label_taxonomy' );
function tno_register_product_label_taxonomy() {
	register_taxonomy( 'tno_product_label', array( 'product' ), array(
		'labels'             => array( 'name' => 'لیبل‌های محصول', 'singular_name' => 'لیبل محصول' ),
		'public'             => false,
		'show_ui'            => false,
		'show_in_rest'       => false,
		'hierarchical'       => false,
		'show_admin_column'  => false,
		'query_var'          => false,
		'rewrite'            => false,
	) );
}

add_action( 'admin_menu', 'tno_product_labels_admin_menu', 99 );
function tno_product_labels_admin_menu() {
	add_submenu_page( 'edit.php?post_type=product', 'مدیریت لیبل‌ها', 'لیبل‌ها', 'manage_woocommerce', 'tno-product-labels', 'tno_product_labels_admin_page' );
}

add_action( 'admin_enqueue_scripts', 'tno_product_labels_admin_assets' );
function tno_product_labels_admin_assets( $hook ) {
	$screen            = get_current_screen();
	$is_labels_page    = ( 'product_page_tno-product-labels' === $hook );
	$is_product_screen = $screen && 'product' === $screen->post_type && in_array( $hook, array( 'edit.php', 'post.php', 'post-new.php' ), true );

	if ( $is_labels_page ) {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".tno-label-color").wpColorPicker();});' );
	}
	if ( $is_labels_page || $is_product_screen ) {
		wp_enqueue_style( 'tno-product-labels-admin', get_template_directory_uri() . '/assets/css/product-labels-admin.css', array(), '1.0.0' );
	}
}

function tno_product_labels_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'شما اجازه دسترسی به این صفحه را ندارید.' );
	}
	$editing = isset( $_GET['edit'] ) ? get_term( absint( $_GET['edit'] ), 'tno_product_label' ) : null;
	$labels  = get_terms( array( 'taxonomy' => 'tno_product_label', 'hide_empty' => false ) );
	if ( is_wp_error( $labels ) ) {
		$labels = array();
	}
	$bg_color   = $editing ? get_term_meta( $editing->term_id, '_tno_label_bg_color', true ) : '';
	$text_color = $editing ? get_term_meta( $editing->term_id, '_tno_label_text_color', true ) : '';
	if ( ! $text_color && $editing ) {
		$text_color = get_term_meta( $editing->term_id, '_tno_label_color', true );
	}
	$icon_color = $editing ? get_term_meta( $editing->term_id, '_tno_label_icon_color', true ) : '';
	$icon  = $editing ? get_term_meta( $editing->term_id, '_tno_label_icon', true ) : 'dot';
	?>
	<div class="wrap">
		<h1>مدیریت لیبل‌های محصول</h1>
		<?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p>لیبل ذخیره شد.</p></div><?php endif; ?>
		<div style="display:grid;grid-template-columns:minmax(280px,380px) 1fr;gap:24px;max-width:1100px;margin-top:20px">
			<div class="card" style="max-width:none;padding:20px">
				<h2><?php echo $editing ? 'ویرایش لیبل' : 'ساخت لیبل'; ?></h2>
				<form method="post">
					<?php wp_nonce_field( 'tno_save_product_label' ); ?>
					<input type="hidden" name="tno_label_action" value="save">
					<?php if ( $editing ) : ?><input type="hidden" name="term_id" value="<?php echo esc_attr( $editing->term_id ); ?>"><?php endif; ?>
					<p><label for="tno-label-title">عنوان لیبل</label><input class="widefat" id="tno-label-title" name="label_title" required value="<?php echo $editing ? esc_attr( $editing->name ) : ''; ?>"></p>
					<p><label for="tno-label-bg-color">رنگ پس‌زمینه لیبل</label><br><input class="tno-label-color" id="tno-label-bg-color" name="label_bg_color" value="<?php echo esc_attr( $bg_color ?: '#fde4e7' ); ?>"></p>
					<p><label for="tno-label-text-color">رنگ متن لیبل</label><br><input class="tno-label-color" id="tno-label-text-color" name="label_text_color" value="<?php echo esc_attr( $text_color ?: '#e81327' ); ?>"></p>
					<p><label for="tno-label-icon-color">رنگ آیکون لیبل</label><br><input class="tno-label-color" id="tno-label-icon-color" name="label_icon_color" value="<?php echo esc_attr( $icon_color ?: ( $text_color ?: '#e81327' ) ); ?>"></p>
					<p><label for="tno-label-icon">آیکون</label><select class="widefat" id="tno-label-icon" name="label_icon"><option value="dot" <?php selected( $icon, 'dot' ); ?>>نقطه</option><option value="discount" <?php selected( $icon, 'discount' ); ?>>تخفیف</option></select></p>
					<?php submit_button( $editing ? 'ذخیره تغییرات' : 'افزودن لیبل' ); ?>
					<?php if ( $editing ) : ?><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=tno-product-labels' ) ); ?>">انصراف</a><?php endif; ?>
				</form>
			</div>
			<div class="card" style="max-width:none;padding:20px">
				<h2>لیبل‌های ثبت‌شده</h2>
				<table class="widefat striped"><thead><tr><th>عنوان</th><th>پیش‌نمایش</th><th>تعداد محصول</th><th>عملیات</th></tr></thead><tbody>
				<?php if ( ! $labels ) : ?><tr><td colspan="4">هنوز لیبلی ساخته نشده است.</td></tr><?php endif; ?>
				<?php foreach ( $labels as $label ) : ?>
					<tr><td><?php echo esc_html( $label->name ); ?></td><td><?php echo tno_render_product_label_badge( $label, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td><td><?php echo esc_html( (string) $label->count ); ?></td><td><a href="<?php echo esc_url( add_query_arg( array( 'edit' => $label->term_id ), admin_url( 'edit.php?post_type=product&page=tno-product-labels' ) ) ); ?>">ویرایش</a> | <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'tno_delete_product_label', 'term_id' => $label->term_id ), admin_url( 'admin-post.php' ) ), 'tno_delete_product_label_' . $label->term_id ) ); ?>" onclick="return confirm('این لیبل حذف شود؟')">حذف</a></td></tr>
				<?php endforeach; ?>
				</tbody></table>
			</div>
		</div>
	</div>
	<?php
}

add_action( 'admin_init', 'tno_handle_product_label_save' );
function tno_handle_product_label_save() {
	if ( ! is_admin() || empty( $_POST['tno_label_action'] ) || 'save' !== $_POST['tno_label_action'] ) {
		return;
	}
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'شما اجازه انجام این کار را ندارید.' );
	}
	check_admin_referer( 'tno_save_product_label' );
	$title = isset( $_POST['label_title'] ) ? sanitize_text_field( wp_unslash( $_POST['label_title'] ) ) : '';
	if ( '' === $title ) {
		return;
	}
	$term_id = absint( $_POST['term_id'] ?? 0 );
	$result  = $term_id ? wp_update_term( $term_id, 'tno_product_label', array( 'name' => $title ) ) : wp_insert_term( $title, 'tno_product_label' );
	if ( ! is_wp_error( $result ) ) {
		$saved_id = $term_id ?: (int) $result['term_id'];
		$bg_color   = sanitize_hex_color( wp_unslash( $_POST['label_bg_color'] ?? '' ) );
		$text_color = sanitize_hex_color( wp_unslash( $_POST['label_text_color'] ?? '' ) );
		$icon_color = sanitize_hex_color( wp_unslash( $_POST['label_icon_color'] ?? '' ) );
		$icon     = sanitize_key( wp_unslash( $_POST['label_icon'] ?? 'dot' ) );
		update_term_meta( $saved_id, '_tno_label_bg_color', $bg_color ?: '#fde4e7' );
		update_term_meta( $saved_id, '_tno_label_text_color', $text_color ?: '#e81327' );
		update_term_meta( $saved_id, '_tno_label_icon_color', $icon_color ?: ( $text_color ?: '#e81327' ) );
		update_term_meta( $saved_id, '_tno_label_icon', in_array( $icon, array( 'dot', 'discount' ), true ) ? $icon : 'dot' );
		wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=tno-product-labels&updated=1' ) );
		exit;
	}
}

add_action( 'admin_post_tno_delete_product_label', 'tno_handle_product_label_delete' );
function tno_handle_product_label_delete() {
	$term_id = absint( $_GET['term_id'] ?? 0 );
	if ( ! current_user_can( 'manage_woocommerce' ) || ! $term_id ) {
		wp_die( 'شما اجازه انجام این کار را ندارید.' );
	}
	check_admin_referer( 'tno_delete_product_label_' . $term_id );
	wp_delete_term( $term_id, 'tno_product_label' );
	wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=tno-product-labels' ) );
	exit;
}

add_action( 'add_meta_boxes_product', 'tno_product_labels_add_metabox' );
function tno_product_labels_add_metabox() {
	add_meta_box( 'tno_product_plp_meta', 'تنظیمات کارت محصول (ترندینو)', 'tno_product_labels_metabox', 'product', 'side', 'high' );
}

function tno_product_labels_metabox( $post ) {
	wp_nonce_field( 'tno_save_product_assignments', 'tno_product_labels_nonce' );
	$fast_send = get_post_meta( $post->ID, '_tno_fast_send', true );
	echo '<p><label><input type="hidden" name="tno_fast_send_present" value="1"><input type="checkbox" name="tno_fast_send" value="yes" ' . checked( $fast_send, 'yes', false ) . '> ارسال امروز</label></p><hr>';
	$assigned = wp_get_object_terms( $post->ID, 'tno_product_label', array( 'fields' => 'ids' ) );
	$terms = get_terms( array( 'taxonomy' => 'tno_product_label', 'hide_empty' => false ) );
	echo '<input type="hidden" name="tno_product_labels_present" value="1"><div class="tno-product-label-options">';
	if ( is_wp_error( $terms ) || ! $terms ) {
		echo '<p>ابتدا از بخش محصولات ← لیبل‌ها، لیبل بسازید.</p>';
	} else {
		foreach ( $terms as $term ) {
			printf( '<label style="display:flex;align-items:center;gap:7px;margin:8px 0"><input type="checkbox" name="tno_product_labels[]" value="%1$d" %2$s>%3$s</label>', esc_attr( $term->term_id ), checked( in_array( $term->term_id, $assigned, true ), true, false ), tno_render_product_label_badge( $term, true ) );
		}
	}
	echo '</div>';
}

add_action( 'save_post_product', 'tno_save_product_label_assignments', 20 );
function tno_save_product_label_assignments( $post_id ) {
	$is_quick = isset( $_POST['tno_product_labels_present'] ) && isset( $_POST['_inline_edit'] );
	if ( $is_quick ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {
			return;
		}
	} elseif ( empty( $_POST['tno_product_labels_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tno_product_labels_nonce'] ) ), 'tno_save_product_assignments' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$ids = isset( $_POST['tno_product_labels'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['tno_product_labels'] ) ) : array();
	wp_set_object_terms( $post_id, $ids, 'tno_product_label', false );
	if ( isset( $_POST['tno_fast_send_present'] ) ) {
		update_post_meta( $post_id, '_tno_fast_send', isset( $_POST['tno_fast_send'] ) ? 'yes' : 'no' );
	}
}

add_filter( 'manage_edit-product_columns', 'tno_product_labels_column' );
function tno_product_labels_column( $columns ) {
	$columns['tno_product_labels'] = 'لیبل‌ها';
	return $columns;
}

add_action( 'manage_product_posts_custom_column', 'tno_product_labels_column_content', 10, 2 );
function tno_product_labels_column_content( $column, $post_id ) {
	if ( 'tno_product_labels' !== $column ) {
		return;
	}
	$ids = wp_get_object_terms( $post_id, 'tno_product_label', array( 'fields' => 'ids' ) );
	echo '<span class="tno-product-label-ids tno-product-label-list" data-label-ids="' . esc_attr( wp_json_encode( is_wp_error( $ids ) ? array() : $ids ) ) . '">';
	foreach ( wp_get_object_terms( $post_id, 'tno_product_label' ) as $term ) {
		echo tno_render_product_label_badge( $term, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</span>';
}

add_action( 'quick_edit_custom_box', 'tno_product_labels_quick_edit', 10, 2 );
function tno_product_labels_quick_edit( $column, $post_type ) {
	if ( 'product' !== $post_type || 'tno_product_labels' !== $column ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => 'tno_product_label', 'hide_empty' => false ) );
	echo '<fieldset class="inline-edit-col-right"><div class="inline-edit-col"><span class="title">لیبل‌های محصول</span><input type="hidden" name="tno_product_labels_present" value="1">';
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			printf( '<label style="display:block;margin:6px 0"><input type="checkbox" name="tno_product_labels[]" value="%1$d"> %2$s</label>', esc_attr( $term->term_id ), esc_html( $term->name ) );
		}
	}
	echo '</div></fieldset>';
}

add_action( 'admin_footer-edit.php', 'tno_product_labels_quick_edit_template' );
function tno_product_labels_quick_edit_template() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-product' !== $screen->id ) {
		return;
	}
	?>
	<script>
	jQuery(function($){
		var edit = inlineEditPost.edit;
		inlineEditPost.edit = function(id) {
			edit.apply(this, arguments);
			var postId = typeof id === 'object' ? parseInt(this.getId(id), 10) : parseInt(id, 10);
			var row = $('#post-' + postId), ids = [];
			try { ids = JSON.parse(row.find('.tno-product-label-ids').attr('data-label-ids') || '[]'); } catch (e) {}
			var box = $('#edit-' + postId);
			box.find('input[name="tno_product_labels[]"]').each(function(){ $(this).prop('checked', ids.indexOf(parseInt(this.value, 10)) !== -1); });
		};
	});
	</script>
	<?php
}

function tno_render_product_label_badge( $term, $force_inline = false ) {
	$text_color = sanitize_hex_color( get_term_meta( $term->term_id, '_tno_label_text_color', true ) );
	$bg_color   = sanitize_hex_color( get_term_meta( $term->term_id, '_tno_label_bg_color', true ) );
	if ( ! $text_color ) {
		$text_color = sanitize_hex_color( get_term_meta( $term->term_id, '_tno_label_color', true ) );
	}
	$text_color = $text_color ?: '#e81327';
	$icon_color = sanitize_hex_color( get_term_meta( $term->term_id, '_tno_label_icon_color', true ) ) ?: $text_color;
	$icon  = get_term_meta( $term->term_id, '_tno_label_icon', true );
	$icon  = 'discount' === $icon ? 'discount' : 'dot';
	$style = '--tno-label-color:' . $text_color . ';--tno-label-icon-color:' . $icon_color . ';';
	if ( $bg_color ) {
		$style .= '--tno-label-bg:' . $bg_color . ';';
	}
	$icon_html = 'dot' === $icon ? '<span class="tno-label-icon tno-label-icon--dot" aria-hidden="true"><svg width="6" height="6" viewBox="0 0 6 6" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><circle cx="3" cy="3" r="3"/></svg></span>' : '<svg class="tno-label-icon tno-label-icon--discount" width="20" height="20" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M17.2872 10.003L18.2072 8.413C18.3178 8.2217 18.3478 7.99432 18.2908 7.78086C18.2338 7.56739 18.0943 7.38531 17.903 7.27466L16.3114 6.35467V4.52133C16.3114 4.30032 16.2236 4.08836 16.0673 3.93208C15.911 3.7758 15.699 3.688 15.478 3.688H13.6455L12.7264 2.09716C12.6154 1.90626 12.4336 1.76675 12.2205 1.70883C12.1148 1.68018 12.0045 1.67279 11.8959 1.68709C11.7874 1.7014 11.6827 1.73711 11.588 1.79216L9.99637 2.71216L8.4047 1.79133C8.2133 1.68083 7.98585 1.65088 7.77237 1.70808C7.55889 1.76528 7.37688 1.90494 7.26637 2.09633L6.34637 3.688H4.51387C4.29285 3.688 4.08089 3.7758 3.92461 3.93208C3.76833 4.08836 3.68053 4.30032 3.68053 4.52133V6.35383L2.08887 7.27383C1.99389 7.32846 1.91065 7.40132 1.84392 7.48822C1.77719 7.57512 1.72829 7.67434 1.70002 7.7802C1.67176 7.88605 1.66469 7.99645 1.67922 8.10505C1.69375 8.21364 1.7296 8.3183 1.7847 8.413L2.7047 10.003L1.7847 11.593C1.67469 11.7845 1.64484 12.0117 1.70167 12.2251C1.75849 12.4385 1.89737 12.6207 2.08803 12.7322L3.6797 13.6522V15.4847C3.6797 15.7057 3.7675 15.9176 3.92378 16.0739C4.08006 16.2302 4.29202 16.318 4.51303 16.318H6.34637L7.26637 17.9097C7.34014 18.0358 7.44548 18.1405 7.57202 18.2136C7.69855 18.2866 7.84192 18.3255 7.98803 18.3263C8.13303 18.3263 8.2772 18.288 8.40553 18.2138L9.99553 17.2938L11.5872 18.2138C11.7786 18.3242 12.0059 18.3541 12.2193 18.2971C12.4327 18.2401 12.6147 18.1007 12.7255 17.9097L13.6447 16.318H15.4772C15.6982 16.318 15.9102 16.2302 16.0665 16.0739C16.2227 15.9176 16.3105 15.7057 16.3105 15.4847V13.6522L17.9022 12.7322C17.997 12.6774 18.0801 12.6044 18.1467 12.5175C18.2133 12.4306 18.2621 12.3314 18.2904 12.2256C18.3186 12.1198 18.3257 12.0095 18.3113 11.9009C18.2969 11.7924 18.2612 11.6878 18.2064 11.593L17.2872 10.003ZM7.9122 5.828C8.24383 5.82811 8.56184 5.95995 8.79626 6.19453C9.03068 6.42911 9.16231 6.7472 9.1622 7.07883C9.16209 7.41046 9.03024 7.72847 8.79567 7.96289C8.56109 8.19731 8.243 8.32894 7.91137 8.32883C7.57974 8.32872 7.26173 8.19688 7.02731 7.9623C6.79289 7.72772 6.66126 7.40963 6.66137 7.078C6.66148 6.74637 6.79332 6.42836 7.0279 6.19394C7.26248 5.95952 7.58057 5.82789 7.9122 5.828ZM8.1622 13.828L6.82887 12.8288L11.8289 6.16216L13.1622 7.16133L8.1622 13.828ZM12.0789 14.1613C11.9147 14.1613 11.7521 14.1289 11.6004 14.066C11.4487 14.0031 11.3109 13.9109 11.1948 13.7948C11.0787 13.6786 10.9867 13.5408 10.9239 13.389C10.8611 13.2373 10.8288 13.0747 10.8289 12.9105C10.8289 12.7463 10.8613 12.5837 10.9242 12.432C10.9871 12.2803 11.0792 12.1425 11.1954 12.0264C11.3116 11.9104 11.4494 11.8183 11.6012 11.7555C11.7529 11.6927 11.9155 11.6604 12.0797 11.6605C12.4113 11.6606 12.7293 11.7925 12.9638 12.027C13.1982 12.2616 13.3298 12.5797 13.3297 12.9113C13.3296 13.243 13.1977 13.561 12.9632 13.7954C12.7286 14.0298 12.4105 14.1614 12.0789 14.1613Z"/></svg>';
	return '<span class="tno-product-label' . ( $force_inline ? ' tno-product-label--inline' : '' ) . '" style="' . esc_attr( $style ) . '">' . $icon_html . '<span>' . esc_html( $term->name ) . '</span></span>';
}

function tno_get_product_labels_html( $product_id ) {
	$terms = wp_get_object_terms( $product_id, 'tno_product_label' );
	if ( is_wp_error( $terms ) || ! $terms ) {
		$legacy = trim( (string) get_post_meta( $product_id, 'label', true ) );
		if ( '' === $legacy ) {
			return '';
		}
		return '<span class="prod-badge tno-badge--pink"><span class="tno-label-icon tno-label-icon--discount" aria-hidden="true">٪</span><span>' . esc_html( $legacy ) . '</span></span>';
	}
	$output = '<div class="tno-product-label-list">';
	foreach ( $terms as $term ) {
		$output .= tno_render_product_label_badge( $term );
	}
	return $output . '</div>';
}
