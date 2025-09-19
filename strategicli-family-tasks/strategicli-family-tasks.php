<?php
/**
 * Plugin Name: Strategicli Family Tasks
 * Plugin URI:  https://strategicli.com/
 * Description: A custom WordPress plugin for managing family tasks with categories, priorities, due dates, and frontend display via shortcode.
 * Version:     1.0.0
 * Author:      Brandon Collins
 * Author URI:  https://strategicli.com/
 * Text Domain: strategicli-family-tasks
 * Domain Path: /languages
 *
 * @package StrategicliFamilyTasks
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants.
if ( ! defined( 'SFT_VERSION' ) ) {
    define( 'SFT_VERSION', '1.0.0' );
}
if ( ! defined( 'SFT_PATH' ) ) {
    define( 'SFT_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'SFT_URL' ) ) {
    define( 'SFT_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * Require core plugin classes.
 * These files contain the main logic for custom post types, AJAX,
 * frontend display, and admin settings.
 */
require_once SFT_PATH . 'includes/class-sft-cpt.php';
require_once SFT_PATH . 'includes/class-sft-ajax.php';
require_once SFT_PATH . 'includes/class-sft-tasks.php';
require_once SFT_PATH . 'includes/class-sft-admin-settings.php'; // Include for the new admin settings page

/**
 * The code that runs during plugin activation.
 * This hook is used to perform setup tasks like flushing rewrite rules
 * to ensure custom post types and taxonomies are registered correctly.
 */
function activate_strategicli_family_tasks() {
    // Instantiate the CPT class to ensure post types and taxonomies are registered
    // before flushing rewrite rules.
    $cpt = new Strategicli_Family_Tasks_CPT();
    // FINAL CORRECTION: Using the actual method name from class-sft-cpt.php
    $cpt->register_custom_post_type_and_taxonomy(); // This is the definitive correct method name
    flush_rewrite_rules(); // Crucial for custom post types/taxonomies URLs
}
register_activation_hook( __FILE__, 'activate_strategicli_family_tasks' );

/**
 * The code that runs during plugin deactivation.
 * This hook is used to clean up or reset things when the plugin is deactivated.
 * Flushing rewrite rules here ensures WordPress removes our custom rewrite rules.
 */
function deactivate_strategicli_family_tasks() {
    flush_rewrite_rules(); // Clean up rewrite rules on deactivation
}
register_deactivation_hook( __FILE__, 'deactivate_strategicli_family_tasks' );


/**
 * Begins execution of the plugin.
 *
 * All primary plugin functionalities are encapsulated within classes.
 * This function instantiates those classes, hooking them into WordPress
 * actions and filters as defined in their constructors.
 */
function strategicli_family_tasks_init() {
    new Strategicli_Family_Tasks_CPT();
    new Strategicli_Family_Tasks_AJAX();
    new Strategicli_Family_Tasks_Tasks();
    new Strategicli_Family_Tasks_Admin_Settings(); // Instantiate the admin settings class
}
add_action( 'plugins_loaded', 'strategicli_family_tasks_init' );