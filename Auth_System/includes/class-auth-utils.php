<?php
/**
 * Utility functions for authentication system
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Auth_Utils {
    
    /**
     * Generate JWT token
     */
    public static function generate_token($user_id) {
        $secret_key = self::get_secret_key();
        $issued_at = time();
        $expiration = $issued_at + (DAY_IN_SECONDS * 7); // 7 days
        
        // JWT header and payload
        $header = array('alg' => 'HS256', 'typ' => 'JWT');
        $payload = array(
            'user_id' => $user_id,
            'iat' => $issued_at,
            'exp' => $expiration
        );
        
        $header_enc = self::base64url_encode(wp_json_encode($header));
        $payload_enc = self::base64url_encode(wp_json_encode($payload));
        $signature = hash_hmac('sha256', $header_enc . '.' . $payload_enc, $secret_key, true);
        $signature_enc = self::base64url_encode($signature);
        
        return $header_enc . '.' . $payload_enc . '.' . $signature_enc;
    }
    
    /**
     * Validate JWT token
     */
    public static function validate_token($token) {
        Auth_Logger::debug('Validating token', array('token_length' => strlen($token)));
        
        $secret_key = self::get_secret_key();
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            Auth_Logger::error('Token validation failed: Wrong number of segments', array('segments' => count($parts)));
            return false;
        }
        
        list($header_enc, $payload_enc, $signature_enc) = $parts;
        $header = json_decode(self::base64url_decode($header_enc), true);
        $payload = json_decode(self::base64url_decode($payload_enc), true);
        $signature = self::base64url_decode($signature_enc);
        
        if (!$header || !$payload) {
            Auth_Logger::error('Token validation failed: Invalid header/payload');
            return false;
        }
        
        // Verify signature
        $expected_signature = hash_hmac('sha256', $header_enc . '.' . $payload_enc, $secret_key, true);
        if (!hash_equals($expected_signature, $signature)) {
            Auth_Logger::error('Token validation failed: Invalid signature');
            return false;
        }
        
        // Check expiration
        if (!isset($payload['exp']) || $payload['exp'] < time()) {
            Auth_Logger::warning('Token validation failed: Token expired or missing exp', array('exp' => isset($payload['exp']) ? $payload['exp'] : null, 'now' => time()));
            return false;
        }
        
        return isset($payload['user_id']) ? $payload['user_id'] : false;
    }
    
    /**
     * Get or generate secret key
     */
    private static function get_secret_key() {
        $secret = get_option('auth_system_secret_key');
        
        if (!$secret) {
            $secret = wp_generate_password(64, true, true);
            update_option('auth_system_secret_key', $secret);
        }
        
        return $secret;
    }
    
    /** Base64 URL-safe encode */
    private static function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /** Base64 URL-safe decode */
    private static function base64url_decode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
    
    /**
     * Generate password reset token
     */
    public static function generate_reset_token($user_id) {
        $token = wp_generate_password(32, false);
        $expiration = time() + HOUR_IN_SECONDS; // 1 hour
        
        update_user_meta($user_id, 'password_reset_token', $token);
        update_user_meta($user_id, 'password_reset_expiration', $expiration);
        
        return $token;
    }
    
    /**
     * Validate password reset token
     */
    public static function validate_reset_token($user_id, $token) {
        $stored_token = get_user_meta($user_id, 'password_reset_token', true);
        $expiration = get_user_meta($user_id, 'password_reset_expiration', true);
        
        if (!$stored_token || !$expiration) {
            return false;
        }
        
        if ($expiration < time()) {
            delete_user_meta($user_id, 'password_reset_token');
            delete_user_meta($user_id, 'password_reset_expiration');
            return false;
        }
        
        return hash_equals($stored_token, $token);
    }
    
    /**
     * Sanitize user input
     */
    public static function sanitize_input($data) {
        if (is_array($data)) {
            return array_map(array(__CLASS__, 'sanitize_input'), $data);
        }
        return sanitize_text_field($data);
    }
    
    /**
     * Validate email
     */
    public static function validate_email($email) {
        return is_email($email);
    }
    
    /**
     * Validate phone number
     */
    public static function validate_phone($phone) {
        $phone = preg_replace('/[^0-9+\-() ]/', '', $phone);
        return strlen($phone) >= 10;
    }
    
    /**
     * Validate VAT/TAX number
     */
    public static function validate_vat($vat) {
        $vat = preg_replace('/[^A-Z0-9]/', '', strtoupper($vat));
        return strlen($vat) >= 5;
    }
    
    /**
     * Validate password strength
     */
    public static function validate_password($password) {
        $errors = array();
        
        if (strlen($password) < 8) {
            $errors[] = __('Password must be at least 8 characters long', 'auth-system');
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = __('Password must contain at least one uppercase letter', 'auth-system');
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = __('Password must contain at least one lowercase letter', 'auth-system');
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = __('Password must contain at least one number', 'auth-system');
        }
        
        return empty($errors) ? true : $errors;
    }
    
    /**
     * Check rate limit for login attempts
     */
    public static function check_rate_limit($identifier) {
        $transient_key = 'auth_rate_limit_' . md5($identifier);
        $attempts = get_transient($transient_key);
        
        if ($attempts === false) {
            set_transient($transient_key, 1, 15 * MINUTE_IN_SECONDS);
            return true;
        }
        
        if ($attempts >= 5) {
            return false;
        }
        
        set_transient($transient_key, $attempts + 1, 15 * MINUTE_IN_SECONDS);
        return true;
    }
    
    /**
     * Send password reset email
     */
    public static function send_reset_email($user, $token) {
        $reset_url = add_query_arg(array(
            'action' => 'reset_password',
            'token' => $token,
            'user_id' => $user->ID
        ), home_url());
        
        $subject = __('Password Reset Request', 'auth-system');
        $message = sprintf(
            __('Click the following link to reset your password: %s', 'auth-system'),
            $reset_url
        );
        
        return wp_mail($user->user_email, $subject, $message);
    }
    
    /**
     * Get current user from token
     */
    public static function get_current_user_from_token() {
        $auth_header = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
        
        if (empty($auth_header)) {
            return null;
        }
        
        $token = str_replace('Bearer ', '', $auth_header);
        $user_id = self::validate_token($token);
        
        if (!$user_id) {
            return null;
        }
        
        return get_user_by('ID', $user_id);
    }
    
    /**
     * Format API response
     */
    public static function format_response($success, $data = null, $message = '', $status = 200) {
        $response = array(
            'success' => $success,
            'message' => $message
        );
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        return new WP_REST_Response($response, $status);
    }
    
    /**
     * Generate OTP code
     */
    public static function generate_otp($email) {
        $otp = wp_rand(100000, 999999);
        $expiration = time() + (15 * MINUTE_IN_SECONDS); // 15 minutes
        
        $transient_key = 'auth_otp_' . md5($email);
        set_transient($transient_key, array(
            'code' => $otp,
            'expiration' => $expiration
        ), 15 * MINUTE_IN_SECONDS);
        
        return $otp;
    }
    
    /**
     * Validate OTP code
     */
    public static function validate_otp($email, $code) {
        $transient_key = 'auth_otp_' . md5($email);
        $stored_data = get_transient($transient_key);
        
        if (!$stored_data || !isset($stored_data['code'])) {
            return false;
        }
        
        if ($stored_data['expiration'] < time()) {
            delete_transient($transient_key);
            return false;
        }
        
        if ($stored_data['code'] != $code) {
            return false;
        }
        
        // Mark as verified
        $verified_key = 'auth_otp_verified_' . md5($email);
        set_transient($verified_key, true, HOUR_IN_SECONDS);
        
        // Delete OTP after successful verification
        delete_transient($transient_key);
        
        return true;
    }
    
    /**
     * Check if email is OTP verified
     */
    public static function is_email_verified($email) {
        $verified_key = 'auth_otp_verified_' . md5($email);
        return get_transient($verified_key) === true;
    }
    
    /**
     * Send OTP email
     */
    public static function send_otp_email($email, $otp) {
        $subject = __('Your Verification Code', 'auth-system');
        $message = sprintf(
            __("Your verification code is: %s\n\nThis code will expire in 15 minutes.\n\nIf you didn't request this code, please ignore this email.", 'auth-system'),
            $otp
        );
        
        return wp_mail($email, $subject, $message);
    }
    
    /**
     * Format user data for API response
     */
    public static function format_user_data($user) {
        if (!$user || is_wp_error($user)) {
            return null;
        }
        
        $user_data = array(
            'id' => $user->ID,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'display_name' => $user->display_name,
            'roles' => $user->roles,
            'first_name' => get_user_meta($user->ID, 'first_name', true),
            'last_name' => get_user_meta($user->ID, 'last_name', true),
        );
        
        // Add vendor-specific data if user is a vendor
        if (Auth_Roles::user_is_vendor($user)) {
            // Get location and parse safely
            $location_json = get_user_meta($user->ID, 'vendor_location', true);
            $location = null;
            
            if (!empty($location_json)) {
                $location = json_decode($location_json, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $location = null;
                }
            }
            
            // Get verification status
            $verified_status = get_user_meta($user->ID, 'vendor_verified', true);
            $verification_date = get_user_meta($user->ID, 'vendor_verification_date', true);
            
            $user_data['vendor'] = array(
                'company_name' => get_user_meta($user->ID, 'company_name', true),
                'company_email' => get_user_meta($user->ID, 'company_email', true),
                'vat_number' => get_user_meta($user->ID, 'vat_number', true),
                'phone' => get_user_meta($user->ID, 'phone', true),
                'location' => $location,
                'verified' => $verified_status ?: 'pending',
                'verification_date' => $verification_date,
                'capabilities' => array(
                    'enable_selling' => get_user_meta($user->ID, 'vendor_can_add_products', true) === 'yes',
                    'publish_directly' => get_user_meta($user->ID, 'vendor_publish_directly', true) === 'yes',
                    'is_featured' => get_user_meta($user->ID, 'vendor_is_featured', true) === 'yes',
                ),
            );
            
            // Add rejection reason if rejected
            if ($verified_status === 'rejected') {
                $user_data['vendor']['rejection_reason'] = get_user_meta($user->ID, 'vendor_rejection_reason', true);
                $user_data['vendor']['rejection_date'] = get_user_meta($user->ID, 'vendor_rejection_date', true);
            }
        }
        
        return $user_data;
    }
}
