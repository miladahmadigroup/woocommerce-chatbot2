<?php
/**
 * Plugin Name: WooCommerce AI Chatbot
 * Description: AI-powered chatbot for WooCommerce with Grok integration - Enhanced Performance Version
 * Version: 1.1.0
 * Author: Your Name
 * Requires Plugins: woocommerce
 * WC requires at least: 3.0
 * WC tested up to: 8.5
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define constants
define('WC_CHATBOT_VERSION', '1.1.0');
define('WC_CHATBOT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WC_CHATBOT_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WC_CHATBOT_PLUGIN_FILE', __FILE__);

/**
 * Declare HPOS compatibility
 */
add_action('before_woocommerce_init', function() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

/**
 * Main plugin class - Enhanced Version
 */
class WC_Chatbot_Main {
    
    private static $instance = null;
    private $performance_optimizer = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Initialize performance optimizer early
        add_action('plugins_loaded', array($this, 'init_performance_optimizer'), 5);
    }
    
    public function init() {
        // Check WooCommerce
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        // Load files
        $this->load_files();
        
        // Initialize classes
        $this->init_classes();
        
        // Setup hooks for optimization
        $this->setup_optimization_hooks();
    }
    
    /**
     * Initialize performance optimizer
     */
    public function init_performance_optimizer() {
        if (!$this->performance_optimizer) {
            require_once WC_CHATBOT_PLUGIN_PATH . 'includes/class-performance-optimizer.php';
            $this->performance_optimizer = new WC_Chatbot_Performance_Optimizer();
        }
    }
    
    /**
     * Setup optimization hooks
     */
    private function setup_optimization_hooks() {
        // Add response optimization
        add_filter('wc_chatbot_ai_response', array($this, 'optimize_response'), 10, 2);
        
        // Add caching for frequent queries
        add_action('wc_chatbot_before_ai_request', array($this, 'check_response_cache'), 10, 2);
        add_action('wc_chatbot_after_ai_response', array($this, 'cache_ai_response'), 10, 3);
    }
    
    /**
     * Add admin menu with performance section
     */
    public function add_admin_menu() {
        add_menu_page(
            'چت بات هوشمند',
            'چت بات',
            'manage_options',
            'wc-chatbot',
            array($this, 'dashboard_page'),
            'dashicons-format-chat',
            30
        );
        
        add_submenu_page(
            'wc-chatbot',
            'داشبورد',
            'داشبورد',
            'manage_options',
            'wc-chatbot',
            array($this, 'dashboard_page')
        );
        
        add_submenu_page(
            'wc-chatbot',
            'تنظیمات',
            'تنظیمات',
            'manage_options',
            'wc-chatbot-settings',
            array($this, 'settings_page')
        );
        
        add_submenu_page(
            'wc-chatbot',
            'پایگاه دانش',
            'پایگاه دانش',
            'manage_options',
            'wc-chatbot-knowledge',
            array($this, 'knowledge_page')
        );
        
        add_submenu_page(
            'wc-chatbot',
            'عملکرد سیستم',
            'عملکرد',
            'manage_options',
            'wc-chatbot-performance',
            array($this, 'performance_page')
        );
    }
    
    /**
     * Enhanced dashboard page
     */
    public function dashboard_page() {
        echo '<div class="wrap">';
        echo '<h1>داشبورد چت بات</h1>';
        
        // Performance metrics
        if ($this->performance_optimizer) {
            $performance_stats = $this->performance_optimizer->get_performance_stats();
            echo '<div style="background: #f0f8ff; padding: 15px; margin: 20px 0; border-left: 4px solid #0073aa; border-radius: 4px;">';
            echo '<h3>آمار عملکرد</h3>';
            echo '<p><strong>استفاده از حافظه:</strong> ' . round($performance_stats['memory_usage'] / 1024 / 1024, 2) . ' MB</p>';
            echo '<p><strong>نرخ موفقیت کش:</strong> ' . $performance_stats['cache_hit_rate'] . '%</p>';
            echo '<p><strong>متوسط زمان پاسخ:</strong> ' . $performance_stats['average_response_time'] . ' ثانیه</p>';
            echo '</div>';
        }
        
        // Chat statistics
        if (class_exists('WC_Chatbot_Database')) {
            $stats = WC_Chatbot_Database::get_dashboard_stats(30);
            echo '<div style="display: flex; gap: 20px; margin: 20px 0;">';
            echo '<div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; flex: 1; text-align: center;">';
            echo '<h3 style="margin: 0; color: #2271b1;">' . esc_html($stats['total_sessions']) . '</h3>';
            echo '<p>کل جلسات (30 روز)</p>';
            echo '</div>';
            echo '<div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; flex: 1; text-align: center;">';
            echo '<h3 style="margin: 0; color: #00a32a;">' . esc_html($stats['total_messages']) . '</h3>';
            echo '<p>کل پیام‌ها</p>';
            echo '</div>';
            echo '<div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; flex: 1; text-align: center;">';
            echo '<h3 style="margin: 0; color: #dba617;">' . esc_html($stats['avg_response_time']) . 's</h3>';
            echo '<p>متوسط زمان پاسخ</p>';
            echo '</div>';
            echo '</div>';
        } else {
            echo '<div class="notice notice-warning"><p>کلاس دیتابیس لود نشده است.</p></div>';
        }
        
        // System status
        echo '<div style="background: #f0f0f1; padding: 15px; margin: 20px 0; border-left: 4px solid #72aee6;">';
        echo '<h3>وضعیت سیستم</h3>';
        
        $loaded_classes = array();
        if (class_exists('WC_Chatbot_Database')) $loaded_classes[] = 'Database';
        if (class_exists('WC_Chatbot_Admin')) $loaded_classes[] = 'Admin';
        if (class_exists('WC_Chatbot_Frontend')) $loaded_classes[] = 'Frontend';
        if (class_exists('WC_Chatbot_Ajax_Handler')) $loaded_classes[] = 'Ajax Handler';
        if (class_exists('WC_Chatbot_Knowledge_Base')) $loaded_classes[] = 'Knowledge Base';
        if (class_exists('WC_Chatbot_API_Handler')) $loaded_classes[] = 'API Handler';
        if (class_exists('WC_Chatbot_Performance_Optimizer')) $loaded_classes[] = 'Performance Optimizer';
        
        echo '<ul>';
        echo '<li><strong>WooCommerce:</strong> ' . (class_exists('WooCommerce') ? '✅ فعال' : '❌ غیرفعال') . '</li>';
        echo '<li><strong>کلاس‌های لود شده:</strong> ' . implode(', ', $loaded_classes) . '</li>';
        echo '<li><strong>نسخه PHP:</strong> ' . PHP_VERSION . '</li>';
        echo '<li><strong>حافظه PHP:</strong> ' . ini_get('memory_limit') . '</li>';
        echo '</ul>';
        echo '</div>';
        
        echo '</div>';
    }
    
    /**
     * Enhanced settings page with performance options
     */
    public function settings_page() {
        // Handle form submission
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['_wpnonce'], 'wc_chatbot_settings')) {
            $settings = array(
                'api_key' => sanitize_text_field($_POST['api_key']),
                'icon_position' => sanitize_text_field($_POST['icon_position']),
                'footer_text' => sanitize_text_field($_POST['footer_text']),
                'welcome_message' => sanitize_textarea_field($_POST['welcome_message']),
                'enable_woocommerce_products' => isset($_POST['enable_woocommerce_products']) ? '1' : '0',
                'custom_prompt' => sanitize_textarea_field($_POST['custom_prompt']),
                'enable_memory' => isset($_POST['enable_memory']) ? '1' : '0',
                'memory_limit' => intval($_POST['memory_limit']),
                'max_message_length' => intval($_POST['max_message_length']),
                'enable_caching' => isset($_POST['enable_caching']) ? '1' : '0',
                'cache_duration' => intval($_POST['cache_duration']),
                'enable_compression' => isset($_POST['enable_compression']) ? '1' : '0',
                'api_timeout' => intval($_POST['api_timeout']),
                'rate_limit_messages' => intval($_POST['rate_limit_messages'])
            );
            
            update_option('wc_chatbot_settings', $settings);
            
            // Clear cache when settings change
            if ($this->performance_optimizer) {
                $this->performance_optimizer->clear_all_caches();
            }
            
            echo '<div class="notice notice-success is-dismissible"><p>تنظیمات ذخیره شد و کش پاک شد!</p></div>';
        }
        
        $settings = get_option('wc_chatbot_settings', array());
        ?>
        <div class="wrap">
            <h1>تنظیمات چت بات</h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('wc_chatbot_settings'); ?>
                
                <h2 class="nav-tab-wrapper">
                    <a href="#basic-settings" class="nav-tab nav-tab-active">تنظیمات اصلی</a>
                    <a href="#performance-settings" class="nav-tab">تنظیمات عملکرد</a>
                    <a href="#advanced-settings" class="nav-tab">تنظیمات پیشرفته</a>
                </h2>
                
                <div id="basic-settings" class="tab-content">
                    <table class="form-table">
                        <tr>
                            <th scope="row">کلید API گروک</th>
                            <td>
                                <input name="api_key" type="text" id="api_key" value="<?php echo esc_attr($settings['api_key'] ?? ''); ?>" class="regular-text" />
                                <button type="button" id="test-api-btn" class="button" style="margin-right: 10px;">تست اتصال</button>
                                <span id="api-test-result" style="margin-right: 10px;"></span>
                                <p class="description">کلید API خود را از <a href="https://x.ai" target="_blank">x.ai</a> دریافت کنید</p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">موقعیت آیکن چت</th>
                            <td>
                                <select name="icon_position">
                                    <option value="bottom-right" <?php selected($settings['icon_position'] ?? '', 'bottom-right'); ?>>پایین راست</option>
                                    <option value="bottom-left" <?php selected($settings['icon_position'] ?? '', 'bottom-left'); ?>>پایین چپ</option>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">پیام خوشآمدگویی</th>
                            <td>
                                <textarea name="welcome_message" rows="3" cols="50"><?php echo esc_textarea($settings['welcome_message'] ?? ''); ?></textarea>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">محصولات ووکامرس</th>
                            <td>
                                <label>
                                    <input name="enable_woocommerce_products" type="checkbox" value="1" <?php checked($settings['enable_woocommerce_products'] ?? '', '1'); ?> />
                                    فعال‌سازی پایگاه دانش محصولات ووکامرس
                                </label>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">دستورالعمل‌های سفارشی</th>
                            <td>
                                <textarea name="custom_prompt" rows="4" cols="70" placeholder="دستورالعمل‌های خاص برای رفتار AI را اینجا وارد کنید"><?php echo esc_textarea($settings['custom_prompt'] ?? ''); ?></textarea>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div id="performance-settings" class="tab-content" style="display: none;">
                    <table class="form-table">
                        <tr>
                            <th scope="row">فعال‌سازی کش</th>
                            <td>
                                <label>
                                    <input name="enable_caching" type="checkbox" value="1" <?php checked($settings['enable_caching'] ?? '1', '1'); ?> />
                                    استفاده از سیستم کش برای پاسخ‌های سریع‌تر
                                </label>
                                <p class="description">کش کردن پاسخ‌ها سرعت چت بات را افزایش می‌دهد</p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">مدت زمان کش (دقیقه)</th>
                            <td>
                                <input name="cache_duration" type="number" min="5" max="1440" value="<?php echo esc_attr($settings['cache_duration'] ?? '30'); ?>" />
                                <p class="description">مدت زمان نگهداری پاسخ‌ها در کش (5-1440 دقیقه)</p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">فشرده‌سازی پاسخ</th>
                            <td>
                                <label>
                                    <input name="enable_compression" type="checkbox" value="1" <?php checked($settings['enable_compression'] ?? '1', '1'); ?> />
                                    فعال‌سازی فشرده‌سازی GZIP برای کاهش مصرف پهنای باند
                                </label>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">فعال‌سازی حافظه هوشمند</th>
                            <td>
                                <label>
                                    <input name="enable_memory" type="checkbox" value="1" <?php checked($settings['enable_memory'] ?? '1', '1'); ?> />
                                    استفاده از سیستم حافظه برای درک بهتر مکالمات
                                </label>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">حداکثر پیام‌های حافظه</th>
                            <td>
                                <input name="memory_limit" type="number" min="5" max="20" value="<?php echo esc_attr($settings['memory_limit'] ?? '10'); ?>" />
                                <p class="description">تعداد پیام‌های قبلی که در حافظه نگهداری می‌شوند</p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div id="advanced-settings" class="tab-content" style="display: none;">
                    <table class="form-table">
                        <tr>
                            <th scope="row">حداکثر طول پیام</th>
                            <td>
                                <input name="max_message_length" type="number" min="100" max="2000" value="<?php echo esc_attr($settings['max_message_length'] ?? '1000'); ?>" />
                                <p class="description">حداکثر تعداد کاراکتر مجاز برای هر پیام (100-2000)</p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">زمان انتظار API (ثانیه)</th>
                            <td>
                                <input name="api_timeout" type="number" min="10" max="60" value="<?php echo esc_attr($settings['api_timeout'] ?? '25'); ?>" />
                                <p class="description">حداکثر زمان انتظار برای دریافت پاسخ از API</p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">محدودیت نرخ پیام</th>
                            <td>
                                <input name="rate_limit_messages" type="number" min="3" max="20" value="<?php echo esc_attr($settings['rate_limit_messages'] ?? '6'); ?>" />
                                <p class="description">حداکثر تعداد پیام در دقیقه برای هر کاربر</p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">متن پاورقی</th>
                            <td>
                                <input name="footer_text" type="text" value="<?php echo esc_attr($settings['footer_text'] ?? ''); ?>" class="regular-text" />
                            </td>
                        </tr>
                    </table>
                </div>
                
                <?php submit_button('ذخیره تنظیمات'); ?>
            </form>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            // Tab switching
            $('.nav-tab').on('click', function(e) {
                e.preventDefault();
                $('.nav-tab').removeClass('nav-tab-active');
                $(this).addClass('nav-tab-active');
                $('.tab-content').hide();
                $($(this).attr('href')).show();
            });
            
            // API Test
            $('#test-api-btn').on('click', function() {
                var apiKey = $('#api_key').val();
                var btn = $(this);
                var result = $('#api-test-result');
                
                if (!apiKey) {
                    result.html('<span style="color: red;">کلید API را وارد کنید</span>');
                    return;
                }
                
                btn.prop('disabled', true).text('در حال تست...');
                result.html('<span class="spinner is-active"></span>');
                
                $.post(ajaxurl, {
                    action: 'wc_chatbot_test_api',
                    api_key: apiKey,
                    nonce: '<?php echo wp_create_nonce('wc_chatbot_nonce'); ?>'
                }, function(response) {
                    if (response.success) {
                        result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
                    } else {
                        result.html('<span style="color: red;">✗ ' + (response.data.message || 'خطا') + '</span>');
                    }
                }).always(function() {
                    btn.prop('disabled', false).text('تست اتصال');
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Performance monitoring page
     */
    public function performance_page() {
        if (isset($_POST['clear_cache']) && wp_verify_nonce($_POST['_wpnonce'], 'wc_chatbot_performance')) {
            if ($this->performance_optimizer) {
                $this->performance_optimizer->clear_all_caches();
                echo '<div class="notice notice-success is-dismissible"><p>تمام کش‌ها پاک شدند!</p></div>';
            }
        }
        
        if (isset($_POST['optimize_db']) && wp_verify_nonce($_POST['_wpnonce'], 'wc_chatbot_performance')) {
            if ($this->performance_optimizer) {
                $this->performance_optimizer->optimize_database_tables();
                echo '<div class="notice notice-success is-dismissible"><p>دیتابیس بهینه‌سازی شد!</p></div>';
            }
        }
        
        echo '<div class="wrap">';
        echo '<h1>مانیتورینگ عملکرد</h1>';
        
        if ($this->performance_optimizer) {
            $performance_report = $this->performance_optimizer->generate_performance_report();
            
            // Performance statistics
            echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;">';
            
            $stats = $performance_report['performance'];
            echo '<div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">';
            echo '<h3>آمار عملکرد</h3>';
            echo '<p><strong>استفاده از حافظه:</strong> ' . round($stats['memory_usage'] / 1024 / 1024, 2) . ' MB</p>';
            echo '<p><strong>حداکثر حافظه:</strong> ' . round($stats['peak_memory'] / 1024 / 1024, 2) . ' MB</p>';
            echo '<p><strong>آیتم‌های کش:</strong> ' . $stats['cache_items'] . '</p>';
            echo '<p><strong>نرخ موفقیت کش:</strong> ' . $stats['cache_hit_rate'] . '%</p>';
            echo '<p><strong>متوسط زمان پاسخ:</strong> ' . $stats['average_response_time'] . ' ثانیه</p>';
            echo '</div>';
            
            // System information
            $system = $performance_report['system'];
            echo '<div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">';
            echo '<h3>اطلاعات سیستم</h3>';
            echo '<p><strong>نسخه PHP:</strong> ' . $system['php_version'] . '</p>';
            echo '<p><strong>نسخه WordPress:</strong> ' . $system['wordpress_version'] . '</p>';
            echo '<p><strong>نسخه WooCommerce:</strong> ' . $system['woocommerce_version'] . '</p>';
            echo '<p><strong>حافظه مجاز:</strong> ' . $system['memory_limit'] . '</p>';
            echo '<p><strong>Object Cache:</strong> ' . $system['object_cache'] . '</p>';
            echo '</div>';
            
            echo '</div>';
            
            // Recommendations
            if (!empty($performance_report['recommendations'])) {
                echo '<div style="background: #fff3cd; padding: 15px; margin: 20px 0; border: 1px solid #ffeaa7; border-radius: 8px;">';
                echo '<h3>پیشنهادات بهینه‌سازی</h3>';
                echo '<ul>';
                foreach ($performance_report['recommendations'] as $recommendation) {
                    echo '<li>' . esc_html($recommendation) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }
            
            // Control panel
            echo '<div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px; margin: 20px 0;">';
            echo '<h3>کنترل عملکرد</h3>';
            echo '<form method="post" style="display: inline-block; margin-left: 10px;">';
            wp_nonce_field('wc_chatbot_performance');
            echo '<button type="submit" name="clear_cache" class="button button-secondary">پاک کردن کش</button>';
            echo '</form>';
            
            echo '<form method="post" style="display: inline-block;">';
            wp_nonce_field('wc_chatbot_performance');
            echo '<button type="submit" name="optimize_db" class="button button-secondary">بهینه‌سازی دیتابیس</button>';
            echo '</form>';
            echo '</div>';
            
        } else {
            echo '<div class="notice notice-error"><p>بهینه‌ساز عملکرد لود نشده است.</p></div>';
        }
        
        echo '</div>';
    }
    
    /**
     * Knowledge base page
     */
    public function knowledge_page() {
        echo '<div class="wrap">';
        echo '<h1>پایگاه دانش</h1>';
        
        if (class_exists('WC_Chatbot_Database')) {
            $items = WC_Chatbot_Database::get_knowledge_base();
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr><th>ID</th><th>نام</th><th>نوع</th><th>توضیحات</th><th>آخرین بروزرسانی</th></tr></thead>';
            echo '<tbody>';
            if (!empty($items)) {
                foreach ($items as $item) {
                    echo '<tr>';
                    echo '<td>' . esc_html($item->id) . '</td>';
                    echo '<td>' . esc_html($item->name) . '</td>';
                    echo '<td>' . ($item->type == 'manual' ? 'دستی' : 'ووکامرس') . '</td>';
                    echo '<td>' . esc_html(wp_trim_words($item->description, 15)) . '</td>';
                    echo '<td>' . esc_html($item->updated_at ?? $item->created_at) . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="5">هیچ موردی موجود نیست</td></tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<div class="notice notice-error"><p>کلاس دیتابیس موجود نیست.</p></div>';
        }
        
        echo '</div>';
    }
    
    /**
     * Optimize AI response
     */
    public function optimize_response($response, $message) {
        if ($this->performance_optimizer) {
            return $this->performance_optimizer->optimize_ai_response($response, $message);
        }
        return $response;
    }
    
    /**
     * Check response cache before API call
     */
    public function check_response_cache($message, $session_id) {
        if ($this->performance_optimizer) {
            $cached_response = $this->performance_optimizer->get_cached_ai_response($message, array());
            if ($cached_response) {
                // Log cache hit
                $this->performance_optimizer->log_cache_hit();
                return $cached_response;
            } else {
                // Log cache miss
                $this->performance_optimizer->log_cache_miss();
            }
        }
        return false;
    }
    
    /**
     * Cache AI response after successful call
     */
    public function cache_ai_response($response, $message, $session_id) {
        if ($this->performance_optimizer) {
            $this->performance_optimizer->cache_ai_response($message, $response, array());
        }
    }
    
    /**
     * Load plugin files
     */
    private function load_files() {
        $files = array(
            'includes/class-database.php',
            'includes/class-performance-optimizer.php',
            'includes/class-api-handler.php',
            'includes/class-knowledge-base.php',
            'includes/class-ajax-handler.php',
            'includes/class-admin.php',
            'includes/class-frontend.php'
        );
        
        foreach ($files as $file) {
            $path = WC_CHATBOT_PLUGIN_PATH . $file;
            if (file_exists($path)) {
                require_once $path;
                if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                    error_log('WC Chatbot: Loaded ' . $file);
                }
            } else {
                error_log('WC Chatbot: Missing file - ' . $path);
            }
        }
    }
    
    /**
     * Initialize classes
     */
    private function init_classes() {
        try {
            if (class_exists('WC_Chatbot_Database')) {
                new WC_Chatbot_Database();
            }
            
            if (class_exists('WC_Chatbot_Ajax_Handler')) {
                new WC_Chatbot_Ajax_Handler();
            }
            
            if (class_exists('WC_Chatbot_Knowledge_Base')) {
                new WC_Chatbot_Knowledge_Base();
            }
            
            // Frontend only
            if (!is_admin() && class_exists('WC_Chatbot_Frontend')) {
                new WC_Chatbot_Frontend();
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error initializing classes - ' . $e->getMessage());
        }
    }
    
    public function activate() {
        // Create tables
        require_once WC_CHATBOT_PLUGIN_PATH . 'includes/class-database.php';
        if (class_exists('WC_Chatbot_Database')) {
            WC_Chatbot_Database::create_tables();
        }
        
        // Create cache directory
        $upload_dir = wp_upload_dir();
        $cache_dir = $upload_dir['basedir'] . '/wc-chatbot-cache/';
        if (!is_dir($cache_dir)) {
            wp_mkdir_p($cache_dir);
        }
        
        // Default settings with performance optimizations
        add_option('wc_chatbot_settings', array(
            'api_key' => '',
            'icon_position' => 'bottom-right',
            'footer_text' => 'Powered by AI',
            'enable_woocommerce_products' => '1',
            'welcome_message' => 'سلام! چطور میتونم کمکتون کنم؟',
            'enable_memory' => '1',
            'memory_limit' => '10',
            'max_message_length' => '1000',
            'enable_caching' => '1',
            'cache_duration' => '30',
            'enable_compression' => '1',
            'api_timeout' => '25',
            'rate_limit_messages' => '6'
        ));
        
        // Schedule cleanup tasks
        if (!wp_next_scheduled('wc_chatbot_cleanup_cache')) {
            wp_schedule_event(time(), 'daily', 'wc_chatbot_cleanup_cache');
        }
    }
    
    public function deactivate() {
        wp_clear_scheduled_hook('wc_chatbot_cleanup');
        wp_clear_scheduled_hook('wc_chatbot_cleanup_cache');
    }
    
    public function woocommerce_missing_notice() {
        echo '<div class="notice notice-error"><p>افزونه چت بات نیاز به ووکامرس دارد.</p></div>';
    }
}

// Initialize plugin
add_action('plugins_loaded', function() {
    WC_Chatbot_Main::get_instance();
});

// Enhanced AJAX handler for API test
add_action('wp_ajax_wc_chatbot_test_api', function() {
    if (!wp_verify_nonce($_POST['nonce'], 'wc_chatbot_nonce') || !current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }
    
    $api_key = sanitize_text_field($_POST['api_key']);
    if (empty($api_key)) {
        wp_send_json_error(array('message' => 'کلید API خالی است'));
    }
    
    // Use API handler class if available
    if (class_exists('WC_Chatbot_API_Handler')) {
        $api_handler = new WC_Chatbot_API_Handler();
        $result = $api_handler->test_api_connection($api_key);
        
        if ($result['success']) {
            wp_send_json_success(array('message' => $result['message']));
        } else {
            wp_send_json_error(array('message' => $result['message']));
        }
    } else {
        // Fallback direct test
        $api_url = 'https://api.x.ai/v1/chat/completions';
        
        $headers = array(
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
            'User-Agent' => 'WooCommerce-Chatbot/1.1'
        );
        
        $body = array(
            'messages' => array(
                array('role' => 'system', 'content' => 'You are a test assistant.'),
                array('role' => 'user', 'content' => 'Testing. Just say hi.')
            ),
            'model' => 'grok-4-latest',
            'stream' => false,
            'temperature' => 0,
            'max_tokens' => 50
        );
        
        $args = array(
            'method' => 'POST',
            'timeout' => 20,
            'headers' => $headers,
            'body' => json_encode($body),
            'sslverify' => true
        );
        
        $response = wp_remote_post($api_url, $args);
        
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => 'خطا در ارتباط: ' . $response->get_error_message()));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        
        if ($response_code === 200) {
            wp_send_json_success(array('message' => 'اتصال موفقیت‌آمیز!'));
        } else {
            wp_send_json_error(array('message' => 'خطای HTTP: ' . $response_code));
        }
    }
});

// Activation/Deactivation hooks
register_activation_hook(__FILE__, function() {
    if (!class_exists('WooCommerce')) {
        wp_die('این افزونه نیاز به ووکامرس دارد.');
    }
    
    WC_Chatbot_Main::get_instance()->activate();
});

register_deactivation_hook(__FILE__, function() {
    WC_Chatbot_Main::get_instance()->deactivate();
});