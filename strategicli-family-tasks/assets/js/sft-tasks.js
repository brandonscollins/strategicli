(function($) {
    // This script will now operate on each instance of the sft-tasks-wrapper independently.
    $('.sft-tasks-wrapper').each(function() {
        var $currentTasksWrapper = $(this); // Reference to the current wrapper element
        var currentShortcodeAtts = $currentTasksWrapper.data('atts'); // Attributes specific to this wrapper
        // Ensure boolean conversion for shortcode attributes that might be string 'true'/'false'
        var showCompletedFromShortcode = currentShortcodeAtts.show_completed === 'true';
        var showIconsFromShortcode = currentShortcodeAtts.show_icons === 'true';

        // Cache common elements within this specific wrapper instance
        var $addTaskButton = $currentTasksWrapper.find('.sft-add-task-button');
        var $tasksListContainer = $currentTasksWrapper.find('.sft-tasks-list-container');

        // References to the modal elements (modal is still global, but form actions are per instance)
        var $modal = $('#sft-task-form-modal');
        var $modalTitle = $modal.find('#sft-modal-title');
        var $taskForm = $modal.find('.sft-task-form');
        var $taskIdField = $taskForm.find('#sft-task-form-task-id');
        var $actionTypeField = $taskForm.find('#sft-task-form-action-type');
        var $taskTitleField = $taskForm.find('#sft-task-form-title');
        var $taskCategoryField = $taskForm.find('#sft-task-form-category');
        var $taskPriorityField = $taskForm.find('#sft-task-form-priority');
        var $taskDueDateField = $taskForm.find('#sft-task-form-due-date');
        var $taskCompletedField = $taskForm.find('#sft-task-form-completed');
        var $modalCloseButton = $modal.find('.sft-modal-close-button');

        // Adjust localized script data for initial state
        if (typeof sft_ajax_object !== 'undefined') {
            sft_ajax_object.shortcode_show_completed = showCompletedFromShortcode;
            sft_ajax_object.shortcode_show_icons = showIconsFromShortcode;
        }

        /**
         * Refreshes the task list for THIS specific instance.
         */
        function refreshTaskList() {
            $.ajax({
                url: sft_ajax_object.ajax_url,
                type: 'POST',
                data: {
                    action: 'sft_refresh_tasks_list',
                    nonce: sft_ajax_object.nonce,
                    shortcode_atts: JSON.stringify(currentShortcodeAtts) // Use current instance's atts
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $tasksListContainer.html(response.data.html); // Update THIS instance's container
                        // Re-enable/disable edit functions if needed after refresh
                        if (typeof sft_ajax_object !== 'undefined' && !sft_ajax_object.current_user_can_edit) {
                            $currentTasksWrapper.find('.sft-task-item .sft-task-content').off('click');
                            $currentTasksWrapper.find('.sft-add-task-button').off('click');
                            $currentTasksWrapper.find('.sft-task-completion-toggle').prop('disabled', true);
                        }
                    } else {
                        console.error('SFT: Error refreshing task list:', response.data.message);
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('SFT AJAX Error refreshing task list:', textStatus, errorThrown, jqXHR.responseText);
                }
            });
        }

        /**
         * Shows the task form modal for adding or editing a task.
         * @param {object|null} taskData Data of the task to edit, or null for a new task.
         */
        function showModalForTask(taskData = null) {
            console.log('SFT: Entering showModalForTask function.'); // DIAGNOSTIC LOG 3

            if (typeof sft_ajax_object === 'undefined') {
                console.error('SFT: showModalForTask called, but sft_ajax_object is undefined.');
                alert('An internal error occurred. Please refresh the page.');
                return;
            }

            // Consolidated permission check with verbose debug alert
            if (!sft_ajax_object.current_user_can_edit) {
                console.warn('SFT: User does not have permission (current_user_can_edit is false). Blocking modal.');
                // Changed alert to be more verbose for debugging this specific issue
                alert('DEBUG: Permission check failed. User can edit: ' + sft_ajax_object.current_user_can_edit + '. sft_ajax_object defined: ' + (typeof sft_ajax_object !== 'undefined'));
                return;
            }
            console.log('SFT: User has permission. Proceeding to show modal.'); // DIAGNOSTIC LOG 4

            $modal.removeClass('sft-hide');
            $('body').addClass('sft-modal-open'); // Prevent scrolling behind modal

            if (taskData) {
                $modalTitle.text('Edit Task');
                $actionTypeField.val('edit');
                $taskIdField.val(taskData.id);
                $taskTitleField.val(taskData.title);
                $taskCategoryField.val(taskData.categoryId);
                $taskPriorityField.val(taskData.priority);
                $taskDueDateField.val(taskData.dueDate);
                $taskCompletedField.prop('checked', taskData.completed);
                $taskCompletedField.parent().show(); // Show completion checkbox for edit
            } else {
                $modalTitle.text('Add New Task');
                $actionTypeField.val('add');
                $taskIdField.val('');
                $taskForm[0].reset(); // Clear form fields
                $taskCompletedField.parent().hide(); // Hide completion checkbox for new task
            }
        }

        /**
         * Hides the task form modal.
         */
        function hideModal() {
            $modal.addClass('sft-hide');
            $('body').removeClass('sft-modal-open');
            $taskForm[0].reset(); // Reset form after hiding
            console.log('SFT: Modal hidden and form reset.'); // DIAGNOSTIC LOG 5
        }

        // --- Event Handlers for THIS instance ---

        // Add Task Button click
        $addTaskButton.on('click', function() {
            console.log('SFT: Add Task button clicked for wrapper:', $currentTasksWrapper[0]); // DIAGNOSTIC LOG 1
            console.log('SFT: About to call showModalForTask.'); // DIAGNOSTIC LOG 2
            showModalForTask();
        });

        // Toggle task completion (delegated from current wrapper)
        $currentTasksWrapper.on('change', '.sft-task-completion-toggle', function() {
            if (typeof sft_ajax_object === 'undefined' || !sft_ajax_object.current_user_can_edit) {
                alert('You do not have permission to change task completion.');
                $(this).prop('checked', !$(this).prop('checked')); // Revert checkbox
                return;
            }

            var $checkbox = $(this);
            var $taskItem = $checkbox.closest('.sft-task-item');
            var taskId = $taskItem.data('task-id');
            var isCompleted = $checkbox.is(':checked') ? '1' : '0';

            $.ajax({
                url: sft_ajax_object.ajax_url,
                type: 'POST',
                data: {
                    action: 'sft_toggle_task_completion',
                    nonce: sft_ajax_object.nonce,
                    task_id: taskId,
                    is_completed: isCompleted
                },
                success: function(response) {
                    if (response.success) {
                        // Apply completion class immediately for visual feedback
                        if (isCompleted === '1') {
                            $taskItem.addClass('sft-completed');
                            $taskItem.data('task-completed', 'true');
                        } else {
                            $taskItem.removeClass('sft-completed');
                            $taskItem.data('task-completed', 'false');
                        }
                        refreshTaskList(); // Refresh the entire list to apply sorting/filtering
                    } else {
                        console.error('SFT: Error toggling completion:', response.data.message);
                        alert(response.data.message);
                        $checkbox.prop('checked', !isCompleted); // Revert checkbox on error
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('SFT AJAX Error toggling completion:', textStatus, errorThrown, jqXHR.responseText);
                    alert('An error occurred. Please try again.');
                    $checkbox.prop('checked', !isCompleted); // Revert checkbox on error
                }
            });
        });

        // Edit Task (click on task item content, delegated from current wrapper)
        $currentTasksWrapper.on('click', '.sft-task-item .sft-task-content', function() {
            if (typeof sft_ajax_object === 'undefined' || !sft_ajax_object.current_user_can_edit) {
                // If user can't edit, don't open modal
                return;
            }
            var $taskItem = $(this).closest('.sft-task-item');
            var taskData = {
                id: $taskItem.data('task-id'),
                title: $taskItem.data('task-title'),
                dueDate: $taskItem.data('task-due-date'),
                priority: $taskItem.data('task-priority'),
                completed: $taskItem.data('task-completed') === 'true',
                categoryId: $taskItem.data('first-category-id') // Assuming tasks have one main category
            };
            showModalForTask(taskData);
        });

        // Delete Task (long-press/right-click, delegated from current wrapper)
        $currentTasksWrapper.on('contextmenu', '.sft-task-item', function(e) {
            e.preventDefault(); // Prevent default right-click menu
            if (typeof sft_ajax_object === 'undefined' || !sft_ajax_object.current_user_can_edit) {
                alert('You do not have permission to delete tasks.');
                return;
            }

            var $taskItem = $(this);
            var taskId = $taskItem.data('task-id');
            var taskTitle = $taskItem.data('task-title');

            if (confirm(sft_ajax_object.text_confirm_delete + '\n\n"' + taskTitle + '"')) {
                $.ajax({
                    url: sft_ajax_object.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'sft_delete_task',
                        nonce: sft_ajax_object.nonce,
                        task_id: taskId
                    },
                    success: function(response) {
                        if (response.success) {
                            $taskItem.remove(); // Remove the item visually
                            refreshTaskList(); // Refresh the entire list to update "no tasks" message or categories
                        } else {
                            console.error('SFT: Error deleting task:', response.data.message);
                            alert(response.data.message);
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.error('SFT AJAX Error deleting task:', textStatus, errorThrown, jqXHR.responseText);
                        alert('An error occurred. Please try again.');
                    }
                });
            }
        });

        // Form submission (for add/edit)
        $taskForm.on('submit', function(e) {
            e.preventDefault();
            var actionType = $actionTypeField.val();
            var taskId = $taskIdField.val();
            var taskTitle = $taskTitleField.val();
            var taskCategory = $taskCategoryField.val();
            var taskPriority = $taskPriorityField.val();
            var taskDueDate = $taskDueDateField.val();
            var taskCompleted = $taskCompletedField.is(':checked') ? '1' : '0';

            if (!taskTitle) {
                alert('Task title cannot be empty.');
                return;
            }

            var ajaxAction = (actionType === 'add') ? 'sft_add_task' : 'sft_update_task';
            var data = {
                action: ajaxAction,
                nonce: sft_ajax_object.nonce,
                task_title: taskTitle,
                task_category: taskCategory,
                task_priority: taskPriority,
                task_due_date: taskDueDate,
                task_completed: taskCompleted // Always send completion status
            };
            if (actionType === 'edit') {
                data.task_id = taskId;
            }

            $.ajax({
                url: sft_ajax_object.ajax_url,
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        hideModal();
                        refreshTaskList(); // Refresh the list for THIS instance
                    } else {
                        console.error('SFT: Error saving task:', response.data.message);
                        alert(response.data.message);
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('SFT AJAX Error saving task:', textStatus, errorThrown, jqXHR.responseText);
                    alert('An error occurred. Please try again.');
                }
            });
        });

        // Modal close button
        $modalCloseButton.on('click', function() {
            hideModal();
        });

        // Close modal when clicking outside of it
        $(document).on('click', function(event) {
            if ($(event.target).is($modal)) {
                hideModal();
            }
        });

        // Close modal with Escape key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && !$modal.hasClass('sft-hide')) {
                hideModal();
            }
        });

        // Initial load of tasks for this specific wrapper
        refreshTaskList();
    }); // End .each() loop
})(jQuery);