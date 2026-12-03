/**
 * Webtivus LMS Frontend Instructor Dashboard & Course Builder
 */

(function($) {
	var cfg = window.webtivusInstructorConfig || {};
	var lms = window.webtivusLMS || {};
	var webtivusAjaxUrl = cfg.ajaxUrl || lms.ajaxUrl || '';
	var webtivusNonce   = cfg.nonce || lms.nonce || '';
	var submitCourseBtn = cfg.submitCourseBtn || '🚀 Save & Publish Course';

	function webtivusCloseModals() {
		$('.webtivus-modal-overlay').fadeOut(120);
	}

	function webtivusCleanTitle(str) {
		if (!str) return '';
		var d = document.createElement('div');
		d.innerHTML = str;
		var decoded = d.textContent || d.innerText || str;
		d.textContent = decoded;
		return d.innerHTML;
	}

	function webtivusResetCourseForm() {
		var $form = $('#webtivus-instructor-course-form');
		if ($form.length) {
			$form[0].reset();
			$('#course_id').val('0');
			$('#course_thumbnail_id').val('0');
			$('#course_thumbnail_removed').val('0');
			$('#course-thumbnail-preview').attr('src', '').hide();
			$('#course-thumbnail-placeholder').show();
			$('#btn-remove-course-thumbnail').hide();
			$('#inst-course-form-heading').html('➕ Create &amp; Publish New Course');
			$('#inst-course-form-subheading').text('Build interactive masterclasses with videos, curriculum, pricing, and outcomes directly from your instructor control center.');
			$('#btn-create-course-submit').text(submitCourseBtn);
			$('#inst-course-msg').html('');
			$('#course-pricing-inputs').hide();
			$('#webtivus-curriculum-topics-list').empty();
			$('#webtivus-curriculum-empty').show();
			$('#webtivus-curriculum-loading').hide();
		}
	}

	function loadCourseCurriculum(courseId) {
		if (!courseId || parseInt(courseId, 10) <= 0) {
			$('#webtivus-curriculum-empty').show();
			$('#webtivus-curriculum-loading').hide();
			$('#webtivus-curriculum-topics-list').empty();
			return;
		}

		$('#webtivus-curriculum-loading').show();
		$('#webtivus-curriculum-empty').hide();
		$('#webtivus-curriculum-topics-list').empty();

		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_get_curriculum',
			nonce: webtivusNonce,
			course_id: courseId
		}, function(res) {
			$('#webtivus-curriculum-loading').hide();
			if (res && res.success && res.data.curriculum) {
				var list = res.data.curriculum;
				if (list.length === 0) {
					$('#webtivus-curriculum-empty').show();
					return;
				}

				var html = '';
				list.forEach(function(topic) {
					var itemsCount = topic.items ? topic.items.length : 0;
					html += '<div class="webtivus-curriculum-topic" data-topic-id="' + topic.id + '">';
					html += '  <div class="webtivus-curriculum-topic-header">';
					html += '    <div class="webtivus-curriculum-topic-title">';
					html += '      <span style="font-size:16px;">📂</span>';
					html += '      <span>' + webtivusCleanTitle(topic.topic_name) + '</span>';
					html += '      <span style="font-size:12px; font-weight:600; color:#64748b; background:#e2e8f0; padding:2px 8px; border-radius:12px; margin-left:6px;">' + itemsCount + ' items</span>';
					html += '    </div>';
					html += '    <div class="webtivus-curriculum-topic-actions">';
					html += '      <button type="button" class="webtivus-btn" onclick="webtivusOpenLessonModal(' + topic.id + ', 0);" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; font-size:12px; font-weight:700; padding:5px 11px; border-radius:6px; cursor:pointer;">+ Lesson</button>';
					html += '      <button type="button" class="webtivus-btn" onclick="webtivusOpenQuizModal(' + topic.id + ', 0);" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:12px; font-weight:700; padding:5px 11px; border-radius:6px; cursor:pointer;">+ Quiz</button>';
					html += '      <button type="button" class="webtivus-btn" onclick="webtivusOpenAssignmentModal(' + topic.id + ', 0);" style="background:#f3e8ff; color:#7e22ce; border:1px solid #d8b4fe; font-size:12px; font-weight:700; padding:5px 11px; border-radius:6px; cursor:pointer;">+ Assignment</button>';
					html += '      <button type="button" class="webtivus-btn" onclick="webtivusDeleteTopic(' + topic.id + ');" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; font-size:12px; font-weight:700; padding:5px 8px; border-radius:6px; cursor:pointer;" title="Delete Section">🗑️</button>';
					html += '    </div>';
					html += '  </div>';

					html += '  <div class="webtivus-curriculum-items">';
					if (!topic.items || topic.items.length === 0) {
						html += '    <div style="padding:14px; text-align:center; color:#94a3b8; font-size:12.5px; background:#f8fafc; border-radius:6px; border:1px dashed #e2e8f0;">';
						html += '      No learning modules in this section yet. Click <strong>+ Lesson</strong>, <strong>+ Quiz</strong>, or <strong>+ Assignment</strong> above to add content.';
						html += '    </div>';
					} else {
						topic.items.forEach(function(item) {
							var icon = '📹';
							var badgeBg = '#dbeafe';
							var badgeColor = '#1d4ed8';
							if (item.type === 'webtivus_quiz') {
								icon = '📝';
								badgeBg = '#fef3c7';
								badgeColor = '#b45309';
							} else if (item.type === 'webtivus_assignment') {
								icon = '📋';
								badgeBg = '#f3e8ff';
								badgeColor = '#7e22ce';
							}

							html += '    <div class="webtivus-curriculum-item-row" data-item-id="' + item.id + '">';
							html += '      <div class="webtivus-curriculum-item-info">';
							html += '        <span style="font-size:16px;">' + icon + '</span>';
							html += '        <span style="font-weight:600; font-size:13.5px; color:#1e293b;">' + webtivusCleanTitle(item.title) + '</span>';
							html += '        <span style="font-size:11.5px; font-weight:700; padding:2px 8px; border-radius:10px; background:' + badgeBg + '; color:' + badgeColor + ';">' + item.type_label + '</span>';
							if (item.duration) {
								html += '      <span style="font-size:11.5px; color:#64748b; background:#f1f5f9; padding:2px 6px; border-radius:4px;">⏱️ ' + webtivusCleanTitle(item.duration) + '</span>';
							}
							if (item.is_preview) {
								html += '      <span style="font-size:11.5px; font-weight:700; color:#15803d; background:#dcfce7; padding:2px 8px; border-radius:10px;">🎁 Free Preview</span>';
							}
							html += '      </div>';
							html += '      <div class="webtivus-curriculum-item-actions">';
							html += '        <button type="button" class="webtivus-btn" onclick="webtivusEditItem(' + topic.id + ', ' + item.id + ', \'' + item.type + '\');" style="background:#ffffff; color:#334155; border:1px solid #cbd5e1; font-size:12px; font-weight:600; padding:4px 10px; border-radius:6px; cursor:pointer;">✏️ Edit</button>';
							html += '        <button type="button" class="webtivus-btn" onclick="webtivusDeleteItem(' + item.id + ');" style="background:#fee2e2; color:#ef4444; border:1px solid #fecaca; font-size:12px; font-weight:600; padding:4px 8px; border-radius:6px; cursor:pointer;" title="Delete Item">🗑️</button>';
							html += '      </div>';
							html += '    </div>';
						});
					}
					html += '  </div>';
					html += '</div>';
				});

				$('#webtivus-curriculum-topics-list').html(html);
			} else {
				$('#webtivus-curriculum-empty').show();
			}
		}).fail(function() {
			$('#webtivus-curriculum-loading').hide();
			$('#webtivus-curriculum-empty').show();
		});
	}

	function webtivusPromptAddTopic() {
		var courseId = parseInt($('#course_id').val(), 10);

		if (!courseId || courseId <= 0) {
			var title = $('#course_title').val().trim();
			if (!title) {
				alert('Please enter a Course Title first before adding sections.');
				$('#course_title').focus();
				return;
			}

			// Silently save draft first to obtain course_id
			var $btn = $('#btn-add-section-curriculum');
			var orig = $btn.text();
			$btn.prop('disabled', true).text('⏳ Initializing Course Draft...');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_save_course',
				nonce: webtivusNonce,
				course_id: 0,
				course_title: title,
				course_status: 'draft'
			}, function(res) {
				$btn.prop('disabled', false).text(orig);
				if (res && res.success && res.data.course_id) {
					$('#course_id').val(res.data.course_id);
					webtivusShowInlineFrontendTopic();
				} else {
					alert(res.data ? res.data.message : 'Failed to initialize course draft.');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(orig);
				alert('Network error while initializing course.');
			});
			return;
		}

		webtivusShowInlineFrontendTopic();
	}

	function webtivusShowInlineFrontendTopic() {
		if ($('#webtivus-inline-fe-topic').length) {
			$('#inline-fe-topic-name').focus();
			return;
		}

		var html = '<div id="webtivus-inline-fe-topic" style="background:#f8fafc; border:2px dashed #10b981; border-radius:10px; padding:16px; margin-bottom:16px; display:flex; gap:10px; align-items:center;">' +
			'<input type="text" id="inline-fe-topic-name" placeholder="Enter Section / Topic Title (e.g. Section 1: Introduction & Overview)" style="flex:1; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13.5px;">' +
			'<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-save-fe-inline-topic" style="height:40px; padding:0 18px; font-weight:700;">Save Section</button>' +
			'<button type="button" class="webtivus-btn" id="btn-cancel-fe-inline-topic" style="height:40px; padding:0 14px; background:#e2e8f0; color:#475569; font-weight:600;">Cancel</button>' +
		'</div>';

		$('#webtivus-curriculum-empty').hide();
		$('#webtivus-curriculum-topics-list').prepend(html);
		$('#inline-fe-topic-name').focus();
	}

	function submitFrontendInlineTopic() {
		var courseId = parseInt($('#course_id').val(), 10);
		var topicName = $('#inline-fe-topic-name').val();

		if (!topicName || !topicName.trim()) {
			alert('Please enter a section name.');
			$('#inline-fe-topic-name').focus();
			return;
		}

		var $btn = $('#btn-save-fe-inline-topic');
		$btn.prop('disabled', true).text('Saving...');

		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_add_topic',
			nonce: webtivusNonce,
			course_id: courseId,
			topic_name: topicName.trim()
		}, function(res) {
			if (res && res.success) {
				$('#webtivus-inline-fe-topic').remove();
				loadCourseCurriculum(courseId);
			} else {
				alert(res.data ? res.data.message : 'Error adding section.');
				$btn.prop('disabled', false).text('Save Section');
			}
		}).fail(function() {
			alert('Network error while saving section.');
			$btn.prop('disabled', false).text('Save Section');
		});
	}

	$(document).on('click', '#btn-cancel-fe-inline-topic', function() {
		$('#webtivus-inline-fe-topic').remove();
		if ($('#webtivus-curriculum-topics-list').children().length === 0) {
			$('#webtivus-curriculum-empty').show();
		}
	});

	$(document).on('click', '#btn-save-fe-inline-topic', function() {
		submitFrontendInlineTopic();
	});

	$(document).on('keydown', '#inline-fe-topic-name', function(e) {
		if (e.which === 13) {
			e.preventDefault();
			submitFrontendInlineTopic();
		} else if (e.which === 27) {
			$('#btn-cancel-fe-inline-topic').click();
		}
	});

	function webtivusDeleteTopic(topicId) {
		if (!confirm('Are you sure you want to delete this section and all lessons, quizzes and assignments inside it?')) {
			return;
		}
		var courseId = $('#course_id').val();
		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_delete_topic',
			nonce: webtivusNonce,
			topic_id: topicId
		}, function(res) {
			if (res && res.success) {
				loadCourseCurriculum(courseId);
			} else {
				alert(res.data ? res.data.message : 'Error deleting section.');
			}
		});
	}

	function webtivusOpenLessonModal(topicId, itemId) {
		var courseId = parseInt($('#course_id').val(), 10);
		if (!courseId || courseId <= 0) {
			alert('Please create and save your course first before adding lessons.');
			return;
		}
		$('#lesson_modal_topic_id').val(topicId);
		$('#lesson_modal_item_id').val(itemId);
		$('#modal-lesson-msg').html('');

		if (itemId > 0) {
			$('#modal-lesson-title').text('✏️ Edit Video Lesson #' + itemId);
			$('#btn-save-lesson-modal').text('💾 Update Lesson');
			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_get_item_data',
				nonce: webtivusNonce,
				item_id: itemId
			}, function(res) {
				if (res && res.success) {
					var d = res.data;
					$('#lesson_modal_title').val(d.title);
					$('#lesson_modal_video_source').val(d.video_source || 'youtube');
					$('#lesson_modal_video_url').val(d.video_url || '');
					$('#lesson_modal_duration').val(d.duration || '');
					$('#lesson_modal_is_preview').prop('checked', d.is_preview === 'yes');
					$('#lesson_modal_content').val(d.content || '');
				}
			});
		} else {
			$('#modal-lesson-title').text('📹 Add New Video Lesson');
			$('#btn-save-lesson-modal').text('💾 Save Lesson');
			$('#lesson_modal_title').val('');
			$('#lesson_modal_video_source').val('youtube');
			$('#lesson_modal_video_url').val('');
			$('#lesson_modal_duration').val('');
			$('#lesson_modal_is_preview').prop('checked', false);
			$('#lesson_modal_content').val('');
		}

		$('#modal-webtivus-lesson').fadeIn(150);
	}

	function webtivusSubmitLessonModal() {
		var title = $('#lesson_modal_title').val().trim();
		if (!title) {
			alert('Please enter a Lesson Title.');
			$('#lesson_modal_title').focus();
			return;
		}

		var $btn = $('#btn-save-lesson-modal');
		var orig = $btn.text();
		$btn.prop('disabled', true).text('⏳ Saving...');
		$('#modal-lesson-msg').html('');

		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_save_lesson',
			nonce: webtivusNonce,
			item_id: $('#lesson_modal_item_id').val(),
			course_id: $('#course_id').val(),
			topic_id: $('#lesson_modal_topic_id').val(),
			title: title,
			video_source: $('#lesson_modal_video_source').val(),
			video_url: $('#lesson_modal_video_url').val(),
			duration: $('#lesson_modal_duration').val(),
			is_preview: $('#lesson_modal_is_preview').is(':checked') ? 'yes' : 'no',
			content: $('#lesson_modal_content').val()
		}, function(res) {
			$btn.prop('disabled', false).text(orig);
			if (res && res.success) {
				webtivusCloseModals();
				loadCourseCurriculum($('#course_id').val());
			} else {
				$('#modal-lesson-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error saving lesson.') + '</span>');
			}
		}).fail(function() {
			$btn.prop('disabled', false).text(orig);
			$('#modal-lesson-msg').html('<span style="color:#ef4444;">Network error while saving lesson.</span>');
		});
	}

	function webtivusAddQuizQuestionRow(q) {
		var qIdx = $('#quiz-questions-container .quiz-question-card').length;
		var qTitle = q && q.title ? q.title : '';
		var qType = q && q.type ? q.type : 'single_choice';
		var qMark = q && q.mark ? q.mark : 10;
		var options = q && q.options && q.options.length ? q.options : [
			{ text: 'Option 1', is_correct: 1 },
			{ text: 'Option 2', is_correct: 0 }
		];

		var html = '<div class="quiz-question-card" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:12px; margin-bottom:8px;">';
		html += '  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">';
		html += '    <strong style="font-size:12.5px; color:#0f172a;">Question #' + (qIdx + 1) + '</strong>';
		html += '    <button type="button" onclick="jQuery(this).closest(\'.quiz-question-card\').remove();" style="background:none; border:none; color:#ef4444; font-size:12px; cursor:pointer; font-weight:700;">✕ Delete Question</button>';
		html += '  </div>';
		html += '  <div style="margin-bottom:8px;">';
		html += '    <input type="text" class="q-title webtivus-input" placeholder="Question text..." value="' + $('<div>').text(qTitle).html() + '" style="width:100%; height:36px; border-radius:6px; border:1px solid #cbd5e1; padding:0 10px; font-size:13px; font-weight:600;">';
		html += '  </div>';
		html += '  <div style="display:flex; gap:10px; align-items:center; margin-bottom:10px;">';
		html += '    <select class="q-type webtivus-input" style="height:34px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;">';
		html += '      <option value="single_choice"' + (qType === 'single_choice' ? ' selected' : '') + '>🔘 Single Choice (1 Correct)</option>';
		html += '      <option value="multiple_choice"' + (qType === 'multiple_choice' ? ' selected' : '') + '>☑️ Multiple Choice (Multi Correct)</option>';
		html += '      <option value="true_false"' + (qType === 'true_false' ? ' selected' : '') + '>⚖️ True / False</option>';
		html += '    </select>';
		html += '    <input type="number" class="q-mark webtivus-input" value="' + qMark + '" min="1" style="width:80px; height:34px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;" title="Points for this question">';
		html += '    <span style="font-size:12px; color:#64748b;">Points</span>';
		html += '  </div>';

		html += '  <div class="q-options-wrap">';
		html += '    <label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Answer Choices (Check correct answer):</label>';
		html += '    <div class="q-options-list" style="display:flex; flex-direction:column; gap:6px;">';
		options.forEach(function(opt) {
			var checked = opt.is_correct ? ' checked' : '';
			html += '      <div class="q-option-row" style="display:flex; align-items:center; gap:8px;">';
			html += '        <input type="checkbox" class="opt-correct" value="1"' + checked + ' style="width:16px; height:16px; accent-color:#10b981;" title="Mark as correct answer">';
			html += '        <input type="text" class="opt-text webtivus-input" value="' + $('<div>').text(opt.text).html() + '" placeholder="Answer option text..." style="flex:1; height:32px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;">';
			html += '        <button type="button" onclick="jQuery(this).closest(\'.q-option-row\').remove();" style="background:none; border:none; color:#94a3b8; font-size:14px; cursor:pointer;">&times;</button>';
			html += '      </div>';
		});
		html += '    </div>';
		html += '    <button type="button" onclick="webtivusAddQuizOptionRow(this);" style="background:none; border:none; color:#2563eb; font-size:12px; font-weight:700; cursor:pointer; margin-top:6px; padding:0;">+ Add Choice Option</button>';
		html += '  </div>';
		html += '</div>';

		$('#quiz-questions-container').append(html);
	}

	function webtivusAddQuizOptionRow(btn) {
		var $list = $(btn).siblings('.q-options-list');
		var html = '<div class="q-option-row" style="display:flex; align-items:center; gap:8px;">' +
			'<input type="checkbox" class="opt-correct" value="1" style="width:16px; height:16px; accent-color:#10b981;" title="Mark as correct answer">' +
			'<input type="text" class="opt-text webtivus-input" placeholder="New answer option..." style="flex:1; height:32px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;">' +
			'<button type="button" onclick="jQuery(this).closest(\'.q-option-row\').remove();" style="background:none; border:none; color:#94a3b8; font-size:14px; cursor:pointer;">&times;</button>' +
			'</div>';
		$list.append(html);
	}

	function webtivusOpenQuizModal(topicId, itemId) {
		var courseId = parseInt($('#course_id').val(), 10);
		if (!courseId || courseId <= 0) {
			alert('Please create and save your course first before adding quizzes.');
			return;
		}
		$('#quiz_modal_topic_id').val(topicId);
		$('#quiz_modal_item_id').val(itemId);
		$('#quiz-questions-container').empty();
		$('#modal-quiz-msg').html('');

		if (itemId > 0) {
			$('#modal-quiz-title').text('✏️ Edit Interactive Quiz #' + itemId);
			$('#btn-save-quiz-modal').text('💾 Update Quiz');
			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_get_item_data',
				nonce: webtivusNonce,
				item_id: itemId
			}, function(res) {
				if (res && res.success) {
					var d = res.data;
					$('#quiz_modal_title').val(d.title);
					$('#quiz_modal_time_limit').val(d.time_limit || 15);
					$('#quiz_modal_passing_grade').val(d.passing_grade || 80);
					$('#quiz_modal_max_attempts').val(d.max_attempts || 3);
					$('#quiz_modal_content').val(d.content || '');
					if (d.questions && Array.isArray(d.questions) && d.questions.length) {
						d.questions.forEach(function(q) {
							webtivusAddQuizQuestionRow(q);
						});
					} else {
						webtivusAddQuizQuestionRow();
					}
				}
			});
		} else {
			$('#modal-quiz-title').text('📝 Add New Interactive Quiz');
			$('#btn-save-quiz-modal').text('💾 Save Quiz');
			$('#quiz_modal_title').val('');
			$('#quiz_modal_time_limit').val(15);
			$('#quiz_modal_passing_grade').val(80);
			$('#quiz_modal_max_attempts').val(3);
			$('#quiz_modal_content').val('');
			webtivusAddQuizQuestionRow();
		}

		$('#modal-webtivus-quiz').fadeIn(150);
	}

	function webtivusSubmitQuizModal() {
		var title = $('#quiz_modal_title').val().trim();
		if (!title) {
			alert('Please enter a Quiz Title.');
			$('#quiz_modal_title').focus();
			return;
		}

		var questions = [];
		$('#quiz-questions-container .quiz-question-card').each(function(idx) {
			var $card = $(this);
			var qTitle = $card.find('.q-title').val().trim();
			if (!qTitle) return;

			var qType = $card.find('.q-type').val();
			var qMark = parseFloat($card.find('.q-mark').val()) || 10;
			var options = [];

			$card.find('.q-option-row').each(function() {
				var optText = $(this).find('.opt-text').val().trim();
				if (optText) {
					options.push({
						text: optText,
						is_correct: $(this).find('.opt-correct').is(':checked') ? 1 : 0
					});
				}
			});

			questions.push({
				id: idx,
				title: qTitle,
				type: qType,
				mark: qMark,
				options: options
			});
		});

		var $btn = $('#btn-save-quiz-modal');
		var orig = $btn.text();
		$btn.prop('disabled', true).text('⏳ Saving...');
		$('#modal-quiz-msg').html('');

		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_save_quiz',
			nonce: webtivusNonce,
			item_id: $('#quiz_modal_item_id').val(),
			course_id: $('#course_id').val(),
			topic_id: $('#quiz_modal_topic_id').val(),
			title: title,
			content: $('#quiz_modal_content').val(),
			time_limit: $('#quiz_modal_time_limit').val(),
			passing_grade: $('#quiz_modal_passing_grade').val(),
			max_attempts: $('#quiz_modal_max_attempts').val(),
			questions_json: JSON.stringify(questions)
		}, function(res) {
			$btn.prop('disabled', false).text(orig);
			if (res && res.success) {
				webtivusCloseModals();
				loadCourseCurriculum($('#course_id').val());
			} else {
				$('#modal-quiz-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error saving quiz.') + '</span>');
			}
		}).fail(function() {
			$btn.prop('disabled', false).text(orig);
			$('#modal-quiz-msg').html('<span style="color:#ef4444;">Network error while saving quiz.</span>');
		});
	}

	function webtivusOpenAssignmentModal(topicId, itemId) {
		var courseId = parseInt($('#course_id').val(), 10);
		if (!courseId || courseId <= 0) {
			alert('Please create and save your course first before adding assignments.');
			return;
		}
		$('#assignment_modal_topic_id').val(topicId);
		$('#assignment_modal_item_id').val(itemId);
		$('#modal-assignment-msg').html('');

		if (itemId > 0) {
			$('#modal-assignment-title').text('✏️ Edit Homework Assignment #' + itemId);
			$('#btn-save-assignment-modal').text('💾 Update Assignment');
			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_get_item_data',
				nonce: webtivusNonce,
				item_id: itemId
			}, function(res) {
				if (res && res.success) {
					var d = res.data;
					$('#assignment_modal_title').val(d.title);
					$('#assignment_modal_total_points').val(d.total_points || 100);
					$('#assignment_modal_pass_points').val(d.pass_points || 60);
					$('#assignment_modal_content').val(d.content || '');
				}
			});
		} else {
			$('#modal-assignment-title').text('📋 Add Homework Assignment');
			$('#btn-save-assignment-modal').text('💾 Save Assignment');
			$('#assignment_modal_title').val('');
			$('#assignment_modal_total_points').val(100);
			$('#assignment_modal_pass_points').val(60);
			$('#assignment_modal_content').val('');
		}

		$('#modal-webtivus-assignment').fadeIn(150);
	}

	function webtivusSubmitAssignmentModal() {
		var title = $('#assignment_modal_title').val().trim();
		if (!title) {
			alert('Please enter an Assignment Title.');
			$('#assignment_modal_title').focus();
			return;
		}

		var $btn = $('#btn-save-assignment-modal');
		var orig = $btn.text();
		$btn.prop('disabled', true).text('⏳ Saving...');
		$('#modal-assignment-msg').html('');

		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_save_assignment',
			nonce: webtivusNonce,
			item_id: $('#assignment_modal_item_id').val(),
			course_id: $('#course_id').val(),
			topic_id: $('#assignment_modal_topic_id').val(),
			title: title,
			total_points: $('#assignment_modal_total_points').val(),
			pass_points: $('#assignment_modal_pass_points').val(),
			content: $('#assignment_modal_content').val()
		}, function(res) {
			$btn.prop('disabled', false).text(orig);
			if (res && res.success) {
				webtivusCloseModals();
				loadCourseCurriculum($('#course_id').val());
			} else {
				$('#modal-assignment-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error saving assignment.') + '</span>');
			}
		}).fail(function() {
			$btn.prop('disabled', false).text(orig);
			$('#modal-assignment-msg').html('<span style="color:#ef4444;">Network error while saving assignment.</span>');
		});
	}

	function webtivusEditItem(topicId, itemId, type) {
		if (type === 'webtivus_lesson') {
			webtivusOpenLessonModal(topicId, itemId);
		} else if (type === 'webtivus_quiz') {
			webtivusOpenQuizModal(topicId, itemId);
		} else if (type === 'webtivus_assignment') {
			webtivusOpenAssignmentModal(topicId, itemId);
		}
	}

	function webtivusDeleteItem(itemId) {
		if (!confirm('Are you sure you want to delete this lecture / quiz?')) {
			return;
		}
		var courseId = $('#course_id').val();
		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_delete_item',
			nonce: webtivusNonce,
			item_id: itemId
		}, function(res) {
			if (res && res.success) {
				loadCourseCurriculum(courseId);
			} else {
				alert(res.data ? res.data.message : 'Error deleting item.');
			}
		});
	}

	function webtivusEditCourse(courseId) {
		webtivusResetCourseForm();
		$('.webtivus-dash-nav li[data-tab="tab-inst-create"]').click();
		$('#inst-course-form-heading').html('✏️ Edit Course #' + courseId);
		$('#inst-course-msg').html('<span style="color:#64748b;">⏳ Loading course details...</span>');

		$.post(webtivusAjaxUrl, {
			action: 'webtivus_frontend_get_course_data',
			nonce: webtivusNonce,
			course_id: courseId
		}, function(res) {
			if (res && res.success) {
				var d = res.data;
				$('#course_id').val(d.course_id);
				$('#course_title').val(d.title);
				$('#course_excerpt').val(d.excerpt);
				$('#course_content').val(d.content);
				$('#course_duration').val(d.duration);
				$('#course_status').val(d.status);
				$('#course_intro_video_source').val(d.intro_video_source || 'youtube');
				$('#course_intro_video_url').val(d.intro_video_url || '');
				$('#course_learning_outcomes').val(d.learning_outcomes || '');
				$('#course_requirements').val(d.requirements || '');
				$('#course_target_audience').val(d.target_audience || '');

				if (d.category_id) {
					$('#course_category').val(d.category_id);
				}
				if (d.level) {
					$('#course_level').val(d.level);
				}

				$('input[name="course_price_type"][value="' + d.price_type + '"]').prop('checked', true);
				if (d.price_type === 'paid') {
					$('#course-pricing-inputs').show();
					$('#course_regular_price').val(d.regular_price);
					$('#course_sale_price').val(d.sale_price);
				} else {
					$('#course-pricing-inputs').hide();
				}

				if (d.thumbnail_url) {
					$('#course_thumbnail_id').val(d.thumbnail_id);
					$('#course-thumbnail-preview').attr('src', d.thumbnail_url).show();
					$('#course-thumbnail-placeholder').hide();
					$('#btn-remove-course-thumbnail').show();
				}

				$('#btn-create-course-submit').text('💾 Update Course Changes');
				$('#inst-course-msg').html('');

				loadCourseCurriculum(d.course_id);
			} else {
				$('#inst-course-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Failed to load course details.') + '</span>');
			}
		}).fail(function() {
			$('#inst-course-msg').html('<span style="color:#ef4444;">Network communication error while fetching course data.</span>');
		});
	}

	// Expose helpers globally for inline onclick handlers in instructor dashboard markup
	window.webtivusCloseModals           = webtivusCloseModals;
	window.webtivusCleanTitle            = webtivusCleanTitle;
	window.webtivusResetCourseForm       = webtivusResetCourseForm;
	window.loadCourseCurriculum          = loadCourseCurriculum;
	window.webtivusPromptAddTopic        = webtivusPromptAddTopic;
	window.webtivusShowInlineFrontendTopic = webtivusShowInlineFrontendTopic;
	window.submitFrontendInlineTopic     = submitFrontendInlineTopic;
	window.webtivusDeleteTopic           = webtivusDeleteTopic;
	window.webtivusOpenLessonModal       = webtivusOpenLessonModal;
	window.webtivusSubmitLessonModal     = webtivusSubmitLessonModal;
	window.webtivusAddQuizQuestionRow    = webtivusAddQuizQuestionRow;
	window.webtivusAddQuizOptionRow      = webtivusAddQuizOptionRow;
	window.webtivusOpenQuizModal         = webtivusOpenQuizModal;
	window.webtivusSubmitQuizModal       = webtivusSubmitQuizModal;
	window.webtivusOpenAssignmentModal   = webtivusOpenAssignmentModal;
	window.webtivusSubmitAssignmentModal = webtivusSubmitAssignmentModal;
	window.webtivusEditItem              = webtivusEditItem;
	window.webtivusDeleteItem            = webtivusDeleteItem;
	window.webtivusEditCourse            = webtivusEditCourse;

	$(document).ready(function() {
		// Tab switching for all tabs in Instructor Dashboard
		$('.webtivus-dash-nav li').on('click', function() {
			var tabId = $(this).data('tab');
			if (!tabId) return;

			$('.webtivus-dash-nav li').removeClass('active');
			$(this).addClass('active');

			$('.webtivus-dash-pane').hide();
			$('#' + tabId).fadeIn(150);
		});

		// Check URL parameter for initial active tab (e.g. ?tab=tab-inst-courses)
		var urlParams = new URLSearchParams(window.location.search);
		var requestedTab = urlParams.get('tab');
		if (requestedTab && $('.webtivus-dash-nav li[data-tab="' + requestedTab + '"]').length) {
			$('.webtivus-dash-nav li[data-tab="' + requestedTab + '"]').click();
		}

		// Toggle Pricing inputs on radio change
		$('input[name="course_price_type"]').on('change', function() {
			if ($(this).val() === 'paid') {
				$('#course-pricing-inputs').css('display', 'grid');
			} else {
				$('#course-pricing-inputs').hide();
			}
		});

		// Thumbnail Media Picker using wp.media
		var courseThumbFrame;
		$('#btn-select-course-thumbnail').on('click', function(e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) {
				alert('WordPress media uploader is not loaded. Please ensure you are logged in with media upload permissions.');
				return;
			}

			if (courseThumbFrame) {
				courseThumbFrame.open();
				return;
			}

			courseThumbFrame = wp.media({
				title: 'Select Course Thumbnail Artwork',
				button: { text: 'Use As Course Thumbnail' },
				multiple: false,
				library: { type: 'image' }
			});

			courseThumbFrame.on('select', function() {
				var attachment = courseThumbFrame.state().get('selection').first().toJSON();
				$('#course_thumbnail_id').val(attachment.id);
				$('#course_thumbnail_removed').val('0');
				var imgUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
				$('#course-thumbnail-preview').attr('src', imgUrl).show();
				$('#course-thumbnail-placeholder').hide();
				$('#btn-remove-course-thumbnail').show();
			});

			courseThumbFrame.open();
		});

		$('#btn-remove-course-thumbnail').on('click', function(e) {
			e.preventDefault();
			$('#course_thumbnail_id').val('0');
			$('#course_thumbnail_removed').val('1');
			$('#course-thumbnail-preview').attr('src', '').hide();
			$('#course-thumbnail-placeholder').show();
			$(this).hide();
		});

		// Private Media Manager Launcher using wp.media
		var privateMediaFrame;
		$('#btn-open-frontend-media').on('click', function(e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) {
				alert('WordPress media uploader is not loaded.');
				return;
			}

			if (privateMediaFrame) {
				privateMediaFrame.open();
				return;
			}

			privateMediaFrame = wp.media({
				title: 'Private Course Media Manager (Upload Videos, PDFs & Artwork)',
				button: { text: 'Select / View' },
				multiple: true
			});

			privateMediaFrame.on('close', function() {
				window.location.reload();
			});

			privateMediaFrame.open();
		});

		// Course Creation & Update Form AJAX Submit
		$('#webtivus-instructor-course-form').on('submit', function(e) {
			e.preventDefault();
			var $btn = $('#btn-create-course-submit');
			var $msg = $('#inst-course-msg');
			var origText = $btn.text();

			$btn.prop('disabled', true).text('⏳ Processing Course...');
			$msg.html('');

			var formData = {
				action: 'webtivus_frontend_save_course',
				nonce: webtivusNonce,
				course_id: $('#course_id').val(),
				course_title: $('#course_title').val(),
				course_excerpt: $('#course_excerpt').val(),
				course_content: $('#course_content').val(),
				course_category: $('#course_category').val(),
				course_level: $('#course_level').val(),
				course_price_type: $('input[name="course_price_type"]:checked').val(),
				course_regular_price: $('#course_regular_price').val(),
				course_sale_price: $('#course_sale_price').val(),
				course_duration: $('#course_duration').val(),
				course_thumbnail_id: $('#course_thumbnail_id').val(),
				course_thumbnail_removed: $('#course_thumbnail_removed').val(),
				course_intro_video_source: $('#course_intro_video_source').val(),
				course_intro_video_url: $('#course_intro_video_url').val(),
				course_learning_outcomes: $('#course_learning_outcomes').val(),
				course_requirements: $('#course_requirements').val(),
				course_target_audience: $('#course_target_audience').val(),
				course_status: $('#course_status').val()
			};

			$.post(webtivusAjaxUrl, formData, function(res) {
				$btn.prop('disabled', false).text(origText);
				if (res && res.success) {
					var viewLink = res.data.permalink ? ' <a href="' + res.data.permalink + '" target="_blank" style="color:var(--webtivus-primary, #10b981); text-decoration:underline; font-weight:700; margin-left:8px;">View Course Live &rarr;</a>' : '';
					$msg.html('<div style="padding:12px 16px; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; color:#065f46; margin-top:12px;">' + res.data.message + viewLink + '</div>');
					setTimeout(function() {
						var url = new URL(window.location.href);
						url.searchParams.set('tab', 'tab-inst-courses');
						window.location.href = url.toString();
					}, 1500);
				} else {
					$msg.html('<div style="padding:12px 16px; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; color:#b91c1c; margin-top:12px;">' + (res.data ? res.data.message : 'Error saving course.') + '</div>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(origText);
				$msg.html('<div style="padding:12px 16px; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; color:#b91c1c; margin-top:12px;">Network communication error while saving course.</div>');
			});
		});

		// Withdrawal Form Submit
		$('#webtivus-withdrawal-form').on('submit', function(e) {
			e.preventDefault();
			var $btn = $('#btn-submit-withdrawal');
			var $msg = $('#withdrawal-msg');
			var orig = $btn.text();

			$btn.prop('disabled', true).text('⏳ Submitting...');
			$msg.html('');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_request_withdrawal',
				nonce: webtivusNonce,
				amount: $('#withdrawal-amount').val(),
				method: $('#withdrawal-method').val(),
				details: $('#withdrawal-details').val()
			}, function(res) {
				$btn.prop('disabled', false).text(orig);
				if (res && res.success) {
					$msg.html('<span style="color:#10b981;">' + res.data.message + '</span>');
					setTimeout(function() { window.location.reload(); }, 1200);
				} else {
					$msg.html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error') + '</span>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(orig);
				$msg.html('<span style="color:#ef4444;">Network error.</span>');
			});
		});

		// Profile Form Submit
		$('#webtivus-instructor-profile-form').on('submit', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $('#btn-save-instructor-profile');
			var $msg = $('#instructor-profile-msg');
			var orig = $btn.text();

			$btn.prop('disabled', true).text('⏳ Saving...');
			$msg.html('');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_update_instructor_profile',
				nonce: webtivusNonce,
				display_name: $form.find('input[name="display_name"]').val(),
				email: $form.find('input[name="email"]').val(),
				bio: $form.find('textarea[name="bio"]').val(),
				current_password: $form.find('input[name="current_password"]').val(),
				new_password: $form.find('input[name="new_password"]').val()
			}, function(res) {
				$btn.prop('disabled', false).text(orig);
				if (res && res.success) {
					$msg.html('<span style="color:#10b981;">' + res.data.message + '</span>');
					$form.find('input[name="new_password"]').val('');
					$form.find('input[name="current_password"]').val('');
				} else {
					$msg.html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error') + '</span>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(orig);
				$msg.html('<span style="color:#ef4444;">Network communication error.</span>');
			});
		});
	});
})(jQuery);
