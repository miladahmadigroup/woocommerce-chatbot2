<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Chatbot_Admin {
    
    public function __construct() {
        // Admin menu is now handled in main class
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_wc_chatbot_test_api', array($this, 'handle_test_api'));
        add_action('wp_ajax_wc_chatbot_knowledge_action', array($this, 'handle_knowledge_action'));
    }
    
    public function enqueue_admin_scripts($hook) {
        // Only load on our pages
        if (strpos($hook, 'wc-chatbot') !== false) {
            wp_enqueue_script('wc-chatbot-admin', WC_CHATBOT_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), WC_CHATBOT_VERSION, true);
            wp_enqueue_style('wc-chatbot-admin', WC_CHATBOT_PLUGIN_URL . 'assets/css/admin.css', array(), WC_CHATBOT_VERSION);
            
            wp_localize_script('wc-chatbot-admin', 'wc_chatbot_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wc_chatbot_nonce')
            ));
        }
    }
    
    public function handle_test_api() {
        if (!wp_verify_nonce($_POST['nonce'], 'wc_chatbot_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        $api_key = sanitize_text_field($_POST['api_key']);
        if (empty($api_key)) {
            wp_send_json_error(array('message' => 'کلید API الزامی است'));
        }
        
        // Validate API key format
        if (strlen($api_key) < 10) {
            wp_send_json_error(array('message' => 'کلید API کوتاه است'));
        }
        
        // Test real connection to Grok API
        $response = $this->test_grok_connection($api_key);
        
        if ($response['success']) {
            wp_send_json_success(array('message' => $response['message']));
        } else {
            wp_send_json_error(array('message' => $response['message']));
        }
    }
    
    /**
     * Test actual connection to Grok API
     */
    private function test_grok_connection($api_key) {
        $api_url = 'https://api.x.ai/v1/chat/completions';
        
        $headers = array(
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
            'User-Agent' => 'WooCommerce-Chatbot/1.0'
        );
        
        $body = array(
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'You are a test assistant.'
                ),
                array(
                    'role' => 'user',
                    'content' => 'Testing. Just say hi and hello world and nothing else.'
                )
            ),
            'model' => 'grok-4-latest', // Updated model name
            'stream' => false,
            'temperature' => 0
        );
        
        $args = array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => $headers,
            'body' => json_encode($body),
            'sslverify' => true
        );
        
        // Send request
        $response = wp_remote_post($api_url, $args);
        
        // Check for WordPress errors
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'خطا در ارتباط: ' . $response->get_error_message()
            );
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        // Log for debugging
        error_log('Grok API Test - Response Code: ' . $response_code);
        error_log('Grok API Test - Response Body: ' . substr($response_body, 0, 500));
        
        // Check response code
        if ($response_code !== 200) {
            $error_message = 'خطای HTTP ' . $response_code;
            
            // Parse error details
            $error_data = json_decode($response_body, true);
            if (isset($error_data['error']['message'])) {
                $error_message .= ': ' . $error_data['error']['message'];
            }
            
            // Specific error messages
            switch ($response_code) {
                case 400:
                    $error_message = 'درخواست نامعتبر - احتمالاً مدل پشتیبانی نمی‌شود';
                    break;
                case 401:
                    $error_message = 'کلید API نامعتبر است';
                    break;
                case 403:
                    $error_message = 'دسترسی به API رد شد';
                    break;
                case 404:
                    $error_message = 'Endpoint یا مدل پیدا نشد - احتمالاً مدل تغییر کرده';
                    break;
                case 429:
                    $error_message = 'تعداد درخواست‌ها بیش از حد مجاز';
                    break;
                case 500:
                    $error_message = 'خطای داخلی سرور API';
                    break;
            }
            
            return array(
                'success' => false,
                'message' => $error_message
            );
        }
        
        // Parse successful response
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return array(
                'success' => false,
                'message' => 'خطا در تجزیه پاسخ JSON: ' . json_last_error_msg()
            );
        }
        
        if (!isset($data['choices'][0]['message']['content'])) {
            return array(
                'success' => false,
                'message' => 'ساختار پاسخ نامعتبر: ' . print_r($data, true)
            );
        }
        
        $ai_response = trim($data['choices'][0]['message']['content']);
        
        return array(
            'success' => true,
            'message' => 'اتصال موفق! پاسخ AI: "' . $ai_response . '"'
        );
    }
    
    public function handle_knowledge_action() {
        if (!wp_verify_nonce($_POST['nonce'], 'wc_chatbot_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Security check failed');
        }
        
        $action = sanitize_text_field($_POST['knowledge_action']);
        
        switch($action) {
            case 'add':
                $result = WC_Chatbot_Database::add_knowledge_item(
                    sanitize_text_field($_POST['name']),
                    sanitize_textarea_field($_POST['description']),
                    esc_url_raw($_POST['link'])
                );
                break;
                
            case 'edit':
                $result = WC_Chatbot_Database::update_knowledge_item(
                    intval($_POST['item_id']),
                    sanitize_text_field($_POST['name']),
                    sanitize_textarea_field($_POST['description']),
                    esc_url_raw($_POST['link'])
                );
                break;
                
            case 'delete':
                $result = WC_Chatbot_Database::delete_knowledge_item(intval($_POST['item_id']));
                break;
                
            default:
                wp_send_json_error('Invalid action');
        }
        
        if ($result !== false) {
            wp_send_json_success(array('result' => $result));
        } else {
            wp_send_json_error('Database operation failed');
        }
    }
}