<?php
/**
 * AJAX Callbacks for Strategicli Family Tasks.
 *
 * @package StrategicliFamilyTasks
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles all AJAX requests for the Strategicli Family Tasks plugin.
 */
class Strategicli_Family_Tasks_Ajax {

    /**
     * Constructor.
     */
    public function __construct() {
        // AJAX hook for both logged-in and logged-out users (if applicable)
        add_action( 'wp_ajax_sft_add_task', array( $this, 'sft_add_task' ) );
        add_action( 'wp_ajax_nopriv_sft_add_task', array( $this, 'sft_add_task' ) );

        add_action( 'wp_ajax_sft_update_task', array( $this, 'sft_update_task' ) );
        add_action( 'wp_ajax_nopriv_sft_update_task', array( $this, 'sft_update_task' ) );

        add_action( 'wp_ajax_sft_toggle_task_completion', array( $this, 'sft_toggle_task_completion' ) );
        add_action( 'wp_ajax_nopriv_sft_toggle_task_completion', array( $this, 'sft_toggle_task_completion' ) );

        add_action( 'wp_ajax_sft_delete_task', array( $this, 'sft_delete_task' ) );
        add_action( 'wp_ajax_nopriv_sft_delete_task', array( $this, 'sft_delete_task' ) );

        add_action( 'wp_ajax_sft_refresh_tasks_list', array( $this, 'sft_refresh_tasks_list' ) );
        add_action( 'wp_ajax_nopriv_sft_refresh_tasks_list', array( $this, 'sft_refresh_tasks_list' ) );
    }

    /**
     * Common method to check permissions and nonce.
     *
     * @return bool True if authorized, false otherwise (and sends error).
     */
    private function check_auth() {
        if ( ! current_user_can( 'edit_posts' ) ) { // Or a custom capability like 'manage_sft_tasks'
            wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'strategicli-family-tasks' ) ), 403 );
            return false;
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'sft_ajax_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Nonce verification failed. Please refresh the page and try again.', 'strategicli-family-tasks' ) ), 403 );
            return false;
        }
        return true;
    }

    /**
     * AJAX handler to add a new task.
     */
    public function sft_add_task() {
        if ( ! $this->check_auth() ) {
            return;
        }

        $title      = isset( $_POST['task_title'] ) ? sanitize_text_field( wp_unslash( $_POST['task_title'] ) ) : '';
        $category   = isset( $_POST['task_category'] ) ? absint( wp_unslash( $_POST['task_category'] ) ) : 0;
        $priority   = isset( $_POST['task_priority'] ) ? sanitize_text_field( wp_unslash( $_POST['task_priority'] ) ) : 'low';
        $due_date   = isset( $_POST['task_due_date'] ) ? sanitize_text_field( wp_unslash( $_POST['task_due_date'] ) ) : '';
        $completed  = isset( $_POST['task_completed'] ) ? sanitize_text_field( wp_unslash( $_POST['task_completed'] ) ) : '0';

        if ( empty( $title ) ) {
            wp_send_json_error( array( 'message' => __( 'Task title cannot be empty.', 'strategicli-family-tasks' ) ) );
        }

        $post_args = array(
            'post_title'   => $title,
            'post_status'  => 'publish',
            'post_type'    => 'sft_task',
        );

        $task_id = wp_insert_post( $post_args );

        if ( is_wp_error( $task_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Failed to add task.', 'strategicli-family-tasks' ) . ' ' . $task_id->get_error_message() ) );
        }

        // Save meta data
        update_post_meta( $task_id, '_sft_priority', $priority );
        update_post_meta( $task_id, '_sft_due_date', $due_date );
        update_post_meta( $task_id, '_sft_completed', $completed );

        // Set category
        if ( $category > 0 ) {
            wp_set_object_terms( $task_id, array( $category ), 'sft_category' );
        }

        wp_send_json_success( array( 'message' => __( 'Task added successfully!', 'strategicli-family-tasks' ), 'task_id' => $task_id ) );
    }

    /**
     * AJAX handler to update an existing task.
     */
    public function sft_update_task() {
        if ( ! $this->check_auth() ) {
            return;
        }

        $task_id    = isset( $_POST['task_id'] ) ? absint( wp_unslash( $_POST['task_id'] ) ) : 0;
        $title      = isset( $_POST['task_title'] ) ? sanitize_text_field( wp_unslash( $_POST['task_title'] ) ) : '';
        $category   = isset( $_POST['task_category'] ) ? absint( wp_unslash( $_POST['task_category'] ) ) : 0;
        $priority   = isset( $_POST['task_priority'] ) ? sanitize_text_field( wp_unslash( $_POST['task_priority'] ) ) : 'low';
        $due_date   = isset( $_POST['task_due_date'] ) ? sanitize_text_field( wp_unslash( $_POST['task_due_date'] ) ) : '';
        $completed  = isset( $_POST['task_completed'] ) ? sanitize_text_field( wp_unslash( $_POST['task_completed'] ) ) : '0';

        if ( empty( $task_id ) || empty( $title ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid task ID or title.', 'strategicli-family-tasks' ) ) );
        }

        $post_args = array(
            'ID'           => $task_id,
            'post_title'   => $title,
            'post_status'  => 'publish', // Ensure it remains published
            'post_type'    => 'sft_task',
        );

        $updated_id = wp_update_post( $post_args );

        if ( is_wp_error( $updated_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Failed to update task.', 'strategicli-family-tasks' ) . ' ' . $updated_id->get_error_message() ) );
        }

        // Update meta data
        update_post_meta( $task_id, '_sft_priority', $priority );
        update_post_meta( $task_id, '_sft_due_date', $due_date );
        update_post_meta( $task_id, '_sft_completed', $completed );

        // Update category (wp_set_object_terms will replace existing terms)
        wp_set_object_terms( $task_id, array( $category ), 'sft_category' );


        wp_send_json_success( array( 'message' => __( 'Task updated successfully!', 'strategicli-family-tasks' ), 'task_id' => $task_id ) );
    }

    /**
     * AJAX handler to toggle task completion status.
     */
    public function sft_toggle_task_completion() {
        if ( ! $this->check_auth() ) {
            return;
        }

        $task_id      = isset( $_POST['task_id'] ) ? absint( wp_unslash( $_POST['task_id'] ) ) : 0;
        $is_completed = isset( $_POST['is_completed'] ) ? sanitize_text_field( wp_unslash( $_POST['is_completed'] ) ) : '0';

        if ( empty( $task_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid task ID.', 'strategicli-family-tasks' ) ) );
        }

        update_post_meta( $task_id, '_sft_completed', $is_completed );

        wp_send_json_success( array( 'message' => __( 'Task completion status updated!', 'strategicli-family-tasks' ) ) );
    }

    /**
     * AJAX handler to delete a task.
     */
    public function sft_delete_task() {
        if ( ! $this->check_auth() ) {
            return;
        }

        $task_id = isset( $_POST['task_id'] ) ? absint( wp_unslash( $_POST['task_id'] ) ) : 0;

        if ( empty( $task_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid task ID.', 'strategicli-family-tasks' ) ) );
        }

        $deleted = wp_delete_post( $task_id, true ); // true for force delete

        if ( false === $deleted ) {
            wp_send_json_error( array( 'message' => __( 'Failed to delete task.', 'strategicli-family-tasks' ) ) );
        }

        wp_send_json_success( array( 'message' => __( 'Task deleted successfully!', 'strategicli-family-tasks' ) ) );
    }

    /**
     * AJAX handler to refresh the task list HTML.
     * This now calls the dedicated method to get only the inner content.
     */
    public function sft_refresh_tasks_list() {
        if ( ! $this->check_auth() ) {
            return;
        }

        $shortcode_atts_json = isset( $_POST['shortcode_atts'] ) ? wp_unslash( $_POST['shortcode_atts'] ) : '{}';
        $shortcode_atts      = json_decode( $shortcode_atts_json, true );

        if ( ! is_array( $shortcode_atts ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid shortcode attributes.', 'strategicli-family-tasks' ) ) );
        }

        // Initialize the tasks class to access its rendering methods
        $tasks_instance = new Strategicli_Family_Tasks_Tasks();

        // Call the new method to get only the inner HTML of the shortcode
        $html = $tasks_instance->render_task_list_content( $shortcode_atts );

        wp_send_json_success( array( 'html' => $html ) );
    }
}