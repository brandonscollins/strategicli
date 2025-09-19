/**
 * Admin-specific JavaScript for Strategicli Family Tasks.
 * Handles the Dashicon picker functionality on sft_category taxonomy edit screens.
 *
 * @package StrategicliFamilyTasks
 */

jQuery(document).ready(function($) {
    // Check if we are on the sft_category taxonomy edit/add screen
    if ( $('body').hasClass('taxonomy-sft_category') ) {

        const $iconInput = $('#sft_category_icon');
        const $iconPreview = $('#sft-icon-preview');
        const $iconPickerButton = $('#sft-select-icon-button');
        const $iconRemoveButton = $('#sft-remove-icon-button');

        // Function to update the icon preview
        function updateIconPreview(iconClass) {
            $iconPreview.removeClass().addClass('dashicons'); // Reset classes
            if (iconClass) {
                $iconPreview.addClass(iconClass).show();
            } else {
                $iconPreview.hide();
            }
        }

        // Initialize preview on load
        updateIconPreview($iconInput.val());

        // Handle button click to open Dashicon selection
        $iconPickerButton.on('click', function(e) {
            e.preventDefault();
            // This is a placeholder. A full Dashicon picker would open a modal
            // or provide a searchable list of Dashicons.
            // For now, it could prompt for manual entry or direct you to the Dashicons page.
            // A more advanced solution would involve a custom media uploader-like modal for Dashicons.
            // For this project, let's assume direct input or simple selection.
            alert('Dashicon Picker: Please enter the full Dashicon class (e.g., dashicons-star-filled) into the input field above. You can find Dashicon classes at developer.wordpress.org/resource/dashicons/.');
            // Alternatively, open a simplified picker dialog or suggest a popular one.
            // A simple example for a basic picker popup (requires more HTML/CSS):
            // const dashicons = ['dashicons-admin-home', 'dashicons-calendar', 'dashicons-email', 'dashicons-star-filled', 'dashicons-cart', 'dashicons-groups', 'dashicons-location-alt', 'dashicons-clipboard'];
            // let pickerHtml = '<div class="sft-dashicon-picker-modal"><p>Choose an icon:</p>';
            // dashicons.forEach(icon => {
            //     pickerHtml += `<span class="dashicons ${icon} sft-dashicon-option" data-icon="${icon}"></span>`;
            // });
            // pickerHtml += '<button class="sft-dashicon-picker-close">Close</button></div>';
            // $('body').append(pickerHtml);
            // $('.sft-dashicon-option').on('click', function() {
            //     $iconInput.val($(this).data('icon'));
            //     updateIconPreview($(this).data('icon'));
            //     $('.sft-dashicon-picker-modal').remove();
            // });
            // $('.sft-dashicon-picker-close').on('click', function() {
            //     $('.sft-dashicon-picker-modal').remove();
            // });
        });

        // Update preview dynamically as user types
        $iconInput.on('input', function() {
            updateIconPreview($(this).val());
        });

        // Handle remove button click
        $iconRemoveButton.on('click', function(e) {
            e.preventDefault();
            $iconInput.val(''); // Clear input
            updateIconPreview(''); // Clear preview
        });

        // This is a simple version. For a full-fledged picker,
        // you'd typically have a modal with a searchable list of Dashicons.
    }
});