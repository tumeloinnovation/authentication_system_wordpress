<?php
/**
 * REST API endpoint handlers for authentication system
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Auth_API {
    
    const NAMESPACE = 'auth/v1';
    
    /**
     * Register REST API routes
     */
    public static function register_routes() {
        // Authentication endpoints
        register_rest_route(self::NAMESPACE, '/login', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'login'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route(self::NAMESPACE, '/register', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'register'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route(self::NAMESPACE, '/logout', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'logout'),
            'permission_callback' => array(__CLASS__, 'check_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/forgot-password', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'forgot_password'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route(self::NAMESPACE, '/reset-password', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'reset_password'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route(self::NAMESPACE, '/validate-token', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'validate_token'),
            'permission_callback' => '__return_true',
        ));
        
        // OTP endpoints
        register_rest_route(self::NAMESPACE, '/send-otp', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'send_otp'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route(self::NAMESPACE, '/verify-otp', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_otp'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route(self::NAMESPACE, '/resend-otp', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'resend_otp'),
            'permission_callback' => '__return_true',
        ));
        
        // User management endpoints
        register_rest_route(self::NAMESPACE, '/user', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_user'),
            'permission_callback' => array(__CLASS__, 'check_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/user', array(
            'methods' => 'PUT',
            'callback' => array(__CLASS__, 'update_user'),
            'permission_callback' => array(__CLASS__, 'check_authentication'),
        ));
        
        // Vendor endpoints
        register_rest_route(self::NAMESPACE, '/vendor', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'register_vendor'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route(self::NAMESPACE, '/vendor', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_vendor'),
            'permission_callback' => array(__CLASS__, 'check_vendor_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/vendor', array(
            'methods' => 'PUT',
            'callback' => array(__CLASS__, 'update_vendor'),
            'permission_callback' => array(__CLASS__, 'check_vendor_authentication'),
        ));
        
        // Vendor verification endpoints (admin only)
        register_rest_route(self::NAMESPACE, '/vendor/(?P<id>\d+)/verify', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_vendor'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/vendor/(?P<id>\d+)/reject', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'reject_vendor'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/vendor/(?P<id>\d+)/capabilities', array(
            'methods' => 'PUT',
            'callback' => array(__CLASS__, 'update_vendor_capabilities'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        // List vendors (admin only)
        register_rest_route(self::NAMESPACE, '/vendors/pending', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_pending_vendors'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/vendors', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_all_vendors'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        // Settings endpoints
        register_rest_route(self::NAMESPACE, '/settings', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_settings'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/settings', array(
            'methods' => 'PUT',
            'callback' => array(__CLASS__, 'update_settings'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        // Log management endpoints
        register_rest_route(self::NAMESPACE, '/logs', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_logs'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        register_rest_route(self::NAMESPACE, '/logs/clear', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'clear_logs'),
            'permission_callback' => array(__CLASS__, 'check_admin_authentication'),
        ));
        
        // Add CORS support
        add_filter('rest_pre_serve_request', array(__CLASS__, 'add_cors_headers'));
    }
    
    /**
     * Login endpoint
     */
    public static function login($request) {
        $username = $request->get_param('username');
        $password = $request->get_param('password');
        
        if (empty($username) || empty($password)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Username and password are required', 'auth-system'),
                400
            );
        }
        
        // Check rate limit
        if (!Auth_Utils::check_rate_limit($username)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Too many login attempts. Please try again later.', 'auth-system'),
                429
            );
        }
        
        // Authenticate user
        $user = Auth_User::authenticate($username, $password);
        
        if (is_wp_error($user)) {
            return Auth_Utils::format_response(
                false,
                null,
                $user->get_error_message(),
                401
            );
        }
        
        // Generate token
        $token = Auth_Utils::generate_token($user->ID);
        
        // Format response
        $data = array(
            'token' => $token,
            'user' => Auth_Utils::format_user_data($user),
        );
        
        return Auth_Utils::format_response(
            true,
            $data,
            __('Login successful', 'auth-system')
        );
    }
    
    /**
     * Send OTP endpoint
     */
    public static function send_otp($request) {
        $email = $request->get_param('email');
        
        if (empty($email)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Email is required', 'auth-system'),
                400
            );
        }
        
        // Validate email
        if (!Auth_Utils::validate_email($email)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Invalid email address', 'auth-system'),
                400
            );
        }
        
        // Check if email already exists (for registration flow)
        $purpose = $request->get_param('purpose') ?: 'registration';
        if ($purpose === 'registration' && email_exists($email)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Email address already exists', 'auth-system'),
                400
            );
        }
        
        // Generate and send OTP
        $otp = Auth_Utils::generate_otp($email);
        $sent = Auth_Utils::send_otp_email($email, $otp);
        
        if (!$sent) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Failed to send OTP. Please try again.', 'auth-system'),
                500
            );
        }
        
        return Auth_Utils::format_response(
            true,
            array('email' => $email),
            __('OTP sent successfully', 'auth-system')
        );
    }
    
    /**
     * Verify OTP endpoint
     */
    public static function verify_otp($request) {
        $email = $request->get_param('email');
        $code = $request->get_param('code');
        
        if (empty($email) || empty($code)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Email and verification code are required', 'auth-system'),
                400
            );
        }
        
        // Validate OTP
        if (!Auth_Utils::validate_otp($email, $code)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Invalid or expired verification code', 'auth-system'),
                400
            );
        }
        
        return Auth_Utils::format_response(
            true,
            array('email' => $email, 'verified' => true),
            __('Email verified successfully', 'auth-system')
        );
    }
    
    /**
     * Resend OTP endpoint
     */
    public static function resend_otp($request) {
        $email = $request->get_param('email');
        
        if (empty($email)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Email is required', 'auth-system'),
                400
            );
        }
        
        // Generate and send new OTP
        $otp = Auth_Utils::generate_otp($email);
        $sent = Auth_Utils::send_otp_email($email, $otp);
        
        if (!$sent) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Failed to resend OTP. Please try again.', 'auth-system'),
                500
            );
        }
        
        return Auth_Utils::format_response(
            true,
            array('email' => $email),
            __('OTP resent successfully', 'auth-system')
        );
    }
    
    /**
     * Register endpoint
     */
    public static function register($request) {
        // Check if registration is enabled
        if (!Auth_Settings::is_registration_enabled()) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Registration is currently disabled', 'auth-system'),
                403
            );
        }
        
        $email = $request->get_param('email');
        
        // Check if email is OTP verified
        if (!Auth_Utils::is_email_verified($email)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Email must be verified before registration', 'auth-system'),
                400
            );
        }
        
        $data = array(
            'username' => $request->get_param('username') ?: $email, // Use email as username if not provided
            'email' => $email,
            'password' => $request->get_param('password'),
            'role' => $request->get_param('role') ?: 'customer',
            'first_name' => $request->get_param('first_name'),
            'last_name' => $request->get_param('last_name'),
            'display_name' => $request->get_param('display_name'),
            'phone' => $request->get_param('phone'),
        );
        
        // Register user
        $user_id = Auth_User::register_user($data);
        
        if (is_wp_error($user_id)) {
            return Auth_Utils::format_response(
                false,
                null,
                $user_id->get_error_message(),
                400
            );
        }
        
        $user = get_user_by('ID', $user_id);
        $token = Auth_Utils::generate_token($user_id);
        
        $response_data = array(
            'token' => $token,
            'user' => Auth_Utils::format_user_data($user),
        );
        
        return Auth_Utils::format_response(
            true,
            $response_data,
            __('Registration successful', 'auth-system'),
            201
        );
    }
    
    /**
     * Logout endpoint
     */
    public static function logout($request) {
        // Token is already validated by permission callback
        return Auth_Utils::format_response(
            true,
            null,
            __('Logout successful', 'auth-system')
        );
    }
    
    /**
     * Forgot password endpoint
     */
    public static function forgot_password($request) {
        $email = $request->get_param('email');
        
        if (empty($email)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Email is required', 'auth-system'),
                400
            );
        }
        
        $user = Auth_User::get_user_by_email($email);
        
        if (!$user) {
            // Don't reveal if email exists
            return Auth_Utils::format_response(
                true,
                null,
                __('If the email exists, a reset link has been sent', 'auth-system')
            );
        }
        
        // Generate reset token
        $token = Auth_Utils::generate_reset_token($user->ID);
        
        // Send reset email
        Auth_Utils::send_reset_email($user, $token);
        
        return Auth_Utils::format_response(
            true,
            null,
            __('Password reset email sent', 'auth-system')
        );
    }
    
    /**
     * Reset password endpoint
     */
    public static function reset_password($request) {
        $user_id = $request->get_param('user_id');
        $token = $request->get_param('token');
        $new_password = $request->get_param('password');
        
        if (empty($user_id) || empty($token) || empty($new_password)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('User ID, token, and new password are required', 'auth-system'),
                400
            );
        }
        
        // Validate token
        if (!Auth_Utils::validate_reset_token($user_id, $token)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Invalid or expired reset token', 'auth-system'),
                400
            );
        }
        
        // Validate password
        $password_validation = Auth_Utils::validate_password($new_password);
        if ($password_validation !== true) {
            return Auth_Utils::format_response(
                false,
                null,
                implode(', ', $password_validation),
                400
            );
        }
        
        // Update password
        wp_set_password($new_password, $user_id);
        
        // Clean up reset token
        delete_user_meta($user_id, 'password_reset_token');
        delete_user_meta($user_id, 'password_reset_expiration');
        
        return Auth_Utils::format_response(
            true,
            null,
            __('Password reset successful', 'auth-system')
        );
    }
    
    /**
     * Validate token endpoint
     */
    public static function validate_token($request) {
        $auth_header = $request->get_header('authorization');
        
        if (empty($auth_header)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Authorization header missing', 'auth-system'),
                401
            );
        }
        
        $token = str_replace('Bearer ', '', $auth_header);
        $user_id = Auth_Utils::validate_token($token);
        
        if (!$user_id) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Invalid or expired token', 'auth-system'),
                401
            );
        }
        
        $user = get_user_by('ID', $user_id);
        
        return Auth_Utils::format_response(
            true,
            array('user' => Auth_Utils::format_user_data($user)),
            __('Token is valid', 'auth-system')
        );
    }
    
    /**
     * Get user endpoint
     */
    public static function get_user($request) {
        $user = Auth_Utils::get_current_user_from_token();
        
        if (!$user) {
            return Auth_Utils::format_response(
                false,
                null,
                __('User not found', 'auth-system'),
                404
            );
        }
        
        return Auth_Utils::format_response(
            true,
            Auth_Utils::format_user_data($user),
            __('User data retrieved', 'auth-system')
        );
    }
    
    /**
     * Update user endpoint
     */
    public static function update_user($request) {
        $user = Auth_Utils::get_current_user_from_token();
        
        if (!$user) {
            return Auth_Utils::format_response(
                false,
                null,
                __('User not found', 'auth-system'),
                404
            );
        }
        
        $data = array(
            'email' => $request->get_param('email'),
            'display_name' => $request->get_param('display_name'),
            'first_name' => $request->get_param('first_name'),
            'last_name' => $request->get_param('last_name'),
            'password' => $request->get_param('password'),
        );
        
        // Remove null values
        $data = array_filter($data, function($value) {
            return $value !== null;
        });
        
        $result = Auth_User::update_user($user->ID, $data);
        
        if (is_wp_error($result)) {
            return Auth_Utils::format_response(
                false,
                null,
                $result->get_error_message(),
                400
            );
        }
        
        $updated_user = get_user_by('ID', $user->ID);
        
        return Auth_Utils::format_response(
            true,
            Auth_Utils::format_user_data($updated_user),
            __('User updated successfully', 'auth-system')
        );
    }
    
    /**
     * Register vendor endpoint
     */
    public static function register_vendor($request) {
        Auth_Logger::log_api_request('/vendor', 'POST', $request->get_params());
        
        // Check if vendor registration is enabled
        if (!Auth_Settings::is_vendor_registration_enabled()) {
            Auth_Logger::warning('Vendor registration attempted but disabled');
            return Auth_Utils::format_response(
                false,
                null,
                __('Vendor registration is currently disabled', 'auth-system'),
                403
            );
        }
        
        // Check if Dokan is active
        if (!Auth_Roles::is_dokan_active()) {
            Auth_Logger::error('Vendor registration attempted but Dokan not installed');
            return Auth_Utils::format_response(
                false,
                null,
                __('Vendor registration requires Dokan plugin to be installed', 'auth-system'),
                503
            );
        }
        
        $email = $request->get_param('email');
        
        // Check if email is OTP verified
        if (!Auth_Utils::is_email_verified($email)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Email must be verified before registration', 'auth-system'),
                400
            );
        }
        
        $data = array(
            'username' => $request->get_param('username') ?: $email,
            'email' => $email,
            'password' => $request->get_param('password'),
            'role' => 'seller', // Use Dokan's seller role
            'first_name' => $request->get_param('first_name'),
            'last_name' => $request->get_param('last_name'),
            'phone' => $request->get_param('phone'),
            'company_name' => $request->get_param('company_name'),
            'company_email' => $request->get_param('company_email'),
            'vat_number' => $request->get_param('vat_number'),
            'location' => $request->get_param('location'),
        );
        
        Auth_Logger::debug('Vendor registration data prepared', array('username' => $data['username'], 'role' => $data['role']));
        
        // Register vendor
        $user_id = Auth_User::register_user($data);
        
        if (is_wp_error($user_id)) {
            Auth_Logger::error('Vendor registration failed', array('error' => $user_id->get_error_message()));
            return Auth_Utils::format_response(
                false,
                null,
                $user_id->get_error_message(),
                400
            );
        }
        
        $user = get_user_by('ID', $user_id);
        $token = Auth_Utils::generate_token($user_id);
        
        $response_data = array(
            'token' => $token,
            'user' => Auth_Utils::format_user_data($user),
        );
        
        Auth_Logger::info('Vendor registered successfully', array('user_id' => $user_id, 'username' => $data['username']));
        
        return Auth_Utils::format_response(
            true,
            $response_data,
            __('Vendor registration successful. Your account is pending admin approval.', 'auth-system'),
            201
        );
    }
    
    /**
     * Get vendor endpoint
     */
    public static function get_vendor($request) {
        $user = Auth_Utils::get_current_user_from_token();
        
        if (!$user) {
            return Auth_Utils::format_response(
                false,
                null,
                __('User not found', 'auth-system'),
                404
            );
        }
        
        if (!Auth_Roles::user_is_vendor($user)) {
            return Auth_Utils::format_response(
                false,
                null,
                __('User is not a vendor', 'auth-system'),
                403
            );
        }
        
        return Auth_Utils::format_response(
            true,
            Auth_Utils::format_user_data($user),
            __('Vendor data retrieved', 'auth-system')
        );
    }
    
    /**
     * Update vendor endpoint
     */
    public static function update_vendor($request) {
        $user = Auth_Utils::get_current_user_from_token();
        
        if (!$user) {
            return Auth_Utils::format_response(
                false,
                null,
                __('User not found', 'auth-system'),
                404
            );
        }
        
        $data = array(
            'company_name' => $request->get_param('company_name'),
            'company_email' => $request->get_param('company_email'),
            'vat_number' => $request->get_param('vat_number'),
            'phone' => $request->get_param('phone'),
            'location' => $request->get_param('location'),
        );
        
        // Remove null values
        $data = array_filter($data, function($value) {
            return $value !== null;
        });
        
        $result = Auth_User::update_vendor($user->ID, $data);
        
        if (is_wp_error($result)) {
            return Auth_Utils::format_response(
                false,
                null,
                $result->get_error_message(),
                400
            );
        }
        
        $updated_user = get_user_by('ID', $user->ID);
        
        return Auth_Utils::format_response(
            true,
            Auth_Utils::format_user_data($updated_user),
            __('Vendor updated successfully', 'auth-system')
        );
    }
    
    /**
     * Get settings endpoint
     */
    public static function get_settings($request) {
        $settings = Auth_Settings::get_settings();
        
        return Auth_Utils::format_response(
            true,
            $settings,
            __('Settings retrieved', 'auth-system')
        );
    }
    
    /**
     * Update settings endpoint
     */
    public static function update_settings($request) {
        $settings = $request->get_json_params();
        
        // Validate settings
        $validation = Auth_Settings::validate_settings($settings);
        
        if ($validation !== true) {
            return Auth_Utils::format_response(
                false,
                null,
                implode(', ', $validation),
                400
            );
        }
        
        // Update settings
        $result = Auth_Settings::update_settings($settings);
        
        if (!$result) {
            return Auth_Utils::format_response(
                false,
                null,
                __('Failed to update settings', 'auth-system'),
                500
            );
        }
        
        return Auth_Utils::format_response(
            true,
            Auth_Settings::get_settings(),
            __('Settings updated successfully', 'auth-system')
        );
    }
    
    /**
     * Verify vendor endpoint (admin)
     */
    public static function verify_vendor($request) {
        $user_id = $request->get_param('id');
        
        $capabilities = array(
            'enable_selling' => $request->get_param('enable_selling') !== null ? $request->get_param('enable_selling') : true,
            'publish_directly' => $request->get_param('publish_directly') !== null ? $request->get_param('publish_directly') : false,
            'is_featured' => $request->get_param('is_featured') !== null ? $request->get_param('is_featured') : false,
        );
        
        $result = Auth_User::verify_vendor($user_id, $capabilities);
        
        if (is_wp_error($result)) {
            return Auth_Utils::format_response(
                false,
                null,
                $result->get_error_message(),
                400
            );
        }
        
        $user = get_user_by('ID', $user_id);
        
        return Auth_Utils::format_response(
            true,
            Auth_Utils::format_user_data($user),
            __('Vendor verified successfully', 'auth-system')
        );
    }
    
    /**
     * Reject vendor endpoint (admin)
     */
    public static function reject_vendor($request) {
        $user_id = $request->get_param('id');
        $reason = $request->get_param('reason') ?: '';
        
        $result = Auth_User::reject_vendor($user_id, $reason);
        
        if (is_wp_error($result)) {
            return Auth_Utils::format_response(
                false,
                null,
                $result->get_error_message(),
                400
            );
        }
        
        return Auth_Utils::format_response(
            true,
            null,
            __('Vendor rejected', 'auth-system')
        );
    }
    
    /**
     * Update vendor capabilities endpoint (admin)
     */
    public static function update_vendor_capabilities($request) {
        $user_id = $request->get_param('id');
        
        $capabilities = array(
            'enable_selling' => $request->get_param('enable_selling'),
            'publish_directly' => $request->get_param('publish_directly'),
            'is_featured' => $request->get_param('is_featured'),
        );
        
        // Remove null values
        $capabilities = array_filter($capabilities, function($value) {
            return $value !== null;
        });
        
        $result = Auth_User::update_vendor_capabilities($user_id, $capabilities);
        
        if (is_wp_error($result)) {
            return Auth_Utils::format_response(
                false,
                null,
                $result->get_error_message(),
                400
            );
        }
        
        $user = get_user_by('ID', $user_id);
        
        return Auth_Utils::format_response(
            true,
            Auth_Utils::format_user_data($user),
            __('Vendor capabilities updated', 'auth-system')
        );
    }
    
    /**
     * Get pending vendors endpoint (admin)
     */
    public static function get_pending_vendors($request) {
        $args = array(
            'role' => 'seller',
            'meta_query' => array(
                array(
                    'key' => 'vendor_verified',
                    'value' => 'pending',
                ),
            ),
        );
        
        $users = get_users($args);
        $vendors = array_map(function($user) {
            return Auth_Utils::format_user_data($user);
        }, $users);
        
        return Auth_Utils::format_response(
            true,
            array('vendors' => $vendors, 'count' => count($vendors)),
            __('Pending vendors retrieved', 'auth-system')
        );
    }
    
    /**
     * Get all vendors endpoint (admin)
     */
    public static function get_all_vendors($request) {
        $status = $request->get_param('status'); // pending, approved, rejected, or all
        
        $args = array('role' => 'seller');
        
        if ($status && $status !== 'all') {
            $args['meta_query'] = array(
                array(
                    'key' => 'vendor_verified',
                    'value' => $status,
                ),
            );
        }
        
        $users = get_users($args);
        $vendors = array_map(function($user) {
            return Auth_Utils::format_user_data($user);
        }, $users);
        
        return Auth_Utils::format_response(
            true,
            array('vendors' => $vendors, 'count' => count($vendors)),
            __('Vendors retrieved', 'auth-system')
        );
    }
    
    /**
     * Check authentication permission
     */
    public static function check_authentication($request) {
        $user = Auth_Utils::get_current_user_from_token();
        return $user !== null;
    }
    
    /**
     * Check vendor authentication permission
     */
    public static function check_vendor_authentication($request) {
        $user = Auth_Utils::get_current_user_from_token();
        
        if (!$user) {
            return false;
        }
        
        // Check all roles, not just first one
        return Auth_Roles::user_is_vendor($user);
    }
    
    /**
     * Check admin authentication permission
     */
    public static function check_admin_authentication($request) {
        $user = Auth_Utils::get_current_user_from_token();
        
        if (!$user) {
            return false;
        }
        
        return user_can($user->ID, 'manage_options');
    }
    
    /**
     * Add CORS headers
     */
    public static function add_cors_headers() {
        $cors_settings = Auth_Settings::get_cors_settings();
        
        if (!$cors_settings['enabled']) {
            return;
        }
        
        $origin = get_http_origin();
        $allowed_origins = $cors_settings['allowed_origins'];
        
        if (in_array('*', $allowed_origins) || in_array($origin, $allowed_origins)) {
            header('Access-Control-Allow-Origin: ' . ($origin ?: '*'));
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce');
            header('Access-Control-Allow-Credentials: true');
        }
    }
    
    /**
     * Get logs endpoint (admin)
     */
    public static function get_logs($request) {
        $lines = $request->get_param('lines') ?: 100;
        $logs = Auth_Logger::get_logs($lines);
        
        return Auth_Utils::format_response(
            true,
            array(
                'logs' => $logs,
                'size' => Auth_Logger::get_log_size(),
            ),
            __('Logs retrieved', 'auth-system')
        );
    }
    
    /**
     * Clear logs endpoint (admin)
     */
    public static function clear_logs($request) {
        Auth_Logger::clear_logs();
        
        return Auth_Utils::format_response(
            true,
            null,
            __('Logs cleared successfully', 'auth-system')
        );
    }
}
