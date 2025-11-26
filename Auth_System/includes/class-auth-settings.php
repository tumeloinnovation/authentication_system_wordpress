<?php
/**
 * Settings management for authentication system
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Auth_Settings {
    
    const OPTION_KEY = 'auth_system_settings';
    
    /**
     * Get all settings
     */
    public static function get_settings() {
        $defaults = self::get_defaults();
        $settings = get_option(self::OPTION_KEY, $defaults);
        
        return wp_parse_args($settings, $defaults);
    }
    
    /**
     * Get default settings
     */
    public static function get_defaults() {
        return array(
            'enable_registration' => true,
            'allowed_registration_roles' => array('customer', 'vendor'),
            'require_email_verification' => false,
            'password_min_length' => 8,
            'password_require_uppercase' => true,
            'password_require_lowercase' => true,
            'password_require_number' => true,
            'password_require_special' => false,
            'login_rate_limit' => 5,
            'login_rate_limit_duration' => 15, // minutes
            'token_expiration' => 7, // days
            'reset_token_expiration' => 1, // hours
            'enable_vendor_registration' => true,
            'vendor_auto_approve' => false,
            'cors_enabled' => true,
            'cors_allowed_origins' => array('*'),
        );
    }
    
    /**
     * Set default settings on plugin activation
     */
    public static function set_defaults() {
        $settings = get_option(self::OPTION_KEY);
        
        if ($settings === false) {
            update_option(self::OPTION_KEY, self::get_defaults());
        }
    }
    
    /**
     * Update settings
     */
    public static function update_settings($new_settings) {
        $current_settings = self::get_settings();
        $updated_settings = array_merge($current_settings, $new_settings);
        
        return update_option(self::OPTION_KEY, $updated_settings);
    }
    
    /**
     * Get specific setting
     */
    public static function get_setting($key, $default = null) {
        $settings = self::get_settings();
        
        return isset($settings[$key]) ? $settings[$key] : $default;
    }
    
    /**
     * Update specific setting
     */
    public static function update_setting($key, $value) {
        $settings = self::get_settings();
        $settings[$key] = $value;
        
        return update_option(self::OPTION_KEY, $settings);
    }
    
    /**
     * Delete all settings
     */
    public static function delete_settings() {
        return delete_option(self::OPTION_KEY);
    }
    
    /**
     * Validate settings
     */
    public static function validate_settings($settings) {
        $errors = array();
        
        // Validate numeric fields
        $numeric_fields = array(
            'password_min_length',
            'login_rate_limit',
            'login_rate_limit_duration',
            'token_expiration',
            'reset_token_expiration',
        );
        
        foreach ($numeric_fields as $field) {
            if (isset($settings[$field]) && !is_numeric($settings[$field])) {
                $errors[$field] = sprintf(__('%s must be a number', 'auth-system'), $field);
            }
        }
        
        // Validate boolean fields
        $boolean_fields = array(
            'enable_registration',
            'require_email_verification',
            'password_require_uppercase',
            'password_require_lowercase',
            'password_require_number',
            'password_require_special',
            'enable_vendor_registration',
            'vendor_auto_approve',
            'cors_enabled',
        );
        
        foreach ($boolean_fields as $field) {
            if (isset($settings[$field]) && !is_bool($settings[$field])) {
                $errors[$field] = sprintf(__('%s must be a boolean', 'auth-system'), $field);
            }
        }
        
        // Validate array fields
        if (isset($settings['allowed_registration_roles']) && !is_array($settings['allowed_registration_roles'])) {
            $errors['allowed_registration_roles'] = __('Allowed registration roles must be an array', 'auth-system');
        }
        
        if (isset($settings['cors_allowed_origins']) && !is_array($settings['cors_allowed_origins'])) {
            $errors['cors_allowed_origins'] = __('CORS allowed origins must be an array', 'auth-system');
        }
        
        return empty($errors) ? true : $errors;
    }
    
    /**
     * Check if registration is enabled
     */
    public static function is_registration_enabled() {
        return self::get_setting('enable_registration', true);
    }
    
    /**
     * Check if vendor registration is enabled
     */
    public static function is_vendor_registration_enabled() {
        return self::get_setting('enable_vendor_registration', true);
    }
    
    /**
     * Check if email verification is required
     */
    public static function is_email_verification_required() {
        return self::get_setting('require_email_verification', false);
    }
    
    /**
     * Get CORS settings
     */
    public static function get_cors_settings() {
        return array(
            'enabled' => self::get_setting('cors_enabled', true),
            'allowed_origins' => self::get_setting('cors_allowed_origins', array('*')),
        );
    }
}
