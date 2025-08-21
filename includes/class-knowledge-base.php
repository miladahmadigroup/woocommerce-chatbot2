<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Chatbot_Knowledge_Base {
    
    public function __construct() {
        // Use HPOS compatible hooks
        add_action('woocommerce_new_product', array($this, 'sync_product'));
        add_action('woocommerce_update_product', array($this, 'sync_product'));
        add_action('woocommerce_delete_product', array($this, 'delete_product'));
        
        // Initialize sync on plugin load
        add_action('init', array($this, 'maybe_sync_all_products'));
        
        // Add order-related knowledge (HPOS compatible)
        add_action('woocommerce_new_order', array($this, 'maybe_update_order_knowledge'));
        add_action('woocommerce_update_order', array($this, 'maybe_update_order_knowledge'));
    }
    
    /**
     * Maybe sync all products on first run
     */
    public function maybe_sync_all_products() {
        $settings = get_option('wc_chatbot_settings', array());
        
        if (isset($settings['enable_woocommerce_products']) && $settings['enable_woocommerce_products'] === '1') {
            // Check if we need to do initial sync
            if (!get_option('wc_chatbot_products_synced', false)) {
                $this->sync_all_products();
                update_option('wc_chatbot_products_synced', true);
            }
        } else {
            // Remove all WooCommerce products from knowledge base
            $this->remove_all_woocommerce_products();
            delete_option('wc_chatbot_products_synced');
        }
    }
    
    /**
     * Sync all products using HPOS compatible methods
     */
    public function sync_all_products() {
        try {
            // Use WooCommerce data store for HPOS compatibility
            $data_store = WC_Data_Store::load('product');
            
            // Get all published products
            $product_ids = $data_store->search_products(array(
                'status' => 'publish',
                'limit' => -1,
                'return' => 'ids'
            ));
            
            if (empty($product_ids)) {
                return;
            }
            
            foreach ($product_ids as $product_id) {
                $this->sync_product($product_id);
            }
            
            // Log successful sync
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Synced ' . count($product_ids) . ' products');
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error syncing all products - ' . $e->getMessage());
        }
    }
    
    /**
     * Sync single product (HPOS compatible)
     */
    public function sync_product($product_id) {
        try {
            // Get product using WooCommerce functions (HPOS compatible)
            $product = wc_get_product($product_id);
            
            if (!$product || !$product->is_visible()) {
                return;
            }
            
            // Skip variable products parent (sync variations instead)
            if ($product->is_type('variable')) {
                $this->sync_variable_product($product);
                return;
            }
            
            // Check if product already exists in knowledge base
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_knowledge_base';
            
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE type = 'woocommerce' AND product_id = %d",
                $product_id
            ));
            
            $name = $product->get_name();
            $description = $this->prepare_product_description($product);
            $link = get_permalink($product_id);
            
            if ($existing) {
                // Update existing
                $wpdb->update(
                    $table,
                    array(
                        'name' => $name,
                        'description' => $description,
                        'link' => $link,
                        'updated_at' => current_time('mysql')
                    ),
                    array('id' => $existing),
                    array('%s', '%s', '%s', '%s'),
                    array('%d')
                );
            } else {
                // Add new
                WC_Chatbot_Database::add_knowledge_item($name, $description, $link, 'woocommerce', $product_id);
            }
            
            // Log sync
            if (defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Synced product - ' . $product_id . ' (' . $name . ')');
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error syncing product ' . $product_id . ' - ' . $e->getMessage());
        }
    }
    
    /**
     * Sync variable product and its variations
     */
    private function sync_variable_product($variable_product) {
        // Sync main variable product
        $product_id = $variable_product->get_id();
        $name = $variable_product->get_name();
        $description = $this->prepare_product_description($variable_product);
        $link = get_permalink($product_id);
        
        // Check if exists
        global $wpdb;
        $table = $wpdb->prefix . 'chatbot_knowledge_base';
        
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE type = 'woocommerce' AND product_id = %d",
            $product_id
        ));
        
        if ($existing) {
            $wpdb->update(
                $table,
                array(
                    'name' => $name,
                    'description' => $description,
                    'link' => $link,
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $existing),
                array('%s', '%s', '%s', '%s'),
                array('%d')
            );
        } else {
            WC_Chatbot_Database::add_knowledge_item($name, $description, $link, 'woocommerce', $product_id);
        }
        
        // Sync variations
        $variations = $variable_product->get_children();
        foreach ($variations as $variation_id) {
            $this->sync_product($variation_id);
        }
    }
    
    /**
     * Delete product from knowledge base
     */
    public function delete_product($product_id) {
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_knowledge_base';
            
            $deleted = $wpdb->delete(
                $table,
                array(
                    'type' => 'woocommerce',
                    'product_id' => $product_id
                ),
                array('%s', '%d')
            );
            
            // Also delete variations if this is a variable product
            $product = wc_get_product($product_id);
            if ($product && $product->is_type('variable')) {
                $variations = $product->get_children();
                foreach ($variations as $variation_id) {
                    $wpdb->delete(
                        $table,
                        array(
                            'type' => 'woocommerce',
                            'product_id' => $variation_id
                        ),
                        array('%s', '%d')
                    );
                }
            }
            
            if ($deleted && defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Deleted product from knowledge base - ' . $product_id);
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error deleting product ' . $product_id . ' - ' . $e->getMessage());
        }
    }
    
    /**
     * Remove all WooCommerce products from knowledge base
     */
    private function remove_all_woocommerce_products() {
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_knowledge_base';
            
            $deleted = $wpdb->delete($table, array('type' => 'woocommerce'), array('%s'));
            
            if ($deleted && defined('WC_CHATBOT_DEBUG') && WC_CHATBOT_DEBUG) {
                error_log('WC Chatbot: Removed all WooCommerce products from knowledge base');
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error removing WooCommerce products - ' . $e->getMessage());
        }
    }
    
    /**
     * Maybe update order-related knowledge (for customer service info)
     */
    public function maybe_update_order_knowledge($order_id) {
        try {
            // Get order using HPOS compatible method
            $order = wc_get_order($order_id);
            
            if (!$order) {
                return;
            }
            
            // You can add order-related knowledge here
            // For example, update shipping info, payment methods, etc.
            
            $this->update_shipping_knowledge();
            $this->update_payment_knowledge();
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error updating order knowledge - ' . $e->getMessage());
        }
    }
    
    /**
     * Update shipping methods knowledge
     */
    private function update_shipping_knowledge() {
        try {
            $shipping_zones = WC_Shipping_Zones::get_zones();
            $shipping_info = "روش‌های ارسال موجود:\n";
            
            foreach ($shipping_zones as $zone) {
                $shipping_info .= "منطقه: " . $zone['zone_name'] . "\n";
                foreach ($zone['shipping_methods'] as $method) {
                    $shipping_info .= "- " . $method->get_title() . "\n";
                }
            }
            
            // Check if shipping knowledge exists
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_knowledge_base';
            
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE name = %s AND type = 'manual'",
                'اطلاعات ارسال'
            ));
            
            if ($existing) {
                $wpdb->update(
                    $table,
                    array(
                        'description' => $shipping_info,
                        'updated_at' => current_time('mysql')
                    ),
                    array('id' => $existing),
                    array('%s', '%s'),
                    array('%d')
                );
            } else {
                WC_Chatbot_Database::add_knowledge_item(
                    'اطلاعات ارسال',
                    $shipping_info,
                    '',
                    'manual'
                );
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error updating shipping knowledge - ' . $e->getMessage());
        }
    }
    
    /**
     * Update payment methods knowledge
     */
    private function update_payment_knowledge() {
        try {
            $payment_gateways = WC()->payment_gateways()->get_available_payment_gateways();
            $payment_info = "روش‌های پرداخت موجود:\n";
            
            foreach ($payment_gateways as $gateway) {
                if ($gateway->enabled === 'yes') {
                    $payment_info .= "- " . $gateway->get_title() . "\n";
                    if (!empty($gateway->get_description())) {
                        $payment_info .= "  توضیحات: " . strip_tags($gateway->get_description()) . "\n";
                    }
                }
            }
            
            // Check if payment knowledge exists
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_knowledge_base';
            
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE name = %s AND type = 'manual'",
                'اطلاعات پرداخت'
            ));
            
            if ($existing) {
                $wpdb->update(
                    $table,
                    array(
                        'description' => $payment_info,
                        'updated_at' => current_time('mysql')
                    ),
                    array('id' => $existing),
                    array('%s', '%s'),
                    array('%d')
                );
            } else {
                WC_Chatbot_Database::add_knowledge_item(
                    'اطلاعات پرداخت',
                    $payment_info,
                    '',
                    'manual'
                );
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error updating payment knowledge - ' . $e->getMessage());
        }
    }
    
    /**
     * Prepare product description for knowledge base (HPOS compatible)
     */
    private function prepare_product_description($product) {
        $description = '';
        
        try {
            // Product name
            $description .= "نام محصول: " . $product->get_name() . "\n";
            
            // Price (handle different product types)
            if ($product->is_type('variable')) {
                $price_range = $product->get_price_range_html();
                $description .= "قیمت: " . strip_tags($price_range) . "\n";
            } elseif ($product->get_price()) {
                $description .= "قیمت: " . wc_price($product->get_price()) . "\n";
            }
            
            // SKU
            if ($product->get_sku()) {
                $description .= "کد محصول: " . $product->get_sku() . "\n";
            }
            
            // Stock status (HPOS compatible)
            $stock_status = $product->get_stock_status();
            switch ($stock_status) {
                case 'instock':
                    $description .= "وضعیت موجودی: موجود\n";
                    break;
                case 'outofstock':
                    $description .= "وضعیت موجودی: ناموجود\n";
                    break;
                case 'onbackorder':
                    $description .= "وضعیت موجودی: پیش‌سفارش\n";
                    break;
            }
            
            // Stock quantity
            if ($product->managing_stock() && $product->get_stock_quantity() !== null) {
                $description .= "تعداد موجودی: " . $product->get_stock_quantity() . "\n";
            }
            
            // Categories
            $categories = wp_get_post_terms($product->get_id(), 'product_cat');
            if (!empty($categories) && !is_wp_error($categories)) {
                $cat_names = array_map(function($cat) { return $cat->name; }, $categories);
                $description .= "دسته‌بندی: " . implode(', ', $cat_names) . "\n";
            }
            
            // Tags
            $tags = wp_get_post_terms($product->get_id(), 'product_tag');
            if (!empty($tags) && !is_wp_error($tags)) {
                $tag_names = array_map(function($tag) { return $tag->name; }, $tags);
                $description .= "برچسب‌ها: " . implode(', ', $tag_names) . "\n";
            }
            
            // Short description
            if ($product->get_short_description()) {
                $short_desc = wp_trim_words(strip_tags($product->get_short_description()), 30);
                $description .= "توضیحات کوتاه: " . $short_desc . "\n";
            }
            
            // Main description (truncated)
            if ($product->get_description()) {
                $main_desc = wp_trim_words(strip_tags($product->get_description()), 50);
                $description .= "توضیحات کامل: " . $main_desc . "\n";
            }
            
            // Product attributes
            $attributes = $product->get_attributes();
            if (!empty($attributes)) {
                $description .= "ویژگی‌ها:\n";
                foreach ($attributes as $attribute) {
                    if ($attribute->get_visible()) {
                        $name = wc_attribute_label($attribute->get_name());
                        $values = $attribute->get_options();
                        
                        if (!empty($values)) {
                            $value_names = array();
                            
                            foreach ($values as $value) {
                                if ($attribute->is_taxonomy()) {
                                    $term = get_term($value);
                                    if ($term && !is_wp_error($term)) {
                                        $value_names[] = $term->name;
                                    }
                                } else {
                                    $value_names[] = $value;
                                }
                            }
                            
                            if (!empty($value_names)) {
                                $description .= "- {$name}: " . implode(', ', $value_names) . "\n";
                            }
                        }
                    }
                }
            }
            
            // Product variations (for variable products)
            if ($product->is_type('variable')) {
                $variations = $product->get_children();
                if (!empty($variations)) {
                    $description .= "تنوع‌های موجود: " . count($variations) . " مورد\n";
                    
                    // Add some variation info
                    $variation_info = array();
                    foreach (array_slice($variations, 0, 3) as $variation_id) {
                        $variation = wc_get_product($variation_id);
                        if ($variation) {
                            $variation_name = $variation->get_name();
                            $variation_info[] = $variation_name;
                        }
                    }
                    
                    if (!empty($variation_info)) {
                        $description .= "نمونه تنوع‌ها: " . implode(', ', $variation_info);
                        if (count($variations) > 3) {
                            $description .= " و موارد دیگر";
                        }
                        $description .= "\n";
                    }
                }
            }
            
            // Weight and dimensions
            if ($product->get_weight()) {
                $description .= "وزن: " . $product->get_weight() . " " . get_option('woocommerce_weight_unit') . "\n";
            }
            
            if ($product->get_length() || $product->get_width() || $product->get_height()) {
                $dimensions = array();
                if ($product->get_length()) $dimensions[] = $product->get_length();
                if ($product->get_width()) $dimensions[] = $product->get_width();
                if ($product->get_height()) $dimensions[] = $product->get_height();
                
                $description .= "ابعاد: " . implode(' × ', $dimensions) . " " . get_option('woocommerce_dimension_unit') . "\n";
            }
            
            // Reviews and rating
            if ($product->get_review_count() > 0) {
                $description .= "تعداد نظرات: " . $product->get_review_count() . "\n";
                $description .= "امتیاز میانگین: " . $product->get_average_rating() . " از 5\n";
            }
            
            // Sale info
            if ($product->is_on_sale()) {
                $description .= "وضعیت: در حال تخفیف\n";
                if ($product->get_sale_price()) {
                    $description .= "قیمت فروش ویژه: " . wc_price($product->get_sale_price()) . "\n";
                }
            }
            
            // Featured product
            if ($product->is_featured()) {
                $description .= "محصول ویژه: بله\n";
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error preparing product description for ' . $product->get_id() . ' - ' . $e->getMessage());
            $description .= "خطا در تهیه اطلاعات محصول\n";
        }
        
        return $description;
    }
    
    /**
     * Get product data using HPOS compatible methods
     */
    private function get_product_data_hpos_compatible($product_id) {
        try {
            // Use WooCommerce data store
            $data_store = WC_Data_Store::load('product');
            $product_data = $data_store->read($product_id);
            
            return $product_data;
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error getting product data - ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update store policies and info
     */
    public function update_store_info() {
        try {
            // Get store information
            $store_info = "اطلاعات فروشگاه:\n";
            $store_info .= "نام فروشگاه: " . get_bloginfo('name') . "\n";
            $store_info .= "آدرس وبسایت: " . home_url() . "\n";
            
            // WooCommerce store info
            if (function_exists('wc_get_base_location')) {
                $base_location = wc_get_base_location();
                if (!empty($base_location['country'])) {
                    $countries = WC()->countries->get_countries();
                    $store_info .= "کشور: " . $countries[$base_location['country']] . "\n";
                }
            }
            
            // Currency
            $store_info .= "واحد پول: " . get_woocommerce_currency() . "\n";
            
            // Store policies
            $terms_page = wc_get_page_id('terms');
            if ($terms_page && $terms_page > 0) {
                $store_info .= "لینک قوانین و مقررات: " . get_permalink($terms_page) . "\n";
            }
            
            $privacy_page = wc_privacy_policy_page_id();
            if ($privacy_page && $privacy_page > 0) {
                $store_info .= "لینک حریم خصوصی: " . get_permalink($privacy_page) . "\n";
            }
            
            // Check if store info knowledge exists
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_knowledge_base';
            
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE name = %s AND type = 'manual'",
                'اطلاعات فروشگاه'
            ));
            
            if ($existing) {
                $wpdb->update(
                    $table,
                    array(
                        'description' => $store_info,
                        'updated_at' => current_time('mysql')
                    ),
                    array('id' => $existing),
                    array('%s', '%s'),
                    array('%d')
                );
            } else {
                WC_Chatbot_Database::add_knowledge_item(
                    'اطلاعات فروشگاه',
                    $store_info,
                    home_url(),
                    'manual'
                );
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error updating store info - ' . $e->getMessage());
        }
    }
    
    /**
     * Clean up orphaned knowledge entries
     */
    public function cleanup_orphaned_entries() {
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'chatbot_knowledge_base';
            
            // Find WooCommerce knowledge entries with non-existent products
            $orphaned = $wpdb->get_results(
                "SELECT id, product_id FROM $table 
                 WHERE type = 'woocommerce' 
                 AND product_id IS NOT NULL"
            );
            
            foreach ($orphaned as $entry) {
                $product = wc_get_product($entry->product_id);
                if (!$product) {
                    $wpdb->delete(
                        $table,
                        array('id' => $entry->id),
                        array('%d')
                    );
                }
            }
            
        } catch (Exception $e) {
            error_log('WC Chatbot: Error cleaning up orphaned entries - ' . $e->getMessage());
        }
    }
}