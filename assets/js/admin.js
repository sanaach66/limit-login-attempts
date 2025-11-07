/**
 * Admin JavaScript for Limit Login Attempts
 *
 * @package Limit_Login_Attempts
 */

(function($) {
	'use strict';

	/**
	 * Admin object
	 */
	const LLAAdmin = {
		/**
		 * Initialize
		 */
		init: function() {
			this.bindEvents();
		},

		/**
		 * Bind events
		 */
		bindEvents: function() {
			// Reset single lockout
			$(document).on('click', '.lla-reset-lockout-btn', this.resetLockout);

			// Reset all lockouts
			$(document).on('click', '.lla-reset-all-btn', this.resetAllLockouts);
		},

		/**
		 * Reset single lockout
		 */
		resetLockout: function(e) {
			e.preventDefault();

			const $button = $(this);
			const ip = $button.data('ip');

			// Confirm action
			if (!confirm(llaAdmin.confirmResetSingle)) {
				return;
			}

			// Disable button
			$button.prop('disabled', true).text('Resetting...');

			// Send AJAX request
			$.ajax({
				url: llaAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'lla_reset_lockout',
					nonce: llaAdmin.nonce,
					ip: ip
				},
				success: function(response) {
					if (response.success) {
						// Show success message
						LLAAdmin.showMessage(llaAdmin.resetSuccess, 'success');

						// Remove row with animation
						const $row = $button.closest('tr');
						$row.addClass('lla-removing');
						
						setTimeout(function() {
							$row.remove();

							// Check if table is empty
							if ($('.lla-lockouts-table tbody tr').length === 0) {
								LLAAdmin.reloadLockoutsTable();
							}
						}, 300);
					} else {
						LLAAdmin.showMessage(response.data.message || llaAdmin.resetError, 'error');
						$button.prop('disabled', false).text('Reset');
					}
				},
				error: function() {
					LLAAdmin.showMessage(llaAdmin.resetError, 'error');
					$button.prop('disabled', false).text('Reset');
				}
			});
		},

		/**
		 * Reset all lockouts
		 */
		resetAllLockouts: function(e) {
			e.preventDefault();

			const $button = $(this);

			// Confirm action
			if (!confirm(llaAdmin.confirmResetAll)) {
				return;
			}

			// Disable button
			$button.prop('disabled', true).text('Resetting...');

			// Send AJAX request
			$.ajax({
				url: llaAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'lla_reset_all_lockouts',
					nonce: llaAdmin.nonce
				},
				success: function(response) {
					if (response.success) {
						// Show success message
						LLAAdmin.showMessage(llaAdmin.resetAllSuccess, 'success');

						// Reload the lockouts table
						setTimeout(function() {
							LLAAdmin.reloadLockoutsTable();
						}, 500);
					} else {
						LLAAdmin.showMessage(response.data.message || llaAdmin.resetError, 'error');
						$button.prop('disabled', false).text('Reset All Lockouts');
					}
				},
				error: function() {
					LLAAdmin.showMessage(llaAdmin.resetError, 'error');
					$button.prop('disabled', false).text('Reset All Lockouts');
				}
			});
		},

		/**
		 * Show message
		 */
		showMessage: function(message, type) {
			// Remove existing messages
			$('.lla-message').remove();

			// Create message element
			const $message = $('<div>')
				.addClass('lla-message')
				.addClass(type)
				.text(message);

			// Insert message
			$('.lla-lockouts-section .lla-section-header').after($message);

			// Auto-hide after 5 seconds
			setTimeout(function() {
				$message.fadeOut(function() {
					$(this).remove();
				});
			}, 5000);
		},

		/**
		 * Reload lockouts table
		 */
		reloadLockoutsTable: function() {
			// Reload the page to refresh the table
			window.location.reload();
		}
	};

	/**
	 * Document ready
	 */
	$(document).ready(function() {
		LLAAdmin.init();
	});

})(jQuery);
