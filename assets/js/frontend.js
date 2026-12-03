/**
 * Webtivus LMS Frontend Interactive Scripts
 */

jQuery(document).ready(function($) {

	// Direct WooCommerce checkout redirect helper
	function redirectToCheckout(courseId) {
		var url = (webtivusLMS && webtivusLMS.checkoutUrl) ? webtivusLMS.checkoutUrl : (window.location.origin + '/checkout/');
		if (courseId) {
			url += (url.indexOf('?') !== -1 ? '&' : '?') + 'add-to-cart=' + courseId;
		}
		window.location.href = url;
	}

	// 1. Course Enrollment Action
	$(document).on('click', '#btn-enroll-now', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var courseId = $btn.data('course-id');
		var priceType = $btn.data('price-type');
		var paymentEngine = $btn.data('payment-engine');

		// If course is PAID
		if (priceType === 'paid') {
			// Direct WooCommerce checkout ONLY if explicitly set
			if (paymentEngine === 'wc_direct') {
				var directUrl = $btn.data('checkout-url');
				$btn.prop('disabled', true).html('⏳ Redirecting to Checkout...');
				if (directUrl) {
					window.location.href = directUrl;
				} else {
					redirectToCheckout(courseId);
				}
				return;
			}

			// Otherwise, open Webtivus Checkout Modal (bKash/Nagad/Rocket TrxID or Dual Payment)
			if ($('#webtivus-checkout-modal').length) {
				$('#webtivus-checkout-modal').css('display', 'flex').hide().fadeIn(200);
				return;
			}
		}

		// If course is FREE, require student login or registration first!
		if (!webtivusLMS.isLogged) {
			$('#webtivus-auth-modal').css('display', 'flex').hide().fadeIn(200);
			return;
		}

		// If course is FREE and already logged in, enroll instantly
		var origText = $btn.html();
		$btn.prop('disabled', true).html('⏳ Processing Free Enrollment...');
		$('#enroll-notice').html('');

		$.ajax({
			url: webtivusLMS.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'webtivus_enroll_course',
				nonce: webtivusLMS.nonce,
				course_id: courseId
			},
			success: function(res) {
				if (res && res.success) {
					$('#enroll-notice').html('<div style="color:#10b981; font-weight:600; margin-top:8px;">✓ ' + (res.data.message || 'Enrolled successfully!') + '</div>');
					$btn.html('✓ Enrolled!').css('background', '#10b981');
					setTimeout(function() {
						if (res.data.redirect) {
							window.location.href = res.data.redirect;
						} else {
							window.location.reload();
						}
					}, 700);
				} else if (res && res.data && res.data.open_checkout) {
					$btn.prop('disabled', true).html('⏳ Redirecting to Checkout...');
					redirectToCheckout(courseId);
				} else {
					$btn.prop('disabled', false).html(origText);
					var msg = (res && res.data && res.data.message) ? res.data.message : 'Enrollment failed. Please try again.';
					$('#enroll-notice').html('<div style="color:#ef4444; font-weight:600; margin-top:8px;">⚠️ ' + msg + '</div>');
				}
			},
			error: function(xhr, status, error) {
				$btn.prop('disabled', false).html(origText);
				$('#enroll-notice').html('<div style="color:#ef4444; font-weight:600; margin-top:8px;">⚠️ Connection error: ' + error + '</div>');
			}
		});
	});

	// 2. Auth Modal Tabs Switching & Close
	$(document).on('click', '#webtivus-auth-modal .webtivus-m-tab, #webtivus-auth-modal .webtivus-modal-tab', function() {
		var tab = $(this).data('tab');
		$('#webtivus-auth-modal .webtivus-m-tab, #webtivus-auth-modal .webtivus-modal-tab').removeClass('active');
		$(this).addClass('active');

		$('#webtivus-auth-modal-msg').html('');

		if (tab === 'tab-auth-login' || tab === 'tab-login') {
			$('#webtivus-modal-register-form, #webtivus-form-modal-register').hide();
			$('#webtivus-modal-login-form, #webtivus-form-modal-login').fadeIn(150);
		} else {
			$('#webtivus-modal-login-form, #webtivus-form-modal-login').hide();
			$('#webtivus-modal-register-form, #webtivus-form-modal-register').fadeIn(150);
		}
	});

	// Close Modal on Button or Backdrop Click
	$(document).on('click', '#btn-close-auth-modal', function() {
		$('#webtivus-auth-modal').fadeOut(150);
	});

	$(document).on('click', '#webtivus-auth-modal', function(e) {
		if ($(e.target).is('#webtivus-auth-modal')) {
			$('#webtivus-auth-modal').fadeOut(150);
		}
	});

	// 3. Modal Sign In Submission
	$(document).on('submit', '#webtivus-modal-login-form, #webtivus-form-modal-login', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $('#btn-submit-modal-login');
		var $msg = $('#webtivus-auth-modal-msg');
		var courseId = $form.data('course-id') || $('#btn-enroll-now').data('course-id');
		var origText = $btn.text();

		$btn.prop('disabled', true).text('⏳ Signing in & enrolling...');
		$msg.html('');

		$.ajax({
			url: webtivusLMS.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'webtivus_auth_and_enroll',
				nonce: webtivusLMS.nonce,
				auth_type: 'login',
				course_id: courseId,
				log: $form.find('input[name="log"]').val(),
				pwd: $form.find('input[name="pwd"]').val()
			},
			success: function(res) {
				if (res && res.success) {
					$msg.html('<span style="color:#10b981; font-weight:600;">' + res.data.message + '</span>');
					setTimeout(function() {
						if (res.data.open_checkout) {
							$('#webtivus-auth-modal').fadeOut(200);
							redirectToCheckout(courseId);
						} else if (res.data.redirect) {
							window.location.href = res.data.redirect;
						} else {
							window.location.reload();
						}
					}, 700);
				} else {
					$btn.prop('disabled', false).text(origText);
					var errMsg = (res && res.data && res.data.message) ? res.data.message : 'Invalid login credentials.';
					$msg.html('<span style="color:#ef4444; font-weight:600;">⚠️ ' + errMsg + '</span>');
				}
			},
			error: function(xhr, status, error) {
				$btn.prop('disabled', false).text(origText);
				$msg.html('<span style="color:#ef4444; font-weight:600;">⚠️ Connection error. Please try again.</span>');
			}
		});
	});

	// 4. Modal Registration Submission
	$(document).on('submit', '#webtivus-modal-register-form, #webtivus-form-modal-register', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $('#btn-submit-modal-register');
		var $msg = $('#webtivus-auth-modal-msg');
		var courseId = $form.data('course-id') || $('#btn-enroll-now').data('course-id');
		var origText = $btn.text();

		$btn.prop('disabled', true).text('⏳ Creating account & enrolling...');
		$msg.html('');

		$.ajax({
			url: webtivusLMS.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'webtivus_auth_and_enroll',
				nonce: webtivusLMS.nonce,
				auth_type: 'register',
				course_id: courseId,
				name: $form.find('input[name="name"]').val(),
				email: $form.find('input[name="email"]').val(),
				password: $form.find('input[name="password"]').val()
			},
			success: function(res) {
				if (res && res.success) {
					$msg.html('<span style="color:#10b981; font-weight:600;">' + res.data.message + '</span>');
					setTimeout(function() {
						if (res.data.open_checkout) {
							$('#webtivus-auth-modal').fadeOut(200);
							redirectToCheckout(courseId);
						} else if (res.data.redirect) {
							window.location.href = res.data.redirect;
						} else {
							window.location.reload();
						}
					}, 700);
				} else {
					$btn.prop('disabled', false).text(origText);
					var errMsg = (res && res.data && res.data.message) ? res.data.message : 'Registration failed.';
					$msg.html('<span style="color:#ef4444; font-weight:600;">⚠️ ' + errMsg + '</span>');
				}
			},
			error: function(xhr, status, error) {
				$btn.prop('disabled', false).text(origText);
				$msg.html('<span style="color:#ef4444; font-weight:600;">⚠️ Connection error. Please try again.</span>');
			}
		});
	});

	// =========================================================================
	// 4b. Dual Payment Checkout Modal (bKash/Nagad TrxID & WooCommerce)
	// =========================================================================
	$(document).on('click', '#btn-close-checkout-modal', function() {
		$('#webtivus-checkout-modal').fadeOut(200);
	});

	$(document).on('click', '#webtivus-checkout-modal', function(e) {
		if ($(e.target).is('#webtivus-checkout-modal')) {
			$('#webtivus-checkout-modal').fadeOut(200);
		}
	});

	// Checkout Modal Tab Switching (Mobile Banking vs WooCommerce)
	$(document).on('click', '#webtivus-checkout-modal .webtivus-m-tab', function() {
		var tab = $(this).data('tab');
		$('#webtivus-checkout-modal .webtivus-m-tab').removeClass('active');
		$(this).addClass('active');

		$('#webtivus-manual-payment-msg').html('');

		if (tab === 'tab-pay-mobile') {
			$('#tab-pay-wc').hide();
			$('#tab-pay-mobile').fadeIn(150);
		} else {
			$('#tab-pay-mobile').hide();
			$('#tab-pay-wc').fadeIn(150);
		}
	});

	// 1-Click Copy Mobile Banking Number
	$(document).on('click', '.btn-copy-acc', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var textToCopy = $btn.data('copy');
		if (navigator.clipboard) {
			navigator.clipboard.writeText(textToCopy).then(function() {
				var orig = $btn.text();
				$btn.text('✓ Copied!').css('color', '#10b981');
				setTimeout(function() {
					$btn.text(orig).css('color', '');
				}, 2000);
			});
		} else {
			// Fallback
			var $temp = $('<input>');
			$('body').append($temp);
			$temp.val(textToCopy).select();
			document.execCommand('copy');
			$temp.remove();
			$btn.text('✓ Copied!');
		}
	});

	// Submit Manual TrxID Payment Form
	$(document).on('submit', '#webtivus-manual-payment-form', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $('#btn-submit-manual-trx');
		var $msg = $('#webtivus-manual-payment-msg');
		var courseId = $form.data('course-id');
		var origText = $btn.text();

		$btn.prop('disabled', true).text('⏳ Submitting TrxID...');
		$msg.html('');

		$.ajax({
			url: webtivusLMS.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'webtivus_submit_manual_payment',
				nonce: webtivusLMS.nonce,
				course_id: courseId,
				payment_method: $form.find('select[name="payment_method"]').val(),
				payment_sender_no: $form.find('input[name="payment_sender_no"]').val(),
				payment_trx_id: $form.find('input[name="payment_trx_id"]').val(),
				guest_name: $form.find('input[name="guest_name"]').val() || '',
				guest_email: $form.find('input[name="guest_email"]').val() || ''
			},
			success: function(res) {
				if (res && res.success) {
					$msg.html('<div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:12px; color:#065f46; font-size:13.5px; line-height:1.5;">' + res.data.message + '</div>');
					$btn.html('✓ Submitted Successfully').css('background', '#10b981');
					setTimeout(function() {
						$('#webtivus-checkout-modal').fadeOut(300);
						// Update the page sidebar to pending banner
						$('.webtivus-enroll-action').html(
							'<div class="webtivus-pending-banner" style="background:#fef3c7; border:1.5px solid #fde68a; border-radius:10px; padding:16px; text-align:center; color:#92400e; box-shadow:0 2px 8px rgba(245,158,11,0.08);">' +
								'<span style="font-size:28px; display:block; margin-bottom:6px;">⏳</span>' +
								'<strong style="font-size:15px; display:block; margin-bottom:5px;">Enrollment Pending Approval</strong>' +
								'<p style="margin:0; font-size:12.5px; line-height:1.5; color:#78350f;">Your Transaction ID has been submitted. Our team is verifying your payment. Your course will unlock as soon as it is approved!</p>' +
							'</div>'
						);
					}, 2000);
				} else {
					$btn.prop('disabled', false).text(origText);
					var errMsg = (res && res.data && res.data.message) ? res.data.message : 'Error submitting payment details.';
					$msg.html('<span style="color:#ef4444; font-weight:600;">⚠️ ' + errMsg + '</span>');
				}
			},
			error: function() {
				$btn.prop('disabled', false).text(origText);
				$msg.html('<span style="color:#ef4444; font-weight:600;">⚠️ Network error. Please try again.</span>');
			}
		});
	});

	// WooCommerce Direct Checkout Redirect - 100% resilient instant redirect
	$(document).on('click', '#btn-wc-direct-checkout', function(e) {
		var href = $(this).attr('href');
		if (href && href !== '#' && href.indexOf('javascript:') === -1) {
			$(this).html('⏳ Loading Checkout...');
			return true;
		}
		e.preventDefault();
		$(this).html('⏳ Loading Checkout...');
		var courseId = $(this).data('course-id');
		var targetUrl = (webtivusLMS && webtivusLMS.checkoutUrl) ? webtivusLMS.checkoutUrl : (window.location.origin + '/checkout/');
		if (courseId) {
			targetUrl += (targetUrl.indexOf('?') !== -1 ? '&' : '?') + 'add-to-cart=' + courseId;
		}
		window.location.href = targetUrl;
	});

	// 5. Curriculum Accordion Toggle
	$(document).on('click', '.webtivus-accordion-title', function() {
		var $parent = $(this).closest('.webtivus-accordion-item');
		var $body = $parent.find('.webtivus-accordion-body');

		if ($parent.hasClass('active')) {
			$parent.removeClass('active');
			$body.slideUp(200);
		} else {
			$parent.addClass('active');
			$body.slideDown(200);
		}
	});

	// Expand / Collapse All Curriculum Sections
	$(document).on('click', '#btn-toggle-curriculum-all', function(e) {
		e.preventDefault();
		var $allBodies = $('.webtivus-accordion-body');
		var $allItems = $('.webtivus-accordion-item');
		var anyClosed = $allItems.filter(':not(.active)').length > 0;

		if (anyClosed) {
			$allItems.addClass('active');
			$allBodies.slideDown(200);
			$(this).text('Collapse all sections');
		} else {
			$allItems.removeClass('active');
			$allBodies.slideUp(200);
			$(this).text('Expand all sections');
		}
	});

	// 6. Instructor Dashboard Withdrawal Request Submission
	$('#webtivus-withdrawal-form').on('submit', function(e) {
		e.preventDefault();
		var $btn = $('#btn-submit-withdrawal');
		var $msg = $('#withdrawal-msg');
		var origText = $btn.text();
		$btn.prop('disabled', true).text('Submitting...');

		$.post(webtivusLMS.ajaxUrl, {
			action: 'webtivus_request_withdrawal',
			nonce: webtivusLMS.nonce,
			amount: $('#withdrawal-amount').val(),
			method: $('#withdrawal-method').val(),
			details: $('#withdrawal-details').val()
		}, function(res) {
			$btn.prop('disabled', false).text(origText);
			if (res.success) {
				$msg.css('color', '#10b981').text(res.data.message);
				setTimeout(function() { window.location.reload(); }, 1500);
			} else {
				$msg.css('color', '#ef4444').text(res.data.message || 'Error submitting request');
			}
		});
	});

	// 7. Student Dashboard Tabs Switching
	$(document).on('click', '.webtivus-dash-nav li:not(.logout-item)', function() {
		var targetTab = $(this).data('tab');
		if (!targetTab) return;

		$('.webtivus-dash-nav li').removeClass('active');
		$(this).addClass('active');

		$('.webtivus-dash-pane').hide();
		$('#' + targetTab).fadeIn(150);
	});

	// 8. Student Profile Form Submission
	$('#webtivus-student-profile-form').on('submit', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $('#btn-save-student-profile');
		var $msg = $('#student-profile-msg');
		var origText = $btn.text();

		$btn.prop('disabled', true).text('Saving...');
		$msg.html('');

		$.ajax({
			url: webtivusLMS.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'webtivus_update_student_profile',
				nonce: webtivusLMS.nonce,
				display_name: $form.find('input[name="display_name"]').val(),
				email: $form.find('input[name="email"]').val(),
				current_password: $form.find('input[name="current_password"]').val(),
				new_password: $form.find('input[name="new_password"]').val()
			},
			success: function(res) {
				$btn.prop('disabled', false).text(origText);
				if (res && res.success) {
					$msg.html('<span style="color:#10b981;">' + res.data.message + '</span>');
					$form.find('input[name="new_password"]').val('');
					$form.find('input[name="current_password"]').val('');
				} else {
					$msg.html('<span style="color:#ef4444;">' + (res.data.message || 'Error updating profile') + '</span>');
				}
			},
			error: function() {
				$btn.prop('disabled', false).text(origText);
				$msg.html('<span style="color:#ef4444;">Connection error.</span>');
			}
		});
	});

	// =========================================================================
	// 9. Instant Course Catalog Live Filter, View Switcher & Collapsible Sidebar
	// =========================================================================

	// Toggle Filter Sidebar (Show Filters + / Close Filters ✕)
	$(document).on('click', '#btn-toggle-filters', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var $sidebar = $('#webtivus-filter-sidebar');
		var $text = $btn.find('.filter-toggle-text');

		if ($sidebar.is(':hidden')) {
			$btn.addClass('active').attr('aria-expanded', 'true');
			$text.text('Close Filters ✕');
			$sidebar.stop(true, false).slideDown(550, 'swing');
		} else {
			$btn.removeClass('active').attr('aria-expanded', 'false');
			$text.text('Show Filters +');
			$sidebar.stop(true, false).slideUp(500, 'swing');
		}
	});

	// List View vs Grid View Switcher
	function setCatalogView(view) {
		var $grid = $('#webtivus-courses-grid');
		if (view === 'list') {
			$grid.addClass('view-list').removeClass('view-grid');
			$('#btn-view-list').addClass('active');
			$('#btn-view-grid').removeClass('active');
			localStorage.setItem('webtivus_course_view', 'list');
		} else {
			$grid.removeClass('view-list').addClass('view-grid');
			$('#btn-view-grid').addClass('active');
			$('#btn-view-list').removeClass('active');
			localStorage.setItem('webtivus_course_view', 'grid');
		}
	}

	$(document).on('click', '#btn-view-list', function(e) {
		e.preventDefault();
		setCatalogView('list');
	});

	$(document).on('click', '#btn-view-grid', function(e) {
		e.preventDefault();
		setCatalogView('grid');
	});

	// Restore preferred view if saved previously
	var storedView = localStorage.getItem('webtivus_course_view');
	if (storedView === 'list') {
		setCatalogView('list');
	}

	// Comprehensive Multi-Facet Filter Function
	function filterCoursesCatalog() {
		var searchTerm = $('#webtivus-course-search').val();
		searchTerm = searchTerm ? searchTerm.toLowerCase().trim() : '';

		// Checked Categories
		var checkedCats = [];
		$('.webtivus-filter-cat-cb:checked').each(function() {
			checkedCats.push($(this).val().toLowerCase());
		});

		// Checked Instructors
		var checkedInsts = [];
		$('.webtivus-filter-inst-cb:checked').each(function() {
			checkedInsts.push($(this).val().toLowerCase());
		});

		// Price Radio Filter ('all', 'free', 'paid')
		var priceFilter = $('input[name="webtivus_price_filter"]:checked').val() || 'all';

		var visibleCount = 0;

		if (searchTerm.length > 0) {
			$('#webtivus-search-clear').show();
		} else {
			$('#webtivus-search-clear').hide();
		}

		$('#webtivus-courses-grid .webtivus-course-card').each(function() {
			var $card = $(this);
			var title = String($card.data('title') || '').toLowerCase();
			var cardCats = String($card.data('category') || '').toLowerCase();
			var cardCatList = cardCats ? cardCats.split(/\s+/) : [];
			var cardInst = String($card.data('instructor') || '').toLowerCase();
			var cardPriceType = String($card.data('price-type') || 'free');
			var cardText = $card.text().toLowerCase();

			// 1. Search term
			var matchesSearch = true;
			if (searchTerm.length > 0) {
				matchesSearch = (title.indexOf(searchTerm) !== -1) || (cardText.indexOf(searchTerm) !== -1);
			}

			// 2. Category checkboxes
			var matchesCategory = true;
			if (checkedCats.length > 0) {
				matchesCategory = false;
				for (var i = 0; i < checkedCats.length; i++) {
					if ($.inArray(checkedCats[i], cardCatList) !== -1) {
						matchesCategory = true;
						break;
					}
				}
			}

			// 3. Instructor checkboxes
			var matchesInstructor = true;
			if (checkedInsts.length > 0) {
				matchesInstructor = false;
				for (var j = 0; j < checkedInsts.length; j++) {
					if (cardInst === checkedInsts[j] || cardInst.indexOf(checkedInsts[j]) !== -1) {
						matchesInstructor = true;
						break;
					}
				}
			}

			// 4. Price radio
			var matchesPrice = true;
			if (priceFilter === 'free') {
				matchesPrice = (cardPriceType === 'free');
			} else if (priceFilter === 'paid') {
				matchesPrice = (cardPriceType === 'paid');
			}

			if (matchesSearch && matchesCategory && matchesInstructor && matchesPrice) {
				$card.removeClass('webtivus-card-hidden').show();
				visibleCount++;
			} else {
				$card.addClass('webtivus-card-hidden').hide();
			}
		});

		$('#webtivus-results-count').text('Showing ' + visibleCount + ' result' + (visibleCount === 1 ? '' : 's'));

		if (visibleCount === 0) {
			$('#webtivus-courses-grid').hide();
			$('#webtivus-no-courses').fadeIn(150);
		} else {
			$('#webtivus-courses-grid').show();
			$('#webtivus-no-courses').hide();
		}
	}

	// Live Search keyup / input
	$(document).on('input keyup', '#webtivus-course-search', function() {
		filterCoursesCatalog();
	});

	// Clear Search button
	$(document).on('click', '#webtivus-search-clear', function() {
		$('#webtivus-course-search').val('');
		filterCoursesCatalog();
		$('#webtivus-course-search').focus();
	});

	// Sidebar Checkbox & Radio change triggers
	$(document).on('change', '.webtivus-filter-cat-cb, .webtivus-filter-inst-cb, input[name="webtivus_price_filter"]', function() {
		filterCoursesCatalog();
	});

	// Sidebar Reset link and Empty State Reset button
	$(document).on('click', '#webtivus-sidebar-reset, #webtivus-btn-reset-filters', function(e) {
		e.preventDefault();
		$('#webtivus-course-search').val('');
		$('.webtivus-filter-cat-cb').prop('checked', false);
		$('.webtivus-filter-inst-cb').prop('checked', false);
		$('input[name="webtivus_price_filter"][value="all"]').prop('checked', true);
		filterCoursesCatalog();
	});

	// Course Sorting change
	$(document).on('change', '#webtivus-course-sort', function() {
		var sortBy = $(this).val();
		var $grid = $('#webtivus-courses-grid');
		var $cards = $grid.children('.webtivus-course-card').get();

		$cards.sort(function(a, b) {
			var $a = $(a);
			var $b = $(b);

			if (sortBy === 'price-low') {
				return (parseFloat($a.data('price')) || 0) - (parseFloat($b.data('price')) || 0);
			} else if (sortBy === 'price-high') {
				return (parseFloat($b.data('price')) || 0) - (parseFloat($a.data('price')) || 0);
			} else if (sortBy === 'title') {
				return String($a.data('title') || '').localeCompare(String($b.data('title') || ''));
			} else {
				// Newest (date DESC)
				return (parseFloat($b.data('date')) || 0) - (parseFloat($a.data('date')) || 0);
			}
		});

		$.each($cards, function(idx, item) {
			$grid.append(item);
		});
	});

	// Activate Instructor Privileges (Student -> Instructor Application)
	$(document).on('click', '#btn-activate-instructor-role', function(e) {
		e.preventDefault();
		var $btn = $(this);
		$btn.prop('disabled', true).text('⏳ Activating...');
		$.post(webtivusLMS.ajaxUrl, {
			action: 'webtivus_apply_instructor',
			nonce: webtivusLMS.nonce
		}, function(res) {
			if (res && res.success) {
				$('#activate-instructor-msg').html('<span style="color:#10b981;">' + res.data.message + '</span>');
				setTimeout(function() { window.location.reload(); }, 1000);
			} else {
				$btn.prop('disabled', false).text('🚀 Activate Instructor Privileges Now →');
				$('#activate-instructor-msg').html('<span style="color:#ef4444;">' + (res && res.data ? res.data.message : 'Error') + '</span>');
			}
		}).fail(function() {
			$btn.prop('disabled', false).text('🚀 Activate Instructor Privileges Now →');
			$('#activate-instructor-msg').html('<span style="color:#ef4444;">Network error. Please try again.</span>');
		});
	});

	// Student & Instructor Login / Registration Portal
	if ($('.webtivus-student-auth-container').length && ($('#webtivus-student-login-form').length || $('#webtivus-student-register-form').length)) {
		var authCfg = window.webtivusAuthConfig || {};
		var authAjaxUrl = authCfg.ajaxUrl || (window.webtivusLMS && window.webtivusLMS.ajaxUrl) || '';
		var tabs = document.querySelectorAll('.webtivus-auth-tabs .auth-tab-btn');
		var panes = {
			'tab-login': document.getElementById('pane-tab-login'),
			'tab-register': document.getElementById('pane-tab-register')
		};

		tabs.forEach(function(btn) {
			btn.addEventListener('click', function() {
				tabs.forEach(function(b) {
					b.classList.remove('active');
					b.blur();
				});
				btn.classList.add('active');
				btn.blur();
				var target = btn.getAttribute('data-tab');
				for (var key in panes) {
					if (panes[key]) {
						panes[key].style.display = (key === target) ? 'block' : 'none';
					}
				}
			});
		});

		var regRadios = document.querySelectorAll('input[name="account_type"]');
		var submitBtn = document.getElementById('btn-register-submit');
		var cardStudent = document.getElementById('card-account-student');
		var cardInstructor = document.getElementById('card-account-instructor');
		var regRedirect = document.getElementById('reg_form_redirect');
		var explicitParam = authCfg.explicitParam || '';
		var studentDashUrl = authCfg.studentDashUrl || '';
		var instructorDashUrl = authCfg.instructorDashUrl || '';

		function updateRoleUI(type) {
			if (type === 'instructor') {
				if (!explicitParam && regRedirect && instructorDashUrl) {
					regRedirect.value = instructorDashUrl;
				}
				if (cardInstructor) {
					cardInstructor.style.borderColor = 'var(--webtivus-primary, #10b981)';
					cardInstructor.style.background = '#ecfdf5';
					cardInstructor.style.color = '#065f46';
				}
				if (cardStudent) {
					cardStudent.style.borderColor = '#cbd5e1';
					cardStudent.style.background = '#ffffff';
					cardStudent.style.color = '#334155';
				}
				if (submitBtn) {
					submitBtn.innerHTML = 'Register as Instructor →';
					submitBtn.style.setProperty('background', 'var(--webtivus-primary, #10b981)', 'important');
					submitBtn.style.setProperty('color', '#ffffff', 'important');
					submitBtn.style.setProperty('border', 'none', 'important');
				}
			} else {
				if (!explicitParam && regRedirect && studentDashUrl) {
					regRedirect.value = studentDashUrl;
				}
				if (cardStudent) {
					cardStudent.style.borderColor = 'var(--webtivus-primary, #10b981)';
					cardStudent.style.background = '#ecfdf5';
					cardStudent.style.color = '#065f46';
				}
				if (cardInstructor) {
					cardInstructor.style.borderColor = '#cbd5e1';
					cardInstructor.style.background = '#ffffff';
					cardInstructor.style.color = '#334155';
				}
				if (submitBtn) {
					submitBtn.innerHTML = 'Create Student Account →';
					submitBtn.style.setProperty('background', 'var(--webtivus-primary, #10b981)', 'important');
					submitBtn.style.setProperty('color', '#ffffff', 'important');
					submitBtn.style.setProperty('border', 'none', 'important');
				}
			}
		}

		regRadios.forEach(function(r) {
			r.addEventListener('change', function() {
				updateRoleUI(r.value);
			});
		});

		var toggleBtn = document.getElementById('btn-toggle-instructor-reg');
		if (toggleBtn) {
			toggleBtn.addEventListener('click', function() {
				var regTabBtn = document.querySelector('.auth-tab-btn[data-tab="tab-register"]');
				if (regTabBtn) regTabBtn.click();
				var instRadio = document.querySelector('input[name="account_type"][value="instructor"]');
				if (instRadio) {
					instRadio.checked = true;
					updateRoleUI('instructor');
				}
			});
		}

		if (authCfg.reqAccountType === 'instructor') {
			var regTab = document.querySelector('.auth-tab-btn[data-tab="tab-register"]');
			if (regTab) regTab.click();
			updateRoleUI('instructor');
		}

		function handleAuthSubmit(formId, feedbackId, btnId) {
			var form = document.getElementById(formId);
			if (!form) return;
			var feedback = document.getElementById(feedbackId);
			var btn = document.getElementById(btnId);

			form.addEventListener('submit', function(e) {
				e.preventDefault();
				var origText = btn.innerHTML;
				btn.disabled = true;
				btn.innerHTML = '⏳ Processing...';
				feedback.style.display = 'none';
				feedback.className = 'auth-form-feedback';

				var formData = new FormData(form);

				fetch(authAjaxUrl, {
					method: 'POST',
					body: formData
				})
				.then(function(res) { return res.json(); })
				.then(function(data) {
					btn.disabled = false;
					btn.innerHTML = origText;
					feedback.style.display = 'block';

					if (data && data.success) {
						feedback.className = 'auth-form-feedback success';
						feedback.innerHTML = data.data.message || 'Success!';
						if (data.data.redirect) {
							setTimeout(function() {
								window.location.href = data.data.redirect;
							}, 800);
						}
					} else {
						feedback.className = 'auth-form-feedback error';
						feedback.innerHTML = (data && data.data && data.data.message) ? data.data.message : 'An error occurred. Please try again.';
					}
				})
				.catch(function() {
					btn.disabled = false;
					btn.innerHTML = origText;
					feedback.style.display = 'block';
					feedback.className = 'auth-form-feedback error';
					feedback.innerHTML = 'Network error. Please try again.';
				});
			});
		}

		handleAuthSubmit('webtivus-student-login-form', 'login-feedback', 'btn-login-submit');
		handleAuthSubmit('webtivus-student-register-form', 'register-feedback', 'btn-register-submit');
	}
});
