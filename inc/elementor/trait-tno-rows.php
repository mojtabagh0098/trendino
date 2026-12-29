<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * «تعداد ردیف» مشترک همه اسلایدرها، جدا برای دسکتاپ، تبلت و موبایل.
 * کارت‌ها ستون به ستون چیده می‌شوند. ظاهر: بخش «sliders with several rows» در style.css
 * حرکت: tnoStartSwiper() در assets/js/tno-widgets.js و assets/js/ticker.js
 */
trait TNO_Slider_Rows_Trait {

    /** @param array $condition شرط نمایش در پنل المنتور */
    private function register_rows_control( array $condition = [] ) {
        $this->add_responsive_control(
            'slider_rows',
            [
                'label'       => 'تعداد ردیف',
                'description' => 'کارت‌ها در چند ردیف زیر هم حرکت می‌کنند. با بیشتر شدن ردیف‌ها، تعداد کل کارت‌ها را هم بیشتر کنید تا اسلایدر جای حرکت داشته باشد.',
                'type'        => \Elementor\Controls_Manager::NUMBER,
                'min'         => 1,
                'max'         => 6,
                'step'        => 1,
                'default'     => 1,
            ] + ( $condition ? [ 'condition' => $condition ] : [] )
        );
    }

    /**
     * ردیف‌ها در دسکتاپ، تبلت و موبایل. مقدار خالی مثل دستگاه بزرگ‌تر است و ردیفی خالی نمی‌ماند.
     *
     * @return int[]
     */
    private function slider_rows( array $settings, int $cards ): array {
        $rows = [];
        $last = 1;
        foreach ( [ 'slider_rows', 'slider_rows_tablet', 'slider_rows_mobile' ] as $key ) {
            $last   = (int) ( $settings[ $key ] ?? 0 ) ?: $last;
            $rows[] = max( 1, min( 6, $last, $cards ) );
        }
        return $rows;
    }

    /**
     * کلاس و متغیرهای CSS. وقتی همه دستگاه‌ها یک ردیف دارند هر دو خالی‌اند و چیزی در صفحه عوض نمی‌شود.
     *
     * @param array $rows   خروجی slider_rows()
     * @param array $slides تعداد کارت در عرض دسکتاپ، تبلت و موبایل
     * @param int   $gap    فاصله کارت‌ها به پیکسل
     * @param bool  $sized  با یک ردیف هم چاپ شود: کارت‌ها قبل از شروع Swiper اندازه نهایی را دارند و صفحه نمی‌پرد (CLS)
     * @return array{class: string, style: string}
     */
    private function rows_look( array $rows, array $slides = [], int $gap = 0, bool $sized = false ): array {
        if ( 1 === max( $rows ) && ! $sized ) {
            return [ 'class' => '', 'style' => '' ];
        }
        $style = sprintf( '--rows-d:%d;--rows-t:%d;--rows-m:%d', ...$rows );
        if ( $slides ) {
            $style .= sprintf( ';--n:%s;--n-tablet:%s;--n-mobile:%s;--col-gap:%dpx', ...array_map( 'floatval', $slides ), ...[ $gap ] );
        }
        return [ 'class' => ' tno-rows', 'style' => $style ];
    }
}
