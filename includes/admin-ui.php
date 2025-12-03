<?php

trait Parsi_Yar_Admin_Trait {

    public function add_admin_menu() {
        $parent_slug = isset($this->options['move_to_submenu']) && $this->options['move_to_submenu'] == '1' 
            ? 'options-general.php' : false;

        if ($parent_slug) {
            add_submenu_page('options-general.php', 'پارسی یار', 'پارسی یار', 'manage_options', 'parsi_yar', array($this, 'settings_page_html'));
        } else {
            add_menu_page('پارسی یار', 'پارسی یار', 'manage_options', 'parsi_yar', array($this, 'settings_page_html'), 'dashicons-translation', 80);
        }
    }

    public function register_settings() {
        // تغییر: اضافه کردن sanitize_callback برای رفع خطای امنیتی
        register_setting('parsi_yar_group', 'parsi_yar_options', array(
            'sanitize_callback' => array($this, 'sanitize_parsi_yar_options')
        ));
    }

    // تابع جدید برای امنیت داده‌ها
    public function sanitize_parsi_yar_options($input) {
        if (!is_array($input)) {
            return array();
        }
        // تمام ورودی‌ها را پاکسازی می‌کند
        return array_map('sanitize_text_field', $input);
    }

    public function load_plugin_settings_assets($hook) {
        if (strpos($hook, 'parsi_yar') === false) return;
        wp_enqueue_script('jquery');
        wp_enqueue_script('lottie-web', 'https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js', array(), '5.12.2', true);
        
        $custom_css = "
            :root { --py-primary: #4f46e5; --py-bg: #f3f4f6; --py-success: #10b981; }
            .py-wrap { font-family: 'Vazir', sans-serif; direction: rtl; max-width: 1200px; margin: 20px auto; }
            .py-header { background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #fff; padding: 20px 30px; border-radius: 16px; margin-bottom: 25px; box-shadow: 0 8px 20px -5px rgba(79, 70, 229, 0.4); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; }
            .py-brand-area { display: flex; align-items: center; gap: 20px; }
            #py-lottie-anim { width: 80px; height: 80px; }
            .py-title-wrap h1 { color: #fff; margin: 0 0 8px 0; font-size: 1.8rem; font-weight: 800; line-height: 1; }
            .py-title-wrap p { opacity: 0.9; font-size: 0.95rem; margin: 0; font-weight: 300; }
            .py-profile-area { display: flex; align-items: center; background: rgba(255, 255, 255, 0.15); padding: 10px 20px; border-radius: 12px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.2); }
            .py-avatar { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; margin-left: 15px; }
            .py-info { display: flex; flex-direction: column; margin-left: 20px; }
            .py-dev-name { font-weight: bold; font-size: 1rem; color: #fff; }
            .py-dev-role { font-size: 0.8rem; opacity: 0.8; color: #fff; }
            .py-socials { display: flex; gap: 8px; }
            .py-social-icon { width: 20px; height: 20px; display: block; opacity: 0.8; transition: 0.2s; }
            .py-social-link:hover .py-social-icon { opacity: 1; transform: scale(1.2); }
            .py-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; }
            .py-card { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); border: 1px solid #e5e7eb; }
            .py-card h2 { font-size: 1.1rem; font-weight: 700; color: #374151; border-bottom: 2px solid #f3f4f6; padding-bottom: 15px; margin-top: 0; margin-bottom: 15px; }
            .py-item { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding: 6px 0; border-bottom: 1px dashed #f9fafb; }
            .py-item:last-child { border-bottom: none; }
            .switch { position: relative; display: inline-block; width: 40px; height: 22px; }
            .switch input { opacity: 0; width: 0; height: 0; }
            .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #e5e7eb; transition: .3s; border-radius: 34px; }
            .slider:before { position: absolute; content: ''; height: 16px; width: 16px; left: 3px; bottom: 3px; background-color: white; transition: .3s; border-radius: 50%; }
            input:checked + .slider { background-color: #4f46e5; }
            input:checked + .slider:before { transform: translateX(18px); }
            .py-select { width: 100%; padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font-family: 'Vazir', sans-serif; margin-top: 5px; }
            .py-sub-item { background: #f9fafb; border-radius: 8px; padding: 10px 15px; margin-top: -5px; margin-bottom: 15px; border: 1px solid #e5e7eb; }
            .submit-btn-wrap { margin-top: 30px; text-align: right; display: flex; align-items: center; justify-content: flex-start; gap: 10px; }
            .button-primary { background: #4f46e5 !important; border: none !important; padding: 10px 40px !important; border-radius: 8px !important; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.2) !important; transition: all 0.3s !important; }
            .button-primary:hover { background: #4338ca !important; transform: translateY(-2px); }
            .button-primary:disabled { opacity: 0.6; cursor: not-allowed; transform: none !important; box-shadow: none !important; background-color: #4f46e5 !important; color: #fff !important; }
            .button-primary.py-success-state, .button-primary.py-success-state:disabled { background-color: var(--py-success) !important; color: #fff !important; border-color: var(--py-success) !important; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3) !important; opacity: 1 !important; }
        ";
        wp_add_inline_style('common', $custom_css);
    }

    public function settings_page_html() {
        $options = $this->options;
        // تغییر: نام فایل اصلاح شده در آدرس‌دهی
        $json_url = $this->plugin_url . 'red-diamond.json';
        ?>
        <div class="py-wrap">
            <div class="py-header">
                <div class="py-brand-area">
                    <div id="py-lottie-anim"></div>
                    <div class="py-title-wrap">
                        <h1>پارسی یار</h1>
                        <p>جعبه ابزار هوشمند و بومی‌ساز وردپرس</p>
                    </div>
                </div>
                <div class="py-profile-area">
                    <img src="<?php echo $this->plugin_url . 'avatar.webp'; ?>" class="py-avatar" alt="Amir">
                    <div class="py-info">
                        <span class="py-dev-name">امیر دهقانی</span>
                        <span class="py-dev-role">SEO Specialist & Dev</span>
                    </div>
                    <div class="py-socials">
                        <a href="https://instagram.com/alef.ba.dal" target="_blank" class="py-social-link"><img src="<?php echo $this->plugin_url . 'instagram.svg'; ?>" class="py-social-icon" alt="IG"></a>
                        <a href="https://www.linkedin.com/in/amirghf/" target="_blank" class="py-social-link"><img src="<?php echo $this->plugin_url . 'linkedin.svg'; ?>" class="py-social-icon" alt="IN"></a>
                        <a href="https://t.me/amirdghf" target="_blank" class="py-social-link"><img src="<?php echo $this->plugin_url . 'telegram.svg'; ?>" class="py-social-icon" alt="TG"></a>
                    </div>
                </div>
            </div>
            
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    lottie.loadAnimation({ container: document.getElementById('py-lottie-anim'), renderer: 'svg', loop: true, autoplay: true, path: '<?php echo $json_url; ?>' });
                });
            </script>
            
            <form id="py-settings-form">
                <?php wp_nonce_field('py_ajax_nonce', 'security'); ?>
                
                <div class="py-grid">
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <div class="py-card">
                            <h2>⚙️ تنظیمات عمومی</h2>
                            <?php 
                            $this->render_toggle('تغییر زبان مدیریت به فارسی', 'change_admin_lang');
                            $this->render_toggle('تغییر زبان سایت به فارسی', 'change_site_lang');
                            $this->render_toggle('فعال‌سازی شمارنده بازدید', 'enable_view_counter'); 
                            echo '<div class="py-sub-item">';
                            $this->render_toggle('شمارش بازدید مدیران؟', 'count_admin_views');
                            echo '<p style="font-size:11px; color:#666; margin:0;">اگر خاموش باشد، بازدید شما (ادمین) در آمار محاسبه نمی‌شود.</p></div>';
                            $this->render_toggle('غیرفعال‌سازی ویرایشگر بلوک ابزارک', 'disable_widget_block');
                            $this->render_toggle('حالت اشکال‌زدایی (Debug)', 'debug_mode');
                            $this->render_toggle('انتقال به زیرمنوی تنظیمات', 'move_to_submenu');
                            ?>
                        </div>
                        <div class="py-card">
                            <h2>📅 تاریخ خورشیدی</h2>
                            <?php $this->render_toggle('فعال‌سازی تاریخ جلالی', 'enable_jalali'); $this->render_toggle('تبدیل تاریخ در لینک‌ها (نمایشی)', 'jalali_permalink'); ?>
                            <div style="margin-top: 15px;">
                                <label class="py-label" style="display:block; margin-bottom:5px;">نوع نام ماه‌ها:</label>
                                <select name="parsi_yar_options[month_type]" class="py-select">
                                    <option value="farsi" <?php selected(isset($options['month_type']) ? $options['month_type'] : 'farsi', 'farsi'); ?>>فارسی</option>
                                    <option value="dari" <?php selected(isset($options['month_type']) ? $options['month_type'] : 'dari', 'dari'); ?>>دری</option>
                                    <option value="kurdish" <?php selected(isset($options['month_type']) ? $options['month_type'] : 'kurdish', 'kurdish'); ?>>کردی</option>
                                    <option value="pashto" <?php selected(isset($options['month_type']) ? $options['month_type'] : 'pashto', 'pashto'); ?>>پشتو</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <div class="py-card">
                            <h2>🔢 تبدیل اعداد</h2>
                            <?php 
                            $this->render_toggle('در عنوان صفحه (Tab)', 'num_page_title');
                            $this->render_toggle('در عنوان نوشته‌ها', 'num_post_title');
                            $this->render_toggle('در محتوای نوشته‌ها', 'num_content');
                            $this->render_toggle('در خلاصه‌ی نوشته‌ها', 'num_excerpt');
                            $this->render_toggle('در متن دیدگاه‌ها', 'num_comments');
                            $this->render_toggle('تعداد دیدگاه‌ها', 'num_comment_count');
                            $this->render_toggle('در تاریخ‌ها', 'num_dates');
                            $this->render_toggle('در دسته‌بندی‌ها', 'num_cats');
                            ?>
                        </div>
                        <div class="py-card">
                            <h2>✨ اصلاحات نگارشی</h2>
                            <?php $this->render_toggle('تصحیح حروف عربی (ی و ک)', 'fix_arabic'); ?>
                        </div>
                    </div>
                </div>
                <div class="submit-btn-wrap">
                    <button type="submit" id="py-save-btn" class="button button-primary button-large" disabled>ذخیره تنظیمات</button>
                    <span id="py-spinner" class="spinner"></span>
                </div>
            </form>
        </div>

        <script>
        jQuery(document).ready(function($) {
            var btn = $('#py-save-btn');
            var form = $('#py-settings-form');
            var spinner = $('#py-spinner');

            form.on('change input', 'input, select', function() {
                btn.prop('disabled', false).removeClass('py-success-state').text('ذخیره تنظیمات');
            });

            form.on('submit', function(e) {
                e.preventDefault();
                btn.prop('disabled', true).text('در حال ذخیره...');
                spinner.addClass('is-active');

                $.post(ajaxurl, {
                    action: 'py_save_settings',
                    parsi_yar_options: getFormData($(this)),
                    security: $('#security').val()
                }, function(response) {
                    spinner.removeClass('is-active');
                    if(response.success) {
                        btn.addClass('py-success-state').text('ذخیره شد').prop('disabled', true);
                    } else {
                        btn.prop('disabled', false).text('ذخیره تنظیمات');
                        alert(response.data.message || 'خطایی رخ داد');
                    }
                });
            });

            function getFormData($form){
                var unindexed_array = $form.serializeArray();
                var indexed_array = {};
                $.map(unindexed_array, function(n, i){
                    var name = n['name'];
                    if(name.indexOf('parsi_yar_options[') !== -1) {
                         var key = name.replace('parsi_yar_options[', '').replace(']', '');
                         indexed_array[key] = n['value'];
                    }
                });
                return indexed_array;
            }
        });
        </script>
        <?php
    }

    private function render_toggle($label, $id) {
        $options = $this->options;
        $checked = isset($options[$id]) && $options[$id] == '1' ? 'checked' : '';
        echo '<div class="py-item"><label for="'.$id.'" class="py-label">'.$label.'</label><label class="switch"><input type="checkbox" id="'.$id.'" name="parsi_yar_options['.$id.']" value="1" '.$checked.'><span class="slider"></span></label></div>';
    }
}