/**
 * Webtivus LMS Quiz Proctoring & Evaluation Script
 */

jQuery(document).ready(function($) {
	var app = $('#webtivus-quiz-app');
	if (!app.length) return;

	var quizId     = app.data('quiz-id');
	var courseId   = app.data('course-id');
	var timeLimit  = parseInt(app.data('time-limit'), 10);
	var tabMonitor = app.data('tab-monitor') === 'yes';

	var attemptId    = 0;
	var questions    = [];
	var currentIndex = 0;
	var userAnswers  = {};
	var timerInterval= null;
	var remainingSec = timeLimit * 60;
	var tabSwitchCount = 0;

	// Start Quiz
	$('#btn-start-quiz').on('click', function() {
		var $btn = $(this);
		$btn.prop('disabled', true).text('Initializing Quiz...');

		$.post(webtivusLMS.ajaxUrl, {
			action: 'webtivus_start_quiz',
			nonce: webtivusLMS.nonce,
			quiz_id: quizId,
			course_id: courseId
		}, function(res) {
			if (res.success) {
				attemptId = res.data.attempt_id;
				questions = res.data.questions;

				$('#quiz-start-screen').hide();
				$('#quiz-running-screen').show();

				renderQuestion(0);
				startTimer();
				setupProctoring();
			} else {
				alert(res.data.message || 'Could not start quiz');
				$btn.prop('disabled', false).text('Start Quiz Now');
			}
		});
	});

	// Helper: Escape HTML to prevent XSS
	function escapeHtml(str) {
		return $('<div>').text(str || '').html();
	}

	// Render Question Card
	function renderQuestion(index) {
		currentIndex = index;
		var q = questions[index];
		var total = questions.length;
		var qId = q.id || index;

		var html = '<div class="quiz-question-box">' +
			'<div style="display:flex; justify-content:space-between; color:#94a3b8; font-size:14px; margin-bottom:15px;">' +
				'<span>Question ' + (index + 1) + ' of ' + total + '</span>' +
				'<span>Points: ' + (q.mark || 10) + '</span>' +
			'</div>' +
			'<h3 style="margin-top:0; color:#f8fafc; font-size:20px;">' + escapeHtml(q.title) + '</h3>' +
			'<div class="quiz-options-list">';

		if (q.type === 'single_choice' || q.type === 'true_false') {
			$.each(q.options, function(optIdx, opt) {
				var checked = (userAnswers[qId] === optIdx.toString()) ? 'checked' : '';
				html += '<label class="quiz-option-label">' +
					'<input type="radio" name="question_ans" value="' + optIdx + '" ' + checked + '> ' +
					'<span>' + escapeHtml(opt.text) + '</span>' +
				'</label>';
			});
		} else if (q.type === 'multiple_choice') {
			var selectedArr = userAnswers[qId] || [];
			$.each(q.options, function(optIdx, opt) {
				var checked = (selectedArr.indexOf(optIdx.toString()) !== -1) ? 'checked' : '';
				html += '<label class="quiz-option-label">' +
					'<input type="checkbox" name="question_ans" value="' + optIdx + '" ' + checked + '> ' +
					'<span>' + escapeHtml(opt.text) + '</span>' +
				'</label>';
			});
		} else if (q.type === 'open_ended') {
			var textVal = userAnswers[qId] || '';
			html += '<textarea class="widefat" rows="5" id="open_ended_ans" style="background:#1f2937; color:#fff; border:1px solid #374151; padding:12px; border-radius:6px;" placeholder="Write your complete response here...">' + escapeHtml(textVal) + '</textarea>';
		}

		html += '</div></div>';

		$('#quiz-questions-wrapper').html(html);

		// Navigation buttons
		if (index > 0) {
			$('#btn-prev-question').show();
		} else {
			$('#btn-prev-question').hide();
		}

		if (index < total - 1) {
			$('#btn-next-question').show();
			$('#btn-finish-quiz').hide();
		} else {
			$('#btn-next-question').hide();
			$('#btn-finish-quiz').show();
		}
	}

	// Save Current Answer to memory
	function saveCurrentAnswer() {
		var q = questions[currentIndex];
		if (!q) return;
		var qId = q.id || currentIndex;

		if (q.type === 'single_choice' || q.type === 'true_false') {
			var val = $('input[name="question_ans"]:checked').val();
			if (val !== undefined) userAnswers[qId] = val;
		} else if (q.type === 'multiple_choice') {
			var vals = [];
			$('input[name="question_ans"]:checked').each(function() {
				vals.push($(this).val());
			});
			userAnswers[qId] = vals;
		} else if (q.type === 'open_ended') {
			userAnswers[qId] = $('#open_ended_ans').val();
		}
	}

	// Navigation clicks
	$('#btn-next-question').on('click', function() {
		saveCurrentAnswer();
		if (currentIndex < questions.length - 1) {
			renderQuestion(currentIndex + 1);
		}
	});

	$('#btn-prev-question').on('click', function() {
		saveCurrentAnswer();
		if (currentIndex > 0) {
			renderQuestion(currentIndex - 1);
		}
	});

	// Finish Quiz
	$('#btn-finish-quiz').on('click', function() {
		saveCurrentAnswer();
		submitQuiz();
	});

	function submitQuiz() {
		clearInterval(timerInterval);
		var $btn = $('#btn-finish-quiz');
		$btn.prop('disabled', true).text('Evaluating Answers...');

		$.post(webtivusLMS.ajaxUrl, {
			action: 'webtivus_submit_quiz',
			nonce: webtivusLMS.nonce,
			attempt_id: attemptId,
			quiz_id: quizId,
			course_id: courseId,
			answers: userAnswers
		}, function(res) {
			if (res.success) {
				var data = res.data;
				$('#quiz-running-screen').hide();
				$('#quiz-result-screen').show();

				var passFailColor = data.passed ? '#10b981' : '#ef4444';
				var passFailText  = data.passed ? '🎉 Congratulations! You Passed!' : '❌ Not Passed';

				var resHtml = '<h2 style="color:' + passFailColor + '; margin-top:0;">' + passFailText + '</h2>' +
					'<p style="font-size:18px;">Your Score: <strong>' + data.earned_marks + ' / ' + data.total_marks + ' (' + data.percentage + '%)</strong></p>';

				if (tabSwitchCount > 0) {
					resHtml += '<p style="color:#f59e0b; font-size:14px;">⚠️ Recorded tab switch events: ' + tabSwitchCount + '</p>';
				}

				resHtml += '<div style="margin-top:25px;">' +
					'<a href="' + window.location.href + '" class="webtivus-btn webtivus-btn-primary">Retake Quiz</a> ' +
					'<a href="' + (document.referrer || (webtivusLMS.siteUrl + '/student-dashboard/')) + '" class="webtivus-btn" style="background:#374151; margin-left:10px;">Back to Course</a>' +
				'</div>';

				$('#quiz-result-card').html(resHtml);
			} else {
				alert(res.data && res.data.message ? res.data.message : 'Error submitting quiz');
				$btn.prop('disabled', false).text('Submit Quiz');
			}
		}).fail(function() {
			alert('Submission failed due to a network or server error. Please try again.');
			$btn.prop('disabled', false).text('Submit Quiz');
		});
	}

	// Countdown Timer
	function startTimer() {
		if (timeLimit <= 0) {
			$('#quiz-timer-display').text('⏱️ Unlimited Time');
			return;
		}

		timerInterval = setInterval(function() {
			remainingSec--;
			if (remainingSec <= 0) {
				clearInterval(timerInterval);
				alert('Time has expired! Submitting answers automatically.');
				submitQuiz();
				return;
			}
			var m = Math.floor(remainingSec / 60);
			var s = remainingSec % 60;
			$('#timer-countdown').text((m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s);
		}, 1000);
	}

	// Anti-Cheat Tab Switch Proctoring
	function setupProctoring() {
		if (!tabMonitor) return;

		document.addEventListener('visibilitychange', function() {
			if (document.hidden) {
				tabSwitchCount++;
				$.post(webtivusLMS.ajaxUrl, {
					action: 'webtivus_log_tab_switch',
					nonce: webtivusLMS.nonce,
					attempt_id: attemptId
				});
				alert('⚠️ SECURITY ALERT: You left the examination tab! This event has been permanently logged.');
			}
		});
	}
});
