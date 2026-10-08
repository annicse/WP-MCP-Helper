<?php
/**
 * Plugin Name:       WP MCP Helper
 * Description:       Registers AI content management and SEO tools for use with the MCP Adapter plugin.
 * Version:           1.0.0
 * Requires PHP:      8.0
 * Requires at least: 6.2
 * Author:            Imrul Hasan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-mcp-helper
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WP_MCP_HELPER_VERSION', '1.0.0' );
define( 'WP_MCP_HELPER_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_MCP_HELPER_URL', plugin_dir_url( __FILE__ ) );

// Polyfill to prevent fatal errors if the wp-abilities API plugin is not active
if ( ! function_exists( 'wp_register_ability' ) ) {
    function wp_register_ability( $slug, $args ) {}
}
if ( ! function_exists( 'wp_register_ability_category' ) ) {
    function wp_register_ability_category( $slug, $args ) {}
}

// Load admin settings & menus
require_once WP_MCP_HELPER_DIR . 'includes/admin/settings-page.php';
require_once WP_MCP_HELPER_DIR . 'includes/admin/connection-page.php';

add_action( 'admin_menu', 'wp_mcp_helper_add_menu' );

function wp_mcp_helper_add_menu() {
    add_menu_page(
        'WP MCP Helper',
        'WP MCP Helper',
        'manage_options',
        'wp-mcp-helper',
        'wp_mcp_helper_settings_page',
        'dashicons-admin-generic',
        80
    );

    add_submenu_page(
        'wp-mcp-helper',
        __( 'Settings', 'wp-mcp-helper' ),
        __( 'Settings', 'wp-mcp-helper' ),
        'manage_options',
        'wp-mcp-helper',
        'wp_mcp_helper_settings_page'
    );

    add_submenu_page(
        'wp-mcp-helper',
        __( 'Config Files', 'wp-mcp-helper' ),
        __( 'Config Files', 'wp-mcp-helper' ),
        'manage_options',
        'wp-mcp-helper-connection',
        'wp_mcp_helper_connection_page'
    );
}

add_action( 'admin_init', 'wp_mcp_helper_register_settings' );

/** Load all ability modules. */
function wp_mcp_helper_load_abilities(): void {
    $abilities_dir = WP_MCP_HELPER_DIR . 'includes/abilities/';
    $files = glob( $abilities_dir . '*.php' );
    if ( is_array( $files ) ) {
        foreach ( $files as $file ) {
            require_once $file;
        }
    }
}

// Load ability callbacks and wp_register_ability() registrations
add_action( 'plugins_loaded', 'wp_mcp_helper_load_abilities', 10 );
require_once WP_MCP_HELPER_DIR . 'includes/register-abilities.php';

// Register the capability category for wp-abilities API compatibility
add_action( 'wp_abilities_api_categories_init', 'wp_mcp_helper_register_category' );

function wp_mcp_helper_register_category(): void {
    wp_register_ability_category(
        'ai-content-tools',
        array(
            'label'       => __( 'AI Content Tools', 'wp-mcp-helper' ),
            'description' => __( 'Abilities for creating and reading content and SEO data.', 'wp-mcp-helper' ),
        )
    );
}

/**
 * Common permission callback — all registered abilities require edit_posts capability.
 */
function wp_mcp_helper_check_edit_posts_permission( array $input = array() ): bool {
    return current_user_can( 'edit_posts' );
}
