<?php
/**
 * Custom Post Type and Taxonomy Registration for Strategicli Family Tasks.
 *
 * @package StrategicliFamilyTasks
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the registration of the 'sft_task' custom post type
 * and 'sft_category' custom taxonomy, along with their meta fields.
 */
class Strategicli_Family_Tasks_CPT {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'init', array( $this, 'register_custom_post_type_and_taxonomy' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_task_meta_boxes' ) );
        add_action( 'save_post_sft_task', array( $this, 'save_task_meta_data' ) );

        // Add custom fields to sft_category taxonomy
        add_action( 'sft_category_add_form_fields', array( $this, 'add_sft_category_fields' ) );
        add_action( 'sft_category_edit_form_fields', array( $this, 'edit_sft_category_fields' ), 10, 2 );
        add_action( 'created_sft_category', array( $this, 'save_sft_category_fields' ) );
        add_action( 'edited_sft_category', array( $this, 'save_sft_category_fields' ) );
    }

    /**
     * Register the 'sft_task' custom post type and 'sft_category' taxonomy.
     */
    public function register_custom_post_type_and_taxonomy() {
        /**
         * Register Custom Post Type: Task
         */
        $labels = array(
            'name'                  => _x( 'Family Tasks', 'Post Type General Name', 'strategicli-family-tasks' ),
            'singular_name'         => _x( 'Task', 'Post Type Singular Name', 'strategicli-family-tasks' ),
            'menu_name'             => __( 'Family Tasks', 'strategicli-family-tasks' ),
            'name_admin_bar'        => __( 'Task', 'strategicli-family-tasks' ),
            'archives'              => __( 'Task Archives', 'strategicli-family-tasks' ),
            'attributes'            => __( 'Task Attributes', 'strategicli-family-tasks' ),
            'parent_item_colon'     => __( 'Parent Task:', 'strategicli-family-tasks' ),
            'all_items'             => __( 'All Tasks', 'strategicli-family-tasks' ),
            'add_new_item'          => __( 'Add New Task', 'strategicli-family-tasks' ),
            'add_new'               => __( 'Add New', 'strategicli-family-tasks' ),
            'new_item'              => __( 'New Task', 'strategicli-family-tasks' ),
            'edit_item'             => __( 'Edit Task', 'strategicli-family-tasks' ),
            'update_item'           => __( 'Update Task', 'strategicli-family-tasks' ),
            'view_item'             => __( 'View Task', 'strategicli-family-tasks' ),
            'view_items'            => __( 'View Tasks', 'strategicli-family-tasks' ),
            'search_items'          => __( 'Search Task', 'strategicli-family-tasks' ),
            'not_found'             => __( 'Not found', 'strategicli-family-tasks' ),
            'not_found_in_trash'    => __( 'Not found in Trash', 'strategicli-family-tasks' ),
            'featured_image'        => __( 'Featured Image', 'strategicli-family-tasks' ),
            'set_featured_image'    => __( 'Set featured image', 'strategicli-family-tasks' ),
            'remove_featured_image' => __( 'Remove featured image', 'strategicli-family-tasks' ),
            'use_featured_image'    => __( 'Use as featured image', 'strategicli-family-tasks' ),
            'insert_into_item'      => __( 'Insert into task', 'strategicli-family-tasks' ),
            'uploaded_to_this_item' => __( 'Uploaded to this task', 'strategicli-family-tasks' ),
            'items_list'            => __( 'Tasks list', 'strategicli-family-tasks' ),
            'items_list_navigation' => __( 'Tasks list navigation', 'strategicli-family-tasks' ),
            'filter_items_list'     => __( 'Filter tasks list', 'strategicli-family-tasks' ),
        );
        $args = array(
            'label'                 => __( 'Task', 'strategicli-family-tasks' ),
            'description'           => __( 'Family tasks for everyone', 'strategicli-family-tasks' ),
            'labels'                => $labels,
            'supports'              => array( 'title', 'editor' ), // Only title and content editor needed for now
            'taxonomies'            => array( 'sft_category' ), // Associate with our custom taxonomy
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 5, // Below Posts
            'menu_icon'             => 'dashicons-clipboard', // Custom icon
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => true,
            'can_export'            => true,
            'has_archive'           => false, // No public archive page needed
            'exclude_from_search'   => true, // Exclude from front-end search results
            'publicly_queryable'    => true, // Still accessible by URL if needed
            'capability_type'       => 'post',
            'show_in_rest'          => true, // Enable for Gutenberg/REST API
        );
        register_post_type( 'sft_task', $args );

        /**
         * Register Custom Taxonomy: Task Category
         */
        $labels = array(
            'name'                       => _x( 'Categories', 'Taxonomy General Name', 'strategicli-family-tasks' ),
            'singular_name'              => _x( 'Category', 'Taxonomy Singular Name', 'strategicli-family-tasks' ),
            'menu_name'                  => __( 'Categories', 'strategicli-family-tasks' ),
            'all_items'                  => __( 'All Categories', 'strategicli-family-tasks' ),
            'parent_item'                => __( 'Parent Category', 'strategicli-family-tasks' ),
            'parent_item_colon'          => __( 'Parent Category:', 'strategicli-family-tasks' ),
            'new_item_name'              => __( 'New Category Name', 'strategicli-family-tasks' ),
            'add_new_item'               => __( 'Add New Category', 'strategicli-family-tasks' ),
            'edit_item'                  => __( 'Edit Category', 'strategicli-family-tasks' ),
            'update_item'                => __( 'Update Category', 'strategicli-family-tasks' ),
            'view_item'                  => __( 'View Category', 'strategicli-family-tasks' ),
            'separate_items_with_commas' => __( 'Separate categories with commas', 'strategicli-family-tasks' ),
            'add_or_remove_items'        => __( 'Add or remove categories', 'strategicli-family-tasks' ),
            'choose_from_most_used'      => __( 'Choose from the most used', 'strategicli-family-tasks' ),
            'popular_items'              => __( 'Popular Categories', 'strategicli-family-tasks' ),
            'search_items'               => __( 'Search Categories', 'strategicli-family-tasks' ),
            'not_found'                  => __( 'Not Found', 'strategicli-family-tasks' ),
            'no_terms'                   => __( 'No categories', 'strategicli-family-tasks' ),
            'items_list'                 => __( 'Categories list', 'strategicli-family-tasks' ),
            'items_list_navigation'      => __( 'Categories list navigation', 'strategicli-family-tasks' ),
        );
        $args = array(
            'labels'                     => $labels,
            'hierarchical'               => true, // Categories have a parent-child relationship
            'public'                     => true,
            'show_ui'                    => true,
            'show_admin_column'          => true, // Display category column in task list
            'show_in_nav_menus'          => true,
            'show_tagcloud'              => false, // No tag cloud needed
            'show_in_rest'               => true, // Enable for Gutenberg/REST API
        );
        register_taxonomy( 'sft_category', array( 'sft_task' ), $args );
    }

    /**
     * Add custom meta boxes for 'sft_task' post type.
     */
    public function add_task_meta_boxes() {
        add_meta_box(
            'sft_task_details',            // Unique ID
            __( 'Task Details', 'strategicli-family-tasks' ), // Title
            array( $this, 'render_task_details_meta_box' ), // Callback function
            'sft_task',                    // Post type to display on
            'normal',                      // Context (e.g., 'normal', 'side')
            'high'                         // Priority
        );
    }

    /**
     * Render the content of the 'Task Details' meta box.
     *
     * @param WP_Post $post The post object.
     */
    public function render_task_details_meta_box( $post ) {
        // Add a nonce field so we can check for it later.
        wp_nonce_field( 'sft_save_task_meta_data', 'sft_task_meta_nonce' );

        // Get current meta values
        $due_date     = get_post_meta( $post->ID, '_sft_due_date', true );
        $priority     = get_post_meta( $post->ID, '_sft_priority', true );
        $is_completed = get_post_meta( $post->ID, '_sft_completed', true );
        ?>
        <p>
            <label for="sft_due_date"><?php esc_html_e( 'Due Date:', 'strategicli-family-tasks' ); ?></label><br>
            <input type="date" id="sft_due_date" name="sft_due_date" value="<?php echo esc_attr( $due_date ); ?>" class="components-text-control__input">
        </p>
        <p>
            <label for="sft_priority"><?php esc_html_e( 'Priority:', 'strategicli-family-tasks' ); ?></label><br>
            <select id="sft_priority" name="sft_priority" class="components-select-control__input">
                <option value="low" <?php selected( $priority, 'low' ); ?>><?php esc_html_e( 'Low', 'strategicli-family-tasks' ); ?></option>
                <option value="medium" <?php selected( $priority, 'medium' ); ?>><?php esc_html_e( 'Medium', 'strategicli-family-tasks' ); ?></option>
                <option value="high" <?php selected( $priority, 'high' ); ?>><?php esc_html_e( 'High', 'strategicli-family-tasks' ); ?></option>
            </select>
        </p>
        <p>
            <input type="checkbox" id="sft_completed" name="sft_completed" value="1" <?php checked( $is_completed, '1' ); ?>>
            <label for="sft_completed"><?php esc_html_e( 'Mark as Completed', 'strategicli-family-tasks' ); ?></label>
        </p>
        <?php
    }

    /**
     * Save meta data when the 'sft_task' post is saved.
     *
     * @param int $post_id The ID of the post being saved.
     */
    public function save_task_meta_data( $post_id ) {
        // Check if our nonce is set.
        if ( ! isset( $_POST['sft_task_meta_nonce'] ) ) {
            return;
        }

        // Verify that the nonce is valid.
        if ( ! wp_verify_nonce( $_POST['sft_task_meta_nonce'], 'sft_save_task_meta_data' ) ) {
            return;
        }

        // If this is an autosave, our form has not been submitted, so we don't want to do anything.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check the user's permissions.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Sanitize and save 'Due Date'
        if ( isset( $_POST['sft_due_date'] ) ) {
            $new_due_date = sanitize_text_field( $_POST['sft_due_date'] );
            update_post_meta( $post_id, '_sft_due_date', $new_due_date );
        } else {
            delete_post_meta( $post_id, '_sft_due_date' ); // Clear if not set
        }

        // Sanitize and save 'Priority'
        if ( isset( $_POST['sft_priority'] ) && in_array( $_POST['sft_priority'], array( 'low', 'medium', 'high' ) ) ) {
            update_post_meta( $post_id, '_sft_priority', sanitize_text_field( $_POST['sft_priority'] ) );
        } else {
            // Default to 'low' if not set or invalid
            update_post_meta( $post_id, '_sft_priority', 'low' );
        }

        // Save 'Completed' status
        $is_completed = isset( $_POST['sft_completed'] ) ? '1' : '0';
        update_post_meta( $post_id, '_sft_completed', $is_completed );
    }

    /**
     * Add fields to the add new sft_category form.
     *
     * @param WP_Term $term The term object (not used here for add form).
     */
    public function add_sft_category_fields( $taxonomy ) {
        ?>
        <div class="form-field term-icon-wrap">
            <label for="sft_category_icon"><?php esc_html_e( 'Category Icon (Dashicon)', 'strategicli-family-tasks' ); ?></label>
            <input type="text" name="sft_category_icon" id="sft_category_icon" value="" />
            <p class="description">
                <?php esc_html_e( 'Enter the full Dashicon class (e.g., dashicons-star-filled).', 'strategicli-family-tasks' ); ?>
                <a href="https://developer.wordpress.org/resource/dashicons/" target="_blank"><?php esc_html_e( 'Find Dashicons here', 'strategicli-family-tasks' ); ?></a>.
            </p>
            <span id="sft-icon-preview" class="dashicons" style="font-size: 30px; line-height: 1; vertical-align: middle; margin-left: 5px; display: none;"></span>
            <button type="button" class="button" id="sft-remove-icon-button" style="margin-left: 10px;"><?php esc_html_e( 'Clear Icon', 'strategicli-family-tasks' ); ?></button>
        </div>
        <?php
    }

    /**
     * Add fields to the edit sft_category form.
     *
     * @param WP_Term  $term The term object.
     * @param string   $taxonomy The taxonomy slug.
     */
    public function edit_sft_category_fields( $term, $taxonomy ) {
        $icon_class = get_term_meta( $term->term_id, 'sft_category_icon', true );
        ?>
        <tr class="form-field term-icon-wrap">
            <th scope="row"><label for="sft_category_icon"><?php esc_html_e( 'Category Icon (Dashicon)', 'strategicli-family-tasks' ); ?></label></th>
            <td>
                <input type="text" name="sft_category_icon" id="sft_category_icon" value="<?php echo esc_attr( $icon_class ); ?>" />
                <p class="description">
                    <?php esc_html_e( 'Enter the full Dashicon class (e.g., dashicons-star-filled).', 'strategicli-family-tasks' ); ?>
                    <a href="https://developer.wordpress.org/resource/dashicons/" target="_blank"><?php esc_html_e( 'Find Dashicons here', 'strategicli-family-tasks' ); ?></a>.
                </p>
                <span id="sft-icon-preview" class="dashicons <?php echo esc_attr( $icon_class ); ?>" style="font-size: 30px; line-height: 1; vertical-align: middle; margin-left: 5px; <?php echo empty( $icon_class ) ? 'display: none;' : ''; ?>"></span>
                <button type="button" class="button" id="sft-remove-icon-button" style="margin-left: 10px;"><?php esc_html_e( 'Clear Icon', 'strategicli-family-tasks' ); ?></button>
            </td>
        </tr>
        <?php
    }

    /**
     * Save custom fields for sft_category taxonomy.
     *
     * @param int $term_id The term ID.
     */
    public function save_sft_category_fields( $term_id ) {
        if ( isset( $_POST['sft_category_icon'] ) ) {
            update_term_meta( $term_id, 'sft_category_icon', sanitize_text_field( $_POST['sft_category_icon'] ) );
        }
    }
}
