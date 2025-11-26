<?php
/**
 * User management functions for authentication system
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Auth_User {
    
    /**
     * Register a new user
     */
    public static function register_user($data) {
        Auth_Logger::debug('Starting user registration', array('username' => $data['username'], 'role' => $data['role']));
        
        // Validate required fields
        $required = array('username', 'email', 'password');
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $error = sprintf(__('The %s field is required', 'auth-system'), $field);
                Auth_Logger::error('Registration failed: Missing required field', array('field' => $field, 'username' => $data['username']));
                return new WP_Error('missing_field', $error);
            }
        }
        
        // Validate email
        if (!Auth_Utils::validate_email($data['email'])) {
            Auth_Logger::error('Registration failed: Invalid email', array('email' => $data['email']));
            return new WP_Error('invalid_email', __('Invalid email address', 'auth-system'));
        }
        
        // Check if email exists
        if (email_exists($data['email'])) {
            Auth_Logger::warning('Registration failed: Email already exists', array('email' => $data['email']));
            return new WP_Error('email_exists', __('Email address already exists', 'auth-system'));
        }
        
        // Check if username exists
        if (username_exists($data['username'])) {
            Auth_Logger::warning('Registration failed: Username already exists', array('username' => $data['username']));
            return new WP_Error('username_exists', __('Username already exists', 'auth-system'));
        }
        
        // Validate password
        $password_validation = Auth_Utils::validate_password($data['password']);
        if ($password_validation !== true) {
            Auth_Logger::error('Registration failed: Weak password', array('username' => $data['username']));
            return new WP_Error('weak_password', implode(', ', $password_validation));
        }
        
        // Validate role
        $role = isset($data['role']) ? $data['role'] : 'customer';
        Auth_Logger::debug('Validating role', array('role' => $role, 'username' => $data['username']));
        
        if (!Auth_Roles::is_registerable_role($role)) {
            Auth_Logger::error('Registration failed: Invalid role', array('role' => $role, 'username' => $data['username']));
            return new WP_Error('invalid_role', __('Invalid role specified', 'auth-system'));
        }
        
        Auth_Logger::debug('Role validation passed', array('role' => $role, 'username' => $data['username']));
        
        // Create user
        $user_data = array(
            'user_login' => sanitize_user($data['username']),
            'user_email' => sanitize_email($data['email']),
            'user_pass' => $data['password'],
            'role' => $role,
            'display_name' => isset($data['display_name']) ? sanitize_text_field($data['display_name']) : $data['username'],
            'first_name' => isset($data['first_name']) ? sanitize_text_field($data['first_name']) : '',
            'last_name' => isset($data['last_name']) ? sanitize_text_field($data['last_name']) : '',
        );
        
        Auth_Logger::debug('Creating WordPress user', array('username' => $data['username'], 'role' => $role));
        $user_id = wp_insert_user($user_data);
        
        if (is_wp_error($user_id)) {
            Auth_Logger::error('Registration failed: WordPress user creation error', array(
                'username' => $data['username'],
                'error' => $user_id->get_error_message()
            ));
            return $user_id;
        }
        
        Auth_Logger::info('User created successfully', array('user_id' => $user_id, 'username' => $data['username'], 'role' => $role));
        
        // Handle vendor-specific registration
        if (Auth_Roles::is_vendor_role($role)) {
            Auth_Logger::debug('Setting up vendor profile', array('user_id' => $user_id));
            $vendor_result = self::setup_vendor($user_id, $data);
            if (is_wp_error($vendor_result)) {
                Auth_Logger::error('Vendor setup failed, deleting user', array(
                    'user_id' => $user_id,
                    'error' => $vendor_result->get_error_message()
                ));
                // Clean up user if vendor setup fails
                wp_delete_user($user_id);
                return $vendor_result;
            }
            Auth_Logger::info('Vendor setup completed', array('user_id' => $user_id));
        }
        
        // Send notification email
        wp_new_user_notification($user_id, null, 'user');
        
        Auth_Logger::info('User registration completed successfully', array('user_id' => $user_id, 'username' => $data['username'], 'role' => $role));
        return $user_id;
    }
    
    /**
     * Setup vendor-specific data
     */
    public static function setup_vendor($user_id, $data) {
        // Check if Dokan is active
        if (!Auth_Roles::is_dokan_active()) {
            return new WP_Error(
                'dokan_required',
                __('Dokan plugin must be installed and activated for vendor registration', 'auth-system')
            );
        }
        
        // Validate vendor fields
        $vendor_fields = array('company_name', 'company_email', 'vat_number', 'phone');
        foreach ($vendor_fields as $field) {
            if (empty($data[$field])) {
                return new WP_Error(
                    'missing_vendor_field',
                    sprintf(__('The %s field is required for vendors', 'auth-system'), $field)
                );
            }
        }
        
        // Validate company email
        if (!Auth_Utils::validate_email($data['company_email'])) {
            return new WP_Error('invalid_company_email', __('Invalid company email address', 'auth-system'));
        }
        
        // Validate phone
        if (!Auth_Utils::validate_phone($data['phone'])) {
            return new WP_Error('invalid_phone', __('Invalid phone number', 'auth-system'));
        }
        
        // Validate VAT
        if (!Auth_Utils::validate_vat($data['vat_number'])) {
            return new WP_Error('invalid_vat', __('Invalid VAT/TAX number', 'auth-system'));
        }
        
        // Ensure user has seller role
        Auth_Roles::assign_role($user_id, 'seller');
        
        // Save vendor meta data
        update_user_meta($user_id, 'company_name', sanitize_text_field($data['company_name']));
        update_user_meta($user_id, 'company_email', sanitize_email($data['company_email']));
        update_user_meta($user_id, 'vat_number', sanitize_text_field($data['vat_number']));
        update_user_meta($user_id, 'phone', sanitize_text_field($data['phone']));
        
        // Set vendor verification status (pending by default)
        update_user_meta($user_id, 'vendor_verified', 'pending');
        update_user_meta($user_id, 'vendor_verification_date', '');
        
        // Set default vendor capabilities (all disabled until verified)
        update_user_meta($user_id, 'vendor_can_add_products', 'no');
        update_user_meta($user_id, 'vendor_publish_directly', 'no');
        update_user_meta($user_id, 'vendor_is_featured', 'no');
        
        // Map location to WooCommerce address fields
        if (!empty($data['location'])) {
            self::map_location_to_address($user_id, $data['location']);
        }
        
        // Setup Dokan vendor profile
        self::setup_dokan_vendor($user_id, $data);
        
        return true;
    }
    
    /**
     * Map location to WooCommerce billing address
     */
    private static function map_location_to_address($user_id, $location) {
        // Parse location if it's a JSON string
        if (is_string($location)) {
            $location = json_decode($location, true);
        }
        
        if (!is_array($location)) {
            return;
        }
        
        // Map to WooCommerce billing fields
        if (!empty($location['address'])) {
            update_user_meta($user_id, 'billing_address_1', sanitize_text_field($location['address']));
        }
        if (!empty($location['city'])) {
            update_user_meta($user_id, 'billing_city', sanitize_text_field($location['city']));
        }
        if (!empty($location['state'])) {
            update_user_meta($user_id, 'billing_state', sanitize_text_field($location['state']));
        }
        if (!empty($location['country'])) {
            update_user_meta($user_id, 'billing_country', sanitize_text_field($location['country']));
        }
        if (!empty($location['postal_code'])) {
            update_user_meta($user_id, 'billing_postcode', sanitize_text_field($location['postal_code']));
        }
        
        // Also save as vendor location for custom use
        update_user_meta($user_id, 'vendor_location', wp_json_encode($location));
    }
    
    /**
     * Setup Dokan vendor profile
     */
    private static function setup_dokan_vendor($user_id, $data) {
        // Dokan vendor settings - disabled until admin approves
        update_user_meta($user_id, 'dokan_enable_selling', 'no'); // Disabled until verified
        update_user_meta($user_id, 'dokan_publishing', 'no'); // Must be pending until verified
        
        // Build Dokan profile settings
        $dokan_settings = array(
            'store_name' => sanitize_text_field($data['company_name']),
            'phone' => sanitize_text_field($data['phone']),
            'show_email' => 'no',
        );
        
        // Add address if provided
        if (!empty($data['location'])) {
            $location = is_string($data['location']) ? json_decode($data['location'], true) : $data['location'];
            
            if (is_array($location)) {
                $dokan_settings['address'] = array(
                    'street_1' => isset($location['address']) ? $location['address'] : '',
                    'city' => isset($location['city']) ? $location['city'] : '',
                    'state' => isset($location['state']) ? $location['state'] : '',
                    'country' => isset($location['country']) ? $location['country'] : '',
                    'zip' => isset($location['postal_code']) ? $location['postal_code'] : '',
                );
            }
        }
        
        update_user_meta($user_id, 'dokan_profile_settings', $dokan_settings);
        
        // Trigger Dokan new seller action
        do_action('dokan_new_seller_created', $user_id, $dokan_settings);
    }
    
    /**
     * Update user profile
     */
    public static function update_user($user_id, $data) {
        $user = get_user_by('ID', $user_id);
        
        if (!$user) {
            return new WP_Error('user_not_found', __('User not found', 'auth-system'));
        }
        
        $user_data = array('ID' => $user_id);
        
        // Update basic fields
        if (isset($data['email'])) {
            if (!Auth_Utils::validate_email($data['email'])) {
                return new WP_Error('invalid_email', __('Invalid email address', 'auth-system'));
            }
            $user_data['user_email'] = sanitize_email($data['email']);
        }
        
        if (isset($data['display_name'])) {
            $user_data['display_name'] = sanitize_text_field($data['display_name']);
        }
        
        if (isset($data['first_name'])) {
            update_user_meta($user_id, 'first_name', sanitize_text_field($data['first_name']));
        }
        
        if (isset($data['last_name'])) {
            update_user_meta($user_id, 'last_name', sanitize_text_field($data['last_name']));
        }
        
        // Update password if provided
        if (!empty($data['password'])) {
            $password_validation = Auth_Utils::validate_password($data['password']);
            if ($password_validation !== true) {
                return new WP_Error('weak_password', implode(', ', $password_validation));
            }
            $user_data['user_pass'] = $data['password'];
        }
        
        // Update user
        $result = wp_update_user($user_data);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        return true;
    }
    
    /**
     * Update vendor profile
     */
    public static function update_vendor($user_id, $data) {
        $user = get_user_by('ID', $user_id);
        
        if (!$user) {
            return new WP_Error('user_not_found', __('User not found', 'auth-system'));
        }
        
        // Check if user is a vendor
        if (!Auth_Roles::is_vendor_role($user->roles[0])) {
            return new WP_Error('not_vendor', __('User is not a vendor', 'auth-system'));
        }
        
        // Update vendor fields
        if (isset($data['company_name'])) {
            update_user_meta($user_id, 'company_name', sanitize_text_field($data['company_name']));
        }
        
        if (isset($data['company_email'])) {
            if (!Auth_Utils::validate_email($data['company_email'])) {
                return new WP_Error('invalid_company_email', __('Invalid company email address', 'auth-system'));
            }
            update_user_meta($user_id, 'company_email', sanitize_email($data['company_email']));
        }
        
        if (isset($data['vat_number'])) {
            if (!Auth_Utils::validate_vat($data['vat_number'])) {
                return new WP_Error('invalid_vat', __('Invalid VAT/TAX number', 'auth-system'));
            }
            update_user_meta($user_id, 'vat_number', sanitize_text_field($data['vat_number']));
        }
        
        if (isset($data['phone'])) {
            if (!Auth_Utils::validate_phone($data['phone'])) {
                return new WP_Error('invalid_phone', __('Invalid phone number', 'auth-system'));
            }
            update_user_meta($user_id, 'phone', sanitize_text_field($data['phone']));
        }
        
        if (isset($data['location'])) {
            $location = is_string($data['location']) ? $data['location'] : json_encode($data['location']);
            update_user_meta($user_id, 'vendor_location', $location);
        }
        
        // Update Dokan settings if available
        if (class_exists('WeDevs_Dokan')) {
            $dokan_settings = get_user_meta($user_id, 'dokan_profile_settings', true);
            
            if (isset($data['company_name'])) {
                $dokan_settings['store_name'] = $data['company_name'];
            }
            
            if (isset($data['phone'])) {
                $dokan_settings['phone'] = $data['phone'];
            }
            
            if (isset($data['location'])) {
                $dokan_settings['address'] = $data['location'];
            }
            
            update_user_meta($user_id, 'dokan_profile_settings', $dokan_settings);
        }
        
        return true;
    }
    
    /**
     * Authenticate user
     */
    public static function authenticate($username, $password) {
        $user = wp_authenticate($username, $password);
        
        if (is_wp_error($user)) {
            return $user;
        }
        
        return $user;
    }
    
    /**
     * Get user by email
     */
    public static function get_user_by_email($email) {
        return get_user_by('email', $email);
    }
    
    /**
     * Verify vendor - called by admin
     */
    public static function verify_vendor($user_id, $capabilities = array()) {
        $user = get_user_by('ID', $user_id);
        
        if (!$user || !Auth_Roles::user_is_vendor($user)) {
            return new WP_Error('not_vendor', __('User is not a vendor', 'auth-system'));
        }
        
        // Update verification status
        update_user_meta($user_id, 'vendor_verified', 'approved');
        update_user_meta($user_id, 'vendor_verification_date', current_time('mysql'));
        
        // Set capabilities
        $can_add_products = isset($capabilities['enable_selling']) && $capabilities['enable_selling'] ? 'yes' : 'no';
        $publish_directly = isset($capabilities['publish_directly']) && $capabilities['publish_directly'] ? 'yes' : 'no';
        $is_featured = isset($capabilities['is_featured']) && $capabilities['is_featured'] ? 'yes' : 'no';
        
        update_user_meta($user_id, 'vendor_can_add_products', $can_add_products);
        update_user_meta($user_id, 'vendor_publish_directly', $publish_directly);
        update_user_meta($user_id, 'vendor_is_featured', $is_featured);
        
        // Update Dokan settings
        update_user_meta($user_id, 'dokan_enable_selling', $can_add_products);
        update_user_meta($user_id, 'dokan_publishing', $publish_directly);
        
        if ($is_featured === 'yes') {
            update_user_meta($user_id, 'dokan_feature_seller', 'yes');
        }
        
        // Send notification email
        self::send_vendor_verification_email($user, 'approved');
        
        return true;
    }
    
    /**
     * Reject vendor verification
     */
    public static function reject_vendor($user_id, $reason = '') {
        $user = get_user_by('ID', $user_id);
        
        if (!$user || !Auth_Roles::user_is_vendor($user)) {
            return new WP_Error('not_vendor', __('User is not a vendor', 'auth-system'));
        }
        
        update_user_meta($user_id, 'vendor_verified', 'rejected');
        update_user_meta($user_id, 'vendor_rejection_reason', sanitize_text_field($reason));
        update_user_meta($user_id, 'vendor_rejection_date', current_time('mysql'));
        
        // Send notification email
        self::send_vendor_verification_email($user, 'rejected', $reason);
        
        return true;
    }
    
    /**
     * Send vendor verification email
     */
    private static function send_vendor_verification_email($user, $status, $reason = '') {
        $subject = sprintf(__('Vendor Account %s', 'auth-system'), ucfirst($status));
        
        if ($status === 'approved') {
            $message = __('Congratulations! Your vendor account has been approved. You can now start selling on our platform.', 'auth-system');
        } else {
            $message = __('Unfortunately, your vendor account application has been rejected.', 'auth-system');
            if (!empty($reason)) {
                $message .= "\n\n" . __('Reason: ', 'auth-system') . $reason;
            }
        }
        
        wp_mail($user->user_email, $subject, $message);
    }
    
    /**
     * Update vendor capabilities
     */
    public static function update_vendor_capabilities($user_id, $capabilities) {
        $user = get_user_by('ID', $user_id);
        
        if (!$user || !Auth_Roles::user_is_vendor($user)) {
            return new WP_Error('not_vendor', __('User is not a vendor', 'auth-system'));
        }
        
        if (isset($capabilities['enable_selling'])) {
            $value = $capabilities['enable_selling'] ? 'yes' : 'no';
            update_user_meta($user_id, 'vendor_can_add_products', $value);
            update_user_meta($user_id, 'dokan_enable_selling', $value);
        }
        
        if (isset($capabilities['publish_directly'])) {
            $value = $capabilities['publish_directly'] ? 'yes' : 'no';
            update_user_meta($user_id, 'vendor_publish_directly', $value);
            update_user_meta($user_id, 'dokan_publishing', $value);
        }
        
        if (isset($capabilities['is_featured'])) {
            $value = $capabilities['is_featured'] ? 'yes' : 'no';
            update_user_meta($user_id, 'vendor_is_featured', $value);
            update_user_meta($user_id, 'dokan_feature_seller', $value);
        }
        
        return true;
    }
}
