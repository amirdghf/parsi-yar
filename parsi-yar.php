<?php
/**
 * Plugin Name:       Parsi Yar
 * Description:       ابزار جامع فارسی‌سازی، سئو، فونت وزیر و آمارگیر حرفه‌ای (نسخه ایجکس).
 * Version:           3.5.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            امیر دهقانی (Amir Dehghani)
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       parsi-yar
 */

if (!defined('ABSPATH')) exit;

// تغییر مسیر فراخوانی فایل‌ها به پوشه includes
require_once plugin_dir_path(__FILE__) . 'includes/admin-ui.php';
require_once plugin_dir_path(__FILE__) . 'includes/core-logic.php';

class Parsi_Yar_Plugin {

    use Parsi_Yar_Admin_Trait;
    use Parsi_Yar_Logic_Trait;

    private $options;
    private $plugin_url;
    private $vazir_cdn = 'https://cdn.jsdelivr.net/gh/rastikerdar/vazir-font@v30.1.0/dist/font-face.css';

    public function __construct() {
        $this->options = get_option('parsi_yar_options');
        
        // مسیر URL اصلی افزونه (برای لود کردن عکس‌ها و استایل‌ها)
        // چون این فایل در روت است، مسیر درست برمی‌گرداند
        $this->plugin_url = plugin_dir_url(__FILE__);
        
        // Admin UI
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'load_plugin_settings_assets'));
        
        // Core Logic
        $this->apply_logic_hooks();
        $this->force_global_vazir_font();

        // AJAX Handler
        add_action('wp_ajax_py_save_settings', array($this, 'ajax_save_settings'));
    }
}

new Parsi_Yar_Plugin();