<?php

trait Parsi_Yar_Logic_Trait {

    // --- تابع ذخیره‌سازی ایجکس (جدید) ---
    public function ajax_save_settings() {
        // 1. بررسی امنیت (Nonce)
        if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'py_ajax_nonce')) {
            wp_send_json_error(['message' => 'خطای امنیتی!']);
        }

        // 2. بررسی سطح دسترسی
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'شما اجازه این کار را ندارید.']);
        }

        // 3. دریافت و تمیزسازی داده‌ها
        $new_options = array();
        if (isset($_POST['parsi_yar_options']) && is_array($_POST['parsi_yar_options'])) {
            // مقادیر چک‌باکس‌ها و سلکت‌ها را دریافت می‌کنیم
            $new_options = map_deep($_POST['parsi_yar_options'], 'sanitize_text_field');
        }

        // 4. ذخیره در دیتابیس
        update_option('parsi_yar_options', $new_options);

        // 5. ارسال پاسخ موفقیت
        wp_send_json_success(['message' => 'تنظیمات با موفقیت ذخیره شد!']);
    }
    // -------------------------------------

    private function force_global_vazir_font() {
        add_action('admin_enqueue_scripts', function() { 
            wp_enqueue_style('py-vazir-global', $this->vazir_cdn);
            $css = 'body, #wpadminbar *:not(.ab-icon), .wp-core-ui, .media-menu, .media-frame *, .media-modal *, h1, h2, h3, h4, h5, h6, input, textarea, select, button { font-family: "Vazir", sans-serif !important; }';
            $css .= '.column-py_views { width: 70px; text-align: center; font-family:"Vazir"; vertical-align:middle !important; }';
            wp_add_inline_style('py-vazir-global', $css);
        });
        add_action('enqueue_block_editor_assets', function() {
            wp_enqueue_style('py-vazir-editor', $this->vazir_cdn);
            wp_add_inline_style('py-vazir-editor', '.editor-styles-wrapper, .editor-styles-wrapper * { font-family: "Vazir", sans-serif !important; }');
        });
        add_action('elementor/editor/after_enqueue_styles', function() {
            echo '<style>@import url("'.$this->vazir_cdn.'"); .elementor-editor-active .elementor-inner, .elementor-editor-active * { font-family: "Vazir", sans-serif !important; }</style>';
        });
        add_filter('mce_css', function($mce_css) {
            if (!empty($mce_css)) $mce_css .= ',';
            $mce_css .= $this->vazir_cdn;
            return $mce_css;
        });
        add_filter('tiny_mce_before_init', function($initArray) {
            $style = 'body, p, h1, h2, h3, h4, h5, h6, li, span, a { font-family: "Vazir", sans-serif !important; }';
            if (isset($initArray['content_style'])) $initArray['content_style'] .= ' ' . $style;
            else $initArray['content_style'] = $style;
            return $initArray;
        });
    }

    private function apply_logic_hooks() {
        $opts = $this->options;
        if (!empty($opts['change_admin_lang']) || !empty($opts['change_site_lang'])) add_filter('locale', array($this, 'set_locale'));
        if (!empty($opts['disable_widget_block'])) add_action('after_setup_theme', function() { remove_theme_support('widgets-block-editor'); });
        
        if (!empty($opts['enable_view_counter'])) {
            add_action('template_redirect', array($this, 'track_post_views'));
            add_action('admin_init', array($this, 'setup_admin_columns'));
            add_action('pre_get_posts', array($this, 'sort_views_column'));
        }

        if (!empty($opts['enable_jalali'])) {
            add_filter('date_i18n', array($this, 'convert_date_to_jalali'), 10, 4);
            if (!empty($opts['jalali_permalink'])) add_filter('post_link', array($this, 'convert_permalink_date'), 10, 2);
        }
        $this->register_content_filters();
    }

    public function track_post_views() {
        if (!is_singular()) return;
        $post_id = get_queried_object_id();
        if (!$post_id) return;
        if (current_user_can('manage_options') && empty($this->options['count_admin_views'])) return;
        $views = (int) get_post_meta($post_id, '_py_post_views', true);
        $views++;
        update_post_meta($post_id, '_py_post_views', $views);
    }

    public function setup_admin_columns() {
        $post_types = get_post_types(array('public' => true), 'names');
        foreach ($post_types as $pt) {
            add_filter("manage_{$pt}_posts_columns", array($this, 'add_view_column'));
            add_action("manage_{$pt}_posts_custom_column", array($this, 'render_view_column'), 10, 2);
            add_filter("manage_edit-{$pt}_sortable_columns", array($this, 'register_sortable_columns'));
        }
    }

    public function add_view_column($columns) {
        if (current_user_can('manage_options')) { $columns['py_views'] = 'بازدید'; }
        return $columns;
    }

    public function render_view_column($column, $post_id) {
        if ($column == 'py_views' && current_user_can('manage_options')) {
            $views = get_post_meta($post_id, '_py_post_views', true);
            echo $views ? number_format_i18n($views) : '0';
        }
    }

    public function register_sortable_columns($columns) {
        $columns['py_views'] = 'py_view_count';
        return $columns;
    }

    public function sort_views_column($query) {
        if (!is_admin() || !$query->is_main_query()) return;
        if ($query->get('orderby') == 'py_view_count') {
            $query->set('meta_key', '_py_post_views');
            $query->set('orderby', 'meta_value_num'); 
        }
    }

    public function set_locale($locale) {
        if (is_admin() && !empty($this->options['change_admin_lang'])) return 'fa_IR';
        if (!is_admin() && !empty($this->options['change_site_lang'])) return 'fa_IR';
        return $locale;
    }

    public function convert_date_to_jalali($j, $req_format, $i, $gmt) {
        $timestamp = $i;
        $month_type = isset($this->options['month_type']) ? $this->options['month_type'] : 'farsi';
        $jalali_date = $this->gregorian_to_jalali(date('Y', $timestamp), date('m', $timestamp), date('d', $timestamp));
        $months = $this->get_month_names($month_type);
        return str_replace(array('Y', 'm', 'd', 'F', 'j'), array($jalali_date[0], sprintf('%02d', $jalali_date[1]), sprintf('%02d', $jalali_date[2]), $months[$jalali_date[1] - 1], $jalali_date[2]), $req_format);
    }
    
    public function convert_permalink_date($permalink, $post) {
        if (empty($permalink) || in_array($post->post_status, array('draft', 'pending', 'auto-draft'))) return $permalink;
        $date = explode(" ", date('Y m d', strtotime($post->post_date)));
        $j_date = $this->gregorian_to_jalali($date[0], $date[1], $date[2]);
        return str_replace(array($date[0], $date[1], $date[2]), array($j_date[0], sprintf('%02d', $j_date[1]), sprintf('%02d', $j_date[2])), $permalink);
    }

    private function get_month_names($type) {
        switch ($type) {
            case 'dari': return array('حمل','ثور','جوزا','سرطان','اسد','سنبله','میزان','عقرب','قوس','جدی','دلو','حوت');
            case 'kurdish': return array('خاکه لێوه','بانه‌مه‌ڕ','جۆزه‌ردان','پووشپه‌ڕ','گه‌لاوێژ','خه‌رمانان','ڕه‌زبه‌ر','گه‌ڵاڕێزان','سه‌رماوه‌ز','به‌فرانبار','ڕێبه‌ندان','ڕه‌شه‌مه');
            case 'pashto': return array('وری','غویی','غبرگلی','چنگاښ','زمری','وږی','تله','لړم','لیندۍ','مرغومی','سلواغه','کب');
            default: return array('فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند');
        }
    }

    private function gregorian_to_jalali($gy, $gm, $gd) {
        $g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
        $jy = ($gy <= 1600) ? 0 : 979;
        $gy -= ($gy <= 1600) ? 621 : 1600;
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * ((int)($days / 12053));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        $jy += (int)(($days - 1) / 365);
        if ($days > 365) $days = ($days - 1) % 365;
        $jm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return array($jy, $jm, $jd);
    }

    private function register_content_filters() {
        $opts = $this->options;
        $priority = 99999; 
        $hooks = [
            'num_content' => ['the_content', 'elementor/widget/render_content'],
            'num_excerpt' => ['the_excerpt', 'woocommerce_short_description'],
            'num_post_title' => ['the_title'],
            'num_page_title' => ['wp_title', 'document_title_parts'], 
            'num_comments' => ['comment_text'],
            'num_comment_count' => ['comments_number'],
            'num_dates' => ['get_the_date', 'get_the_time', 'date_i18n'],
            'num_cats' => ['the_category', 'wp_list_categories']
        ];
        foreach ($hooks as $opt_key => $actions) {
            if (!empty($opts[$opt_key])) {
                foreach ($actions as $action) {
                    if ($action === 'document_title_parts') add_filter($action, array($this, 'convert_document_title'), $priority);
                    else add_filter($action, array($this, 'smart_converter_router'), $priority);
                }
            }
        }
        if(!empty($opts['fix_arabic'])) {
             add_filter('the_content', array($this, 'fix_arabic_chars'), $priority + 1);
             add_filter('the_title', array($this, 'fix_arabic_chars'), $priority + 1);
             add_filter('the_excerpt', array($this, 'fix_arabic_chars'), $priority + 1);
        }
    }

    public function convert_document_title($title) {
        if(isset($title['title'])) $title['title'] = $this->smart_number_converter($title['title']);
        if(isset($title['site'])) $title['site'] = $this->smart_number_converter($title['site']);
        return $title;
    }

    public function smart_converter_router($content) {
        $content = $this->smart_number_converter($content);
        if (!empty($this->options['fix_arabic'])) $content = $this->fix_arabic_chars($content);
        return $content;
    }

    public function smart_number_converter($content) {
        if (is_array($content) || empty($content)) return $content;
        if (is_admin() && !wp_doing_ajax()) return $content; 
        $en_num = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
        $fa_num = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        $pattern = '/(<[^>]+>)|(&[a-zA-Z0-9#]+;)|(?<![a-z])(?<![a-z][\.\-\_])(?<!\d)(\d+)(?!\d)(?![a-z])(?![\.\-\_][a-z])/i';
        return preg_replace_callback($pattern, function($matches) use ($en_num, $fa_num) {
            if (isset($matches[1]) && $matches[1] !== '') return $matches[1];
            if (isset($matches[2]) && $matches[2] !== '') return $matches[2];
            if (isset($matches[3])) return str_replace($en_num, $fa_num, $matches[3]);
            return $matches[0];
        }, $content);
    }
    
    public function fix_arabic_chars($content) {
        if(empty($content) || is_array($content)) return $content;
        $arabic = array('ي', 'ك', '٤', '٥', '٦');
        $persian = array('ی', 'ک', '۴', '۵', '۶');
        return str_replace($arabic, $persian, $content);
    }
}