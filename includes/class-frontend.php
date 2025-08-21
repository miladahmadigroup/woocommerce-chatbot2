<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Chatbot_Frontend {
    
    private $settings;
    
    public function __construct() {
        $this->settings = get_option('wc_chatbot_settings', array());
        
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_footer', array($this, 'render_chatbot'));
    }
    
    public function enqueue_scripts() {
        if (!$this->should_show_chatbot()) {
            return;
        }
        
        wp_enqueue_script('wc-chatbot-frontend', WC_CHATBOT_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), WC_CHATBOT_VERSION, true);
        wp_enqueue_style('wc-chatbot-frontend', WC_CHATBOT_PLUGIN_URL . 'assets/css/frontend.css', array(), WC_CHATBOT_VERSION);
        
        wp_localize_script('wc-chatbot-frontend', 'wc_chatbot_vars', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wc_chatbot_nonce'),
            'welcome_message' => $this->settings['welcome_message'] ?? 'سلام! چطور میتونم کمکتون کنم؟',
            'typing_text' => 'در حال تایپ...',
            'error_message' => 'خطایی رخ داد. لطفا دوباره تلاش کنید.',
            'placeholder_text' => 'پیام خود را بنویسید...'
        ));
    }
    
    private function should_show_chatbot() {
        // Don't show in admin area
        if (is_admin()) {
            return false;
        }
        
        // Check if API key is set
        if (empty($this->settings['api_key'])) {
            return false;
        }
        
        return true;
    }
    
    public function render_chatbot() {
        if (!$this->should_show_chatbot()) {
            return;
        }
        
        $position_class = $this->settings['icon_position'] ?? 'bottom-right';
        $footer_text = $this->settings['footer_text'] ?? 'Powered by AI Assistant';
        ?>
        
        <!-- Chatbot Widget -->
        <div id="wc-chatbot-widget" class="wc-chatbot-widget <?php echo esc_attr($position_class); ?>">
            <!-- Chat Icon -->
            <div id="wc-chatbot-icon" class="chatbot-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M20 2H4C2.9 2 2 2.9 2 4V22L6 18H20C21.1 18 22 17.1 22 16V4C22 2.9 21.1 2 20 2ZM20 16H5.17L4 17.17V4H20V16Z" fill="currentColor"/>
                    <circle cx="7" cy="10" r="1" fill="currentColor"/>
                    <circle cx="12" cy="10" r="1" fill="currentColor"/>
                    <circle cx="17" cy="10" r="1" fill="currentColor"/>
                </svg>
            </div>
            
            <!-- Chat Window -->
            <div id="wc-chatbot-window" class="chatbot-window" style="display: none;">
                <div class="chatbot-header">
                    <h4>پشتیبانی آنلاین</h4>
                    <button id="wc-chatbot-minimize" class="minimize-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                            <path d="M19 13H5V11H19V13Z" fill="currentColor"/>
                        </svg>
                    </button>
                </div>
                
                <div class="chatbot-messages" id="wc-chatbot-messages">
                    <div class="message bot-message">
                        <div class="message-content">
                            <?php echo esc_html($this->settings['welcome_message'] ?? 'سلام! چطور میتونم کمکتون کنم؟'); ?>
                        </div>
                        <div class="message-time"><?php echo date('H:i'); ?></div>
                    </div>
                </div>
                
                <div class="chatbot-typing" id="wc-chatbot-typing" style="display: none;">
                    <div class="typing-indicator">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <span class="typing-text">در حال تایپ...</span>
                </div>
                
                <div class="chatbot-input">
                    <form id="wc-chatbot-form">
                        <input type="text" id="wc-chatbot-message-input" placeholder="پیام خود را بنویسید..." autocomplete="off" />
                        <button type="submit" id="wc-chatbot-send">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z" fill="currentColor"/>
                            </svg>
                        </button>
                    </form>
                </div>
                
                <div class="chatbot-footer">
                    <small><?php echo esc_html($footer_text); ?></small>
                </div>
            </div>
        </div>
        
        <?php
    }
}