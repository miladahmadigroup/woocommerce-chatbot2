<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Chatbot_API_Handler {
    
    private $grok_api_url = 'https://api.x.ai/v1/chat/completions';
    
    public function send_grok_request($system_prompt, $user_message, $api_key) {
        // Log the request for debugging
        if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
            error_log('Grok API Request - System: ' . substr($system_prompt, 0, 100) . '...');
            error_log('Grok API Request - Message: ' . $user_message);
        }
        
        $headers = array(
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
            'User-Agent' => 'WooCommerce-Chatbot/1.0.0'
        );
        
        $body_data = array(
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $system_prompt
                ),
                array(
                    'role' => 'user', 
                    'content' => $user_message
                )
            ),
            'model' => 'grok-4-latest', // Correct model name
            'stream' => false,
            'temperature' => 0.7,
            'max_tokens' => 1000
        );
        
        $json_body = json_encode($body_data);
        
        // Validate JSON encoding
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('JSON Encoding Error: ' . json_last_error_msg());
            return 'خطا در تهیه درخواست JSON.';
        }
        
        $args = array(
            'method' => 'POST',
            'timeout' => 45,
            'redirection' => 5,
            'httpversion' => '1.1',
            'blocking' => true,
            'headers' => $headers,
            'body' => $json_body,
            'cookies' => array(),
            'sslverify' => true,
            'data_format' => 'body'
        );
        
        // Log request body for debugging
        if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
            error_log('Grok API Request Body Length: ' . strlen($json_body));
            error_log('Grok API Request Body Sample: ' . substr($json_body, 0, 200) . '...');
        }
        
        $response = wp_remote_post($this->grok_api_url, $args);
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('Grok API WP Error: ' . $error_message);
            return 'خطا در ارتباط با سرور: ' . $error_message;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $response_headers = wp_remote_retrieve_headers($response);
        
        // Log response for debugging
        if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
            error_log('Grok API Response Code: ' . $response_code);
            error_log('Grok API Response Body: ' . substr($response_body, 0, 500) . '...');
        }
        
        if ($response_code !== 200) {
            error_log('Grok API HTTP Error: ' . $response_code . ' - ' . $response_body);
            
            // Parse error response
            $error_data = json_decode($response_body, true);
            if (isset($error_data['error']['message'])) {
                return 'خطای API: ' . $error_data['error']['message'];
            }
            
            switch ($response_code) {
                case 400:
                    return 'درخواست نامعتبر. احتمالاً پارامترهای ارسالی اشتباه است.';
                case 401:
                    return 'کلید API نامعتبر است. لطفا کلید صحیح را وارد کنید.';
                case 403:
                    return 'دسترسی به API محدود شده است.';
                case 404:
                    return 'مدل یا endpoint پیدا نشد. احتمالاً مدل تغییر کرده است.';
                case 429:
                    return 'تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد تلاش کنید.';
                case 500:
                    return 'خطای داخلی سرور API. کمی بعد تلاش کنید.';
                default:
                    return 'خطای ناشناخته در ارتباط با API (کد: ' . $response_code . ')';
            }
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('Grok API JSON Decode Error: ' . json_last_error_msg());
            return 'خطا در تجزیه پاسخ سرور.';
        }
        
        if (!isset($data['choices'][0]['message']['content'])) {
            error_log('Grok API Invalid Response Structure: ' . $response_body);
            return 'ساختار پاسخ سرور نامعتبر است.';
        }
        
        $content = trim($data['choices'][0]['message']['content']);
        
        if (empty($content)) {
            return 'پاسخ خالی از سرور دریافت شد.';
        }
        
        return $content;
    }
    
    public function test_api_connection($api_key) {
        if (empty($api_key)) {
            return array(
                'success' => false,
                'message' => 'کلید API خالی است.'
            );
        }
        
        // Validate API key format
        if (strlen($api_key) < 10 || !preg_match('/^[a-zA-Z0-9\-_\.]+$/', $api_key)) {
            return array(
                'success' => false,
                'message' => 'فرمت کلید API نامعتبر است.'
            );
        }
        
        $test_message = 'سلام! این یک پیام تست است. لطفا فقط با "تست موفق" پاسخ دهید.';
        $system_prompt = 'You are a helpful assistant. Please respond briefly in Persian to test messages.';
        
        try {
            $response = $this->send_grok_request($system_prompt, $test_message, $api_key);
            
            // Check if response contains error messages
            $error_keywords = array('خطا', 'error', 'Error', 'خطای', 'نامعتبر', 'invalid', 'unauthorized', 'forbidden');
            
            foreach ($error_keywords as $keyword) {
                if (stripos($response, $keyword) === 0) { // Error at the beginning
                    return array(
                        'success' => false,
                        'message' => $response
                    );
                }
            }
            
            // Check if we got a reasonable response
            if (!empty($response) && strlen($response) > 5 && strlen($response) < 1000) {
                return array(
                    'success' => true,
                    'message' => 'کلید API معتبر است! پاسخ تست: "' . substr($response, 0, 100) . '"'
                );
            }
            
            return array(
                'success' => false,
                'message' => 'پاسخ غیرمنتظره از API: ' . substr($response, 0, 100)
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => 'خطای داخلی: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Alternative API endpoint test for troubleshooting
     */
    public function test_api_basic($api_key) {
        $headers = array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type' => 'application/json'
        );
        
        $args = array(
            'method' => 'GET',
            'timeout' => 30,
            'headers' => $headers,
            'sslverify' => true
        );
        
        // Try a simple GET request to check authentication
        $response = wp_remote_get('https://api.x.ai/v1/models', $args);
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'خطا در ارتباط: ' . $response->get_error_message()
            );
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        
        if ($response_code === 200) {
            return array(
                'success' => true,
                'message' => 'اتصال موفقیت‌آمیز'
            );
        } elseif ($response_code === 401) {
            return array(
                'success' => false,
                'message' => 'کلید API نامعتبر'
            );
        } else {
            return array(
                'success' => false,
                'message' => 'خطای HTTP: ' . $response_code
            );
        }
    }
}