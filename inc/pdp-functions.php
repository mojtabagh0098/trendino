<?php
/**
 * Trendino Single Product Page (PDP) Backend Architecture
 * Handles Meta Boxes, Grouped Specs, Extended Reviews, Q&A, and AJAX Endpoints.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TNO_PDP_Manager {

    // Texts that older versions of the edit screen saved on every product by default.
    const DEFAULT_BADGE       = 'تضمین اصالت و سلامت فیزیکی کالا';
    const DEFAULT_INSTALLMENT = 'خرید اقساطی آسان و بدون ضامن';
    const DEFAULT_RETURN      = 'درخواست مرجوع کردن کالا در گروه موبایل و کالای دیجیتال تنها با دلیل «انصراف از خرید» و در صورت باز نشدن پلمپ کالا امکان‌پذیر است.';

    public static function init(): void {
        // Product Meta Boxes
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
        add_action( 'save_post_product', array( __CLASS__, 'save_product_meta' ), 10, 2 );

        // Comment / Review Meta Box in Admin
        add_action( 'add_meta_boxes_comment', array( __CLASS__, 'register_comment_meta_box' ) );
        add_action( 'edit_comment', array( __CLASS__, 'save_admin_comment_meta' ) );

        // Clear rating cache on comment status change
        add_action( 'wp_set_comment_status', array( __CLASS__, 'flush_product_rating_cache' ) );
        add_action( 'comment_post', array( __CLASS__, 'flush_product_rating_cache' ) );

        add_filter( 'woocommerce_structured_data_breadcrumblist', '__return_empty_array' );

        // AJAX Endpoints: Reviews, Q&A, Votes, Sorting, Price Alert
        $ajax_actions = array(
            'tno_submit_review',
            'tno_submit_question',
            'tno_vote_comment',
            'tno_filter_comments',
            'tno_filter_questions',
            'tno_toggle_wishlist',
            'tno_price_report',
            'tno_product_report',
        );

        foreach ( $ajax_actions as$action ) {
            add_action( 'wp_ajax_' . $action, array( __CLASS__, 'ajax_' .$action ) );
            add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, 'ajax_' .$action ) );
        }
    }

    /**
     * 6 Review Rating Criteria Definitions
     */
    public static function get_review_criteria(): array {
        return array(
            'build'      => 'کیفیت ساخت',
            'value'      => 'ارزش خرید به نسبت قیمت',
            'innovation' => 'نوآوری',
            'features'   => 'امکانات و قابلیت‌ها',
            'ease'       => 'سهولت استفاده',
            'design'     => 'طراحی و ظاهر',
        );
    }

    /**
     * Register Product Meta Boxes
     */
    public static function register_meta_boxes(): void {
        add_meta_box(
            'tno_pdp_settings',
            'تنظیمات اختصاصی صفحه محصول (ترندینو)',
            array( __CLASS__, 'render_product_meta_box' ),
            'product',
            'normal',
            'high'
        );
    }

    /**
     * Render Product Meta Box HTML
     */
    public static function render_product_meta_box( \WP_Post $post ): void {
        wp_nonce_field( 'tno_save_pdp_meta', 'tno_pdp_meta_nonce' );

        $en_title        = get_post_meta( $post->ID, '_tno_en_title', true );
        $text = static function ( string $key ) use ( $post ): string {
            return (string) get_post_meta( $post->ID, '_tno_' . $key, true );
        };

        // AI Review Summary
        $ai_summary = get_post_meta( $post->ID, '_tno_ai_summary', true );
        $ai_pros    = get_post_meta( $post->ID, '_tno_ai_pros', true );
        $ai_cons    = get_post_meta( $post->ID, '_tno_ai_cons', true );

        // Key Features & Grouped Specifications (JSON/Array)
        $key_features = get_post_meta($post->ID, '_tno_key_features', true );
        if ( ! is_array( $key_features ) ) {$key_features = array();
        }

        $spec_groups = get_post_meta($post->ID, '_tno_spec_groups', true );
        if ( ! is_array( $spec_groups ) ) {$spec_groups = array();
        }
        ?>
        <style>
            .tno-admin-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; direction: rtl; }
            .tno-admin-field label { display: block; font-weight: 700; margin-bottom: 6px; }
            .tno-admin-field input[type="text"], .tno-admin-field textarea { width: 100%; }
            .tno-admin-section-title { background: #f0f0f1; padding: 10px 14px; font-weight: 700; border-right: 4px solid #2271b1; margin: 20px 0 12px; }
            .tno-repeater-row { display: flex; gap: 10px; margin-bottom: 8px; align-items: center; }
            .tno-spec-group-box { border: 1px solid #ccd0d4; padding: 12px; margin-bottom: 14px; background: #fafafa; border-radius: 6px; }
        </style>

        <div class="tno-admin-section-title">اطلاعات عمومی و باکس خرید</div>
        <div class="tno-admin-grid">
            <div class="tno-admin-field">
                <label>عنوان انگلیسی محصول (Subtitle)</label>
                <input type="text" name="tno_en_title" value="<?php echo esc_attr( $en_title ); ?>" dir="ltr" placeholder="Xiaomi Redmi Note 14 Pro 5G Dual SIM 256GB And 8GB RAM Mobile Phone">
            </div>
            <?php
            $rows = array(
                'badge_text'        => array( 'متن برچسب بالای صفحه', self::DEFAULT_BADGE ),
                'warranty_text'     => array( 'متن گارانتی', 'ضمانت ۱۰۰% اصالت کالا' ),
                'shipping_text'     => array( 'وضعیت انبار و ارسال', 'موجود در انبار فروشنده (ارسال فوری)' ),
                'club_points'       => array( 'امتیاز باشگاه مشتریان (در حالت «امتیاز محصول» یا «ترکیبی» باشگاه)', '۱۵۰' ),
                'installment_title' => array( 'عنوان بنر خرید اقساطی — {amount} مبلغ هر قسط می‌شود', 'پرداخت در ۴ قسط {amount}' ),
                'installment_sub'   => array( 'زیرعنوان بنر خرید اقساطی', 'با اسنپ‌پی، راحت و بدون دغدغه خرید کنید!' ),
                'installment_link'  => array( 'لینک راهنمای خرید اقساطی', 'https://snapppay.ir/' ),
                'free_ship_title'   => array( 'عنوان بنر ارسال رایگان', 'ارسال رایگان برای این کالا' ),
            );
            foreach ( $rows as $key => $row ) :
                ?>
            <div class="tno-admin-field">
                <label for="tno_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $row[0] ); ?></label>
                <input type="text" id="tno_<?php echo esc_attr( $key ); ?>" name="tno_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $text( $key ) ); ?>" placeholder="<?php echo esc_attr( $row[1] ); ?>"<?php echo 'installment_link' === $key ? ' dir="ltr"' : ''; ?>>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="description">فیلد خالی، متن کم‌رنگ داخل کادر را نشان می‌دهد (برچسب خالی نمایش داده نمی‌شود). برای پنهان کردن بنر اقساطی، بنر ارسال رایگان یا متن مرجوعی، فقط یک خط تیره (-) وارد کنید.</p>

        <div class="tno-admin-field">
            <label for="tno_return_alert">متن هشدار شرایط مرجوعی کالا</label>
            <textarea id="tno_return_alert" name="tno_return_alert" rows="2" placeholder="<?php echo esc_attr( self::DEFAULT_RETURN ); ?>"><?php echo esc_textarea( $text( 'return_alert' ) ); ?></textarea>
        </div>

        <div class="tno-admin-section-title">رسانه محصول</div>
        <div class="tno-admin-grid">
            <div class="tno-admin-field"><label>آدرس ویدیوی محصول (فایل ویدیویی)</label><input type="url" name="tno_product_video" value="<?php echo esc_attr( get_post_meta( $post->ID, '_tno_product_video', true ) ); ?>" dir="ltr"></div>
            <div class="tno-admin-field"><label>آدرس کاتالوگ محصول</label><input type="url" name="tno_product_catalog" value="<?php echo esc_attr( get_post_meta( $post->ID, '_tno_product_catalog', true ) ); ?>" dir="ltr"></div>
        </div>
        <div class="tno-admin-section-title">ویژگی‌های کلیدی بالای صفحه (حداکثر ۹ مورد)</div>
        <p class="description">در صورت خالی بودن، به صورت خودکار از ویژگی‌های استاندارد ووکامرس خوانده می‌شود. کادر «امتیاز خریداران» خودش اول می‌آید؛ برای جابه‌جا کردن آن، در مقدار یک ردیف بنویسید <code>rating</code>.</p>
        <div id="tno-key-features-wrap">
            <?php
            if ( empty( $key_features ) ) {$key_features = array( array( 'label' => '', 'value' => '' ) );
            }
            foreach ( $key_features as $idx =>$feat ) :
                ?>
                <div class="tno-repeater-row">
                    <input type="text" name="tno_key_features[<?php echo (int) $idx; ?>][label]" value="<?php echo esc_attr( $feat['label'] ?? '' ); ?>" placeholder="عنوان ویژگی (مثال: فناوری صفحه‌نمایش)" style="width:40%;">
                    <input type="text" name="tno_key_features[<?php echo (int) $idx; ?>][value]" value="<?php echo esc_attr( $feat['value'] ?? '' ); ?>" placeholder="مقدار (مثال: AMOLED)" style="width:50%;">
                    <button type="button" class="button tno-remove-row">حذف</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button button-secondary" id="tno-add-key-feature">+ افزودن ویژگی کلیدی</button>

        <div class="tno-admin-section-title">جدول مشخصات فنی گروه‌بندی شده</div>
        <p class="description">هر گروه شامل یک عنوان (مثلاً: صفحه نمایش، تراشه، حافظه) و سطرهای «عنوان : مقدار» در هر خط است (فرمت هر خط: <code>عنوان | مقدار</code>).</p>
        <div id="tno-spec-groups-wrap">
            <?php
            if ( empty( $spec_groups ) ) {$spec_groups = array( array( 'group_title' => 'مشخصات کلی', 'items_raw' => '' ) );
            }
            foreach ( $spec_groups as $g_idx =>$group ) :
                ?>
                <div class="tno-spec-group-box">
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                        <input type="text" name="tno_spec_groups[<?php echo (int) $g_idx; ?>][group_title]" value="<?php echo esc_attr( $group['group_title'] ?? '' ); ?>" placeholder="نام گروه (مثال: صفحه نمایش)" style="width:70%;font-weight:bold;">
                        <button type="button" class="button tno-remove-group">حذف گروه</button>
                    </div>
                    <textarea name="tno_spec_groups[<?php echo (int) $g_idx; ?>][items_raw]" rows="4" style="width:100%;" placeholder="ابعاد | 162.3x74.4x8.4 میلی‌متر&#10;وزن | 190 گرم&#10;توضیحات سیم‌کارت | سایز نانو (8.8 × 12.3 میلی‌متر)"><?php echo esc_textarea( $group['items_raw'] ?? '' ); ?></textarea>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button button-secondary" id="tno-add-spec-group">+ افزودن گروه مشخصات جدید</button>

        <div class="tno-admin-section-title">خلاصه دیدگاه‌های هوش مصنوعی (AI Review Summary)</div>
        <div class="tno-admin-field" style="margin-bottom:12px;">
            <label>متن خلاصه دیدگاه‌های خریداران (پاراگراف‌ها را با یک خط خالی جدا کنید؛ اگر این متن و نقاط قوت و ضعف خالی باشند، این بخش نمایش داده نمی‌شود)</label>
            <textarea name="tno_ai_summary" rows="3"><?php echo esc_textarea( $ai_summary ); ?></textarea>
        </div>
        <div class="tno-admin-grid">
            <div class="tno-admin-field">
                <label>نقاط قوت پرتکرار (با ویرگول جدا کنید)</label>
                <input type="text" name="tno_ai_pros" value="<?php echo esc_attr( $ai_pros ); ?>" placeholder="کیفیت صفحه نمایش بالا, شارژدهی عالی باتری, طراحی خوش‌دست">
            </div>
            <div class="tno-admin-field">
                <label>نقاط ضعف پرتکرار (با ویرگول جدا کنید)</label>
                <input type="text" name="tno_ai_cons" value="<?php echo esc_attr( $ai_cons ); ?>" placeholder="عدم وجود جک هدفون, داغ شدن در بازی سنگین">
            </div>
        </div>

        <?php self::render_reports( $post->ID ); ?>

        <script>
        (function(){
            const kfWrap = document.getElementById('tno-key-features-wrap');
            document.getElementById('tno-add-key-feature')?.addEventListener('click', function(){
                const idx = Date.now();
                const div = document.createElement('div');
                div.className = 'tno-repeater-row';
                div.innerHTML = `<input type="text" name="tno_key_features[${idx}][label]" placeholder="عنوان ویژگی" style="width:40%;">
                                 <input type="text" name="tno_key_features[${idx}][value]" placeholder="مقدار" style="width:50%;">
                                 <button type="button" class="button tno-remove-row">حذف</button>`;
                kfWrap.appendChild(div);
            });

            const sgWrap = document.getElementById('tno-spec-groups-wrap');
            document.getElementById('tno-add-spec-group')?.addEventListener('click', function(){
                const idx = Date.now();
                const div = document.createElement('div');
                div.className = 'tno-spec-group-box';
                div.innerHTML = `<div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                                    <input type="text" name="tno_spec_groups[${idx}][group_title]" placeholder="نام گروه مشخصات" style="width:70%;font-weight:bold;">
                                    <button type="button" class="button tno-remove-group">حذف گروه</button>
                                 </div>
                                 <textarea name="tno_spec_groups[${idx}][items_raw]" rows="4" style="width:100%;" placeholder="عنوان ویژگی | مقدار ویژگی"></textarea>`;
                sgWrap.appendChild(div);
            });

            document.addEventListener('click', function(e){
                if(e.target.classList.contains('tno-remove-row')){
                    e.target.closest('.tno-repeater-row').remove();
                }
                if(e.target.classList.contains('tno-remove-group')){
                    e.target.closest('.tno-spec-group-box').remove();
                }
            });
        })();
        </script>
        <?php
    }

    /**
     * Save Product Meta Fields
     */
    public static function save_product_meta( int $post_id, \WP_Post $post ): void {
        if ( ! isset( $_POST['tno_pdp_meta_nonce'] ) || ! wp_verify_nonce( $_POST['tno_pdp_meta_nonce'], 'tno_save_pdp_meta' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $text_fields = array(
            'tno_en_title'          => '_tno_en_title',
            'tno_badge_text'        => '_tno_badge_text',
            'tno_seller_name'       => '_tno_seller_name',
            'tno_seller_perf'       => '_tno_seller_perf',
            'tno_warranty_text'     => '_tno_warranty_text',
            'tno_shipping_text'     => '_tno_shipping_text',
            'tno_club_points'       => '_tno_club_points',
            'tno_installment_title' => '_tno_installment_title',
            'tno_installment_sub'   => '_tno_installment_sub',
            'tno_installment_link'  => '_tno_installment_link',
            'tno_free_ship_title'   => '_tno_free_ship_title',
            'tno_ai_pros'           => '_tno_ai_pros',
            'tno_ai_cons'           => '_tno_ai_cons',
        );

        foreach ( $text_fields as $input => $meta_key ) {
            if ( isset( $_POST[ $input ] ) ) {
                update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
            }
        }

        if ( isset( $_POST['tno_return_alert'] ) ) {
            update_post_meta( $post_id, '_tno_return_alert', wp_kses( wp_unslash( $_POST['tno_return_alert'] ), array('strong' => [], 'b' => [],'span' => ['class' => true]) ) );
        }
        if ( isset( $_POST['tno_ai_summary'] ) ) {
            update_post_meta( $post_id, '_tno_ai_summary', sanitize_textarea_field( wp_unslash( $_POST['tno_ai_summary'] ) ) );
        }

        foreach ( array( 'tno_product_video', 'tno_product_catalog' ) as $field ) {
            if ( isset( $_POST[ $field ] ) ) update_post_meta( $post_id, '_' . $field, esc_url_raw( wp_unslash( $_POST[ $field ] ), array( 'http', 'https' ) ) );
        }

        // Save Key Features
        $clean_features = array();
        if ( ! empty( $_POST['tno_key_features'] ) && is_array( $_POST['tno_key_features'] ) ) {
            foreach ( $_POST['tno_key_features'] as $row ) {
                $label = sanitize_text_field( wp_unslash( $row['label'] ?? '' ) );
                $value = sanitize_text_field( wp_unslash( $row['value'] ?? '' ) );
                if ( $label !== '' && $value !== '' ) {
                    $clean_features[] = array( 'label' => $label, 'value' => $value );
                }
            }
        }
        update_post_meta( $post_id, '_tno_key_features', $clean_features );

        // Save Spec Groups
        $clean_groups = array();
        if ( ! empty( $_POST['tno_spec_groups'] ) && is_array( $_POST['tno_spec_groups'] ) ) {
            foreach ( $_POST['tno_spec_groups'] as $group ) {
                $g_title   = sanitize_text_field( wp_unslash( $group['group_title'] ?? '' ) );
                $items_raw = sanitize_textarea_field( wp_unslash( $group['items_raw'] ?? '' ) );
                if ( $g_title !== '' && $items_raw !== '' ) {
                    $parsed_items = array();
                    $lines        = explode( "\n", $items_raw );
                    foreach ( $lines as $line ) {
                        $line = trim( $line );
                        if ( empty( $line ) ) {
                            continue;
                        }
                        $parts = explode( '|', $line, 2 );
                        $parsed_items[] = array(
                            'key' => trim( $parts[0] ?? '' ),
                            'val' => trim( $parts[1] ?? '' ),
                        );
                    }
                    $clean_groups[] = array(
                        'group_title' => $g_title,
                        'items_raw'   => $items_raw,
                        'items'       => $parsed_items,
                    );
                }
            }
        }
        update_post_meta( $post_id, '_tno_spec_groups', $clean_groups );
    }

    /**
     * Get Key Features with fallback to WooCommerce attributes
     */
    public static function get_product_key_features( \WC_Product $product ): array {
        $custom = get_post_meta( $product->get_id(), '_tno_key_features', true );
        if ( ! empty( $custom ) && is_array( $custom ) ) {
            return $custom;
        }

        $fallback = array();
        foreach ( $product->get_attributes() as $attribute ) {
            if ( $attribute->get_variation() ) {
                continue;
            }
            $label = wc_attribute_label( $attribute->get_name() );
            $value = $product->get_attribute( $attribute->get_name() );
            if ( $label && $value ) {
                $fallback[] = array( 'label' => $label, 'value' => $value );
            }
        }
        return $fallback;
    }

    /**
     * Get Grouped Specifications with fallback to WooCommerce attributes
     */
    public static function get_product_spec_groups( \WC_Product $product ): array {
        $groups = get_post_meta( $product->get_id(), '_tno_spec_groups', true );
        if ( ! empty( $groups ) && is_array( $groups ) ) {
            return $groups;
        }

        $items = array();
        if ( $product->has_weight() ) {
            $items[] = array( 'key' => 'وزن', 'val' => wc_format_weight( $product->get_weight() ) );
        }
        if ( $product->has_dimensions() ) {
            $items[] = array( 'key' => 'ابعاد', 'val' => wc_format_dimensions( $product->get_dimensions( false ) ) );
        }
        foreach ( $product->get_attributes() as $attribute ) {
            $items[] = array(
                'key' => wc_attribute_label( $attribute->get_name() ),
                'val' => $product->get_attribute( $attribute->get_name() ),
            );
        }

        if ( empty( $items ) ) {
            return array();
        }

        return array(
            array(
                'group_title' => 'مشخصات فنی',
                'items'       => $items,
            ),
        );
    }

    /**
     * Calculate Aggregated Criteria Ratings for a Product
     */
    public static function get_product_criteria_averages( int $product_id ): array {
        $cache_key = 'tno_criteria_avg_' . $product_id;
        $cached    = get_transient( $cache_key );
        if ( false !== $cached && is_array( $cached ) ) {
            return $cached;
        }

        $criteria_defs = self::get_review_criteria();
        $totals        = array_fill_keys( array_keys( $criteria_defs ), 0 );
        $counts        = array_fill_keys( array_keys( $criteria_defs ), 0 );

        $comments = get_comments( array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => 200,
        ) );

        foreach ( $comments as $c ) {
            $c_scores = get_comment_meta( $c->comment_ID, '_tno_criteria_scores', true );
            if ( is_array( $c_scores ) ) {
                foreach ( $criteria_defs as $k => $label ) {
                    if ( ! empty( $c_scores[ $k ] ) ) {
                        $totals[ $k ] += (float) $c_scores[ $k ];
                        $counts[ $k ]++;
                    }
                }
            }
        }

        $result = array();
        foreach ( $criteria_defs as $k => $label ) {
            $avg = $counts[ $k ] > 0 ? round( $totals[ $k ] / $counts[ $k ], 1 ) : 4.3;
            $result[ $k ] = array(
                'label'   => $label,
                'average' => $avg,
                'percent' => min( 100, round( ( $avg / 5 ) * 100 ) ),
            );
        }

        set_transient( $cache_key, $result, 6 * HOUR_IN_SECONDS );
        return $result;
    }

    public static function flush_product_rating_cache( $comment_id ): void {
        $comment = get_comment( $comment_id );
        if ( $comment && $comment->comment_post_ID ) {
            delete_transient( 'tno_criteria_avg_' . $comment->comment_post_ID );
        }
    }

    /**
     * AJAX: Submit Extended Product Review
     */
    public static function ajax_tno_submit_review(): void {
        check_ajax_referer( 'tno_pdp_nonce', 'nonce' );

        if ( ! tno_rate_limit_hit( 'pdp_review', 5, 10 * MINUTE_IN_SECONDS ) ) {
            wp_send_json_error( array( 'message' => 'تعداد ارسال‌ها بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.' ), 429 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $rating     = isset( $_POST['rating'] ) ? max( 1, min( 5, absint( $_POST['rating'] ) ) ) : 5;
        $content    = isset( $_POST['comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) ) : '';
        $recommend  = isset( $_POST['recommend'] ) ? sanitize_key( $_POST['recommend'] ) : 'yes';
        $is_anon    = ! empty( $_POST['is_anonymous'] );

        if ( ! $product_id || empty( $content ) || ! function_exists( 'wc_get_product' ) || ! wc_get_product( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
            wp_send_json_error( array( 'message' => 'لطفاً متن دیدگاه خود را وارد کنید.' ) );
        }

        if ( mb_strlen( $content ) > 5000 ) {
            wp_send_json_error( array( 'message' => 'متن دیدگاه بیش از حد طولانی است.' ), 400 );
        }

        $user = wp_get_current_user();
        if ( $user->exists() ) {
            $author_name  = $is_anon ? 'کاربر ناشناس' : $user->display_name;
            $author_email = $user->user_email;
            $user_id      = $user->ID;
        } else {
            $author_name  = ! empty( $_POST['author_name'] ) ? sanitize_text_field( wp_unslash( $_POST['author_name'] ) ) : 'کاربر مهمان';
            $guest_host   = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'example.com';
            $guest_ip     = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
            $author_email = ! empty( $_POST['author_email'] ) ? sanitize_email( wp_unslash( $_POST['author_email'] ) ) : 'guest-' . substr( md5( $guest_ip ), 0, 12 ) . '@' . $guest_host;
            $user_id      = 0;
        }

        $comment_data = array(
            'comment_post_ID'      => $product_id,
            'comment_author'       => $author_name,
            'comment_author_email' => $author_email,
            'comment_author_url'   => '',
            'comment_content'      => $content,
            'comment_type'         => 'review',
            'comment_parent'       => 0,
            'user_id'              => $user_id,
            'comment_author_IP'    => sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ),
            'comment_agent'        => substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 254 ),
            'comment_approved'     => current_user_can( 'manage_options' ) ? 1 : 0,
        );

        $approved = wp_allow_comment( $comment_data, true );
        if ( is_wp_error( $approved ) ) {
            wp_send_json_error( array( 'message' => 'شما قبلاً همین دیدگاه را ثبت کرده‌اید یا ارسال متوالی مجاز نیست.' ), 409 );
        }
        $comment_data['comment_approved'] = ( 'spam' === $approved ) ? 'spam' : ( current_user_can( 'manage_options' ) ? 1 : 0 );

        $comment_id = wp_insert_comment( $comment_data );
        if ( ! $comment_id ) {
            wp_send_json_error( array( 'message' => 'خطا در ثبت دیدگاه. مجدداً تلاش کنید.' ) );
        }

        // Standard WooCommerce rating
        update_comment_meta( $comment_id, 'rating', $rating );
        update_comment_meta( $comment_id, '_tno_recommend', in_array( $recommend, array( 'yes', 'no', 'unsure' ), true ) ? $recommend : 'yes' );

        // Verified buyer check
        $verified = $user_id > 0 && wc_customer_bought_product( $author_email, $user_id, $product_id );
        update_comment_meta( $comment_id, 'verified', $verified ? 1 : 0 );

        // 6 Criteria Scores
        $criteria_scores = array();
        foreach ( array_keys( self::get_review_criteria() ) as $c_key ) {
            $val = isset( $_POST['criteria'][ $c_key ] ) ? max( 1, min( 5, absint( $_POST['criteria'][ $c_key ] ) ) ) : $rating;
            $criteria_scores[ $c_key ] = $val;
        }
        update_comment_meta( $comment_id, '_tno_criteria_scores', $criteria_scores );

        // Pros & Cons arrays
        $pros = ! empty( $_POST['pros'] ) && is_array( $_POST['pros'] )
            ? array_filter( array_map( 'sanitize_text_field', wp_unslash( $_POST['pros'] ) ) )
            : array();
        $cons = ! empty( $_POST['cons'] ) && is_array( $_POST['cons'] )
            ? array_filter( array_map( 'sanitize_text_field', wp_unslash( $_POST['cons'] ) ) )
            : array();

        update_comment_meta( $comment_id, '_tno_pros', array_values( $pros ) );
        update_comment_meta( $comment_id, '_tno_cons', array_values( $cons ) );

        self::save_review_images( (int) $comment_id );

        self::flush_product_rating_cache( $comment_id );

        wp_send_json_success( array(
            'message' => current_user_can( 'manage_options' )
                ? 'دیدگاه شما با موفقیت ثبت و منتشر شد.'
                : 'دیدگاه شما ثبت شد و پس از تایید مدیریت نمایش داده می‌شود.',
        ) );
    }

    /**
     * Saves up to four photos sent with a review (logged-in users only, 3 MB each).
     */
    public static function save_review_images( int $comment_id ): void {
        if ( ! is_user_logged_in() || empty( $_FILES['review_images']['name'] ) || ! is_array( $_FILES['review_images']['name'] ) ) {
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';

        $urls  = array();
        $files = $_FILES['review_images']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- checked by wp_handle_upload().
        foreach ( array_slice( array_keys( $files['name'] ), 0, 4 ) as $i ) {
            if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || $files['size'][ $i ] > 3 * MB_IN_BYTES ) {
                continue;
            }
            $file  = array(
                'name'     => sanitize_file_name( $files['name'][ $i ] ),
                'type'     => $files['type'][ $i ],
                'tmp_name' => $files['tmp_name'][ $i ],
                'error'    => $files['error'][ $i ],
                'size'     => $files['size'][ $i ],
            );
            $moved = wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ) );
            if ( ! empty( $moved['url'] ) ) {
                $urls[] = esc_url_raw( $moved['url'] );
            }
        }
        if ( $urls ) {
            update_comment_meta( $comment_id, '_tno_review_images', $urls );
        }
    }

    /**
     * AJAX: Submit Question or Answer
     */
    public static function ajax_tno_submit_question(): void {
        check_ajax_referer( 'tno_pdp_nonce', 'nonce' );

        if ( ! tno_rate_limit_hit( 'pdp_question', 5, 10 * MINUTE_IN_SECONDS ) ) {
            wp_send_json_error( array( 'message' => 'تعداد ارسال‌ها بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.' ), 429 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $parent_id  = isset( $_POST['parent_id'] ) ? absint( $_POST['parent_id'] ) : 0;
        $content    = isset( $_POST['question_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['question_text'] ) ) : '';

        if ( ! $product_id || empty( $content ) || ! function_exists( 'wc_get_product' ) || ! wc_get_product( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
            wp_send_json_error( array( 'message' => 'متن پرسش یا پاسخ نمی‌تواند خالی باشد.' ) );
        }

        if ( mb_strlen( $content ) > 5000 ) {
            wp_send_json_error( array( 'message' => 'متن ارسالی بیش از حد طولانی است.' ), 400 );
        }

        if ( $parent_id > 0 ) {
            $parent_comment = get_comment( $parent_id );
            if ( ! $parent_comment || (int) $parent_comment->comment_post_ID !== $product_id ) {
                wp_send_json_error( array( 'message' => 'پرسش مورد نظر معتبر نیست.' ), 404 );
            }
        }

        $user         = wp_get_current_user();
        $author_name  = $user->exists() ? $user->display_name : sanitize_text_field( wp_unslash( $_POST['author_name'] ?? 'کاربر مهمان' ) );
        $author_email = $user->exists() ? $user->user_email : 'qa@' . wp_parse_url( home_url(), PHP_URL_HOST );

        $comment_id = wp_insert_comment( array(
            'comment_post_ID'      => $product_id,
            'comment_author'       => $author_name,
            'comment_author_email' => $author_email,
            'comment_content'      => $content,
            'comment_type'         => 'tno_qa',
            'comment_parent'       => $parent_id,
            'user_id'              => $user->exists() ? $user->ID : 0,
            'comment_approved'     => current_user_can( 'manage_options' ) ? 1 : 0,
        ) );

        if ( ! $comment_id ) {
            wp_send_json_error( array( 'message' => 'خطا در ثبت اطلاعات.' ) );
        }

        wp_send_json_success( array(
            'message' => $parent_id > 0
                ? 'پاسخ شما ثبت شد و پس از بررسی منتشر خواهد شد.'
                : 'پرسش شما با موفقیت ثبت شد و پس از تایید نمایش داده می‌شود.',
        ) );
    }

    /**
     * AJAX: Helpful Like / Dislike Vote for Reviews & Q&A
     */
    public static function ajax_tno_vote_comment(): void {
        check_ajax_referer( 'tno_pdp_nonce', 'nonce' );

        if ( ! tno_rate_limit_hit( 'pdp_vote', 60, HOUR_IN_SECONDS ) ) {
            wp_send_json_error( array( 'message' => 'تعداد رأی‌های شما بیش از حد مجاز است.' ), 429 );
        }

        // A vote is for a comment, or for the review summary of a product.
        $is_summary = isset( $_POST['comment_id'] ) && 'summary' === $_POST['comment_id'];
        $target_id  = absint( $_POST[ $is_summary ? 'product_id' : 'comment_id' ] ?? 0 );
        $type       = $is_summary ? 'post' : 'comment';
        $prefix     = $is_summary ? '_tno_ai_' : '_tno_';
        $vote_type  = isset( $_POST['vote_type'] ) && $_POST['vote_type'] === 'dislike' ? 'dislikes' : 'likes';

        if ( $is_summary ) {
            $valid = 'product' === get_post_type( $target_id ) && 'publish' === get_post_status( $target_id );
        } else {
            $comment = $target_id ? get_comment( $target_id ) : null;
            $valid   = $comment && '1' === (string) $comment->comment_approved;
        }
        if ( ! $valid ) {
            wp_send_json_error( array( 'message' => 'موردی برای رأی دادن یافت نشد.' ), 404 );
        }

        $ip           = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $vote_key     = ( $is_summary ? 's' : '' ) . $target_id;
        $cookie_key   = 'tno_voted_' . $vote_key;
        $ip_lock_key  = 'tno_voted_ip_' . md5( $vote_key . '|' . $ip );

        if ( isset( $_COOKIE[ $cookie_key ] ) || get_transient( $ip_lock_key ) ) {
            wp_send_json_error( array( 'message' => 'شما قبلاً به این مورد رای داده‌اید.' ) );
        }

        update_metadata( $type, $target_id, $prefix . $vote_type, (int) get_metadata( $type, $target_id, $prefix . $vote_type, true ) + 1 );

        set_transient( $ip_lock_key, 1, 30 * DAY_IN_SECONDS );
        setcookie( $cookie_key, '1', array(
            'expires'  => time() + 30 * DAY_IN_SECONDS,
            'path'     => COOKIEPATH ?: '/',
            'domain'   => COOKIE_DOMAIN,
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ) );

        wp_send_json_success( array(
            'likes'    => (int) get_metadata( $type, $target_id, $prefix . 'likes', true ),
            'dislikes' => (int) get_metadata( $type, $target_id, $prefix . 'dislikes', true ),
        ) );
    }

    /**
     * Render Single Review Card HTML (used both initially and via AJAX sort)
     */
    public static function render_review_card( \WP_Comment $comment ): void {
        $id     = (int) $comment->comment_ID;
        $rating = (int) get_comment_meta( $id, 'rating', true );
        $images = array_filter( (array) get_comment_meta( $id, '_tno_review_images', true ) );
        $lists  = array(
            'pros' => array_filter( (array) get_comment_meta( $id, '_tno_pros', true ) ),
            'cons' => array_filter( (array) get_comment_meta( $id, '_tno_cons', true ) ),
        );
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the tno_pdp_* helpers return escaped markup.
        ?>
        <article id="comment-<?php echo $id; ?>" class="tno-pdp-review">
            <header>
                <?php echo tno_pdp_avatar( $comment ); ?>
                <b><?php echo esc_html( $comment->comment_author ); ?></b><span class="tno-pdp-role"><?php echo esc_html( tno_pdp_author_role( $comment ) ); ?></span>
                <?php echo $rating ? tno_pdp_stars( $rating, 'tno-pdp-stars--sm' ) : ''; ?>
                <time datetime="<?php echo esc_attr( tno_local_date( 'c', tno_comment_timestamp( $comment ) ) ); ?>"><?php echo esc_html( tno_pdp_date( tno_comment_timestamp( $comment ) ) ); ?></time>
                <details class="tno-pdp-dots"><summary aria-label="گزینه‌ها"><?php echo tno_pdp_icon( 'dots' ); ?></summary><button type="button" class="js-copy-comment" data-hash="#comment-<?php echo $id; ?>">کپی لینک دیدگاه</button></details>
            </header>
            <div class="tno-pdp-review__text is-clamped"><?php echo wpautop( esc_html( $comment->comment_content ) ); ?></div>
            <?php if ( $lists['pros'] || $lists['cons'] ) : ?>
            <ul class="tno-pdp-proscons">
                <?php foreach ( $lists as $kind => $rows ) : ?>
                    <?php foreach ( $rows as $row ) : ?>
                <li class="is-<?php echo $kind; ?>"><?php echo tno_pdp_icon( 'pros' === $kind ? 'check' : 'cross' ) . esc_html( $row ); ?></li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <?php if ( $images ) : ?>
            <div class="tno-pdp-photos">
                <?php foreach ( $images as $image ) : ?>
                <img src="<?php echo esc_url( $image ); ?>" width="30" height="40" loading="lazy" tabindex="0" role="button" alt="تصویر ارسالی کاربر" class="tno-review-thumb js-open-lightbox">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="tno-pdp-foot">
                <button type="button" class="tno-pdp-expand" hidden>ادامه<?php echo tno_pdp_icon( 'left' ); ?></button>
                <?php echo tno_pdp_votes( $id, (int) get_comment_meta( $id, '_tno_likes', true ), (int) get_comment_meta( $id, '_tno_dislikes', true ) ); ?>
            </div>
        </article>
        <?php
        // phpcs:enable
    }

    /**
     * Render Single Question Card + Replies. A long thread opens with its first answer.
     */
    public static function render_question_card( \WP_Comment $question ): void {
        $replies = get_comments( array(
            'post_id'  => $question->comment_post_ID,
            'parent'   => $question->comment_ID,
            'status'   => 'approve',
            'type__in' => array( 'tno_answer', 'tno_qa' ),
            'orderby'  => 'comment_date_gmt',
            'order'    => 'ASC',
        ) );
        $folded  = count( $replies ) > 2;
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the tno_pdp_* helpers return escaped markup.
        ?>
        <article id="comment-<?php echo (int) $question->comment_ID; ?>" class="tno-pdp-question<?php echo $folded ? ' is-folded' : ''; ?>">
            <h3><?php echo esc_html( $question->comment_content ); ?></h3>
            <?php foreach ( $replies as $reply ) : ?>
            <div class="tno-pdp-answer">
                <header><b><?php echo esc_html( $reply->comment_author ); ?></b><span class="tno-pdp-role"><?php echo esc_html( tno_pdp_author_role( $reply ) ); ?></span></header>
                <div class="tno-pdp-answer__text"><?php echo wpautop( esc_html( $reply->comment_content ) ); ?></div>
                <div class="tno-pdp-foot">
                    <time datetime="<?php echo esc_attr( tno_local_date( 'c', tno_comment_timestamp( $reply ) ) ); ?>"><?php echo esc_html( tno_pdp_date( tno_comment_timestamp( $reply ) ) ); ?></time>
                    <?php echo tno_pdp_votes( (int) $reply->comment_ID, (int) get_comment_meta( $reply->comment_ID, '_tno_likes', true ), (int) get_comment_meta( $reply->comment_ID, '_tno_dislikes', true ) ); ?>
                </div>
            </div>
            <?php endforeach; ?>
            <button type="button" class="tno-pdp-reply" data-tno-modal="answer" data-question-id="<?php echo (int) $question->comment_ID; ?>" data-question-text="<?php echo esc_attr( wp_strip_all_tags( $question->comment_content ) ); ?>"><?php echo tno_pdp_icon( 'plus' ); ?>ثبت پاسخ</button>
            <?php if ( $folded ) : ?>
            <button type="button" class="tno-pdp-unfold js-toggle-answers">مشاهده پاسخ های دیگر<?php echo tno_pdp_icon( 'down' ); ?></button>
            <?php endif; ?>
        </article>
        <?php
        // phpcs:enable
    }

    /**
     * Sends a page of review or question cards and the text of the "show more" button.
     */
    private static function send_cards( array $items, int $total, int $offset, string $noun, callable $render ): void {
        ob_start();
        foreach ( $items as $item ) {
            call_user_func( $render, $item );
        }
        if ( ! $total ) {
            echo '<p class="tno-pdp-empty">' . esc_html( $noun ) . 'ی با این شرایط پیدا نشد.</p>';
        }
        $rest = max( 0, $total - $offset - count( $items ) );
        wp_send_json_success( array(
            'html' => ob_get_clean(),
            'rest' => $rest,
            'more' => tno_pdp_more_text( $rest, $noun ),
        ) );
    }

    /**
     * Product, sort option and position of a list request. The first page is short, the next ones longer.
     */
    private static function list_request(): array {
        check_ajax_referer( 'tno_pdp_nonce', 'nonce' );
        $product_id = absint( $_POST['product_id'] ?? 0 );
        if ( 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
            wp_send_json_error( array( 'message' => 'محصول مورد نظر معتبر نیست.' ), 404 );
        }
        $offset = absint( $_POST['offset'] ?? 0 );
        return array( $product_id, sanitize_key( $_POST['sort'] ?? 'newest' ), $offset, $offset ? TNO_PDP_REVIEWS_MORE : TNO_PDP_REVIEWS_STEP );
    }

    /**
     * AJAX: Filter / Sort / Load More Reviews
     */
    public static function ajax_tno_filter_comments(): void {
        list( $product_id, $sort, $offset, $limit ) = self::list_request();
        $reviews = tno_pdp_get_reviews( $product_id, $sort, $offset, $limit );
        self::send_cards( $reviews['items'], $reviews['total'], $offset, 'دیدگاه', array( __CLASS__, 'render_review_card' ) );
    }

    /**
     * AJAX: Filter / Sort / Load More Questions
     */
    public static function ajax_tno_filter_questions(): void {
        list( $product_id, $sort, $offset, $limit ) = self::list_request();

        $questions = get_comments( array(
            'post_id'  => $product_id,
            'status'   => 'approve',
            'type__in' => array( 'tno_question', 'tno_qa' ),
            'parent'   => 0,
            'orderby'  => 'comment_date_gmt',
            'order'    => 'DESC',
        ) );
        if ( $sort === 'buyers' ) {
            $questions = array_values( array_filter( $questions, static function ( $question ) use ( $product_id ) {
                return wc_customer_bought_product( $question->comment_author_email, $question->user_id, $product_id );
            } ) );
        } elseif ( $sort === 'answers' ) {
            $answers = array_count_values( array_map( 'intval', wp_list_pluck( get_comments( array(
                'post_id'  => $product_id,
                'status'   => 'approve',
                'type__in' => array( 'tno_answer', 'tno_qa' ),
            ) ), 'comment_parent' ) ) );
            usort( $questions, static function ( $a, $b ) use ( $answers ) {
                return ( $answers[ (int) $b->comment_ID ] ?? 0 ) <=> ( $answers[ (int) $a->comment_ID ] ?? 0 )
                    ?: strcmp( $b->comment_date_gmt, $a->comment_date_gmt );
            } );
        }
        self::send_cards( array_slice( $questions, $offset, $limit ), count( $questions ), $offset, 'پرسش', array( __CLASS__, 'render_question_card' ) );
    }

    /**
     * AJAX: Toggle Wishlist (User Meta or Cookie)
     */
    public static function ajax_tno_toggle_wishlist(): void {
        check_ajax_referer( 'tno_pdp_nonce', 'nonce' );
        $product_id = absint( $_POST['product_id'] ?? 0 );
        if ( ! $product_id ) {
            wp_send_json_error();
        }

        if ( is_user_logged_in() ) {
            $uid  = get_current_user_id();
            $list = get_user_meta( $uid, '_tno_wishlist', true );
            $list = is_array( $list ) ? $list : array();
            if ( in_array( $product_id, $list, true ) ) {
                $list   = array_diff( $list, array( $product_id ) );
                $active = false;
            } else {
                $list[] = $product_id;
                $active = true;
            }
            update_user_meta( $uid, '_tno_wishlist', array_values( $list ) );
        } else {
            wp_send_json_error( array( 'message' => 'برای افزودن به علاقه‌مندی‌ها وارد حساب کاربری شوید.' ), 401 );
        }

        wp_send_json_success( array( 'active' => $active ) );
    }

    /**
     * AJAX: Better Price Report Submission
     */
    public static function ajax_tno_price_report(): void {
        check_ajax_referer( 'tno_pdp_nonce', 'nonce' );

        if ( ! tno_rate_limit_hit( 'pdp_price_report', 5, HOUR_IN_SECONDS ) ) {
            wp_send_json_error( array( 'message' => 'تعداد گزارش‌های شما بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.' ), 429 );
        }

        $product_id = absint( $_POST['product_id'] ?? 0 );
        $price      = sanitize_text_field( wp_unslash( $_POST['found_price'] ?? '' ) );
        $store      = sanitize_text_field( wp_unslash( $_POST['store_name'] ?? '' ) );

        $price_digits = substr( preg_replace( '/\D+/', '', strtr( $price, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ) ) ), 0, 15 );

        if ( ! $product_id || $price_digits === '' || ! function_exists( 'wc_get_product' ) || ! wc_get_product( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
            wp_send_json_error( array( 'message' => 'لطفاً قیمت مشاهده شده را وارد کنید.' ) );
        }

        $reports   = get_post_meta( $product_id, '_tno_price_reports', true );
        $reports   = is_array( $reports ) ? $reports : array();
        $reports[] = array(
            'price' => $price_digits,
            'store' => mb_substr( $store, 0, 100 ),
            'date'  => current_time( 'mysql' ),
        );

        // Keep only the 50 most recent reports to avoid unbounded post meta growth.
        $reports = array_slice( $reports, -50 );
        update_post_meta( $product_id, '_tno_price_reports', $reports );

        wp_send_json_success( array( 'message' => 'گزارش قیمت با موفقیت ثبت شد. سپاس از همراهی شما.' ) );
    }

    /**
     * Subjects of the "report product" form.
     */
    public static function get_report_types(): array {
        return array(
            'specs' => 'مشخصات یا توضیحات نادرست است',
            'image' => 'تصویر کالا درست نیست',
            'legal' => 'مورد قانونی یا نقض حقوق دیگران',
            'other' => 'مورد دیگر',
        );
    }

    /**
     * AJAX: Report a Problem with the Product Page
     */
    public static function ajax_tno_product_report(): void {
        check_ajax_referer( 'tno_pdp_nonce', 'nonce' );

        if ( ! tno_rate_limit_hit( 'pdp_product_report', 5, HOUR_IN_SECONDS ) ) {
            wp_send_json_error( array( 'message' => 'تعداد گزارش‌های شما بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.' ), 429 );
        }

        $product_id = absint( $_POST['product_id'] ?? 0 );
        $type       = sanitize_key( $_POST['report_type'] ?? '' );
        $text       = trim( sanitize_textarea_field( wp_unslash( $_POST['report_text'] ?? '' ) ) );

        if ( 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) || mb_strlen( $text ) < 5 ) {
            wp_send_json_error( array( 'message' => 'لطفاً توضیحات گزارش را بنویسید.' ) );
        }

        $reports   = get_post_meta( $product_id, '_tno_product_reports', true );
        $reports   = is_array( $reports ) ? $reports : array();
        $reports[] = array(
            'type' => isset( self::get_report_types()[ $type ] ) ? $type : 'other',
            'text' => mb_substr( $text, 0, 1000 ),
            'date' => current_time( 'mysql' ),
        );
        update_post_meta( $product_id, '_tno_product_reports', array_slice( $reports, -50 ) );

        wp_send_json_success( array( 'message' => 'گزارش شما ثبت شد. سپاس از همراهی شما.' ) );
    }

    /**
     * Visitors' price and product reports, newest first, in the product edit screen.
     */
    private static function render_reports( int $product_id ): void {
        $rows  = array();
        $types = self::get_report_types();
        foreach ( (array) get_post_meta( $product_id, '_tno_price_reports', true ) as $report ) {
            if ( is_array( $report ) ) {
                $rows[] = array( $report['date'] ?? '', 'قیمت بهتر', number_format( (float) ( $report['price'] ?? 0 ) ) . ' — ' . ( $report['store'] ?? '' ) );
            }
        }
        foreach ( (array) get_post_meta( $product_id, '_tno_product_reports', true ) as $report ) {
            if ( is_array( $report ) ) {
                $rows[] = array( $report['date'] ?? '', $types[ $report['type'] ?? 'other' ] ?? '', $report['text'] ?? '' );
            }
        }
        if ( ! $rows ) {
            return;
        }
        rsort( $rows );
        ?>
        <div class="tno-admin-section-title">گزارش‌های بازدیدکنندگان</div>
        <div style="max-height:260px;overflow:auto;">
            <table class="widefat striped">
                <thead><tr><th>تاریخ</th><th>موضوع</th><th>متن گزارش</th></tr></thead>
                <tbody>
                <?php foreach ( $rows as $row ) : ?>
                    <tr><td><?php echo esc_html( $row[0] ? tno_pdp_date( strtotime( get_gmt_from_date( $row[0] ) . ' UTC' ) ) : '' ); ?></td><td><?php echo esc_html( $row[1] ); ?></td><td><?php echo nl2br( esc_html( $row[2] ) ); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Admin Comment Meta Box for Editing Pros/Cons & Scores
     */
    public static function register_comment_meta_box(): void {
        add_meta_box(
            'tno_comment_meta',
            'جزئیات دیدگاه محصول (ترندینو)',
            array( __CLASS__, 'render_comment_meta_box' ),
            'comment',
            'normal',
            'high'
        );
    }

    public static function render_comment_meta_box( \WP_Comment $comment ): void {
        wp_nonce_field( 'tno_save_comment_meta', 'tno_comment_meta_nonce' );
        $recommend = get_comment_meta( $comment->comment_ID, '_tno_recommend', true ) ?: 'yes';
        $pros      = get_comment_meta( $comment->comment_ID, '_tno_pros', true );
        $cons      = get_comment_meta( $comment->comment_ID, '_tno_cons', true );
        $pros_str  = is_array( $pros ) ? implode( "\n", $pros ) : '';
        $cons_str  = is_array( $cons ) ? implode( "\n", $cons ) : '';
        ?>
        <p>
            <label><strong>پیشنهاد خرید:</strong></label>
            <select name="tno_recommend">
                <option value="yes" <?php selected( $recommend, 'yes' ); ?>>پیشنهاد می‌کنم</option>
                <option value="no" <?php selected( $recommend, 'no' ); ?>>پیشنهاد نمی‌کنم</option>
                <option value="unsure" <?php selected( $recommend, 'unsure' ); ?>>مطمئن نیستم</option>
            </select>
        </p>
        <p>
            <label><strong>نقاط قوت (هر مورد در یک خط):</strong></label><br>
            <textarea name="tno_pros_raw" rows="3" style="width:100%;"><?php echo esc_textarea( $pros_str ); ?></textarea>
        </p>
        <p>
            <label><strong>نقاط ضعف (هر مورد در یک خط):</strong></label><br>
            <textarea name="tno_cons_raw" rows="3" style="width:100%;"><?php echo esc_textarea( $cons_str ); ?></textarea>
        </p>
        <?php
    }

    public static function save_admin_comment_meta( int $comment_id ): void {
        if ( ! isset( $_POST['tno_comment_meta_nonce'] ) || ! wp_verify_nonce( $_POST['tno_comment_meta_nonce'], 'tno_save_comment_meta' ) ) {
            return;
        }
        if ( isset( $_POST['tno_recommend'] ) ) {
            update_comment_meta( $comment_id, '_tno_recommend', sanitize_key( $_POST['tno_recommend'] ) );
        }
        if ( isset( $_POST['tno_pros_raw'] ) ) {
            $lines = array_filter( array_map( 'sanitize_text_field', explode( "\n", wp_unslash( $_POST['tno_pros_raw'] ) ) ) );
            update_comment_meta( $comment_id, '_tno_pros', array_values( $lines ) );
        }
        if ( isset( $_POST['tno_cons_raw'] ) ) {
            $lines = array_filter( array_map( 'sanitize_text_field', explode( "\n", wp_unslash( $_POST['tno_cons_raw'] ) ) ) );
            update_comment_meta( $comment_id, '_tno_cons', array_values( $lines ) );
        }
    }

    /**
     * Render SEO-friendly Breadcrumb (JSON-LD Schema.org BreadcrumbList)
     * Phones show home, the first category and the product; the rest folds into dots.
     */
    public static function render_breadcrumb( \WC_Product $product ): void {
        $items    = array();
        $position = 1;

        // 1. Home Item
        $items[] = array(
            'name'     => get_bloginfo( 'name' ) ?: 'خانه',
            'url'      => home_url( '/' ),
            'is_home'  => true,
            'is_last'  => false,
            'position' => $position++,
        );

        // 2. Product Category Hierarchy (Primary / Deepest Category + Ancestors)
        $terms = wc_get_product_terms(
            $product->get_id(),
            'product_cat',
            array(
                'orderby' => 'parent',
                'order'   => 'DESC',
            )
        );

        if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
            $main_term = $terms[0];
            $ancestors = get_ancestors( $main_term->term_id, 'product_cat' );
            $ancestors = array_reverse( $ancestors );

            foreach ( $ancestors as $ancestor_id ) {
                $ancestor = get_term( $ancestor_id, 'product_cat' );
                if ( $ancestor && ! is_wp_error( $ancestor ) ) {
                    $term_link = get_term_link( $ancestor );
                    if ( ! is_wp_error( $term_link ) ) {
                        $items[] = array(
                            'name'     => $ancestor->name,
                            'url'      => $term_link,
                            'is_home'  => false,
                            'is_last'  => false,
                            'position' => $position++,
                        );
                    }
                }
            }

            $main_term_link = get_term_link( $main_term );
            if ( ! is_wp_error( $main_term_link ) ) {
                $items[] = array(
                    'name'     => $main_term->name,
                    'url'      => $main_term_link,
                    'is_home'  => false,
                    'is_last'  => false,
                    'position' => $position++,
                );
            }
        }

        // 3. Current Product Item
        $items[] = array(
            'name'     => $product->get_name(),
            'url'      => get_permalink( $product->get_id() ),
            'is_home'  => false,
            'is_last'  => true,
            'position' => $position,
        );

        // Build JSON-LD Schema Payload
        $json_ld = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => array(),
        );

        foreach ( $items as $item ) {
            $json_ld['itemListElement'][] = array(
                '@type'    => 'ListItem',
                'position' => $item['position'],
                'name'     => $item['name'],
                'item'     => $item['url'],
            );
        }
        ?>
        <nav class="tno-pdp-crumbs" aria-label="مسیر صفحه">
            <ol class="container">
                <?php foreach ( $items as $i => $item ) : ?>
                    <?php if ( $item['is_last'] && $i > 2 ) : ?>
                <li class="is-dots" aria-hidden="true"><?php echo tno_pdp_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>...</li>
                    <?php endif; ?>
                <li class="<?php echo $item['is_last'] ? 'is-last' : ( $i > 1 ? 'is-mid' : '' ); ?>">
                    <?php if ( $item['is_home'] ) : ?>
                    <a href="<?php echo esc_url( $item['url'] ); ?>" aria-label="خانه"><?php echo tno_pdp_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                    <?php elseif ( $item['is_last'] ) : ?>
                    <?php echo tno_pdp_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span aria-current="page"><?php echo esc_html( $item['name'] ); ?></span>
                    <?php else : ?>
                    <?php echo tno_pdp_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ol>
        </nav>
        <script type="application/ld+json"><?php echo wp_json_encode( $json_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
        <?php
    }
}

TNO_PDP_Manager::init();