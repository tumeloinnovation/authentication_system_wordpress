<?php
/**
 * Plugin Name: Authentication System
 * Plugin URI: https://mymeddevices.com
 * Description: REST API based authentication system with role management and Dokan vendor integration
 * Version: 1.0.0
 * Author: MyMedDevices
 * Author URI: https://mymeddevices.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: auth-system
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AUTH_SYSTEM_VERSION', '1.0.0');
define('AUTH_SYSTEM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AUTH_SYSTEM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AUTH_SYSTEM_PLUGIN_FILE', __FILE__);

// Require class files
require_once AUTH_SYSTEM_PLUGIN_DIR . 'includes/class-auth-logger.php';
require_once AUTH_SYSTEM_PLUGIN_DIR . 'includes/class-auth-utils.php';
require_once AUTH_SYSTEM_PLUGIN_DIR . 'includes/class-auth-roles.php';
require_once AUTH_SYSTEM_PLUGIN_DIR . 'includes/class-auth-user.php';
require_once AUTH_SYSTEM_PLUGIN_DIR . 'includes/class-auth-settings.php';
require_once AUTH_SYSTEM_PLUGIN_DIR . 'includes/class-auth-api.php';

/**
 * Main plugin class
 */
class Auth_System {
    
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('init', array($this, 'init'));
        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize roles
        Auth_Roles::init();
        
        // Load text domain
        load_plugin_textdomain('auth-system', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        Auth_API::register_routes();
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create custom roles
        Auth_Roles::create_roles();
        
        // Set default settings
        Auth_Settings::set_defaults();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}

// Initialize plugin
function auth_system_init() {
    return Auth_System::get_instance();
}

// Start the plugin
auth_system_init();
