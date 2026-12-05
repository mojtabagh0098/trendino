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
	if ( 'product_page_tno-product-labels' === $hook ) {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".tno-label-color").wpColorPicker();});' );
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
	echo '<span class="tno-product-label-ids" data-label-ids="' . esc_attr( wp_json_encode( is_wp_error( $ids ) ? array() : $ids ) ) . '">';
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
	$icon_html = 'dot' === $icon ? '<span class="tno-label-icon tno-label-icon--dot" aria-hidden="true"></span>' : '<svg class="tno-label-icon tno-label-icon--discount" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20.6 13.4 13 21a2 2 0 0 1-2.8 0L3 13.8V3h10.8l6.8 6.8a2.5 2.5 0 0 1 0 3.6ZM8 9a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg>';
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
