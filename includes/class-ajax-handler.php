<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Chatbot_Ajax_Handler {
    
    private $memory_cache = array();
    private $max_memory_items = 30;
    
    public function __construct() {
        add_action('wp_ajax_wc_chatbot_send_message', array($this, 'handle_send_message'));
        add_action('wp_ajax_nopriv_wc_chatbot_send_message', array($this, 'handle_send_message'));
        add_action('wp_ajax_wc_chatbot_start_session', array($this, 'handle_start_session'));
        add_action('wp_ajax_nopriv_wc_chatbot_start_session', array($this, 'handle_start_session'));
    }
    
    /**
     * Handle chat session start
     */
    public function handle_start_session() {
        try {
            // Debug logging
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Starting new session');
            }
            
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wc_chatbot_nonce')) {
                wp_send_json_error('Security check failed');
                return;
            }
            
            $session_id = 'chat_' . uniqid() . '_' . time();
            $user_ip = $this->get_user_ip();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            if (class_exists('WC_Chatbot_Database')) {
                $result = WC_Chatbot_Database::create_chat_session($session_id, $user_ip, $user_agent);
                
                if ($result === false) {
                    error_log('WC Chatbot: Failed to create chat session in database');
                    wp_send_json_error('خطا در ایجاد جلسه چت');
                    return;
                }
            }
            
            // Initialize session memory
            $this->init_session_memory($session_id);
            
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Session created successfully - ' . $session_id);
            }
            
            wp_send_json_success(array(
                'session_id' => $session_id,
                'timestamp' => time()
            ));
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Chat session start error - ' . $e->getMessage());
            wp_send_json_error('خطا در شروع جلسه چت: ' . $e->getMessage());
        }
    }
    
    /**
     * Handle message sending
     */
    public function handle_send_message() {
        try {
            // Debug logging
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Handling send message request');
                error_log('WC Chatbot: POST data - ' . print_r($_POST, true));
            }
            
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wc_chatbot_nonce')) {
                error_log('WC Chatbot: Security check failed');
                wp_send_json_error('Security check failed');
                return;
            }
            
            $message = sanitize_textarea_field($_POST['message'] ?? '');
            $session_id = sanitize_text_field($_POST['session_id'] ?? '');
            
            if (empty($message)) {
                error_log('WC Chatbot: Empty message received');
                wp_send_json_error('پیام خالی است');
                return;
            }
            
            if (empty($session_id)) {
                error_log('WC Chatbot: Empty session ID received');
                wp_send_json_error('شناسه جلسه خالی است');
                return;
            }
            
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Processing message - ' . substr($message, 0, 100));
                error_log('WC Chatbot: Session ID - ' . $session_id);
            }
            
            // Enhanced validation
            if (!$this->validate_message($message, $session_id)) {
                return;
            }
            
            // Save user message first
            if (class_exists('WC_Chatbot_Database')) {
                $save_result = WC_Chatbot_Database::add_chat_message($session_id, $message, '', 'user');
                if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                    error_log('WC Chatbot: User message saved - ' . ($save_result ? 'success' : 'failed'));
                }
            }
            
            // Update memory
            $this->update_session_memory($session_id, $message, 'user');
            
            // Get AI response
            $start_time = microtime(true);
            $response = $this->get_ai_response($message, $session_id);
            $response_time = microtime(true) - $start_time;
            
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: AI response received in ' . round($response_time, 2) . 's');
                error_log('WC Chatbot: Response preview - ' . substr($response, 0, 100));
            }
            
            if ($response && !$this->is_error_response($response)) {
                // Clean and format response
                $clean_response = $this->clean_ai_response($response);
                
                // Save bot response
                if (class_exists('WC_Chatbot_Database')) {
                    $save_result = WC_Chatbot_Database::add_chat_message($session_id, '', $clean_response, 'bot', $response_time);
                    if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                        error_log('WC Chatbot: Bot response saved - ' . ($save_result ? 'success' : 'failed'));
                    }
                }
                
                // Update memory
                $this->update_session_memory($session_id, $clean_response, 'bot');
                
                wp_send_json_success(array(
                    'response' => $clean_response,
                    'response_time' => round($response_time, 2),
                    'timestamp' => time()
                ));
            } else {
                error_log('WC Chatbot: AI Response Error - ' . $response);
                $error_message = $this->get_user_friendly_error($response);
                wp_send_json_error($error_message);
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Send message error - ' . $e->getMessage());
            error_log('WC Chatbot: Stack trace - ' . $e->getTraceAsString());
            wp_send_json_error('خطای داخلی در پردازش پیام');
        }
    }
    
    /**
     * Enhanced message validation
     */
    private function validate_message($message, $session_id) {
        $settings = get_option('wc_chatbot_settings', array());
        $max_length = intval($settings['max_message_length'] ?? 1000);
        
        if (strlen($message) > $max_length) {
            wp_send_json_error("پیام خیلی طولانی است. حداکثر {$max_length} کاراکتر مجاز است.");
            return false;
        }
        
        if ($this->is_spam_message($message)) {
            wp_send_json_error('پیام شما شامل محتوای نامناسب است');
            return false;
        }
        
        if ($this->is_rate_limited($session_id)) {
            wp_send_json_error('تعداد پیام‌های شما بیش از حد مجاز است. لطفا کمی صبر کنید.');
            return false;
        }
        
        return true;
    }
    
    /**
     * Get AI response - simplified version
     */
    private function get_ai_response($message, $session_id) {
        $settings = get_option('wc_chatbot_settings', array());
        $api_key = $settings['api_key'] ?? '';
        
        if (empty($api_key)) {
            return 'خطا: کلید API تنظیم نشده است.';
        }
        
        try {
            // Build context
            $context = $this->prepare_context($session_id);
            $conversation_memory = $this->get_conversation_memory($session_id);
            
            // Prepare system prompt
            $system_prompt = $this->prepare_system_prompt($context, $conversation_memory);
            
            // Make API call
            $response = $this->call_grok_api($system_prompt, $message, $api_key);
            
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: API call completed');
            }
            
            return $response;
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Exception in get_ai_response - ' . $e->getMessage());
            return 'خطای داخلی در دریافت پاسخ هوش مصنوعی.';
        }
    }
    
    /**
     * Call Grok API
     */
    private function call_grok_api($system_prompt, $message, $api_key) {
        $api_url = 'https://api.x.ai/v1/chat/completions';
        
        $headers = array(
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
            'User-Agent' => 'WooCommerce-Chatbot/1.1'
        );
        
        $body_data = array(
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $system_prompt
                ),
                array(
                    'role' => 'user',
                    'content' => $message
                )
            ),
            'model' => 'grok-2-latest',
            'stream' => false,
            'temperature' => 0.7,
            'max_tokens' => 600
        );
        
        $settings = get_option('wc_chatbot_settings', array());
        $timeout = intval($settings['api_timeout'] ?? 25);
        
        $args = array(
            'method' => 'POST',
            'timeout' => $timeout,
            'headers' => $headers,
            'body' => json_encode($body_data),
            'sslverify' => true
        );
        
        if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
            error_log('WC Chatbot: Making API request to ' . $api_url);
        }
        
        $response = wp_remote_post($api_url, $args);
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('WC Chatbot: API request failed - ' . $error_message);
            return 'خطا در ارتباط با سرور: ' . $error_message;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
            error_log('WC Chatbot: API response code - ' . $response_code);
            error_log('WC Chatbot: API response body length - ' . strlen($response_body));
        }
        
        if ($response_code !== 200) {
            error_log('WC Chatbot: API error - Code: ' . $response_code . ', Body: ' . substr($response_body, 0, 200));
            return $this->handle_api_error($response_code, $response_body);
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('WC Chatbot: JSON decode error - ' . json_last_error_msg());
            return 'خطا در تجزیه پاسخ سرور.';
        }
        
        if (!isset($data['choices'][0]['message']['content'])) {
            error_log('WC Chatbot: Invalid response structure - ' . print_r($data, true));
            return 'ساختار پاسخ نامعتبر است.';
        }
        
        return trim($data['choices'][0]['message']['content']);
    }
    
    /**
     * Handle API errors
     */
    private function handle_api_error($response_code, $response_body) {
        $error_data = json_decode($response_body, true);
        $error_detail = isset($error_data['error']['message']) ? $error_data['error']['message'] : '';
        
        switch ($response_code) {
            case 400:
                return 'درخواست نامعتبر. احتمالاً پارامترهای ارسالی اشتباه است.';
            case 401:
                return 'کلید API نامعتبر است. لطفا تنظیمات را بررسی کنید.';
            case 403:
                return 'دسترسی به API محدود شده است.';
            case 404:
                return 'مدل یا endpoint پیدا نشد.';
            case 429:
                return 'تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد تلاش کنید.';
            case 500:
                return 'خطای داخلی سرور API. کمی بعد تلاش کنید.';
            default:
                return 'خطای ناشناخته در ارتباط با API (کد: ' . $response_code . ')';
        }
    }
    
    /**
     * Initialize session memory
     */
    private function init_session_memory($session_id) {
        if (!isset($this->memory_cache[$session_id])) {
            $this->memory_cache[$session_id] = array(
                'messages' => array(),
                'context' => array(
                    'products_mentioned' => array(),
                    'user_intent' => '',
                    'last_products_shown' => array()
                ),
                'last_update' => time(),
                'message_count' => 0
            );
        }
    }
    
    /**
     * Update session memory
     */
    private function update_session_memory($session_id, $content, $type) {
        if (!isset($this->memory_cache[$session_id])) {
            $this->init_session_memory($session_id);
        }
        
        $memory = &$this->memory_cache[$session_id];
        
        $message_data = array(
            'type' => $type,
            'content' => substr($content, 0, 500), // Limit length
            'timestamp' => time()
        );
        
        $memory['messages'][] = $message_data;
        
        // Keep only last 10 messages
        if (count($memory['messages']) > 10) {
            $memory['messages'] = array_slice($memory['messages'], -10);
        }
        
        $memory['last_update'] = time();
        $memory['message_count']++;
        
        // Save to transient
        set_transient('wc_chatbot_memory_' . $session_id, $memory, 3600);
    }
    
    /**
     * Get conversation memory
     */
    private function get_conversation_memory($session_id) {
        if (!isset($this->memory_cache[$session_id])) {
            // Try to load from transient
            $cached_memory = get_transient('wc_chatbot_memory_' . $session_id);
            if ($cached_memory) {
                $this->memory_cache[$session_id] = $cached_memory;
            } else {
                return '';
            }
        }
        
        $memory = $this->memory_cache[$session_id];
        $conversation = '';
        
        // Get last 6 messages (3 exchanges)
        $recent_messages = array_slice($memory['messages'], -6);
        
        foreach ($recent_messages as $msg) {
            $clean_content = $this->clean_text(substr($msg['content'], 0, 200));
            if ($msg['type'] === 'user') {
                $conversation .= "مشتری: {$clean_content}\n";
            } else {
                $conversation .= "دستیار: {$clean_content}\n";
            }
        }
        
        return $conversation;
    }
    
    /**
     * Prepare context
     */
    private function prepare_context($session_id) {
        if (!class_exists('WC_Chatbot_Database')) {
            return "No knowledge base available.";
        }
        
        try {
            $knowledge_items = WC_Chatbot_Database::get_knowledge_base();
            return $this->build_knowledge_context($knowledge_items);
        } catch (Exception $e) {
            error_log('WC Chatbot: Error preparing context - ' . $e->getMessage());
            return "Error loading knowledge base.";
        }
    }
    
    /**
     * Build knowledge context
     */
    private function build_knowledge_context($knowledge_items) {
        if (empty($knowledge_items)) {
            return "No specific information has been added to the knowledge base.";
        }
        
        $context = '';
        $item_count = 0;
        
        foreach ($knowledge_items as $item) {
            if ($item_count >= 10) { // Limit for performance
                $context .= "\n[and more items...]";
                break;
            }
            
            $context .= "\n--- محصول/اطلاعات #{$item->id} ---\n";
            $context .= "نام: " . $this->clean_text($item->name) . "\n";
            
            if (!empty($item->description)) {
                $description = $this->clean_text($item->description);
                $description = strlen($description) > 300 
                    ? substr($description, 0, 300) . '...' 
                    : $description;
                $context .= "توضیحات: {$description}\n";
            }
            
            if (!empty($item->link)) {
                $context .= "لینک: {$item->link}\n";
            }
            
            $item_count++;
        }
        
        return $context;
    }
    
    /**
     * Prepare system prompt
     */
    private function prepare_system_prompt($context, $conversation_history = '') {
        $site_name = get_bloginfo('name');
        $site_url = home_url();
        
        $settings = get_option('wc_chatbot_settings', array());
        $custom_prompt = trim($settings['custom_prompt'] ?? '');
        
        $tasks = !empty($custom_prompt) ? $custom_prompt : 
            "1. پاسخ دقیق و مفید به سوالات مشتریان\n2. راهنمایی در انتخاب محصولات\n3. ارائه اطلاعات قیمت و موجودی\n4. کمک در فرآیند خرید";
        
        $prompt = "شما دستیار هوشمند فروش فروشگاه \"{$site_name}\" هستید.

وظایف شما:
{$tasks}

قوانین مهم:
- همیشه به زبان فارسی پاسخ دهید
- پاسخ‌های کوتاه و مفید ارائه دهید (حداکثر 150 کلمه)
- از لحن دوستانه و حرفه‌ای استفاده کنید
- لینک‌ها را به شکل متن ساده ارائه دهید (بدون HTML)
- هنگام معرفی چند محصول، آنها را شماره‌گذاری کنید
- وقتی کاربر به \"اول\"، \"دوم\" اشاره می‌کند، دقیقاً همان محصولی را که در همان موقعیت قرار دارد انتخاب کنید

اطلاعات فروشگاه:
{$context}

تاریخچه مکالمه:
{$conversation_history}

زمان فعلی: " . current_time('Y-m-d H:i:s') . "
آدرس سایت: {$site_url}

توجه مهم: هیچ کد HTML، attribute یا تگ در پاسخ خود استفاده نکنید. فقط متن ساده ارائه دهید.";

        return $this->clean_text($prompt);
    }
    
    /**
     * Clean AI response
     */
    private function clean_ai_response($response) {
        if (empty($response)) {
            return $response;
        }
        
        $response = $this->clean_text($response);
        
        // Remove AI prefixes
        $prefixes = array('دستیار:', 'پاسخ:', 'Bot:', 'AI:', 'Assistant:');
        foreach ($prefixes as $prefix) {
            if (strpos($response, $prefix) === 0) {
                $response = trim(substr($response, strlen($prefix)));
            }
        }
        
        // Remove HTML tags and attributes completely
        $response = strip_tags($response);
        
        // Remove HTML attributes that might be in text
        $response = preg_replace('/\s*(target|rel|class|title|style)=["\']\s*["\']/i', '', $response);
        $response = preg_replace('/\s*(target|rel|class|title|style)=["\'"][^"\']*["\']/i', '', $response);
        
        // Clean malformed markdown links
        $response = preg_replace('/\[([^\]]*)\]\([^)]*["\'<>][^)]*\)/', '$1', $response);
        
        // Fix Persian characters
        $response = str_replace(array('ي', 'ك'), array('ی', 'ک'), $response);
        
        // Clean excessive whitespace
        $response = preg_replace('/\n{3,}/', "\n\n", $response);
        $response = preg_replace('/\s+/', ' ', $response);
        $response = trim($response);
        
        // Limit length
        if (strlen($response) > 1000) {
            $response = substr($response, 0, 1000) . '...';
        }
        
        return $response;
    }
    
    /**
     * Clean text for safe processing
     */
    private function clean_text($text) {
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        return trim($text);
    }
    
    /**
     * Check if response is an error
     */
    private function is_error_response($response) {
        if (empty($response)) return true;
        
        $error_patterns = array(
            '/^خطا[:\s]/i',
            '/^error[:\s]/i',
            '/^نامعتبر/i',
            '/^invalid/i'
        );
        
        foreach ($error_patterns as $pattern) {
            if (preg_match($pattern, $response)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get user-friendly error message
     */
    private function get_user_friendly_error($error_response) {
        $error_map = array(
            'api' => 'مشکلی در ارتباط با سرویس هوش مصنوعی وجود دارد.',
            'key' => 'تنظیمات سیستم نیاز به بروزرسانی دارد.',
            'timeout' => 'زمان انتظار تمام شد. لطفا دوباره تلاش کنید.',
            'network' => 'مشکل در اتصال به اینترنت.',
            'invalid' => 'درخواست نامعتبر ارسال شد.'
        );
        
        foreach ($error_map as $key => $message) {
            if (stripos($error_response, $key) !== false) {
                return $message;
            }
        }
        
        return 'متاسفانه در حال حاضر قادر به پاسخگویی نیستم. لطفا کمی بعد تلاش کنید.';
    }
    
    /**
     * Check for spam messages
     */
    private function is_spam_message($message) {
        $spam_patterns = array(
            '/(.)\1{10,}/', // Repeated characters
            '/^https?:\/\//', // URLs at start
            '/viagra|casino|poker/i', // Common spam words
        );
        
        foreach ($spam_patterns as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Rate limiting check
     */
    private function is_rate_limited($session_id) {
        if (!class_exists('WC_Chatbot_Database')) {
            return false;
        }
        
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_messages';
            
            $settings = get_option('wc_chatbot_settings', array());
            $rate_limit = intval($settings['rate_limit_messages'] ?? 6);
            
            $recent_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} 
                 WHERE session_id = %s 
                 AND message_type = 'user' 
                 AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)",
                $session_id
            ));
            
            return $recent_count >= $rate_limit;
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Rate limit check error - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user's real IP address
     */
    private function get_user_ip() {
        $ip_sources = array(
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        );
        
        foreach ($ip_sources as $source) {
            if (!empty($_SERVER[$source])) {
                $ip = $_SERVER[$source];
                
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}