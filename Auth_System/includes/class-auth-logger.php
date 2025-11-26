<?php
/**
 * Logger class for authentication system
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Auth_Logger {
    
    const LOG_FILE = 'auth-system.log';
    const MAX_LOG_SIZE = 5242880; // 5MB
    
    /**
     * Log levels
     */
    const LEVEL_DEBUG = 'DEBUG';
    const LEVEL_INFO = 'INFO';
    const LEVEL_WARNING = 'WARNING';
    const LEVEL_ERROR = 'ERROR';
    const LEVEL_CRITICAL = 'CRITICAL';
    
    /**
     * Get log file path
     */
    private static function get_log_file_path() {
        // Write logs under wp-content/log
        $base_dir = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : ABSPATH . 'wp-content';
        $log_dir = rtrim($base_dir, '/').'/log';
        
        if (!file_exists($log_dir)) {
            wp_mkdir_p($log_dir);
        }
        
        return $log_dir . '/' . self::LOG_FILE;
    }
    
    /**
     * Write log message
     */
    private static function write_log($level, $message, $context = array()) {
        // Check if logging is enabled
        if (!self::is_logging_enabled()) {
            return;
        }
        
        $log_file = self::get_log_file_path();
        
        // Rotate log if too large
        if (file_exists($log_file) && filesize($log_file) > self::MAX_LOG_SIZE) {
            self::rotate_log($log_file);
        }
        
        // Format log entry
        $timestamp = current_time('Y-m-d H:i:s');
        $user_id = get_current_user_id() ?: 'guest';
        $ip = self::get_client_ip();
        
        $log_entry = sprintf(
            "[%s] [%s] [User:%s] [IP:%s] %s\n",
            $timestamp,
            $level,
            $user_id,
            $ip,
            $message
        );
        
        // Add context if provided
        if (!empty($context)) {
            $log_entry .= "Context: " . wp_json_encode($context, JSON_PRETTY_PRINT) . "\n";
        }
        
        $log_entry .= str_repeat('-', 80) . "\n";
        
        // Write to file
        error_log($log_entry, 3, $log_file);
    }
    
    /**
     * Rotate log file
     */
    private static function rotate_log($log_file) {
        $backup_file = $log_file . '.' . date('Y-m-d-His') . '.old';
        rename($log_file, $backup_file);
        
        // Keep only last 5 backup files
        $log_dir = dirname($log_file);
        $old_logs = glob($log_dir . '/*.old');
        
        if (count($old_logs) > 5) {
            usort($old_logs, function($a, $b) {
                return filemtime($a) - filemtime($b);
            });
            
            $to_delete = array_slice($old_logs, 0, count($old_logs) - 5);
            foreach ($to_delete as $old_log) {
                unlink($old_log);
            }
        }
    }
    
    /**
     * Get client IP address
     */
    private static function get_client_ip() {
        $ip = 'unknown';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return $ip;
    }
    
    /**
     * Check if logging is enabled
     */
    private static function is_logging_enabled() {
        $settings = get_option('auth_system_settings', array());
        return isset($settings['enable_logging']) ? $settings['enable_logging'] : true;
    }
    
    /**
     * Debug level logging
     */
    public static function debug($message, $context = array()) {
        self::write_log(self::LEVEL_DEBUG, $message, $context);
    }
    
    /**
     * Info level logging
     */
    public static function info($message, $context = array()) {
        self::write_log(self::LEVEL_INFO, $message, $context);
    }
    
    /**
     * Warning level logging
     */
    public static function warning($message, $context = array()) {
        self::write_log(self::LEVEL_WARNING, $message, $context);
    }
    
    /**
     * Error level logging
     */
    public static function error($message, $context = array()) {
        self::write_log(self::LEVEL_ERROR, $message, $context);
    }
    
    /**
     * Critical level logging
     */
    public static function critical($message, $context = array()) {
        self::write_log(self::LEVEL_CRITICAL, $message, $context);
    }
    
    /**
     * Log API request
     */
    public static function log_api_request($endpoint, $method, $data = array()) {
        self::info("API Request: {$method} {$endpoint}", array(
            'method' => $method,
            'endpoint' => $endpoint,
            'data' => self::sanitize_log_data($data),
        ));
    }
    
    /**
     * Log API response
     */
    public static function log_api_response($endpoint, $success, $message, $status_code) {
        $level = $success ? self::LEVEL_INFO : self::LEVEL_ERROR;
        
        self::write_log($level, "API Response: {$endpoint} - {$message}", array(
            'endpoint' => $endpoint,
            'success' => $success,
            'status_code' => $status_code,
        ));
    }
    
    /**
     * Log authentication attempt
     */
    public static function log_auth_attempt($username, $success, $reason = '') {
        $level = $success ? self::LEVEL_INFO : self::LEVEL_WARNING;
        $message = $success 
            ? "Login successful for user: {$username}"
            : "Login failed for user: {$username}. Reason: {$reason}";
        
        self::write_log($level, $message);
    }
    
    /**
     * Log registration attempt
     */
    public static function log_registration($username, $role, $success, $reason = '') {
        $level = $success ? self::LEVEL_INFO : self::LEVEL_ERROR;
        $message = $success 
            ? "User registered: {$username} with role: {$role}"
            : "Registration failed for: {$username}. Reason: {$reason}";
        
        self::write_log($level, $message, array('username' => $username, 'role' => $role));
    }
    
    /**
     * Log vendor verification
     */
    public static function log_vendor_verification($vendor_id, $action, $admin_id) {
        self::info("Vendor {$action}: ID {$vendor_id} by admin {$admin_id}", array(
            'vendor_id' => $vendor_id,
            'action' => $action,
            'admin_id' => $admin_id,
        ));
    }
    
    /**
     * Log token validation
     */
    public static function log_token_validation($valid, $reason = '') {
        if ($valid) {
            self::debug("Token validated successfully");
        } else {
            self::warning("Token validation failed: {$reason}");
        }
    }
    
    /**
     * Sanitize sensitive data for logging
     */
    private static function sanitize_log_data($data) {
        if (is_array($data)) {
            $sanitized = array();
            foreach ($data as $key => $value) {
                if (in_array(strtolower($key), array('password', 'token', 'secret', 'api_key'))) {
                    $sanitized[$key] = '***REDACTED***';
                } elseif (is_array($value)) {
                    $sanitized[$key] = self::sanitize_log_data($value);
                } else {
                    $sanitized[$key] = $value;
                }
            }
            return $sanitized;
        }
        return $data;
    }
    
    /**
     * Get log file contents
     */
    public static function get_logs($lines = 100) {
        $log_file = self::get_log_file_path();
        
        if (!file_exists($log_file)) {
            return 'No logs found.';
        }
        
        $file = new SplFileObject($log_file, 'r');
        $file->seek(PHP_INT_MAX);
        $total_lines = $file->key() + 1;
        
        $start_line = max(0, $total_lines - $lines);
        
        $file->seek($start_line);
        $log_content = '';
        
        while (!$file->eof()) {
            $log_content .= $file->current();
            $file->next();
        }
        
        return $log_content;
    }
    
    /**
     * Clear log file
     */
    public static function clear_logs() {
        $log_file = self::get_log_file_path();
        
        if (file_exists($log_file)) {
            unlink($log_file);
            self::info('Log file cleared');
            return true;
        }
        
        return false;
    }
    
    /**
     * Get log file size
     */
    public static function get_log_size() {
        $log_file = self::get_log_file_path();
        
        if (file_exists($log_file)) {
            return size_format(filesize($log_file));
        }
        
        return '0 B';
    }
}
