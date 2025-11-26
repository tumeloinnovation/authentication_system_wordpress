<?php
/**
 * Role management for authentication system
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Auth_Roles {
    
    /**
     * Custom role slugs
     */
    const ROLE_FINANCE = 'finance';
    const ROLE_MANAGER = 'manager';
    const ROLE_STAFF = 'staff';
    const ROLE_SALES = 'sales';
    const ROLE_VENDOR = 'seller'; // Use Dokan's seller role
    
    /**
     * Initialize roles
     */
    public static function init() {
        add_filter('editable_roles', array(__CLASS__, 'filter_editable_roles'));
    }
    
    /**
     * Create custom roles
     */
    public static function create_roles() {
        // Finance role
        add_role(
            self::ROLE_FINANCE,
            __('Finance', 'auth-system'),
            array(
                'read' => true,
                'edit_posts' => false,
                'delete_posts' => false,
                'manage_finance' => true,
                'view_reports' => true,
                'manage_orders' => true,
            )
        );
        
        // Manager role
        add_role(
            self::ROLE_MANAGER,
            __('Manager', 'auth-system'),
            array(
                'read' => true,
                'edit_posts' => true,
                'delete_posts' => true,
                'manage_team' => true,
                'view_reports' => true,
                'manage_orders' => true,
                'manage_products' => true,
            )
        );
        
        // Staff role
        add_role(
            self::ROLE_STAFF,
            __('Staff', 'auth-system'),
            array(
                'read' => true,
                'edit_posts' => false,
                'delete_posts' => false,
                'view_orders' => true,
                'process_orders' => true,
            )
        );
        
        // Sales role
        add_role(
            self::ROLE_SALES,
            __('Sales', 'auth-system'),
            array(
                'read' => true,
                'edit_posts' => false,
                'delete_posts' => false,
                'manage_orders' => true,
                'view_reports' => true,
                'manage_customers' => true,
            )
        );
        
        // Note: Vendor role is managed by Dokan plugin (seller role)
        // Dokan creates the 'seller' role when it's activated
    }
    
    /**
     * Remove custom roles
     */
    public static function remove_roles() {
        remove_role(self::ROLE_FINANCE);
        remove_role(self::ROLE_MANAGER);
        remove_role(self::ROLE_STAFF);
        remove_role(self::ROLE_SALES);
    }
    
    /**
     * Get all custom roles
     */
    public static function get_custom_roles() {
        return array(
            self::ROLE_FINANCE => __('Finance', 'auth-system'),
            self::ROLE_MANAGER => __('Manager', 'auth-system'),
            self::ROLE_STAFF => __('Staff', 'auth-system'),
            self::ROLE_SALES => __('Sales', 'auth-system'),
            self::ROLE_VENDOR => __('Vendor', 'auth-system'),
        );
    }
    
    /**
     * Get roles available for registration
     */
    public static function get_registerable_roles() {
        $settings = Auth_Settings::get_settings();
        $allowed_roles = isset($settings['allowed_registration_roles']) 
            ? $settings['allowed_registration_roles'] 
            : array('customer', 'seller', 'vendor');
        
        $all_roles = self::get_custom_roles();
        $all_roles['customer'] = __('Customer', 'auth-system');
        
        return array_intersect_key($all_roles, array_flip($allowed_roles));
    }
    
    /**
     * Check if role is valid for registration
     */
    public static function is_registerable_role($role) {
        // Allow customer role
        if ($role === 'customer') {
            return true;
        }
        
        // Allow seller role (Dokan vendor)
        if ($role === 'seller' || $role === 'vendor') {
            return true;
        }
        
        // Check custom roles
        $registerable = self::get_registerable_roles();
        return array_key_exists($role, $registerable);
    }
    
    /**
     * Check if role is vendor
     */
    public static function is_vendor_role($role) {
        // Check for Dokan seller role and variants
        return in_array($role, array('seller', 'vendor_admin', 'vendor_staff'));
    }
    
    /**
     * Check if user is vendor (checks all roles)
     */
    public static function user_is_vendor($user) {
        if (!$user || !isset($user->roles) || empty($user->roles)) {
            return false;
        }
        foreach ($user->roles as $role) {
            if (self::is_vendor_role($role)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if Dokan is active
     */
    public static function is_dokan_active() {
        return class_exists('WeDevs_Dokan');
    }
    
    /**
     * Require Dokan for vendor functionality
     */
    public static function require_dokan() {
        if (!self::is_dokan_active()) {
            return new WP_Error(
                'dokan_required',
                __('Dokan plugin is required for vendor functionality', 'auth-system')
            );
        }
        return true;
    }
    
    /**
     * Filter editable roles
     */
    public static function filter_editable_roles($roles) {
        // Implement role-based filtering if needed
        return $roles;
    }
    
    /**
     * Check if user has capability
     */
    public static function user_can($user, $capability) {
        if (!$user || is_wp_error($user)) {
            return false;
        }
        
        return user_can($user->ID, $capability);
    }
    
    /**
     * Get role capabilities
     */
    public static function get_role_capabilities($role_slug) {
        $role = get_role($role_slug);
        
        if (!$role) {
            return array();
        }
        
        return $role->capabilities;
    }
    
    /**
     * Assign role to user
     */
    public static function assign_role($user_id, $role) {
        $user = get_user_by('ID', $user_id);
        
        if (!$user) {
            return false;
        }
        
        // Remove all roles first
        foreach ($user->roles as $existing_role) {
            $user->remove_role($existing_role);
        }
        
        // Assign new role
        $user->add_role($role);
        
        return true;
    }
}
