/**
 * Webtivus LMS Player, Anti-Piracy Watermarking & AI Assistant
 */

jQuery(document).ready(function($) {
	var app = $('#webtivus-player-app');
	if (!app.length) return;

	var lessonId = app.data('lesson-id');
	var courseId = app.data('course-id');

	// Watch Time Tracking (H-BUG-3 Fix)
	var watchSeconds = 0;
	setInterval(function() {
		watchSeconds += 10;
		if (watchSeconds % 30 === 0 && webtivusLMS && webtivusLMS.isLogged && lessonId && courseId) {
			$.post(webtivusLMS.ajaxUrl, {
				action: 'webtivus_save_watch_time',
				nonce: webtivusLMS.nonce,
				lesson_id: lessonId,
				course_id: courseId,
				seconds: watchSeconds
			});
		}
	}, 10000);

	// 1. Mark Lesson Complete & Advance
	$(document).on('click', '#btn-complete-lesson, #btn-complete-bottom', function() {
		var $btn = $(this);
		var nextUrl = $btn.data('next-url');
		var $bothBtns = $('#btn-complete-lesson, #btn-complete-bottom');

		$bothBtns.prop('disabled', true).text('Updating...');

		$.post(webtivusLMS.ajaxUrl, {
			action: 'webtivus_complete_lesson',
			nonce: webtivusLMS.nonce,
			lesson_id: lessonId,
			course_id: courseId
		}, function(res) {
			$bothBtns.prop('disabled', false);
			if (res.success) {
				$bothBtns.addClass('completed');
				$('#player-progress-num').text(res.data.progress + '%');
				$('#player-progress-fill').css('width', res.data.progress + '%');

				if (nextUrl) {
					$bothBtns.text('✓ Completed! Loading Next Lesson...');
					setTimeout(function() {
						window.location.href = nextUrl;
					}, 600);
				} else {
					$bothBtns.text('✓ Completed!');
				}
			}
		});
	});

	// 2. Dynamic Floating Watermark Canvas (Anti-Piracy Security)
	var canvas = document.getElementById('webtivus-watermark-canvas');
	if (canvas && webtivusLMS.watermark && webtivusLMS.watermark.enabled) {
		var ctx = canvas.getContext('2d');
		var text = webtivusLMS.watermark.text || '';
		if (text) {
			var opacity = (typeof webtivusLMS.watermark.opacity !== 'undefined') ? parseFloat(webtivusLMS.watermark.opacity) : 0.22;
			var fontSize = webtivusLMS.watermark.fontSize || 13;
			var color = webtivusLMS.watermark.color || '#ffffff';
			var speedMode = webtivusLMS.watermark.speed || 'normal';

			var speedMultiplier = 1;
			if (speedMode === 'slow') speedMultiplier = 0.5;
			else if (speedMode === 'fast') speedMultiplier = 1.8;
			else if (speedMode === 'static') speedMultiplier = 0;

			var x = 50;
			var y = 50;
			var dx = 0.8 * speedMultiplier;
			var dy = 0.6 * speedMultiplier;

			function resizeCanvas() {
				if (!canvas.parentElement) return;
				canvas.width = canvas.parentElement.clientWidth;
				canvas.height = canvas.parentElement.clientHeight;
			}
			resizeCanvas();
			window.addEventListener('resize', resizeCanvas);

			// Convert hex color to rgba with opacity
			function hexToRgba(hex, alpha) {
				hex = hex.replace('#', '');
				if (hex.length === 3) {
					hex = hex.split('').map(function(c) { return c + c; }).join('');
				}
				var r = parseInt(hex.substring(0, 2), 16) || 255;
				var g = parseInt(hex.substring(2, 4), 16) || 255;
				var b = parseInt(hex.substring(4, 6), 16) || 255;
				return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
			}
			var fillStyle = hexToRgba(color, opacity);

			function drawWatermark() {
				if (!ctx) return;
				ctx.clearRect(0, 0, canvas.width, canvas.height);

				ctx.font = fontSize + 'px monospace';
				ctx.fillStyle = fillStyle;
				ctx.fillText(text, x, y);

				if (speedMultiplier > 0) {
					x += dx;
					y += dy;

					var textWidth = ctx.measureText(text).width || 180;
					if (x + textWidth > canvas.width || x < 10) dx = -dx;
					if (y > canvas.height - 20 || y < 30) dy = -dy;

					requestAnimationFrame(drawWatermark);
				}
			}
			drawWatermark();
		}
	}

	// 3. Interactive Code Playground Runner
	function runPlaygroundCode() {
		try {
			var code = $('#webtivus-code-editor').val();
			var iframe = document.getElementById('webtivus-preview-frame');
			if (iframe && code !== undefined) {
				iframe.srcdoc = code;
			}
		} catch (err) {
			console.warn('Playground execution notice:', err);
		}
	}

	$(document).on('click', '#webtivus-btn-run-code', runPlaygroundCode);

	// Trigger initial run if playground exists
	if ($('#webtivus-btn-run-code').length) {
		setTimeout(runPlaygroundCode, 200);
	}

	// 4. In-Player AI Tutor Drawer Toggle
	$(document).on('click', '#btn-toggle-ai-tutor, #btn-close-ai-drawer', function(e) {
		e.preventDefault();
		$('#webtivus-ai-drawer, #player-ai-drawer').toggleClass('open');
	});

	$(document).on('click', '#btn-send-ai-question', sendAiQuestion);
	$(document).on('keypress', '#ai-chat-input, #ai-prompt-input', function(e) {
		if (e.which === 13) sendAiQuestion();
	});

	function formatMarkdown(text) {
		if (!text) return '';
		var html = $('<div>').text(text).html();
		html = html.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
		html = html.replace(/\*(.*?)\*/g, '<em>$1</em>');
		html = html.replace(/`([^`]+)`/g, '<code style="background:#374151; padding:2px 5px; border-radius:3px;">$1</code>');
		html = html.replace(/^\* (.*$)/gim, '• $1');
		html = html.replace(/^- (.*$)/gim, '• $1');
		html = html.replace(/\n/g, '<br>');
		return html;
	}

	function sendAiQuestion() {
		var $input = $('#ai-chat-input').length ? $('#ai-chat-input') : $('#ai-prompt-input');
		var question = ($input.val() || '').trim();
		if (!question) return;

		var $msgs = $('#ai-chat-messages');
		$msgs.append('<div class="ai-msg user">' + $('<div>').text(question).html() + '</div>');
		$input.val('');
		$msgs.scrollTop($msgs[0].scrollHeight);

		var $typing = $('<div class="ai-msg bot">✨ AI Tutor is thinking...</div>');
		$msgs.append($typing);

		$.post(webtivusLMS.ajaxUrl, {
			action: 'webtivus_ai_tutor_chat',
			nonce: webtivusLMS.nonce,
			lesson_id: lessonId,
			question: question
		}, function(res) {
			$typing.remove();
			if (res.success && res.data && res.data.reply) {
				$msgs.append('<div class="ai-msg bot">' + formatMarkdown(res.data.reply) + '</div>');
			} else {
				$msgs.append('<div class="ai-msg bot">Sorry, could not process request right now.</div>');
			}
			$msgs.scrollTop($msgs[0].scrollHeight);
		}).fail(function() {
			$typing.remove();
			$msgs.append('<div class="ai-msg bot">Network error. Please try again.</div>');
			$msgs.scrollTop($msgs[0].scrollHeight);
		});
	}

	// 5. Sidebar Toggle
	$('#btn-toggle-playlist').on('click', function() {
		$('#player-curriculum-sidebar').toggleClass('collapsed');
	});

	// 6. Dark / Light Mode Switcher with LocalStorage Persistence
	function applyTheme(theme) {
		if (theme === 'light') {
			app.removeClass('theme-dark').addClass('theme-light');
			$('body').removeClass('theme-dark').addClass('theme-light');
			$('#btn-toggle-theme .theme-icon-dark').hide();
			$('#btn-toggle-theme .theme-icon-light').show();
		} else {
			app.removeClass('theme-light').addClass('theme-dark');
			$('body').removeClass('theme-light').addClass('theme-dark');
			$('#btn-toggle-theme .theme-icon-light').hide();
			$('#btn-toggle-theme .theme-icon-dark').show();
		}
	}

	var savedTheme = localStorage.getItem('webtivus_player_theme') || 'dark';
	applyTheme(savedTheme);

	$('#btn-toggle-theme').on('click', function(e) {
		e.preventDefault();
		var currentTheme = app.hasClass('theme-light') ? 'light' : 'dark';
		var newTheme = (currentTheme === 'light') ? 'dark' : 'light';
		applyTheme(newTheme);
		localStorage.setItem('webtivus_player_theme', newTheme);
	});

	// 7. Assignment AJAX Submission Handler
	$(document).on('submit', '#webtivus-assignment-form', function(e) {
		e.preventDefault();
		var url = ($('#assignment_project_url').val() || '').trim();
		var notes = ($('#assignment_submission_content').val() || '').trim();
		var fullContent = (url ? 'Project URL: ' + url + "\n\n" : '') + notes;

		if (!fullContent) {
			$('#assignment-feedback-msg').html('<span style="color:#f87171;">⚠️ Please enter a project URL or submission notes.</span>');
			return;
		}

		var $btn = $('#btn-submit-assignment');
		$btn.prop('disabled', true).text('Submitting...');

		$.post(webtivusLMS.ajaxUrl, {
			action: 'webtivus_submit_assignment',
			nonce: webtivusLMS.nonce,
			assignment_id: lessonId,
			course_id: courseId,
			submission_content: fullContent
		}, function(res) {
			$btn.prop('disabled', false).text('🔄 Re-Submit Assignment');
			if (res && res.success) {
				$('#assignment-feedback-msg').html('<span style="color:#34d399;">' + res.data.message + '</span>');
				$('#btn-mark-complete, #btn-complete-lesson, #btn-complete-bottom, #btn-mark-complete-bottom').addClass('completed').text('✓ Completed');
				$('.webtivus-progress-bar').css('width', res.data.progress + '%');
				$('.progress-info span').text('Course Progress: ' + res.data.progress + '%');
			} else {
				$('#assignment-feedback-msg').html('<span style="color:#f87171;">' + (res && res.data ? res.data.message : 'Error') + '</span>');
			}
		}).fail(function() {
			$btn.prop('disabled', false).text('🚀 Submit Assignment');
			$('#assignment-feedback-msg').html('<span style="color:#f87171;">Server error occurred. Please try again.</span>');
		});
	});
});
