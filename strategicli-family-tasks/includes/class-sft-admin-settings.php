<?php
/**
 * Admin Settings Page for Strategicli Family Tasks.
 *
 * @package StrategicliFamilyTasks
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the creation and display of the plugin's admin settings page.
 */
class Strategicli_Family_Tasks_Admin_Settings {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu_page' ) );
    }

    /**
     * Add the submenu page under the 'Tasks' custom post type menu.
     */
    public function add_admin_menu_page() {
        add_submenu_page(
            'edit.php?post_type=sft_task',                        // Parent slug: This is the slug for the 'Tasks' CPT menu
            __( 'Family Tasks Settings', 'strategicli-family-tasks' ), // Page title (visible in browser tab)
            __( 'Settings & Instructions', 'strategicli-family-tasks' ), // Menu title (what appears in the admin menu)
            'manage_options',                                     // Capability required
            'sft-settings',                                       // Unique menu slug for this page
            array( $this, 'render_settings_page' )                // Callback function to render the page content
        );
    }

    /**
     * Render the content of the settings page.
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Strategicli Family Tasks Settings & Instructions', 'strategicli-family-tasks' ); ?></h1>
            <p><?php esc_html_e( 'Welcome to the Strategicli Family Tasks plugin! This page provides essential instructions and shortcode options to help you display and manage your family tasks effectively.', 'strategicli-family-tasks' ); ?></p>

            <hr>

            <h2><?php esc_html_e( 'How to Use the Shortcode', 'strategicli-family-tasks' ); ?></h2>
            <p><?php esc_html_e( 'To display the task list on any page or post, simply use the following shortcode:', 'strategicli-family-tasks' ); ?></p>
            <p><code>[sft_tasks]</code></p>
            <p><?php esc_html_e( 'You can customize the appearance and behavior of the task list using the following attributes:', 'strategicli-family-tasks' ); ?></p>

            <table class="wp-list-table widefat striped fixed">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Attribute', 'strategicli-family-tasks' ); ?></th>
                        <th><?php esc_html_e( 'Description', 'strategicli-family-tasks' ); ?></th>
                        <th><?php esc_html_e( 'Options/Default', 'strategicli-family-tasks' ); ?></th>
                        <th><?php esc_html_e( 'Example', 'strategicli-family-tasks' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>category</code></td>
                        <td><?php esc_html_e( 'Display tasks only from a specific category. Use the category slug (e.g., "chores"). If set, it overrides <code>group_by_category</code>.', 'strategicli-family-tasks' ); ?></td>
                        <td><?php esc_html_e( 'Category Slug (e.g., "chores")', 'strategicli-family-tasks' ); ?><br>Default: <?php esc_html_e( 'All categories', 'strategicli-family-tasks' ); ?></td>
                        <td><code>[sft_tasks category="kitchen-chores"]</code></td>
                    </tr>
                    <tr>
                        <td><code>group_by_category</code></td>
                        <td><?php esc_html_e( 'Organize tasks into separate lists under their respective categories.', 'strategicli-family-tasks' ); ?></td>
                        <td><code>"true"</code>, <code>"false"</code><br>Default: <code>"true"</code></td>
                        <td><code>[sft_tasks group_by_category="false"]</code></td>
                    </tr>
                    <tr>
                        <td><code>hide_empty_categories</code></td>
                        <td><?php esc_html_e( 'If grouping by category, this will hide the category header if it has no tasks.', 'strategicli-family-tasks' ); ?></td>
                        <td><code>"true"</code>, <code>"false"</code><br>Default: <code>"false"</code></td>
                        <td><code>[sft_tasks hide_empty_categories="true"]</code></td>
                    </tr>
                    <tr>
                        <td><code>show_headers</code></td>
                        <td><?php esc_html_e( 'Display a header for each category when grouping is enabled.', 'strategicli-family-tasks' ); ?></td>
                        <td><code>"true"</code>, <code>"false"</code><br>Default: <code>"true"</code></td>
                        <td><code>[sft_tasks group_by_category="true" show_headers="false"]</code></td>
                    </tr>
                    <tr>
                        <td><code>show_icons</code></td>
                        <td><?php esc_html_e( 'Show the category icon (set in Tasks > Categories) next to each task and category header.', 'strategicli-family-tasks' ); ?></td>
                        <td><code>"true"</code>, <code>"false"</code><br>Default: <code>"true"</code></td>
                        <td><code>[sft_tasks show_icons="false"]</code></td>
                    </tr>
                    <tr>
                        <td><code>show_completed</code></td>
                        <td><?php esc_html_e( 'Include tasks that have been marked as completed in the list.', 'strategicli-family-tasks' ); ?></td>
                        <td><code>"true"</code>, <code>"false"</code><br>Default: <code>"false"</code></td>
                        <td><code>[sft_tasks show_completed="true"]</code></td>
                    </tr>
                    <tr>
                        <td><code>show_due_dates</code></td>
                        <td><?php esc_html_e( 'Display the due date for each task.', 'strategicli-family-tasks' ); ?></td>
                        <td><code>"true"</code>, <code>"false"</code><br>Default: <code>"true"</code></td>
                        <td><code>[sft_tasks show_due_dates="false"]</code></td>
                    </tr>
                    <tr>
                        <td><code>theme</code></td>
                        <td><?php esc_html_e( 'Choose between a light or dark visual theme for the task list.', 'strategicli-family-tasks' ); ?></td>
                        <td><code>"light"</code>, <code>"dark"</code><br>Default: <code>"light"</code></td>
                        <td><code>[sft_tasks theme="dark"]</code></td>
                    </tr>
                </tbody>
            </table>

            <hr>

            <h2><?php esc_html_e( 'Managing Tasks and Categories', 'strategicli-family-tasks' ); ?></h2>
            <h3><?php esc_html_e( 'Tasks', 'strategicli-family-tasks' ); ?></h3>
            <p><?php esc_html_e( 'You can manage all your tasks from the "Tasks" menu item in the WordPress admin sidebar. Here you can add new tasks, edit existing ones, and set their title, category, priority, due date, and completion status.', 'strategicli-family-tasks' ); ?></p>
            <p><?php esc_html_e( 'On the frontend, users with sufficient permissions (e.g., Administrator, Editor) can also quickly add new tasks, mark tasks as complete, delete tasks, and click on a task title to open an edit modal.', 'strategicli-family-tasks' ); ?></p>

            <h3><?php esc_html_e( 'Categories', 'strategicli-family-tasks' ); ?></h3>
            <p><?php esc_html_e( 'Organize your tasks by creating categories under "Tasks > Categories". Each category can also have a "Dashicon" associated with it for visual identification on the frontend.', 'strategicli-family-tasks' ); ?></p>
            <p><?php esc_html_e( 'To select a Dashicon, visit the official WordPress Dashicons website (developer.wordpress.org/resource/dashicons/), find an icon you like, and copy its full class name (e.g., <code>dashicons-star-filled</code>) into the "Category Icon" field.', 'strategicli-family-tasks' ); ?></p>

            <hr>

            <p><?php esc_html_e( 'If you have any questions or need further assistance, please refer to the plugin documentation or contact support.', 'strategicli-family-tasks' ); ?></p>

        </div>
        <?php
    }
}
