<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Performance Optimizer Class
 * بهینه‌سازی عملکرد افزونه چت بات
 */
class WC_Chatbot_Performance_Optimizer {
    
    private $cache_prefix = 'wc_chatbot_';
    private $cache_timeout = 3600; // 1 hour default
    private $memory_cache = array();
    
    public function __construct() {
        add_action('init', array($this, 'init_performance_optimizations'));
        add_action('wp_loaded', array($this, 'preload_critical_data'));
        add_filter('wc_chatbot_ai_response', array($this, 'optimize_ai_response'), 10, 2);
        
        // Schedule cleanup tasks
        if (!wp_next_scheduled('wc_chatbot_cleanup_cache')) {
            wp_schedule_event(time(), 'daily', 'wc_chatbot_cleanup_cache');
        }
        
        add_action('wc_chatbot_cleanup_cache', array($this, 'cleanup_expired_cache'));
    }
    
    /**
     * Initialize performance optimizations
     */
    public function init_performance_optimizations() {
        // Enable object caching if available
        $this->setup_object_caching();
        
        // Setup database query optimization
        $this->optimize_database_queries();
        
        // Setup response compression
        $this->setup_response_compression();
        
        // Initialize memory management
        $this->init_memory_management();
    }
    
    /**
     * Preload critical data for faster responses
     */
    public function preload_critical_data() {
        // Preload knowledge base
        $this->preload_knowledge_base();
        
        // Preload settings
        $this->preload_settings();
        
        // Preload common responses
        $this->preload_common_responses();
    }
    
    /**
     * Setup object caching if available
     */
    private function setup_object_caching() {
        if (function_exists('wp_cache_add_global_groups')) {
            wp_cache_add_global_groups(array('wc_chatbot'));
        }
    }
    
    /**
     * Optimize database queries
     */
    private function optimize_database_queries() {
        // Add database query caching
        add_filter('query', array($this, 'cache_frequent_queries'));
        
        // Optimize knowledge base queries
        add_filter('wc_chatbot_knowledge_query', array($this, 'optimize_knowledge_query'));
    }
    
    /**
     * Setup response compression
     */
    private function setup_response_compression() {
        if (!headers_sent() && extension_loaded('zlib')) {
            add_action('wp_ajax_wc_chatbot_send_message', array($this, 'enable_compression'), 1);
            add_action('wp_ajax_nopriv_wc_chatbot_send_message', array($this, 'enable_compression'), 1);
        }
    }
    
    /**
     * Initialize memory management
     */
    private function init_memory_management() {
        // Set memory limits for chat sessions
        $this->set_memory_limits();
        
        // Setup garbage collection
        add_action('wc_chatbot_session_cleanup', array($this, 'cleanup_session_memory'));
    }
    
    /**
     * Enable compression for AJAX responses
     */
    public function enable_compression() {
        if (!headers_sent()) {
            header('Content-Encoding: gzip');
            ob_start('ob_gzhandler');
        }
    }
    
    /**
     * Preload knowledge base with caching
     */
    private function preload_knowledge_base() {
        $cache_key = $this->cache_prefix . 'knowledge_base_optimized';
        $cached_data = $this->get_cache($cache_key);
        
        if ($cached_data === false) {
            if (class_exists('WC_Chatbot_Database')) {
                $knowledge_items = WC_Chatbot_Database::get_knowledge_base();
                $optimized_data = $this->optimize_knowledge_data($knowledge_items);
                $this->set_cache($cache_key, $optimized_data, $this->cache_timeout);
                
                // Store in memory cache too
                $this->memory_cache['knowledge_base'] = $optimized_data;
            }
        } else {
            $this->memory_cache['knowledge_base'] = $cached_data;
        }
    }
    
    /**
     * Optimize knowledge base data structure
     */
    private function optimize_knowledge_data($knowledge_items) {
        if (empty($knowledge_items)) {
            return array();
        }
        
        $optimized = array(
            'indexed_by_keywords' => array(),
            'categorized' => array(),
            'products' => array(),
            'manual' => array(),
            'quick_lookup' => array()
        );
        
        foreach ($knowledge_items as $item) {
            // Create keyword index
            $keywords = $this->extract_keywords($item->name . ' ' . $item->description);
            foreach ($keywords as $keyword) {
                if (!isset($optimized['indexed_by_keywords'][$keyword])) {
                    $optimized['indexed_by_keywords'][$keyword] = array();
                }
                $optimized['indexed_by_keywords'][$keyword][] = $item->id;
            }
            
            // Categorize by type
            if ($item->type === 'woocommerce') {
                $optimized['products'][$item->product_id] = $item;
            } else {
                $optimized['manual'][] = $item;
            }
            
            // Quick lookup by ID
            $optimized['quick_lookup'][$item->id] = $item;
        }
        
        return $optimized;
    }
    
    /**
     * Extract keywords from text for indexing
     */
    private function extract_keywords($text) {
        // Remove common Persian stop words
        $stop_words = array('در', 'به', 'از', 'با', 'برای', 'که', 'این', 'آن', 'است', 'هست', 'می', 'و', 'یا');
        
        // Clean and tokenize
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $words = preg_split('/\s+/u', mb_strtolower($text));
        
        // Filter words
        $keywords = array();
        foreach ($words as $word) {
            $word = trim($word);
            if (strlen($word) > 2 && !in_array($word, $stop_words)) {
                $keywords[] = $word;
            }
        }
        
        return array_unique($keywords);
    }
    
    /**
     * Preload settings with optimization
     */
    private function preload_settings() {
        $cache_key = $this->cache_prefix . 'settings_optimized';
        $cached_settings = $this->get_cache($cache_key);
        
        if ($cached_settings === false) {
            $settings = get_option('wc_chatbot_settings', array());
            $optimized_settings = $this->optimize_settings($settings);
            $this->set_cache($cache_key, $optimized_settings, $this->cache_timeout * 2);
            $this->memory_cache['settings'] = $optimized_settings;
        } else {
            $this->memory_cache['settings'] = $cached_settings;
        }
    }
    
    /**
     * Optimize settings structure
     */
    private function optimize_settings($settings) {
        return array(
            'api_key' => $settings['api_key'] ?? '',
            'enable_memory' => ($settings['enable_memory'] ?? '1') === '1',
            'memory_limit' => max(5, min(20, intval($settings['memory_limit'] ?? 10))),
            'max_message_length' => max(100, min(2000, intval($settings['max_message_length'] ?? 1000))),
            'custom_prompt' => trim($settings['custom_prompt'] ?? ''),
            'welcome_message' => $settings['welcome_message'] ?? 'سلام! چطور میتونم کمکتون کنم؟',
            'enable_woocommerce_products' => ($settings['enable_woocommerce_products'] ?? '1') === '1'
        );
    }
    
    /**
     * Preload common responses
     */
    private function preload_common_responses() {
        $common_queries = array(
            'سلام' => 'سلام! چطور می‌تونم کمکتون کنم؟',
            'ممنون' => 'خواهش می‌کنم! اگر سوال دیگه‌ای دارید در خدمتم.',
            'خداحافظ' => 'خداحافظ! امیدوارم کمک مفیدی کرده باشم.',
            'قیمت' => 'برای اطلاع از قیمت محصولات، نام محصول مورد نظرتون رو بگید.',
            'ارسال' => 'اطلاعات کامل ارسال رو براتون توضیح می‌دم...'
        );
        
        $this->memory_cache['common_responses'] = $common_queries;
    }
    
    /**
     * Fast response lookup
     */
    public function get_fast_response($message) {
        $normalized_message = mb_strtolower(trim($message));
        
        if (isset($this->memory_cache['common_responses'])) {
            foreach ($this->memory_cache['common_responses'] as $pattern => $response) {
                if (stripos($normalized_message, $pattern) !== false) {
                    return $response;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Intelligent caching for AI responses
     */
    public function cache_ai_response($message, $response, $context = array()) {
        $cache_key = $this->generate_response_cache_key($message, $context);
        
        // Only cache quality responses
        if ($this->is_cacheable_response($response)) {
            $cache_data = array(
                'response' => $response,
                'timestamp' => time(),
                'context_hash' => md5(serialize($context)),
                'usage_count' => 1
            );
            
            $this->set_cache($cache_key, $cache_data, 1800); // 30 minutes
        }
    }
    
    /**
     * Get cached AI response
     */
    public function get_cached_ai_response($message, $context = array()) {
        $cache_key = $this->generate_response_cache_key($message, $context);
        $cached_data = $this->get_cache($cache_key);
        
        if ($cached_data && is_array($cached_data)) {
            // Update usage count
            $cached_data['usage_count']++;
            $this->set_cache($cache_key, $cached_data, 1800);
            
            return $cached_data['response'];
        }
        
        return false;
    }
    
    /**
     * Generate cache key for responses
     */
    private function generate_response_cache_key($message, $context) {
        $message_hash = md5(mb_strtolower(trim($message)));
        $context_hash = md5(serialize($context));
        return $this->cache_prefix . 'response_' . $message_hash . '_' . substr($context_hash, 0, 8);
    }
    
    /**
     * Check if response is worth caching
     */
    private function is_cacheable_response($response) {
        // Don't cache error messages or very short responses
        if (empty($response) || strlen($response) < 20) {
            return false;
        }
        
        // Don't cache responses with time-sensitive information
        $time_sensitive_patterns = array(
            '/\b(?:امروز|دیروز|فردا|الان|الآن)\b/u',
            '/\b\d{1,2}:\d{2}\b/', // Time patterns
            '/\b(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/i'
        );
        
        foreach ($time_sensitive_patterns as $pattern) {
            if (preg_match($pattern, $response)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Optimize AI response
     */
    public function optimize_ai_response($response, $message) {
        if (empty($response)) {
            return $response;
        }
        
        // Clean HTML artifacts
        $response = $this->clean_html_artifacts($response);
        
        // Fix Persian text issues
        $response = $this->fix_persian_text($response);
        
        // Optimize links
        $response = $this->optimize_links($response);
        
        // Format for better readability
        $response = $this->improve_formatting($response);
        
        return $response;
    }
    
    /**
     * Clean HTML artifacts from response
     */
    private function clean_html_artifacts($text) {
        // Remove broken HTML attributes
        $text = preg_replace('/\s+(target|rel|class|title|style)=["\']\s*["\']/i', '', $text);
        $text = preg_replace('/\s+(target|rel|class|title|style)=["\'"][^"\']*["\']/i', '', $text);
        
        // Fix broken links
        $text = preg_replace('/(\]\([^)]*)"[^"]*>([^<]*)<\/a>/', '$1)', $text);
        
        // Remove HTML entities that shouldn't be there
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        
        // Clean up malformed markdown
        $text = preg_replace('/\[([^\]]*)\]\([^)]*["\'<>][^)]*\)/', '$1', $text);
        
        return $text;
    }
    
    /**
     * Fix Persian text issues
     */
    private function fix_persian_text($text) {
        // Fix Persian/Arabic characters
        $persian_fixes = array(
            'ي' => 'ی',
            'ك' => 'ک',
            'ء' => 'ء'
        );
        
        $text = str_replace(array_keys($persian_fixes), array_values($persian_fixes), $text);
        
        // Fix number formatting
        $text = preg_replace('/(\d+)([^\d\s])/', '$1 $2', $text);
        
        // Fix punctuation spacing
        $text = preg_replace('/\s*([.!?:؛،])\s*/', '$1 ', $text);
        
        return trim($text);
    }
    
    /**
     * Optimize links in response
     */
    private function optimize_links($text) {
        // Clean URLs
        $text = preg_replace_callback('/(https?:\/\/[^\s<>"]+)/', function($matches) {
            $url = $matches[1];
            // Remove trailing punctuation that's not part of URL
            $url = rtrim($url, '.,!?;');
            return $url;
        }, $text);
        
        // Fix markdown links
        $text = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '$1 ($2)', $text);
        
        return $text;
    }
    
    /**
     * Improve text formatting
     */
    private function improve_formatting($text) {
        // Fix line breaks
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        
        // Ensure proper paragraph spacing
        $text = preg_replace('/([.!?:])\s*\n\s*([آ-ی])/', "$1\n\n$2", $text);
        
        // Fix list formatting
        $text = preg_replace('/\n\s*[-*]\s*/', "\n• ", $text);
        
        // Fix number lists
        $text = preg_replace('/\n\s*(\d+)[.)]\s*/', "\n$1. ", $text);
        
        return trim($text);
    }
    
    /**
     * Cache frequent database queries
     */
    public function cache_frequent_queries($query) {
        if (strpos($query, 'chatbot') !== false && strpos($query, 'SELECT') === 0) {
            $cache_key = $this->cache_prefix . 'query_' . md5($query);
            $cached_result = $this->get_cache($cache_key);
            
            if ($cached_result !== false) {
                return $cached_result;
            }
        }
        
        return $query;
    }
    
    /**
     * Optimize knowledge base queries
     */
    public function optimize_knowledge_query($query) {
        // Use indexed data if available
        if (isset($this->memory_cache['knowledge_base'])) {
            return $this->query_optimized_knowledge($query);
        }
        
        return $query;
    }
    
    /**
     * Query optimized knowledge base
     */
    private function query_optimized_knowledge($search_terms) {
        $knowledge_data = $this->memory_cache['knowledge_base'];
        $results = array();
        $keywords = $this->extract_keywords($search_terms);
        
        foreach ($keywords as $keyword) {
            if (isset($knowledge_data['indexed_by_keywords'][$keyword])) {
                foreach ($knowledge_data['indexed_by_keywords'][$keyword] as $item_id) {
                    if (isset($knowledge_data['quick_lookup'][$item_id])) {
                        $results[$item_id] = $knowledge_data['quick_lookup'][$item_id];
                    }
                }
            }
        }
        
        return array_values($results);
    }
    
    /**
     * Set memory limits for chat operations
     */
    private function set_memory_limits() {
        // Increase memory limit for AI processing if needed
        $current_limit = ini_get('memory_limit');
        if ($current_limit && intval($current_limit) < 256) {
            @ini_set('memory_limit', '256M');
        }
        
        // Set execution time limit for API calls
        @set_time_limit(60);
    }
    
    /**
     * Cleanup session memory
     */
    public function cleanup_session_memory() {
        global $wpdb;
        
        try {
            // Clean up old chat sessions (older than 24 hours)
            $sessions_table = $wpdb->prefix . 'chatbot_sessions';
            $wpdb->query(
                "DELETE FROM {$sessions_table} 
                 WHERE started_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
            );
            
            // Clean up old messages (older than 7 days)
            $messages_table = $wpdb->prefix . 'chatbot_messages';
            $wpdb->query(
                "DELETE FROM {$messages_table} 
                 WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
            );
            
            // Clean up transients
            $this->cleanup_old_transients();
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Memory cleanup error - ' . $e->getMessage());
        }
    }
    
    /**
     * Cleanup old transients
     */
    private function cleanup_old_transients() {
        global $wpdb;
        
        // Clean up old chatbot transients
        $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_timeout_wc_chatbot_%' 
             AND option_value < UNIX_TIMESTAMP()"
        );
        
        $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_wc_chatbot_%' 
             AND option_name NOT IN (
                 SELECT CONCAT('_transient_', SUBSTRING(option_name, 19))
                 FROM {$wpdb->options} 
                 WHERE option_name LIKE '_transient_timeout_wc_chatbot_%'
             )"
        );
    }
    
    /**
     * Cleanup expired cache
     */
    public function cleanup_expired_cache() {
        // Clean memory cache
        $this->memory_cache = array();
        
        // Clean database cache
        $this->cleanup_session_memory();
        
        // Clean WordPress cache
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group('wc_chatbot');
        }
        
        // Clean file cache if exists
        $this->cleanup_file_cache();
    }
    
    /**
     * Cleanup file cache
     */
    private function cleanup_file_cache() {
        $upload_dir = wp_upload_dir();
        $cache_dir = $upload_dir['basedir'] . '/wc-chatbot-cache/';
        
        if (is_dir($cache_dir)) {
            $files = glob($cache_dir . '*.cache');
            $now = time();
            
            foreach ($files as $file) {
                if (filemtime($file) < ($now - $this->cache_timeout)) {
                    @unlink($file);
                }
            }
        }
    }
    
    /**
     * Get cache value
     */
    private function get_cache($key) {
        // Try memory cache first
        if (isset($this->memory_cache[$key])) {
            return $this->memory_cache[$key];
        }
        
        // Try object cache
        if (function_exists('wp_cache_get')) {
            $value = wp_cache_get($key, 'wc_chatbot');
            if ($value !== false) {
                $this->memory_cache[$key] = $value;
                return $value;
            }
        }
        
        // Try transient cache
        $value = get_transient($key);
        if ($value !== false) {
            $this->memory_cache[$key] = $value;
            
            // Also set in object cache if available
            if (function_exists('wp_cache_set')) {
                wp_cache_set($key, $value, 'wc_chatbot', $this->cache_timeout);
            }
            
            return $value;
        }
        
        // Try file cache as fallback
        return $this->get_file_cache($key);
    }
    
    /**
     * Set cache value
     */
    private function set_cache($key, $value, $expiration = null) {
        if ($expiration === null) {
            $expiration = $this->cache_timeout;
        }
        
        // Set in memory cache
        $this->memory_cache[$key] = $value;
        
        // Set in object cache
        if (function_exists('wp_cache_set')) {
            wp_cache_set($key, $value, 'wc_chatbot', $expiration);
        }
        
        // Set in transient cache
        set_transient($key, $value, $expiration);
        
        // Set in file cache as backup
        $this->set_file_cache($key, $value, $expiration);
    }
    
    /**
     * Get file cache
     */
    private function get_file_cache($key) {
        $upload_dir = wp_upload_dir();
        $cache_dir = $upload_dir['basedir'] . '/wc-chatbot-cache/';
        $cache_file = $cache_dir . md5($key) . '.cache';
        
        if (file_exists($cache_file)) {
            $data = @file_get_contents($cache_file);
            if ($data !== false) {
                $cache_data = @unserialize($data);
                if ($cache_data && isset($cache_data['expiration']) && $cache_data['expiration'] > time()) {
                    return $cache_data['value'];
                } else {
                    @unlink($cache_file);
                }
            }
        }
        
        return false;
    }
    
    /**
     * Set file cache
     */
    private function set_file_cache($key, $value, $expiration) {
        $upload_dir = wp_upload_dir();
        $cache_dir = $upload_dir['basedir'] . '/wc-chatbot-cache/';
        
        if (!is_dir($cache_dir)) {
            wp_mkdir_p($cache_dir);
        }
        
        $cache_file = $cache_dir . md5($key) . '.cache';
        $cache_data = array(
            'value' => $value,
            'expiration' => time() + $expiration
        );
        
        @file_put_contents($cache_file, serialize($cache_data), LOCK_EX);
    }
    
    /**
     * Get performance statistics
     */
    public function get_performance_stats() {
        return array(
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'cache_items' => count($this->memory_cache),
            'cache_hit_rate' => $this->calculate_cache_hit_rate(),
            'average_response_time' => $this->get_average_response_time()
        );
    }
    
    /**
     * Calculate cache hit rate
     */
    private function calculate_cache_hit_rate() {
        $hits = get_transient($this->cache_prefix . 'cache_hits') ?: 0;
        $misses = get_transient($this->cache_prefix . 'cache_misses') ?: 0;
        $total = $hits + $misses;
        
        return $total > 0 ? round(($hits / $total) * 100, 2) : 0;
    }
    
    /**
     * Get average response time
     */
    private function get_average_response_time() {
        if (class_exists('WC_Chatbot_Database')) {
            global $wpdb;
            $messages_table = $wpdb->prefix . 'chatbot_messages';
            
            $avg_time = $wpdb->get_var(
                "SELECT AVG(response_time) FROM {$messages_table} 
                 WHERE response_time IS NOT NULL 
                 AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)"
            );
            
            return round($avg_time, 2);
        }
        
        return 0;
    }
    
    /**
     * Log cache hit
     */
    public function log_cache_hit() {
        $hits = get_transient($this->cache_prefix . 'cache_hits') ?: 0;
        set_transient($this->cache_prefix . 'cache_hits', $hits + 1, DAY_IN_SECONDS);
    }
    
    /**
     * Log cache miss
     */
    public function log_cache_miss() {
        $misses = get_transient($this->cache_prefix . 'cache_misses') ?: 0;
        set_transient($this->cache_prefix . 'cache_misses', $misses + 1, DAY_IN_SECONDS);
    }
    
    /**
     * Optimize database tables
     */
    public function optimize_database_tables() {
        global $wpdb;
        
        $tables = array(
            $wpdb->prefix . 'chatbot_sessions',
            $wpdb->prefix . 'chatbot_messages',
            $wpdb->prefix . 'chatbot_knowledge_base',
            $wpdb->prefix . 'chatbot_stats'
        );
        
        foreach ($tables as $table) {
            $wpdb->query("OPTIMIZE TABLE {$table}");
        }
    }
    
    /**
     * Get system information for debugging
     */
    public function get_system_info() {
        global $wpdb;
        
        return array(
            'php_version' => PHP_VERSION,
            'wordpress_version' => get_bloginfo('version'),
            'woocommerce_version' => defined('WC_VERSION') ? WC_VERSION : 'Not installed',
            'mysql_version' => $wpdb->db_version(),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'object_cache' => function_exists('wp_cache_get') ? 'Available' : 'Not available',
            'gzip_compression' => extension_loaded('zlib') ? 'Available' : 'Not available',
            'curl_version' => function_exists('curl_version') ? curl_version()['version'] : 'Not available'
        );
    }
    
    /**
     * Generate performance report
     */
    public function generate_performance_report() {
        $stats = $this->get_performance_stats();
        $system_info = $this->get_system_info();
        
        $report = array(
            'timestamp' => current_time('mysql'),
            'performance' => $stats,
            'system' => $system_info,
            'recommendations' => $this->get_performance_recommendations($stats, $system_info)
        );
        
        return $report;
    }
    
    /**
     * Get performance recommendations
     */
    private function get_performance_recommendations($stats, $system_info) {
        $recommendations = array();
        
        // Memory recommendations
        if ($stats['memory_usage'] > 128 * 1024 * 1024) { // 128MB
            $recommendations[] = 'حافظه مصرفی بالا است. تنظیمات cache را بهینه کنید.';
        }
        
        // Cache recommendations
        if ($stats['cache_hit_rate'] < 70) {
            $recommendations[] = 'نرخ hit cache پایین است. سیستم cache را بررسی کنید.';
        }
        
        // Response time recommendations
        if ($stats['average_response_time'] > 3) {
            $recommendations[] = 'زمان پاسخ بالا است. API و تنظیمات شبکه را بررسی کنید.';
        }
        
        // System recommendations
        if (version_compare($system_info['php_version'], '8.0', '<')) {
            $recommendations[] = 'برای عملکرد بهتر، PHP را به نسخه 8.0 یا بالاتر بروزرسانی کنید.';
        }
        
        if ($system_info['object_cache'] === 'Not available') {
            $recommendations[] = 'نصب یک سیستم object cache مانند Redis یا Memcached توصیه می‌شود.';
        }
        
        return $recommendations;
    }
    
    /**
     * Clear all caches
     */
    public function clear_all_caches() {
        // Clear memory cache
        $this->memory_cache = array();
        
        // Clear WordPress transients
        global $wpdb;
        $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient%wc_chatbot%'"
        );
        
        // Clear object cache
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group('wc_chatbot');
        }
        
        // Clear file cache
        $this->cleanup_file_cache();
        
        return true;
    }
    
    /**
     * Enable debug mode for performance monitoring
     */
    public function enable_debug_mode() {
        if (!defined('WC_CHATBOT_DEBUG')) {
            define('WC_CHATBOT_DEBUG', true);
        }
        
        // Log performance metrics
        add_action('wc_chatbot_response_generated', array($this, 'log_performance_metrics'));
    }
    
    /**
     * Log performance metrics
     */
    public function log_performance_metrics($data) {
        if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
            $metrics = array(
                'timestamp' => microtime(true),
                'memory_usage' => memory_get_usage(true),
                'response_time' => $data['response_time'] ?? 0,
                'cache_status' => $data['from_cache'] ?? false
            );
            
            error_log('WC Chatbot Performance: ' . json_encode($metrics));
        }
    }
}