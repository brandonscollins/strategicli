<?php
/**
 * Frontend Display and Shortcode Handler for Strategicli Family Tasks.
 *
 * @package StrategicliFamilyTasks
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the display of tasks on the frontend via shortcode.
 */
class Strategicli_Family_Tasks_Tasks {

    /**
     * Constructor.
     */
    public function __construct() {
        add_shortcode( 'sft_tasks', array( $this, 'render_tasks_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts_styles' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts_styles' ) ); // For Dashicon picker

        // Hook to output the task form modal in the footer (button is back in shortcode)
        add_action( 'wp_footer', array( $this, 'output_task_form_modal_html' ) );
    }

    /**
     * Enqueue frontend scripts and styles.
     */
    public function enqueue_scripts_styles() {
        // Enqueue Dashicons for frontend use (since we're using them for category icons)
        wp_enqueue_style( 'dashicons' );

        // Enqueue our custom frontend CSS
        wp_enqueue_style(
            'sft-frontend-style',
            SFT_URL . 'assets/css/sft-frontend.css',
            array(),
            SFT_VERSION,
            'all'
        );

        // Enqueue our custom frontend JavaScript
        wp_enqueue_script(
            'sft-tasks-script',
            SFT_URL . 'assets/js/sft-tasks.js',
            array( 'jquery' ), // Depends on jQuery for now
            SFT_VERSION,
            true // Load in footer
        );

        // Localize script with AJAX URL and nonce
        wp_localize_script(
            'sft-tasks-script',
            'sft_ajax_object',
            array(
                'ajax_url'              => admin_url( 'admin-ajax.php' ),
                'nonce'                 => wp_create_nonce( 'sft_ajax_nonce' ),
                'text_confirm_delete'   => __( 'Are you sure you want to delete this task?', 'strategicli-family-tasks' ),
                'current_user_can_edit' => current_user_can( 'edit_posts' ), // For enabling/disabling edit functionality
                'text_no_tasks_found'   => __( 'No tasks found. Add one above!', 'strategicli-family-tasks' ), // Generic message
                'shortcode_show_completed' => 'false', // Default assumption, JS should read it from shortcode for initial state
                'shortcode_show_icons'     => 'true', // Default assumption, JS should read it from shortcode for initial state
            )
        );
    }

    /**
     * Enqueue admin scripts and styles specifically for the Dashicon picker on taxonomy edit screens.
     */
    public function enqueue_admin_scripts_styles( $hook_suffix ) {
        if ( $hook_suffix === 'edit-tags.php' && isset( $_GET['taxonomy'] ) && $_GET['taxonomy'] === 'sft_category' ) {
            wp_enqueue_script(
                'sft-dashicon-picker-script',
                SFT_URL . 'assets/js/sft-admin.js', // This will handle the dashicon picker UI
                array( 'jquery' ),
                SFT_VERSION,
                true
            );
            wp_enqueue_style( 'dashicons' ); // Ensure Dashicons are loaded for the picker
        }
    }


    /**
     * Renders the [sft_tasks] shortcode.
     * This method renders the *outer wrapper* and calls the method for inner content.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function render_tasks_shortcode( $atts ) {
        // Parse shortcode attributes with defaults
        $atts = shortcode_atts(
            array(
                'category'              => '',    // slug of the category to display (e.g., 'chores', 'shopping')
                'group_by_category'     => 'true',  // 'true' or 'false'
                'show_headers'          => 'true',  // 'true' or 'false', only applies if group_by_category is 'true'
                'show_icons'            => 'true',  // 'true' or 'false'
                'show_completed'        => 'false', // 'true' or 'false'
                'show_due_dates'        => 'true',  // 'true' or 'false'
                'theme'                 => 'light', // 'light' or 'dark'
                'hide_empty_categories' => 'false', // 'true' or 'false'
            ),
            $atts,
            'sft_tasks'
        );

        $theme_class = ( $atts['theme'] === 'dark' ) ? 'sft-dark-mode' : 'sft-light-mode';

        ob_start(); // Start output buffering
        ?>
        <div class="sft-tasks-wrapper <?php echo esc_attr( $theme_class ); ?>" data-atts='<?php echo esc_attr( json_encode( $atts ) ); ?>'>
            <?php echo $this->get_shortcode_inner_content( $atts ); // Call new method to get inner content ?>
        </div>
        <?php
        return ob_get_clean(); // Return buffered HTML
    }

    /**
     * Renders just the list of tasks based on shortcode attributes.
     * This is designed to be called by the AJAX refresh handler.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output of the task list.
     */
    public function render_task_list_content( $atts ) {
        // Re-parse shortcode attributes
        $atts = shortcode_atts(
            array(
                'category'              => '',
                'group_by_category'     => 'true',
                'show_headers'          => 'true',
                'show_icons'            => 'true',
                'show_completed'        => 'false',
                'show_due_dates'        => 'true',
                'theme'                 => 'light',
                'hide_empty_categories' => 'false',
            ),
            $atts,
            'sft_tasks'
        );

        // Convert string 'true'/'false' to boolean
        $group_by_category     = filter_var( $atts['group_by_category'], FILTER_VALIDATE_BOOLEAN );
        $show_headers          = filter_var( $atts['show_headers'], FILTER_VALIDATE_BOOLEAN );
        $show_icons            = filter_var( $atts['show_icons'], FILTER_VALIDATE_BOOLEAN );
        $show_completed        = filter_var( $atts['show_completed'], FILTER_VALIDATE_BOOLEAN );
        $show_due_dates        = filter_var( $atts['show_due_dates'], FILTER_VALIDATE_BOOLEAN );
        $hide_empty_categories = filter_var( $atts['hide_empty_categories'], FILTER_VALIDATE_BOOLEAN );

        ob_start();

        // Get all categories if grouping or no specific category is requested
        $all_categories = get_terms( array(
            'taxonomy'   => 'sft_category',
            'hide_empty' => false,
        ) );

        // If a specific category is requested and exists, filter tasks by it
        $target_category = null;
        if ( ! empty( $atts['category'] ) ) {
            $target_category = get_term_by( 'slug', $atts['category'], 'sft_category' );
            if ( $target_category ) {
                $group_by_category = false; // Override grouping if showing single category
            }
        }

        if ( $group_by_category ) {
            $this->render_grouped_tasks( $all_categories, $show_headers, $show_icons, $show_completed, $show_due_dates, $hide_empty_categories );
        } else {
            $this->render_single_list_tasks( $show_icons, $show_completed, $show_due_dates, $target_category, $hide_empty_categories );
        }

        return ob_get_clean();
    }

    /**
     * Renders just the inner content of the shortcode wrapper (button and task list).
     * This method is called by the shortcode and by the AJAX handler.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output of inner content.
     */
    public function get_shortcode_inner_content( $atts ) {
        ob_start();
        ?>
        <button class="sft-add-task-button" title="<?php esc_attr_e( 'Add New Task', 'strategicli-family-tasks' ); ?>">
            <span class="dashicons dashicons-plus-alt"></span>
        </button>

        <div class="sft-tasks-list-container">
            <?php echo $this->render_task_list_content( $atts ); // Call the new, dedicated list renderer ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renders tasks grouped by category.
     *
     * @param array $categories All available categories.
     * @param bool  $show_headers Whether to display category headers.
     * @param bool  $show_icons Whether to display category icons next to tasks.
     * @param bool  $show_completed Whether to show completed tasks.
     * @param bool  $show_due_dates Whether to show due dates.
     * @param bool  $hide_empty_categories Whether to hide category headers if no tasks are present.
     */
    private function render_grouped_tasks( $categories, $show_headers, $show_icons, $show_completed, $show_due_dates, $hide_empty_categories ) {
        foreach ( $categories as $category ) {
            // NEW LOGIC: Check if category should be hidden due to being empty
            if ( $hide_empty_categories ) {
                $count_args = array(
                    'post_type'      => 'sft_task',
                    'posts_per_page' => 1, // We only need to know if at least one exists
                    'post_status'    => 'publish',
                    'tax_query'      => array(
                        array(
                            'taxonomy' => 'sft_category',
                            'field'    => 'term_id',
                            'terms'    => $category->term_id,
                        ),
                    ),
                    'fields'         => 'ids', // Optimize query to only return IDs
                );

                // If we're not showing completed tasks, filter the count query as well
                if ( ! $show_completed ) {
                    $count_args['meta_query'] = array(
                        array(
                            'key'     => '_sft_completed',
                            'value'   => '1',
                            'compare' => '!=', // Exclude completed tasks
                        ),
                    );
                }

                $count_query = new WP_Query( $count_args );
                if ( ! $count_query->have_posts() ) {
                    wp_reset_postdata(); // Important to reset post data if query was run
                    continue; // Skip this category if it's empty (or only has completed tasks not being shown)
                }
                wp_reset_postdata(); // Important to reset post data after running the query
            }

            $category_icon_class = get_term_meta( $category->term_id, 'sft_category_icon', true );
            $category_title = $category->name;

            if ( $show_headers ) : ?>
                <h3 class="sft-category-header">
                    <?php if ( $show_icons && ! empty( $category_icon_class ) ) : ?>
                        <span class="dashicons <?php echo esc_attr( $category_icon_class ); ?>"></span>
                    <?php endif; ?>
                    <?php echo esc_html( $category_title ); ?>
                </h3>
            <?php endif;

            $this->render_task_list_html( $show_icons, $show_completed, $show_due_dates, $category->term_id, $hide_empty_categories );
        }
    }

    /**
     * Renders tasks as a single flat list (either all or for a specific category).
     *
     * @param bool        $show_icons Whether to display category icons next to tasks.
     * @param bool        $show_completed Whether to show completed tasks.
     * @param bool        $show_due_dates Whether to show due dates.
     * @param object|null $category_obj Specific category object if filtering, null if all.
     * @param bool        $hide_empty_categories Whether to hide category headers if no tasks are present.
     * @return void
     */
    private function render_single_list_tasks( $show_icons, $show_completed, $show_due_dates, $category_obj = null, $hide_empty_categories = false ) { // Added new param
        $category_id = $category_obj ? $category_obj->term_id : 0; // 0 means all categories
        $this->render_task_list_html( $show_icons, $show_completed, $show_due_dates, $category_id, $hide_empty_categories );
    }

    /**
     * Fetches and renders the HTML for a list of tasks.
     *
     * @param bool     $show_icons Whether to display category icons next to tasks.
     * @param bool     $show_completed Whether to show completed tasks.
     * @param bool     $show_due_dates Whether to show due dates.
     * @param int|null $category_id Category ID to filter by, or 0 for all.
     * @param bool     $hide_empty_categories Whether to hide "no tasks" message based on category.
     * @return void
     */
    private function render_task_list_html( $show_icons, $show_completed, $show_due_dates, $category_id = null, $hide_empty_categories = false ) { // Added new param
        $args = array(
            'post_type'      => 'sft_task',
            'posts_per_page' => -1, // Get all tasks
            'post_status'    => 'publish',
            'meta_key'       => '_sft_completed', // Order by completed status
            'orderby'        => array(
                'meta_value' => 'ASC', // Uncompleted first
                'date'       => 'DESC', // Then by creation date (newest first)
            ),
        );

        if ( $category_id ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'sft_category',
                    'field'    => 'term_id',
                    'terms'    => $category_id,
                ),
            );
        }

        // Filter by completion status
        if ( ! $show_completed ) {
            $args['meta_query'] = array(
                array(
                    'key'     => '_sft_completed',
                    'value'   => '1',
                    'compare' => '!=', // Exclude completed tasks
                ),
            );
        }

        $tasks_query = new WP_Query( $args );

        if ( $tasks_query->have_posts() ) : ?>
            <ul class="sft-tasks-list" data-sft-category-id="<?php echo esc_attr( $category_id ); ?>">
                <?php while ( $tasks_query->have_posts() ) : $tasks_query->the_post();
                    $task_id      = get_the_ID();
                    $task_title   = get_the_title();
                    $due_date     = get_post_meta( $task_id, '_sft_due_date', true );
                    $priority     = get_post_meta( $task_id, '_sft_priority', true );
                    $is_completed = get_post_meta( $task_id, '_sft_completed', true ) === '1';

                    $task_classes = array( 'sft-task-item', 'sft-priority-' . esc_attr( $priority ) );
                    if ( $is_completed ) {
                        $task_classes[] = 'sft-completed';
                    }
                    $due_date_formatted = '';
                    $overdue_class = '';
                    if ( ! empty( $due_date ) ) {
                        $due_timestamp = strtotime( $due_date );
                        if ( $due_timestamp && $due_timestamp < current_time( 'timestamp' ) && ! $is_completed ) {
                            $overdue_class = 'sft-overdue'; // For styling overdue tasks
                        }
                        $due_date_formatted = date_i18n( get_option( 'date_format' ), $due_timestamp );
                    }

                    // Get category icon if show_icons is true and task has a category
                    $task_category_icon_class = '';
                    $first_category_id = 0; // Initialize
                    if ( $show_icons ) {
                        $task_categories = get_the_terms( $task_id, 'sft_category' );
                        if ( ! empty( $task_categories ) && ! is_wp_error( $task_categories ) ) {
                            $first_category = reset( $task_categories ); // Get the first category
                            $task_category_icon_class = get_term_meta( $first_category->term_id, 'sft_category_icon', true );
                            $first_category_id = $first_category->term_id;
                        }
                    }
                ?>
                    <li id="sft-task-<?php echo esc_attr( $task_id ); ?>"
                        class="<?php echo esc_attr( implode( ' ', $task_classes ) ); ?>"
                        data-task-id="<?php echo esc_attr( $task_id ); ?>"
                        data-task-title="<?php echo esc_attr( $task_title ); ?>"
                        data-task-due-date="<?php echo esc_attr( $due_date ); ?>"
                        data-task-priority="<?php echo esc_attr( $priority ); ?>"
                        data-task-completed="<?php echo esc_attr( $is_completed ? 'true' : 'false' ); ?>"
                        data-first-category-id="<?php echo esc_attr( $first_category_id ); ?>"
                    >
                        <div class="sft-task-checkbox-wrap">
                            <input type="checkbox" class="sft-task-completion-toggle" <?php checked( $is_completed ); ?> />
                        </div>
                        <div class="sft-task-content">
                            <?php if ( $show_icons && ! empty( $task_category_icon_class ) ) : ?>
                                <span class="dashicons <?php echo esc_attr( $task_category_icon_class ); ?> sft-task-icon"></span>
                            <?php endif; ?>
                            <span class="sft-task-title"><?php echo esc_html( $task_title ); ?></span>
                            <?php if ( $show_due_dates && ! empty( $due_date_formatted ) ) : ?>
                                <span class="sft-task-due-date <?php echo esc_attr( $overdue_class ); ?>">
                                    (<?php echo esc_html( $due_date_formatted ); ?>)
                                </span>
                            <?php endif; ?>
                            <span class="sft-task-priority sft-priority-text-<?php echo esc_attr( $priority ); ?>"></span>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else :
            // This message is only shown if a category is rendered but has no tasks (and hide_empty_categories is false)
            // Or if it's a single list showing all categories, and there are no tasks at all.
            if ( ! $hide_empty_categories && $category_id && $category_id !== 0 ) {
                $category_name = get_term( $category_id, 'sft_category' )->name;
                echo '<p class="sft-no-tasks-message">' . sprintf( esc_html__( 'No tasks found for "%s".', 'strategicli-family-tasks' ), esc_html( $category_name ) ) . '</p>';
            } else if ( ! $hide_empty_categories && ! $category_id ) { // for single list showing all categories, if no tasks exist
                echo '<p class="sft-no-tasks-message">' . esc_html__( 'No tasks found. Add one above!', 'strategicli-family-tasks' ) . '</p>';
            }
        endif;

        wp_reset_postdata(); // Restore original post data
    }

    /**
     * Outputs the task form modal HTML into the footer.
     * This ensures the modal is only present once per page.
     */
    public function output_task_form_modal_html() {
        // Only output if the sft_tasks shortcode is present on the page.
        global $posts;
        $has_shortcode = false;
        if ( $posts ) {
            foreach ( $posts as $post ) {
                if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'sft_tasks' ) ) {
                    $has_shortcode = true;
                    break;
                }
            }
        }

        if ( ! $has_shortcode ) {
            return;
        }

        // Fetch all categories to populate the dropdown in the modal
        $all_categories = get_terms( array(
            'taxonomy'   => 'sft_category',
            'hide_empty' => false,
        ) );
        ?>
        <div id="sft-task-form-modal" class="sft-modal sft-hide">
            <div class="sft-modal-content">
                <span class="sft-modal-close-button">&times;</span>
                <h3 id="sft-modal-title"><?php esc_html_e( 'Task Details', 'strategicli-family-tasks' ); ?></h3>
                <form class="sft-task-form">
                    <input type="hidden" name="task_id" id="sft-task-form-task-id" value="" />
                    <input type="hidden" name="action_type" id="sft-task-form-action-type" value="add" />

                    <div class="sft-form-group">
                        <label for="sft-task-form-title"><?php esc_html_e( 'Task Title', 'strategicli-family-tasks' ); ?></label>
                        <input type="text" name="task_title" id="sft-task-form-title" required />
                    </div>

                    <div class="sft-form-group">
                        <label for="sft-task-form-category"><?php esc_html_e( 'Category', 'strategicli-family-tasks' ); ?></label>
                        <select name="task_category" id="sft-task-form-category">
                            <option value=""><?php esc_html_e( 'No Category', 'strategicli-family-tasks' ); ?></option>
                            <?php foreach ( $all_categories as $category ) : ?>
                                <option value="<?php echo esc_attr( $category->term_id ); ?>">
                                    <?php echo esc_html( $category->name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sft-form-group">
                        <label for="sft-task-form-priority"><?php esc_html_e( 'Priority', 'strategicli-family-tasks' ); ?></label>
                        <select name="task_priority" id="sft-task-form-priority">
                            <option value="low"><?php esc_html_e( 'Low', 'strategicli-family-tasks' ); ?></option>
                            <option value="medium"><?php esc_html_e( 'Medium', 'strategicli-family-tasks' ); ?></option>
                            <option value="high"><?php esc_html_e( 'High', 'strategicli-family-tasks' ); ?></option>
                        </select>
                    </div>

                    <div class="sft-form-group">
                        <label for="sft-task-form-due-date"><?php esc_html_e( 'Due Date', 'strategicli-family-tasks' ); ?></label>
                        <input type="date" name="task_due_date" id="sft-task-form-due-date" />
                    </div>

                    <div class="sft-form-group sft-completion-checkbox-in-modal-wrapper">
                        <input type="checkbox" name="task_completed" id="sft-task-form-completed" value="1" />
                        <label for="sft-task-form-completed"><?php esc_html_e( 'Mark as Completed', 'strategicli-family-tasks' ); ?></label>
                    </div>

                    <button type="submit" class="sft-modal-save-button"><?php esc_html_e( 'Save Task', 'strategicli-family-tasks' ); ?></button>
                </form>
            </div>
        </div>
        <?php
    }
}