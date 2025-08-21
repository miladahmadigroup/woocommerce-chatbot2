<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Chatbot_Database {
    
    public function __construct() {
        // Constructor
    }
    
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Knowledge Base Table
        $knowledge_base_table = $wpdb->prefix . 'chatbot_knowledge_base';
        $sql1 = "CREATE TABLE $knowledge_base_table (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            link varchar(500),
            type enum('manual', 'woocommerce') DEFAULT 'manual',
            product_id int(11) NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        // Chat Sessions Table
        $chat_sessions_table = $wpdb->prefix . 'chatbot_sessions';
        $sql2 = "CREATE TABLE $chat_sessions_table (
            id int(11) NOT NULL AUTO_INCREMENT,
            session_id varchar(100) NOT NULL,
            user_ip varchar(45),
            user_agent text,
            started_at datetime DEFAULT CURRENT_TIMESTAMP,
            ended_at datetime NULL,
            total_messages int(11) DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY session_id (session_id)
        ) $charset_collate;";
        
        // Chat Messages Table
        $chat_messages_table = $wpdb->prefix . 'chatbot_messages';
        $sql3 = "CREATE TABLE $chat_messages_table (
            id int(11) NOT NULL AUTO_INCREMENT,
            session_id varchar(100) NOT NULL,
            message text NOT NULL,
            response text,
            message_type enum('user', 'bot') DEFAULT 'user',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            response_time float NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id)
        ) $charset_collate;";
        
        // Chat Statistics Table
        $chat_stats_table = $wpdb->prefix . 'chatbot_stats';
        $sql4 = "CREATE TABLE $chat_stats_table (
            id int(11) NOT NULL AUTO_INCREMENT,
            date date NOT NULL,
            total_sessions int(11) DEFAULT 0,
            total_messages int(11) DEFAULT 0,
            avg_response_time float DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY date (date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql1);
        dbDelta($sql2);
        dbDelta($sql3);
        dbDelta($sql4);
    }
    
    public static function get_knowledge_base() {
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_knowledge_base';
        
        return $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC");
    }
    
    public static function add_knowledge_item($name, $description, $link, $type = 'manual', $product_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_knowledge_base';
        
        return $wpdb->insert(
            $table,
            array(
                'name' => $name,
                'description' => $description,
                'link' => $link,
                'type' => $type,
                'product_id' => $product_id
            ),
            array('%s', '%s', '%s', '%s', '%d')
        );
    }
    
    public static function update_knowledge_item($id, $name, $description, $link) {
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_knowledge_base';
        
        return $wpdb->update(
            $table,
            array(
                'name' => $name,
                'description' => $description,
                'link' => $link
            ),
            array('id' => $id),
            array('%s', '%s', '%s'),
            array('%d')
        );
    }
    
    public static function delete_knowledge_item($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_knowledge_base';
        
        return $wpdb->delete($table, array('id' => $id), array('%d'));
    }
    
    public static function create_chat_session($session_id, $user_ip, $user_agent) {
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_sessions';
        
        return $wpdb->insert(
            $table,
            array(
                'session_id' => $session_id,
                'user_ip' => $user_ip,
                'user_agent' => $user_agent
            ),
            array('%s', '%s', '%s')
        );
    }
    
    public static function add_chat_message($session_id, $message, $response, $message_type, $response_time = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_messages';
        
        $result = $wpdb->insert(
            $table,
            array(
                'session_id' => $session_id,
                'message' => $message,
                'response' => $response,
                'message_type' => $message_type,
                'response_time' => $response_time
            ),
            array('%s', '%s', '%s', '%s', '%f')
        );
        
        // Update session message count
        $sessions_table = $wpdb->prefix . 'chatbot_sessions';
        $wpdb->query($wpdb->prepare(
            "UPDATE $sessions_table SET total_messages = total_messages + 1 WHERE session_id = %s",
            $session_id
        ));
        
        return $result;
    }
    
    public static function get_chat_history($session_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_messages';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE session_id = %s ORDER BY created_at ASC",
            $session_id
        ));
    }
    
    public static function get_dashboard_stats($days = 30) {
        global $wpdb;
        
        $sessions_table = $wpdb->prefix . 'chatbot_sessions';
        $messages_table = $wpdb->prefix . 'chatbot_messages';
        
        // Total sessions in last X days
        $total_sessions = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $sessions_table WHERE started_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        
        // Total messages in last X days
        $total_messages = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $messages_table WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        
        // Average response time
        $avg_response_time = $wpdb->get_var($wpdb->prepare(
            "SELECT AVG(response_time) FROM $messages_table WHERE response_time IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        
        // Daily stats for chart
        $daily_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(started_at) as date, COUNT(*) as sessions 
             FROM $sessions_table 
             WHERE started_at >= DATE_SUB(NOW(), INTERVAL %d DAY) 
             GROUP BY DATE(started_at) 
             ORDER BY date ASC",
            $days
        ));
        
        return array(
            'total_sessions' => (int)$total_sessions,
            'total_messages' => (int)$total_messages,
            'avg_response_time' => round((float)$avg_response_time, 2),
            'daily_stats' => $daily_stats
        );
    }
}