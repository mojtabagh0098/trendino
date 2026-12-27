<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ۱. افزودن فیلدهای سفارشی در بخش نمایش > فهرست‌ها
 */
add_action( 'wp_nav_menu_item_custom_fields', 'tno_megamenu_custom_fields', 10, 4 );
function tno_megamenu_custom_fields( $item_id, $item, $depth, $args ) {
    $is_megamenu = get_post_meta( $item_id, '_tno_is_megamenu', true );
    $icon_id     = get_post_meta( $item_id, '_tno_menu_icon_id', true );
    $icon_url    = $icon_id ? wp_get_attachment_image_url( $icon_id, 'thumbnail' ) : '';
    $auto_mode   = (string) get_post_meta( $item_id, '_tno_menu_auto', true );
    ?>
    
    <!-- فیلد فعالسازی مگامنو (مخصوص سطح ۰ - آیتم‌های اصلی هدر) -->
    <p class="field-tno-megamenu description description-wide" style="margin: 10px 0;">
        <label for="edit-menu-item-megamenu-<?php echo esc_attr( $item_id ); ?>">
            <input type="checkbox" id="edit-menu-item-megamenu-<?php echo esc_attr( $item_id ); ?>" name="menu_item_tno_megamenu[<?php echo esc_attr( $item_id ); ?>]" value="1" <?php checked( $is_megamenu, '1' ); ?> />
            <strong>فعالسازی مگامنو برای این آیتم (فقط سطح اول)</strong>
        </label>
    </p>

    <p class="field-tno-auto description description-wide" style="margin: 10px 0;">
        <label for="edit-menu-item-tno-auto-<?php echo esc_attr( $item_id ); ?>">
            زیرمنوی خودکار از دسته‌بندی محصولات (فقط سطح اول)<br />
            <select id="edit-menu-item-tno-auto-<?php echo esc_attr( $item_id ); ?>" name="menu_item_tno_auto[<?php echo esc_attr( $item_id ); ?>]">
                <option value="" <?php selected( $auto_mode, '' ); ?>>پیش‌فرض (فقط برای برگه فروشگاه)</option>
                <option value="cats" <?php selected( $auto_mode, 'cats' ); ?>>نمایش دسته‌بندی محصولات</option>
                <option value="off" <?php selected( $auto_mode, 'off' ); ?>>خاموش</option>
            </select>
        </label>
        <span class="description">اگر برای این آیتم زیرمنوی دستی ساخته باشید، همان نمایش داده می‌شود.</span>
    </p>

    <!-- فیلد انتخاب تصویر/آیکون (مخصوص تب‌های سطح ۱ مگامنو) -->
    <div class="field-tno-icon description description-wide" style="margin: 10px 0;">
        <span class="description">تصویر منو (در زیرمنو، مگامنو و منوی موبایل):</span>
        <div class="tno-menu-icon-wrapper" style="display: flex; align-items: center; gap: 10px; margin-top: 6px;">
            <div class="tno-icon-preview" style="width: 44px; height: 44px; border: 1px solid #ddd; border-radius: 6px; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #f9f9f9;">
                <?php if ( $icon_url ) : ?>
                    <img src="<?php echo esc_url( $icon_url ); ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;" alt="" />
                <?php endif; ?>
            </div>
            <input type="hidden" class="tno-menu-icon-id" name="menu_item_tno_icon_id[<?php echo esc_attr( $item_id ); ?>]" value="<?php echo esc_attr( $icon_id ); ?>" />
            <button type="button" class="button tno-upload-icon-btn">انتخاب عکس</button>
            <button type="button" class="button tno-remove-icon-btn" style="<?php echo $icon_id ? '' : 'display:none;'; ?> color: #b32d2e;">حذف</button>
        </div>
    </div>
    <?php
}

/**
 * ۲. ذخیره متادیتای آیتم‌های منو
 */
add_action( 'wp_update_nav_menu_item', 'tno_save_megamenu_custom_fields', 10, 3 );
function tno_save_megamenu_custom_fields( $menu_id, $menu_item_db_id, $args ) {
    // فقط هنگام ذخیره از صفحه فهرست‌ها؛ وگرنه درون‌ریزی یا کد دیگر این مقدارها را پاک می‌کند.
    if ( ! isset( $_POST['menu-item-db-id'][ $menu_item_db_id ] ) ) {
        return;
    }

    $auto_mode = isset( $_POST['menu_item_tno_auto'][ $menu_item_db_id ] ) ? sanitize_key( wp_unslash( $_POST['menu_item_tno_auto'][ $menu_item_db_id ] ) ) : '';
    if ( in_array( $auto_mode, array( 'cats', 'off' ), true ) ) {
        update_post_meta( $menu_item_db_id, '_tno_menu_auto', $auto_mode );
    } else {
        delete_post_meta( $menu_item_db_id, '_tno_menu_auto' );
    }

    // ذخیره وضعیت مگامنو
    if ( isset( $_POST['menu_item_tno_megamenu'][ $menu_item_db_id ] ) ) {
        update_post_meta( $menu_item_db_id, '_tno_is_megamenu', '1' );
    } else {
        delete_post_meta( $menu_item_db_id, '_tno_is_megamenu' );
    }

    // ذخیره آیدی تصویر
    if ( isset( $_POST['menu_item_tno_icon_id'][ $menu_item_db_id ] ) ) {
        $icon_id = absint( $_POST['menu_item_tno_icon_id'][ $menu_item_db_id ] );
        if ( $icon_id > 0 ) {
            update_post_meta( $menu_item_db_id, '_tno_menu_icon_id', $icon_id );
        } else {
            delete_post_meta( $menu_item_db_id, '_tno_menu_icon_id' );
        }
    }
}

/**
 * ۳. لود کردن Media Uploader وردپرس در صفحه فهرست‌ها
 */
add_action( 'admin_enqueue_scripts', 'tno_admin_nav_menus_scripts' );
function tno_admin_nav_menus_scripts( $hook ) {
    if ( 'nav-menus.php' !== $hook ) {
        return;
    }
    wp_enqueue_media();
    
    $inline_js = "
    document.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('tno-upload-icon-btn')) {
            e.preventDefault();
            const btn = e.target;
            const wrapper = btn.closest('.tno-menu-icon-wrapper');
            const input = wrapper.querySelector('.tno-menu-icon-id');
            const preview = wrapper.querySelector('.tno-icon-preview');
            const removeBtn = wrapper.querySelector('.tno-remove-icon-btn');

            const frame = wp.media({
                title: 'انتخاب تصویر منو',
                button: { text: 'استفاده از این تصویر' },
                multiple: false
            });

            frame.on('select', function() {
                const attachment = frame.state().get('selection').first().toJSON();
                input.value = attachment.id;
                const imgUrl = (attachment.sizes && attachment.sizes.thumbnail) ? attachment.sizes.thumbnail.url : attachment.url;
                preview.innerHTML = '<img src=\"' + imgUrl + '\" style=\"max-width:100%;max-height:100%;object-fit:contain;\" />';
                removeBtn.style.display = 'inline-block';
            });

            frame.open();
        }

        if (e.target && e.target.classList.contains('tno-remove-icon-btn')) {
            e.preventDefault();
            const btn = e.target;
            const wrapper = btn.closest('.tno-menu-icon-wrapper');
            wrapper.querySelector('.tno-menu-icon-id').value = '';
            wrapper.querySelector('.tno-icon-preview').innerHTML = '';
            btn.style.display = 'none';
        }
    });
    ";
    wp_add_inline_script( 'media-editor', $inline_js );
}

/**
 * ۴. زیرمنوی خودکار از دسته‌بندی محصولات
 *
 * The menu item that links to the shop page, or any top-level item set to it in the menu editor,
 * gets the product categories as its submenu as long as no submenu was built by hand.
 */
add_filter( 'wp_nav_menu_objects', 'tno_menu_add_category_items', 20, 2 );
function tno_menu_add_category_items( $items, $args ) {
	if ( ( $args->theme_location ?? '' ) !== 'header-menu' || ! taxonomy_exists( 'product_cat' ) ) {
		return $items;
	}

	$with_children = array();
	foreach ( $items as $item ) {
		$with_children[ (int) $item->menu_item_parent ] = true;
	}

	$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
	$added   = array();

	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent !== 0 || isset( $with_children[ (int) $item->ID ] ) ) {
			continue;
		}

		$mode    = isset( $item->tno_auto ) ? $item->tno_auto : get_post_meta( $item->ID, '_tno_menu_auto', true );
		$is_shop = $shop_id > 0 && 'page' === $item->object && (int) $item->object_id === $shop_id;
		if ( 'off' === $mode || ( 'cats' !== $mode && ! $is_shop ) ) {
			continue;
		}

		$root     = 'product_cat' === $item->object ? (int) $item->object_id : 0;
		$children = tno_menu_category_items( $root, (int) $item->ID );
		if ( empty( $children ) ) {
			continue;
		}

		$item->classes[] = 'menu-item-has-children';
		foreach ( $children as $child ) {
			if ( (int) $child->menu_item_parent !== (int) $item->ID ) {
				$item->tno_mega = true; // Two levels or more: the tabbed panel fits better than a plain list.
				break;
			}
		}
		$added = array_merge( $added, $children );
	}

	return array_merge( $items, $added );
}

/**
 * Product categories below $root as menu item objects, three levels deep.
 *
 * @return object[]
 */
function tno_menu_category_items( int $root, int $parent_item_id ): array {
	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'orderby'    => 'menu_order',
		'exclude'    => array( (int) get_option( 'default_product_cat', 0 ) ),
	) );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$by_parent = array();
	foreach ( $terms as $term ) {
		$by_parent[ (int) $term->parent ][] = $term;
	}

	$current   = is_tax( 'product_cat' ) ? (int) get_queried_object_id() : 0;
	$ancestors = $current ? array_map( 'intval', get_ancestors( $current, 'product_cat', 'taxonomy' ) ) : array();
	/** Filters how many categories each level of the automatic submenu shows. */
	$limits = (array) apply_filters( 'tno_menu_category_limits', array( 10, 12, 8 ) );
	$items  = array();

	$walk = static function ( int $term_parent, int $item_parent, int $level ) use ( &$walk, &$items, $by_parent, $limits, $current, $ancestors ): bool {
		if ( empty( $limits[ $level ] ) || empty( $by_parent[ $term_parent ] ) ) {
			return false;
		}
		foreach ( array_slice( $by_parent[ $term_parent ], 0, (int) $limits[ $level ] ) as $term ) {
			$url  = get_term_link( $term );
			$item = tno_menu_make_item( 900000000 + (int) $term->term_id, $term->name, is_wp_error( $url ) ? '' : $url, $item_parent );

			if ( (int) $term->term_id === $current ) {
				$item->current   = true;
				$item->classes[] = 'current-menu-item';
			} elseif ( in_array( (int) $term->term_id, $ancestors, true ) ) {
				$item->classes[] = 'current-menu-ancestor';
			}

			$item->tno_icon_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$items[]           = $item;
			if ( $walk( (int) $term->term_id, (int) $item->ID, $level + 1 ) ) {
				$item->classes[] = 'menu-item-has-children';
			}
		}
		return true;
	};
	$walk( $root, $parent_item_id, 0 );

	return $items;
}

/** A menu item that has no row in the database. */
function tno_menu_make_item( int $id, string $title, string $url, int $parent = 0 ): object {
	return (object) array(
		'ID'               => $id,
		'db_id'            => $id,
		'menu_item_parent' => $parent,
		'object'           => 'custom',
		'object_id'        => 0,
		'type'             => 'custom',
		'title'            => $title,
		'url'              => $url,
		'target'           => '',
		'attr_title'       => '',
		'xfn'              => '',
		'description'      => '',
		'current'          => false,
		'classes'          => array( 'menu-item' ),
		'tno_icon_id'      => 0,
		'tno_auto'         => '',
	);
}

/**
 * Menu shown until the shop owner assigns one: home, shop with its categories, and the blog.
 */
function tno_menu_fallback( $args ) {
	$args  = (object) $args;
	$home  = tno_menu_make_item( 800000001, 'صفحه اصلی', home_url( '/' ) );
	$items = array( $home );
	if ( is_front_page() ) {
		$home->current   = true;
		$home->classes[] = 'current-menu-item';
	}
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$shop           = tno_menu_make_item( 800000002, 'فروشگاه', wc_get_page_permalink( 'shop' ) );
		$shop->tno_auto = 'cats';
		$items[]        = $shop;
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$shop->current   = true;
			$shop->classes[] = 'current-menu-item';
		}
	}
	$blog_id = (int) get_option( 'page_for_posts' );
	if ( $blog_id ) {
		$items[] = tno_menu_make_item( 800000003, get_the_title( $blog_id ), (string) get_permalink( $blog_id ) );
	}

	$items = tno_menu_add_category_items( $items, $args );
	printf(
		'<nav class="%1$s" aria-label="%2$s"><ul class="%3$s">%4$s</ul></nav>',
		esc_attr( $args->container_class ),
		esc_attr( $args->container_aria_label ),
		esc_attr( $args->menu_class ),
		walk_nav_menu_tree( $items, (int) $args->depth, $args ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}

/** Picture of a menu item as an <img>, or an empty string. */
function tno_menu_item_image( $item, string $class, int $size ): string {
	$icon_id = isset( $item->tno_icon_id ) ? (int) $item->tno_icon_id : (int) get_post_meta( $item->ID, '_tno_menu_icon_id', true );
	$url     = $icon_id ? wp_get_attachment_image_url( $icon_id, 'thumbnail' ) : '';

	return $url
		? sprintf( '<span class="%1$s"><img src="%2$s" alt="" width="%3$d" height="%3$d" loading="lazy" decoding="async"></span>', esc_attr( $class ), esc_url( $url ), $size )
		: '';
}

/** Attributes of a menu link, with a leading space. */
function tno_menu_link_attributes( $item ): string {
	$rel  = trim( $item->xfn . ( '_blank' === $item->target ? ' noopener' : '' ) );
	$atts = array(
		'href'         => $item->url,
		'target'       => $item->target,
		'rel'          => $rel,
		'title'        => $item->attr_title,
		'aria-current' => ! empty( $item->current ) ? 'page' : '',
	);
	$html = '';
	foreach ( $atts as $name => $value ) {
		if ( (string) $value !== '' ) {
			$html .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
		}
	}
	return $html;
}

function tno_menu_item_title( $item, $args, int $depth ): string {
	$title = apply_filters( 'the_title', $item->title, $item->ID );
	return wp_kses_post( apply_filters( 'nav_menu_item_title', $title, $item, $args, $depth ) );
}

function tno_menu_chevron( string $class, string $path = 'M1 1l5 5 5-5', int $width = 12, int $height = 7 ): string {
	return sprintf(
		'<svg class="%1$s" width="%2$d" height="%3$d" viewBox="0 0 %2$d %3$d" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="%4$s"/></svg>',
		esc_attr( $class ),
		$width,
		$height,
		esc_attr( $path )
	);
}

function tno_menu_chevron_side( string $class ): string {
	return tno_menu_chevron( $class, 'M6 1L1 6l5 5', 7, 12 );
}

/**
 * ۵. Walker منوی دسکتاپ: دراپ‌داون ساده، زیرمنوی تو در تو و مگامنوی تب‌دار
 */
class Header_Menu_Walker extends Walker_Nav_Menu {

	public function display_element( $element, &$children_elements, $max_depth, $depth, $args, &$output ) {
		if ( ! $element ) {
			return;
		}

		$id      = $element->ID;
		$is_mega = 0 === $depth && ! empty( $children_elements[ $id ] )
			&& ( ! empty( $element->tno_mega ) || '1' === get_post_meta( $id, '_tno_is_megamenu', true ) );

		if ( ! $is_mega ) {
			parent::display_element( $element, $children_elements, $max_depth, $depth, $args, $output );
			return;
		}

		$element->classes[] = 'has-tno-megamenu';
		$element->classes[] = 'menu-item-has-children';
		$menu_args          = isset( $args[0] ) ? $args[0] : null;

		$this->start_el( $output, $element, $depth, $menu_args );
		$output .= $this->render_megamenu_box( $element, $children_elements );
		$this->end_el( $output, $element, $depth, $menu_args );
	}

	/** Tabs on the right, the columns of the open tab on the left. */
	private function render_megamenu_box( $parent_item, &$children_elements ): string {
		$tabs = $children_elements[ $parent_item->ID ];
		unset( $children_elements[ $parent_item->ID ] );

		$tabs_html   = '';
		$panels_html = '';

		// Open on the first tab that has something to list, and keep the titles aligned when only some tabs have a picture.
		$active_index = 0;
		$has_images   = false;
		foreach ( array_reverse( $tabs, true ) as $index => $tab ) {
			if ( ! empty( $children_elements[ $tab->ID ] ) ) {
				$active_index = $index;
			}
			$has_images = $has_images || tno_menu_item_image( $tab, '', 36 ) !== '';
		}

		foreach ( $tabs as $index => $tab ) {
			$active   = $index === $active_index ? ' active' : '';
			$image    = tno_menu_item_image( $tab, 'tno-mm-tab-icon', 36 );
			if ( $image === '' && $has_images ) {
				$image = '<span class="tno-mm-tab-icon">' . tno_acc_icon( 'dashboard', 22 ) . '</span>';
			}
			$panel_id = 'tno-mm-panel-' . $parent_item->ID . '-' . $tab->ID;
			$title    = tno_menu_item_title( $tab, null, 1 );
			$link     = tno_menu_link_attributes( $tab );
			$headings = $children_elements[ $tab->ID ] ?? array();
			unset( $children_elements[ $tab->ID ] );

			$tabs_html .= '<li class="tno-mm-tab-item' . $active . '" data-tab-target="' . esc_attr( $panel_id ) . '"><a' . $link . '>'
				. $image
				. '<span class="tno-mm-tab-title">' . $title . '</span>'
				. tno_menu_chevron_side( 'tno-mm-tab-arrow' )
				. '</a></li>';

			$panels_html .= '<div class="tno-mm-panel' . $active . '" id="' . esc_attr( $panel_id ) . '">'
				. '<a' . $link . ' class="tno-mm-all-link"><span>همه محصولات ' . $title . '</span>' . tno_menu_chevron_side( 'tno-mm-arrow' ) . '</a>';

			if ( $headings ) {
				$panels_html .= '<div class="tno-mm-columns">';
				foreach ( $headings as $heading ) {
					$links = $children_elements[ $heading->ID ] ?? array();
					unset( $children_elements[ $heading->ID ] );

					$panels_html .= '<div class="tno-mm-group"><a' . tno_menu_link_attributes( $heading ) . ' class="tno-mm-heading"><span>'
						. tno_menu_item_title( $heading, null, 2 ) . '</span>' . tno_menu_chevron_side( 'tno-mm-arrow' ) . '</a>';
					if ( $links ) {
						$panels_html .= '<ul class="tno-mm-sublist">';
						foreach ( $links as $sub ) {
							unset( $children_elements[ $sub->ID ] );
							$panels_html .= '<li><a' . tno_menu_link_attributes( $sub ) . '>' . tno_menu_item_title( $sub, null, 3 ) . '</a></li>';
						}
						$panels_html .= '</ul>';
					}
					$panels_html .= '</div>';
				}
				$panels_html .= '</div>';
			} else {
				$panels_html .= '<a' . $link . ' class="tno-mm-card" tabindex="-1">'
					. tno_menu_item_image( $tab, 'tno-mm-card-image', 120 )
					. '<strong>' . $title . '</strong><span>مشاهده همه محصولات این دسته</span></a>';
			}

			$panels_html .= '</div>';
		}

		return '<div class="tno-megamenu-dropdown"><div class="tno-megamenu-inner"><ul class="tno-mm-tabs">' . $tabs_html
			. '</ul><div class="tno-mm-panels-wrapper">' . $panels_html . '</div></div></div>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes      = array_unique( array_filter( (array) $item->classes ) );
		$has_children = in_array( 'menu-item-has-children', $classes, true );

		$output .= '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"><a' . tno_menu_link_attributes( $item ) . '>';

		if ( 0 === $depth ) {
			$output .= tno_menu_item_title( $item, $args, $depth );
		} else {
			$output .= tno_menu_item_image( $item, 'tno-sub-icon', 36 )
				. '<span class="tno-sub-text"><span class="tno-sub-title">' . tno_menu_item_title( $item, $args, $depth ) . '</span>'
				. ( trim( (string) $item->description ) !== '' ? '<small>' . esc_html( $item->description ) . '</small>' : '' )
				. '</span>';
		}
		if ( $has_children ) {
			$output .= 0 === $depth ? tno_menu_chevron( 'tno-menu-chevron' ) : tno_menu_chevron_side( 'tno-sub-arrow' );
		}

		$output .= '</a>';
	}

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="sub-menu">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= "</li>\n";
	}
}

/**
 * ۶. Walker منوی کشویی موبایل: هر زیرمنو با دکمه‌ی خودش باز و بسته می‌شود
 */
class Tno_Drawer_Menu_Walker extends Walker_Nav_Menu {

	private int $count = 0;

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes = array_unique( array_filter( (array) $item->classes ) );
		$title   = tno_menu_item_title( $item, $args, $depth );
		$is_open = (bool) array_intersect( array( 'current-menu-ancestor', 'current-menu-parent' ), $classes );

		if ( $is_open && $this->has_children ) {
			$classes[] = 'is-open';
		}

		$output .= '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"><div class="tno-dm-row"><a' . tno_menu_link_attributes( $item ) . '>'
			. tno_menu_item_image( $item, 'tno-dm-icon', 32 ) . '<span>' . $title . '</span></a>';

		if ( $this->has_children ) {
			++$this->count;
			$output .= sprintf(
				'<button type="button" class="tno-dm-toggle" aria-expanded="%1$s" aria-controls="tno-dm-sub-%2$d" aria-label="%3$s">%4$s</button>',
				$is_open ? 'true' : 'false',
				$this->count,
				esc_attr( 'زیرمنوی ' . wp_strip_all_tags( $title ) ),
				tno_menu_chevron( 'tno-dm-chevron' )
			);
		}

		$output .= '</div>';
	}

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<div class="tno-dm-sub" id="tno-dm-sub-' . $this->count . '"><ul>';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul></div>';
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= "</li>\n";
	}
}

/**
 * ۷. اسکریپت منو
 */
add_action( 'wp_enqueue_scripts', function () {
	$path = get_template_directory() . '/assets/js/header-menu.js';
	wp_enqueue_script(
		'tno-header-menu',
		get_template_directory_uri() . '/assets/js/header-menu.js',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1.0',
		array( 'strategy' => 'defer', 'in_footer' => true )
	);
} );
