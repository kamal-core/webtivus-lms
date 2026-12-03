/**
 * Webtivus LMS Admin Script
 */

jQuery(document).ready(function($) {
	// ==========================================
	// Tab Switching
	// ==========================================
	$('.webtivus-tab-btn').on('click', function() {
		var tabId = $(this).data('tab');
		$('.webtivus-tab-btn').removeClass('active');
		$(this).addClass('active');

		$('.webtivus-tab-content').hide();
		$('#' + tabId).show();
	});

	// ==========================================
	// Price Radio Switch
	// ==========================================
	$('input[name="webtivus_price_type"]').on('change', function() {
		if ($(this).val() === 'paid') {
			$('#pricing-fields').slideDown();
		} else {
			$('#pricing-fields').slideUp();
		}
	});

	// ==========================================
	// Add Topic (Inline Input, No Blocked Prompts)
	// ==========================================
	$('#btn-add-topic').on('click', function() {
		if ($('#webtivus-inline-add-topic').length) {
			$('#webtivus-inline-add-topic input').focus();
			return;
		}

		var formHtml = '<div id="webtivus-inline-add-topic" style="background:#f1f5f9; border:2px dashed #3b82f6; border-radius:8px; padding:12px 16px; margin-bottom:15px; display:flex; gap:10px; align-items:center;">' +
			'<input type="text" id="inline-topic-title-input" class="regular-text" placeholder="Enter Topic / Module Title (e.g. Section 1: Fundamentals)" style="flex:1; height:36px; padding:0 12px; border-radius:4px; border:1px solid #cbd5e1; font-weight:600; font-size:13.5px;">' +
			'<button type="button" class="button button-primary" id="btn-save-inline-topic">Add Topic</button>' +
			'<button type="button" class="button" id="btn-cancel-inline-topic">Cancel</button>' +
		'</div>';

		$('#webtivus-topics-list').prepend(formHtml);
		$('#inline-topic-title-input').focus();
	});

	$(document).on('click', '#btn-cancel-inline-topic', function() {
		$('#webtivus-inline-add-topic').remove();
	});

	$(document).on('click', '#btn-save-inline-topic', function() {
		submitInlineTopic();
	});

	$(document).on('keydown', '#inline-topic-title-input', function(e) {
		if (e.which === 13) {
			e.preventDefault();
			submitInlineTopic();
		} else if (e.which === 27) {
			$('#webtivus-inline-add-topic').remove();
		}
	});

	function submitInlineTopic() {
		var courseId = $('#webtivus-curriculum-app').data('course-id');
		var topicName = $('#inline-topic-title-input').val();
		if (!topicName || !topicName.trim()) {
			alert('Please enter a topic title.');
			$('#inline-topic-title-input').focus();
			return;
		}

		var $btn = $('#btn-save-inline-topic');
		$btn.prop('disabled', true).text('Adding...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_add_topic',
			nonce: webtivusAdmin.nonce,
			course_id: courseId,
			topic_name: topicName.trim()
		}, function(res) {
			if (res.success) {
				$('#webtivus-inline-add-topic').remove();
				$('#no-topics-placeholder').remove();
				$('#webtivus-topics-list').append(res.data.html);
			} else {
				alert(res.data.message || 'Error creating topic');
				$btn.prop('disabled', false).text('Add Topic');
			}
		}).fail(function() {
			alert('Network error while adding topic.');
			$btn.prop('disabled', false).text('Add Topic');
		});
	}

	// ==========================================
	// Delete Topic
	// ==========================================
	$(document).on('click', '.btn-delete-topic', function() {
		if (!confirm('Are you sure you want to delete this topic and its lessons?')) return;
		var $item = $(this).closest('.webtivus-topic-item');
		var topicId = $(this).data('topic-id');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_delete_topic',
			nonce: webtivusAdmin.nonce,
			topic_id: topicId
		}, function(res) {
			if (res.success) {
				$item.fadeOut(300, function() { $(this).remove(); });
			}
		});
	});

	// ==========================================
	// Add Item (Lesson / Quiz / Assignment - Inline Input)
	// ==========================================
	$(document).on('click', '.btn-add-item', function() {
		var topicId = $(this).data('topic-id');
		var type = $(this).data('type');
		var typeName = (type === 'webtivus_quiz') ? 'Quiz' : ((type === 'webtivus_assignment') ? 'Assignment' : 'Lesson');

		var $list = $('.webtivus-items-list[data-topic-id="' + topicId + '"]');
		if ($list.find('.webtivus-inline-add-item').length) {
			$list.find('.webtivus-inline-add-item input').focus();
			return;
		}

		var formHtml = '<li class="webtivus-inline-add-item" style="padding:10px 14px; background:#eff6ff; border:1px dashed #60a5fa; border-radius:6px; margin-bottom:8px; display:flex; gap:8px; align-items:center;">' +
			'<span class="item-badge">' + typeName + '</span>' +
			'<input type="text" class="inline-item-title-input regular-text" placeholder="Enter ' + typeName + ' Title..." style="flex:1; height:32px; padding:0 8px; border-radius:4px; border:1px solid #93c5fd; font-weight:600;">' +
			'<button type="button" class="button button-primary button-small btn-save-inline-item" data-topic-id="' + topicId + '" data-type="' + type + '">Add ' + typeName + '</button>' +
			'<button type="button" class="button button-small btn-cancel-inline-item">Cancel</button>' +
		'</li>';

		$list.append(formHtml);
		$list.find('.inline-item-title-input').focus();
	});

	$(document).on('click', '.btn-cancel-inline-item', function() {
		$(this).closest('.webtivus-inline-add-item').remove();
	});

	$(document).on('click', '.btn-save-inline-item', function() {
		submitInlineItem($(this).closest('.webtivus-inline-add-item'));
	});

	$(document).on('keydown', '.inline-item-title-input', function(e) {
		if (e.which === 13) {
			e.preventDefault();
			submitInlineItem($(this).closest('.webtivus-inline-add-item'));
		} else if (e.which === 27) {
			$(this).closest('.webtivus-inline-add-item').remove();
		}
	});

	function submitInlineItem($row) {
		var courseId = $('#webtivus-curriculum-app').data('course-id');
		var $btn = $row.find('.btn-save-inline-item');
		var topicId = $btn.data('topic-id');
		var type = $btn.data('type');
		var title = $row.find('.inline-item-title-input').val();

		if (!title || !title.trim()) {
			alert('Please enter a title.');
			$row.find('.inline-item-title-input').focus();
			return;
		}

		$btn.prop('disabled', true).text('Adding...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_create_curriculum_item',
			nonce: webtivusAdmin.nonce,
			course_id: courseId,
			topic_id: topicId,
			type: type,
			title: title.trim()
		}, function(res) {
			if (res.success) {
				var item = res.data;
				var $list = $('.webtivus-items-list[data-topic-id="' + topicId + '"]');
				$row.remove();
				var rowHtml = '<li class="webtivus-item-row" data-item-id="' + item.item_id + '">' +
					'<span class="dashicons ' + item.icon + '"></span>' +
					'<span class="item-title">' + item.title + '</span>' +
					'<span class="item-badge">' + item.type_label + '</span>' +
					'<a href="' + item.edit_link + '" target="_blank" class="button button-small">Edit</a>' +
					'<button type="button" class="btn-unlink-item" data-item-id="' + item.item_id + '" title="Detach from this topic" style="color:#94a3b8; border:none; background:none; cursor:pointer; font-size:15px; padding:0 4px; line-height:1;"><span class="dashicons dashicons-dismiss" style="font-size:16px; width:16px; height:16px;"></span></button>' +
				'</li>';
				$list.append(rowHtml);
			} else {
				alert(res.data.message || 'Error adding item');
				$btn.prop('disabled', false).text('Add');
			}
		}).fail(function() {
			alert('Network error while adding item.');
			$btn.prop('disabled', false).text('Add');
		});
	}

	// ==========================================
	// Attach Existing Published Item (Quiz/Lesson)
	// ==========================================
	var activeAttachTopicId = 0;

	$(document).on('click', '.btn-attach-existing', function() {
		activeAttachTopicId = $(this).data('topic-id');
		var courseId = $('#webtivus-curriculum-app').data('course-id');
		var type = $(this).data('type') || 'webtivus_quiz';

		$('#webtivus-attach-modal').css('display', 'flex');
		$('#webtivus-attach-loading').show();
		$('#webtivus-attach-form').hide();
		$('#webtivus-attach-empty').hide();

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_get_available_items',
			nonce: webtivusAdmin.nonce,
			course_id: courseId,
			type: type
		}, function(res) {
			$('#webtivus-attach-loading').hide();
			if (res.success && res.data.items && res.data.items.length) {
				var $sel = $('#webtivus-select-existing-item').empty();
				$.each(res.data.items, function(i, item) {
					var extra = '';
					if (item.questions_count) {
						extra += ' (' + item.questions_count + ' Questions)';
					}
					if (item.assigned_course_name) {
						extra += ' [Current: ' + item.assigned_course_name + ']';
					} else {
						extra += ' [Unassigned / Standalone]';
					}
					$sel.append('<option value="' + item.id + '">' + item.title + extra + '</option>');
				});
				$('#webtivus-attach-form').show();
			} else {
				$('#webtivus-attach-empty').show();
			}
		});
	});

	// Close Attach Modal
	$(document).on('click', '.webtivus-modal-close-btn', function() {
		$('#webtivus-attach-modal').hide();
	});

	// Confirm Attach Item to Topic
	$('#btn-confirm-attach-item').on('click', function() {
		var itemId = $('#webtivus-select-existing-item').val();
		var courseId = $('#webtivus-curriculum-app').data('course-id');
		if (!itemId || !activeAttachTopicId) return;

		var $btn = $(this);
		$btn.prop('disabled', true).text('Attaching...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_attach_existing_item',
			nonce: webtivusAdmin.nonce,
			item_id: itemId,
			course_id: courseId,
			topic_id: activeAttachTopicId
		}, function(res) {
			$btn.prop('disabled', false).text('📎 Attach to Topic');
			if (res.success) {
				var item = res.data;
				var $list = $('.webtivus-items-list[data-topic-id="' + activeAttachTopicId + '"]');
				var rowHtml = '<li class="webtivus-item-row" data-item-id="' + item.item_id + '">' +
					'<span class="dashicons ' + item.icon + '"></span>' +
					'<span class="item-title">' + item.title + '</span>' +
					'<span class="item-badge">' + item.type_label + '</span>' +
					'<a href="' + item.edit_link + '" target="_blank" class="button button-small">Edit</a>' +
					'<button type="button" class="btn-unlink-item" data-item-id="' + item.item_id + '" title="Detach from this topic" style="color:#94a3b8; border:none; background:none; cursor:pointer; font-size:15px; padding:0 4px; line-height:1;"><span class="dashicons dashicons-dismiss" style="font-size:16px; width:16px; height:16px;"></span></button>' +
				'</li>';
				$list.append(rowHtml);
				$('#webtivus-attach-modal').hide();
			} else {
				alert(res.data.message || 'Error attaching item');
			}
		});
	});

	// Detach / Unlink Item from Topic
	$(document).on('click', '.btn-unlink-item', function() {
		var itemId = $(this).data('item-id');
		var $row = $(this).closest('.webtivus-item-row');
		var title = $row.find('.item-title').text();

		if (!confirm('Detach "' + title + '" from this topic?\n\n(Note: The item will remain in your site and will NOT be deleted).')) {
			return;
		}

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_unlink_curriculum_item',
			nonce: webtivusAdmin.nonce,
			item_id: itemId
		}, function(res) {
			if (res.success) {
				$row.fadeOut(300, function() { $(this).remove(); });
			} else {
				alert(res.data.message || 'Error unlinking item');
			}
		});
	});

	// Dynamic Course -> Topics live loader in Quiz/Lesson side metabox
	$('#webtivus_assigned_course_id').on('change', function() {
		var courseId = $(this).val();
		var $topicSelect = $('#webtivus_assigned_topic_id');
		$topicSelect.empty().append('<option value="0">Loading modules...</option>');

		if (courseId === '0' || !courseId) {
			$topicSelect.empty().append('<option value="0">-- None / Standalone --</option>');
			return;
		}

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_get_course_topics',
			nonce: webtivusAdmin.nonce,
			course_id: courseId
		}, function(res) {
			$topicSelect.empty().append('<option value="0">-- None / Standalone --</option>');
			if (res.success && res.data.topics) {
				$.each(res.data.topics, function(i, t) {
					$topicSelect.append('<option value="' + t.id + '">' + t.topic_name + '</option>');
				});
			}
		});
	});

	// ==========================================
	// AI Auto-Generate Curriculum Outline
	// ==========================================
	$('#btn-ai-generate-curriculum').on('click', function() {
		if (!confirm('AI will automatically create structured modules, lessons, and quizzes based on your course title. Proceed?')) return;
		var courseId = $('#webtivus-curriculum-app').data('course-id');
		var $btn = $(this);
		$btn.prop('disabled', true).text('✨ AI Generating Course Structure...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_ai_generate_curriculum',
			nonce: webtivusAdmin.nonce,
			course_id: courseId
		}, function(res) {
			if (res.success) {
				alert('AI Curriculum Blueprint generated successfully! The page will now reload.');
				window.location.reload();
			} else {
				alert(res.data.message || 'AI Generation failed');
				$btn.prop('disabled', false).text('✨ AI Auto-Generate Curriculum');
			}
		});
	});

	// ==========================================
	// QUIZ QUESTIONS BUILDER (Interactive Engine)
	// ==========================================
	var $quizApp = $('#webtivus-quiz-questions-app');
	if ($quizApp.length) {
		var $jsonInput = $('#webtivus_quiz_questions_json');
		var $questionsList = $('#webtivus-questions-list');
		var questions = [];

		try {
			var raw = $jsonInput.val();
			if (raw) {
				questions = JSON.parse(raw);
			}
		} catch (e) {
			console.error('Webtivus Quiz JSON parse error:', e);
			questions = [];
		}

		if (!Array.isArray(questions)) {
			questions = [];
		}

		function syncQuizJSON() {
			$jsonInput.val(JSON.stringify(questions));
		}

		function getTypeLabel(type) {
			var types = {
				'single_choice': '🔘 Single Choice',
				'multiple_choice': '☑️ Multiple Choice',
				'true_false': '⚖️ True / False',
				'open_ended': '✍️ Essay / Open Ended',
				'fill_in_blank': '📝 Fill in Blanks',
				'short_answer': '💡 Short Answer',
				'matching': '🔄 Matching',
				'image_matching': '🖼️ Image Matching'
			};
			return types[type] || 'Question';
		}

		function escapeHtml(str) {
			if (str === null || typeof str === 'undefined') return '';
			return $('<div>').text(String(str)).html();
		}

		function renderQuizQuestions() {
			$questionsList.empty();

			if (!questions.length) {
				var emptyHtml = '<div class="webtivus-empty-questions">' +
					'<span class="dashicons dashicons-editor-help" style="font-size:42px; width:42px; height:42px; color:#94a3b8; margin-bottom:10px;"></span>' +
					'<h3 style="margin:0 0 6px 0; color:#334155; font-size:16px;">No questions added to this quiz yet</h3>' +
					'<p style="margin:0; font-size:13px; color:#64748b;">Click <strong>➕ Add Question</strong> above to add manually, or click <strong>✨ AI Generate Questions</strong> to auto-create them with Google Gemini!</p>' +
				'</div>';
				$questionsList.html(emptyHtml);
				syncQuizJSON();
				return;
			}

			$.each(questions, function(qIndex, q) {
				var qNum = qIndex + 1;
				var qMark = (typeof q.mark !== 'undefined') ? q.mark : 10;
				var qTitle = q.title || '';
				var qType = q.type || 'single_choice';
				var qExplanation = q.explanation || '';

				var cardHtml = '<div class="webtivus-question-card" data-q-index="' + qIndex + '" style="margin-bottom:18px;">' +
					'<div class="q-card-header">' +
						'<div class="q-meta-left">' +
							'<span class="q-number">#' + qNum + '</span>' +
							'<span class="q-type-badge">' + getTypeLabel(qType) + '</span>' +
						'</div>' +
						'<div class="q-meta-right">' +
							'<label style="font-size:12px; font-weight:600; display:flex; align-items:center; gap:5px; margin:0;">' +
								'Points:' +
								'<input type="number" class="q-mark-input" value="' + qMark + '" min="1" max="100" style="width:60px; height:28px; text-align:center;">' +
							'</label>' +
							(qIndex > 0 ? '<button type="button" class="button button-small btn-move-q-up" title="Move Up">⬆️</button>' : '') +
							(qIndex < questions.length - 1 ? '<button type="button" class="button button-small btn-move-q-down" title="Move Down">⬇️</button>' : '') +
							'<button type="button" class="button button-link-delete btn-delete-question" style="color:#ef4444; font-weight:600; text-decoration:none;">🗑️ Delete</button>' +
						'</div>' +
					'</div>' +
					'<div class="q-card-body">' +
						'<div class="q-title-row">' +
							'<label style="display:block; font-weight:600; font-size:12px; color:#475569; margin-bottom:5px;">Question Title / Description:</label>' +
							'<input type="text" class="q-title-input" value="' + escapeHtml(qTitle) + '" placeholder="e.g. What is WordPress and how does it work?" style="font-size:14px; width:100%; padding:8px 12px; border-radius:4px; border:1px solid #ccd0d4;">' +
						'</div>';

				// Options container for choices
				if (qType === 'single_choice' || qType === 'multiple_choice' || qType === 'true_false') {
					cardHtml += '<div class="q-options-container" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:15px; margin-bottom:15px;">' +
						'<div class="q-options-header" style="font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center;">' +
							'<span>Answer Choices (' + (qType === 'multiple_choice' ? 'Check all correct answers' : 'Select the 1 correct answer') + ')</span>' +
							(qType !== 'true_false' ? '<button type="button" class="button button-small btn-add-option" style="font-size:11px;">➕ Add Option</button>' : '') +
						'</div>' +
						'<div class="q-options-list" style="display:flex; flex-direction:column; gap:10px;">';

					var opts = q.options || [];
					$.each(opts, function(optIndex, opt) {
						var optText = opt.text || '';
						var isCorrect = opt.is_correct ? true : false;
						var inputType = (qType === 'multiple_choice') ? 'checkbox' : 'radio';
						var inputName = 'q_' + qIndex + '_correct';

						cardHtml += '<div class="q-option-row" data-opt-index="' + optIndex + '" style="display:flex; align-items:center; gap:10px; background:#fff; padding:8px 12px; border:1px solid #e2e8f0; border-radius:6px;">' +
							'<label title="Mark as correct answer" style="display:flex; align-items:center; gap:6px; cursor:pointer; font-weight:600; min-width:85px; color:' + (isCorrect ? '#16a34a' : '#64748b') + ';">' +
								'<input type="' + inputType + '" name="' + inputName + '" class="q-opt-correct" ' + (isCorrect ? 'checked' : '') + ' style="margin:0;"> ' +
								(isCorrect ? '<span style="color:#16a34a; font-size:12px;">✅ Correct</span>' : '<span style="color:#94a3b8; font-size:12px;">Choice</span>') +
							'</label>' +
							'<input type="text" class="q-opt-text" value="' + escapeHtml(optText) + '" placeholder="Option text..." style="flex:1; padding:6px 10px; border:1px solid #ccd0d4; border-radius:4px;">' +
							(qType !== 'true_false' ? '<button type="button" class="btn-del-opt" title="Remove option" style="color:#ef4444; cursor:pointer; border:none; background:none; font-size:16px; padding:0 5px;">✕</button>' : '') +
						'</div>';
					});

					cardHtml += '</div></div>';
				} else if (qType === 'open_ended') {
					cardHtml += '<div class="q-options-container" style="background:#f1f5f9; border:1px solid #e2e8f0; border-radius:6px; padding:15px; margin-bottom:15px; font-size:13px; color:#475569;">' +
						'✍️ <strong>Open Ended / Essay Question:</strong> Students will submit a written response. You can grade it manually from Instructor Dashboard.' +
					'</div>';
				} else if (qType === 'short_answer') {
					var expected = (q.options && q.options[0]) ? q.options[0].text : '';
					cardHtml += '<div class="q-options-container" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:15px; margin-bottom:15px;">' +
						'<label style="display:block; font-weight:600; font-size:12px; color:#475569; margin-bottom:5px;">Expected Exact Answer (Case-insensitive comparison):</label>' +
						'<input type="text" class="q-short-ans-input" value="' + escapeHtml(expected) + '" placeholder="e.g. WordPress" style="width:100%; padding:8px 12px; border:1px solid #ccd0d4; border-radius:4px;">' +
					'</div>';
				} else if (qType === 'fill_in_blank') {
					var blanks = (q.options || []).map(function(o) { return o.text; }).join(', ');
					cardHtml += '<div class="q-options-container" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:15px; margin-bottom:15px;">' +
						'<label style="display:block; font-weight:600; font-size:12px; color:#475569; margin-bottom:5px;">Acceptable Blanks / Keywords (Separate multiple answers by commas):</label>' +
						'<input type="text" class="q-fill-blank-input" value="' + escapeHtml(blanks) + '" placeholder="e.g. PHP, MySQL, Apache" style="width:100%; padding:8px 12px; border:1px solid #ccd0d4; border-radius:4px;">' +
					'</div>';
				}

				// Explanation row
				cardHtml += '<div class="q-explanation-row">' +
					'<label style="display:block; font-weight:600; font-size:12px; color:#475569; margin-bottom:4px;">💡 Answer Explanation (Shown to students after completing exam):</label>' +
					'<textarea class="q-explanation-input" rows="2" style="width:100%; border:1px solid #ccd0d4; border-radius:4px; padding:8px 12px; font-size:13px;" placeholder="Explain why the correct answer is right...">' + escapeHtml(qExplanation) + '</textarea>' +
				'</div>';

				cardHtml += '</div></div>';
				$questionsList.append(cardHtml);
			});

			syncQuizJSON();
		}

		// Initial render of existing questions from database!
		renderQuizQuestions();

		// Add Question Handler
		$('#btn-add-question').on('click', function(e) {
			e.preventDefault();
			var selectedType = $('#webtivus-new-question-type').val() || 'single_choice';
			var newQ = {
				id: 'q_' + Date.now(),
				type: selectedType,
				title: '',
				mark: 10,
				explanation: '',
				options: []
			};

			if (selectedType === 'single_choice') {
				newQ.options = [
					{ text: 'Option 1', is_correct: true },
					{ text: 'Option 2', is_correct: false },
					{ text: 'Option 3', is_correct: false },
					{ text: 'Option 4', is_correct: false }
				];
			} else if (selectedType === 'multiple_choice') {
				newQ.options = [
					{ text: 'Option 1', is_correct: true },
					{ text: 'Option 2', is_correct: true },
					{ text: 'Option 3', is_correct: false },
					{ text: 'Option 4', is_correct: false }
				];
			} else if (selectedType === 'true_false') {
				newQ.options = [
					{ text: 'True', is_correct: true },
					{ text: 'False', is_correct: false }
				];
			} else if (selectedType === 'short_answer') {
				newQ.options = [
					{ text: 'Correct Answer', is_correct: true }
				];
			} else if (selectedType === 'fill_in_blank') {
				newQ.options = [
					{ text: 'keyword', is_correct: true }
				];
			}

			questions.push(newQ);
			renderQuizQuestions();

			// Scroll down smoothly to new card
			var $newCard = $questionsList.children().last();
			if ($newCard.length) {
				$('html, body').animate({
					scrollTop: $newCard.offset().top - 80
				}, 300);
				$newCard.find('.q-title-input').focus();
			}
		});

		// Event delegations for question fields
		$questionsList.on('input change', '.q-title-input', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (typeof questions[qIdx] !== 'undefined') {
				questions[qIdx].title = $(this).val();
				syncQuizJSON();
			}
		});

		$questionsList.on('input change', '.q-mark-input', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (typeof questions[qIdx] !== 'undefined') {
				questions[qIdx].mark = parseInt($(this).val(), 10) || 10;
				syncQuizJSON();
			}
		});

		$questionsList.on('input change', '.q-explanation-input', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (typeof questions[qIdx] !== 'undefined') {
				questions[qIdx].explanation = $(this).val();
				syncQuizJSON();
			}
		});

		// Option text changes
		$questionsList.on('input change', '.q-opt-text', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			var optIdx = $(this).closest('.q-option-row').data('opt-index');
			if (questions[qIdx] && questions[qIdx].options && questions[qIdx].options[optIdx]) {
				questions[qIdx].options[optIdx].text = $(this).val();
				syncQuizJSON();
			}
		});

		// Option radio / checkbox is_correct changes
		$questionsList.on('change', '.q-opt-correct', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			var optIdx = $(this).closest('.q-option-row').data('opt-index');
			var q = questions[qIdx];
			if (!q || !q.options) return;

			if (q.type === 'multiple_choice') {
				q.options[optIdx].is_correct = $(this).is(':checked');
			} else {
				// single_choice or true_false
				$.each(q.options, function(i, opt) {
					opt.is_correct = (i === optIdx);
				});
			}
			renderQuizQuestions();
		});

		// Short answer input change
		$questionsList.on('input change', '.q-short-ans-input', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (questions[qIdx]) {
				questions[qIdx].options = [{ text: $(this).val(), is_correct: true }];
				syncQuizJSON();
			}
		});

		// Fill in blank input change
		$questionsList.on('input change', '.q-fill-blank-input', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (questions[qIdx]) {
				var items = $(this).val().split(',').map(function(s) { return s.trim(); }).filter(Boolean);
				questions[qIdx].options = items.map(function(item) {
					return { text: item, is_correct: true };
				});
				syncQuizJSON();
			}
		});

		// Add Option button
		$questionsList.on('click', '.btn-add-option', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (questions[qIdx]) {
				if (!questions[qIdx].options) questions[qIdx].options = [];
				var optNum = questions[qIdx].options.length + 1;
				questions[qIdx].options.push({
					text: 'Option ' + optNum,
					is_correct: false
				});
				renderQuizQuestions();
			}
		});

		// Delete Option button
		$questionsList.on('click', '.btn-del-opt', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			var optIdx = $(this).closest('.q-option-row').data('opt-index');
			if (questions[qIdx] && questions[qIdx].options) {
				if (questions[qIdx].options.length <= 1) {
					alert('A question must have at least one option.');
					return;
				}
				questions[qIdx].options.splice(optIdx, 1);
				renderQuizQuestions();
			}
		});

		// Move Question Up
		$questionsList.on('click', '.btn-move-q-up', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (qIdx > 0) {
				var temp = questions[qIdx];
				questions[qIdx] = questions[qIdx - 1];
				questions[qIdx - 1] = temp;
				renderQuizQuestions();
			}
		});

		// Move Question Down
		$questionsList.on('click', '.btn-move-q-down', function() {
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			if (qIdx < questions.length - 1) {
				var temp = questions[qIdx];
				questions[qIdx] = questions[qIdx + 1];
				questions[qIdx + 1] = temp;
				renderQuizQuestions();
			}
		});

		// Delete Question
		$questionsList.on('click', '.btn-delete-question', function() {
			if (!confirm('Are you sure you want to remove this question?')) return;
			var qIdx = $(this).closest('.webtivus-question-card').data('q-index');
			questions.splice(qIdx, 1);
			renderQuizQuestions();
		});

		// AI Auto-Generate Quiz Questions
		$('#btn-ai-generate-questions').on('click', function(e) {
			e.preventDefault();
			var quizId = $quizApp.data('quiz-id');
			var quizTitle = $('#title').val() || '';
			var $btn = $(this);
			var originalText = $btn.text();
			$btn.prop('disabled', true).text('✨ AI Generating with Gemini...');

			$.post(webtivusAdmin.ajaxUrl, {
				action: 'webtivus_ai_generate_quiz',
				nonce: webtivusAdmin.nonce,
				quiz_id: quizId,
				quiz_title: quizTitle
			}, function(res) {
				$btn.prop('disabled', false).text(originalText);
				if (res.success && res.data && res.data.questions) {
					// Ask to replace or append if questions already exist
					if (questions.length > 0 && confirm('Questions already exist! Click OK to replace all with new AI questions, or Cancel to append them.')) {
						questions = res.data.questions;
					} else if (questions.length === 0) {
						questions = res.data.questions;
					} else {
						questions = questions.concat(res.data.questions);
					}
					renderQuizQuestions();
					alert('🎉 ' + res.data.questions.length + ' Questions generated successfully with Google Gemini! Click "Update" on the top right to save your changes.');
				} else {
					alert(res.data && res.data.message ? res.data.message : 'Failed to generate questions. Please verify your Gemini API key in Settings.');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(originalText);
				alert('Server communication error while generating questions.');
			});
		});
		
}
	// ==========================================
	// 🧑‍🎓 Student Enrolments & Orders Management
	// ==========================================
	// 1. Approve Enrolment
	$(document).on('click', '.btn-webtivus-approve', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var enrolmentId = $btn.data('id');
		var origText = $btn.text();

		$btn.prop('disabled', true).text('⏳ Approving...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_approve_enrolment',
			nonce: webtivusAdmin.nonce,
			enrolment_id: enrolmentId
		}, function(res) {
			if (res && res.success) {
				var $row = $('#enrolment-row-' + enrolmentId);
				var statusHtml = '<span class="status-pill status-enrolled"><span class="status-dot"></span> Enrolled</span>';
				var actionHtml = '<button type="button" class="btn-action-revoke btn-webtivus-reject" data-id="' + enrolmentId + '" title="Revoke student course access">Revoke Access</button>';

				if ($row.find('.col-status').length) {
					$row.find('.col-status').html(statusHtml);
				} else {
					$row.find('td:nth-child(7)').html(statusHtml);
				}

				if ($row.find('.col-actions').length) {
					$row.find('.col-actions').html(actionHtml);
				} else {
					$row.find('td:nth-child(9)').html(actionHtml);
				}
			} else {
				alert(res && res.data && res.data.message ? res.data.message : 'Error approving enrolment');
				$btn.prop('disabled', false).text(origText);
			}
		}).fail(function() {
			alert('Network error while approving enrolment');
			$btn.prop('disabled', false).text(origText);
		});
	});

	// 2. Reject / Revoke Enrolment
	$(document).on('click', '.btn-webtivus-reject', function(e) {
		e.preventDefault();
		if (!confirm('Are you sure you want to cancel / revoke this student enrollment?')) {
			return;
		}

		var $btn = $(this);
		var enrolmentId = $btn.data('id');
		var origText = $btn.text();

		$btn.prop('disabled', true).text('⏳ Cancelling...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_reject_enrolment',
			nonce: webtivusAdmin.nonce,
			enrolment_id: enrolmentId
		}, function(res) {
			if (res && res.success) {
				var $row = $('#enrolment-row-' + enrolmentId);
				var statusHtml = '<span class="status-pill status-cancelled"><span class="status-dot"></span> Cancelled</span>';
				var actionHtml = '<button type="button" class="btn-action-reactivate btn-webtivus-approve" data-id="' + enrolmentId + '" title="Re-activate student access">Re-Activate</button>';

				if ($row.find('.col-status').length) {
					$row.find('.col-status').html(statusHtml);
				} else {
					$row.find('td:nth-child(7)').html(statusHtml);
				}

				if ($row.find('.col-actions').length) {
					$row.find('.col-actions').html(actionHtml);
				} else {
					$row.find('td:nth-child(9)').html(actionHtml);
				}
			} else {
				alert(res && res.data && res.data.message ? res.data.message : 'Error cancelling enrolment');
				$btn.prop('disabled', false).text(origText);
			}
		}).fail(function() {
			alert('Network error while cancelling enrolment');
			$btn.prop('disabled', false).text(origText);
		});
	});

	// 3. Manual Enroll Student Modal
	$(document).on('click', '#btn-open-manual-enroll', function() {
		$('#webtivus-manual-enroll-modal').css('display', 'flex').hide().fadeIn(200);
		$('#manual-enroll-msg').html('');
	});

	$(document).on('click', '#btn-close-manual-enroll, #btn-close-manual-enroll-btn', function() {
		$('#webtivus-manual-enroll-modal').fadeOut(200);
	});

	$(document).on('click', '#webtivus-manual-enroll-modal', function(e) {
		if ($(e.target).is('#webtivus-manual-enroll-modal')) {
			$('#webtivus-manual-enroll-modal').fadeOut(200);
		}
	});

	$(document).on('submit', '#webtivus-manual-enroll-form', function(e) {
		e.preventDefault();
		var $btn = $('#btn-submit-manual-enroll');
		var $msg = $('#manual-enroll-msg');
		var studentId = $('#manual-student-id').val();
		var courseId = $('#manual-course-id').val();

		$btn.prop('disabled', true).text('⏳ Enrolling...');
		$msg.html('');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_manual_enroll',
			nonce: webtivusAdmin.nonce,
			user_id: studentId,
			course_id: courseId
		}, function(res) {
			$btn.prop('disabled', false).text('Grant Access & Enroll →');
			if (res && res.success) {
				$msg.html('<span style="color:#10b981; font-weight:700;">' + res.data.message + '</span>');
				setTimeout(function() {
					location.reload();
				}, 900);
			} else {
				$msg.html('<span style="color:#ef4444; font-weight:600;">' + (res.data ? res.data.message : 'Error enrolling student') + '</span>');
			}
		}).fail(function() {
			$btn.prop('disabled', false).text('Grant Access & Enroll →');
			$msg.html('<span style="color:#ef4444; font-weight:600;">Network communication error.</span>');
		});
	});

	// 4. Live Table Instant Search Filter
	$(document).on('keyup search input', '#webtivus-enrolment-search', function() {
		var val = $(this).val().toLowerCase().trim();
		var matchCount = 0;
		$('#webtivus-enrolments-table tbody tr').each(function() {
			var $tr = $(this);
			if ($tr.hasClass('no-records-row')) return;
			var text = $tr.text().toLowerCase();
			if (val === '' || text.indexOf(val) !== -1) {
				$tr.show();
				matchCount++;
			} else {
				$tr.hide();
			}
		});

		if (matchCount === 0 && val !== '') {
			if (!$('#webtivus-no-live-matches').length) {
				$('#webtivus-enrolments-table tbody').append('<tr id="webtivus-no-live-matches" class="no-records-row"><td colspan="9" style="text-align:center; padding:35px 20px; color:#64748b;">🔍 No matching records found for "<strong>' + $('<div>').text(val).html() + '</strong>"</td></tr>');
			}
		} else {
			$('#webtivus-no-live-matches').remove();
		}
	});

	// 5. 1-Click Export CSV
	$(document).on('click', '#btn-export-enrolments-csv', function(e) {
		e.preventDefault();
		var csv = [];
		var headers = ['ID', 'Student Name', 'Student Email', 'Course', 'Gateway', 'Amount', 'Reference / TrxID', 'Status', 'Date'];
		csv.push(headers.join(','));

		$('#webtivus-enrolments-table tbody tr:visible').each(function() {
			var $tr = $(this);
			if ($tr.hasClass('no-records-row')) return;

			var id = $tr.find('.col-id').text().trim().replace('#', '');
			var name = $tr.find('.student-name').text().trim();
			var email = $tr.find('.student-email').text().trim();
			var course = $tr.find('.course-title-text').text().trim();
			var gateway = $tr.find('.col-method').text().trim();
			var amount = $tr.find('.col-amount').text().trim().replace(/,/g, '');
			var ref = $tr.find('.col-ref').text().trim().replace(/\s+/g, ' ');
			var status = $tr.find('.col-status').text().trim();
			var date = $tr.find('.col-date').text().trim().replace(/\s+/g, ' ');

			var row = [
				id,
				'"' + name.replace(/"/g, '""') + '"',
				'"' + email.replace(/"/g, '""') + '"',
				'"' + course.replace(/"/g, '""') + '"',
				'"' + gateway.replace(/"/g, '""') + '"',
				'"' + amount.replace(/"/g, '""') + '"',
				'"' + ref.replace(/"/g, '""') + '"',
				'"' + status.replace(/"/g, '""') + '"',
				'"' + date.replace(/"/g, '""') + '"'
			];
			csv.push(row.join(','));
		});

		var csvContent = '\uFEFF' + csv.join('\n');
		var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = 'webtivus_enrolments_' + new Date().toISOString().slice(0, 10) + '.csv';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
	});

	// ==========================================
	// Instructor Withdrawals & Payout Management
	// ==========================================

	// 1. Copy Account Details
	$(document).on('click', '.btn-copy-account', function(e) {
		e.preventDefault();
		var text = $(this).data('text');
		var $btn = $(this);
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(function() {
				var orig = $btn.text();
				$btn.text('✓ Copied');
				setTimeout(function() { $btn.text(orig); }, 1500);
			});
		} else {
			var $temp = $('<textarea>');
			$('body').append($temp);
			$temp.val(text).select();
			document.execCommand('copy');
			$temp.remove();
			var orig = $btn.text();
			$btn.text('✓ Copied');
			setTimeout(function() { $btn.text(orig); }, 1500);
		}
	});

	// 2. Approve Withdrawal (Mark as Paid)
	$(document).on('click', '.btn-webtivus-approve-withdrawal', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var withdrawalId = $btn.data('id');

		if (!confirm('Are you sure you want to approve this withdrawal and mark it as Paid?')) {
			return;
		}

		var origText = $btn.text();
		$btn.prop('disabled', true).text('⏳ Updating...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_approve_withdrawal',
			nonce: webtivusAdmin.nonce,
			withdrawal_id: withdrawalId
		}, function(res) {
			if (res && res.success) {
				var $row = $('#withdrawal-row-' + withdrawalId);
				$row.find('.col-status').html('<span class="badge-status-pill pill-status-active">✓ Paid &amp; Approved</span>');
				$row.find('.col-actions').html('<span class="status-finalized-tag" style="color:#10b981; font-weight:700; font-size:12px;">✓ Paid</span>');
				$row.removeClass('status-is-pending').addClass('status-is-approved');
			} else {
				alert(res && res.data && res.data.message ? res.data.message : 'Error approving withdrawal');
				$btn.prop('disabled', false).text(origText);
			}
		}).fail(function() {
			alert('Network error approving withdrawal');
			$btn.prop('disabled', false).text(origText);
		});
	});

	// 3. Reject Withdrawal
	$(document).on('click', '.btn-webtivus-reject-withdrawal', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var withdrawalId = $btn.data('id');

		var note = prompt('Please enter a note for rejecting this withdrawal (funds will be restored to instructor balance):', 'Account details unverified');
		if (note === null) {
			return;
		}

		var origText = $btn.text();
		$btn.prop('disabled', true).text('⏳');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_reject_withdrawal',
			nonce: webtivusAdmin.nonce,
			withdrawal_id: withdrawalId,
			note: note
		}, function(res) {
			if (res && res.success) {
				var $row = $('#withdrawal-row-' + withdrawalId);
				$row.find('.col-status').html('<span class="badge-status-pill pill-status-cancelled">✕ Rejected</span>');
				$row.find('.col-actions').html('<span class="status-finalized-tag" style="color:#ef4444; font-weight:600; font-size:12px;">✕ Rejected</span>');
				$row.removeClass('status-is-pending').addClass('status-is-rejected');
			} else {
				alert(res && res.data && res.data.message ? res.data.message : 'Error rejecting withdrawal');
				$btn.prop('disabled', false).text(origText);
			}
		}).fail(function() {
			alert('Network error rejecting withdrawal');
			$btn.prop('disabled', false).text(origText);
		});
	});

	// 4. Live Table Instant Search Filter for Withdrawals
	$(document).on('keyup search input', '#webtivus-withdrawal-search', function() {
		var val = $(this).val().toLowerCase().trim();
		var matchCount = 0;
		$('#webtivus-withdrawals-table tbody tr').each(function() {
			var $tr = $(this);
			if ($tr.hasClass('no-records-row')) return;
			var text = $tr.text().toLowerCase();
			if (val === '' || text.indexOf(val) !== -1) {
				$tr.show();
				matchCount++;
			} else {
				$tr.hide();
			}
		});

		if (matchCount === 0 && val !== '') {
			if (!$('#webtivus-no-withdrawal-matches').length) {
				$('#webtivus-withdrawals-table tbody').append('<tr id="webtivus-no-withdrawal-matches" class="no-records-row"><td colspan="8" style="text-align:center; padding:35px 20px; color:#64748b;">🔍 No matching withdrawal records found for "<strong>' + $('<div>').text(val).html() + '</strong>"</td></tr>');
			}
		} else {
			$('#webtivus-no-withdrawal-matches').remove();
		}
	});

	// 5. 1-Click Export Withdrawals CSV
	$(document).on('click', '#btn-export-withdrawals-csv', function(e) {
		e.preventDefault();
		var csv = [];
		var headers = ['ID', 'Instructor Name', 'Instructor Email', 'Amount', 'Payout Method', 'Account Details', 'Status', 'Date'];
		csv.push(headers.join(','));

		$('#webtivus-withdrawals-table tbody tr:visible').each(function() {
			var $tr = $(this);
			if ($tr.hasClass('no-records-row')) return;

			var id = $tr.find('.col-id').text().trim().replace('#', '');
			var name = $tr.find('.student-name').text().trim();
			var email = $tr.find('.student-email').text().trim();
			var amount = $tr.find('.col-amount').text().trim().replace(/,/g, '');
			var method = $tr.find('.col-method').text().trim();
			var details = $tr.find('.account-text-wrap code').text().trim().replace(/\s+/g, ' ');
			var status = $tr.find('.col-status').text().trim();
			var date = $tr.find('.col-date').text().trim().replace(/\s+/g, ' ');

			var row = [
				id,
				'"' + name.replace(/"/g, '""') + '"',
				'"' + email.replace(/"/g, '""') + '"',
				'"' + amount.replace(/"/g, '""') + '"',
				'"' + method.replace(/"/g, '""') + '"',
				'"' + details.replace(/"/g, '""') + '"',
				'"' + status.replace(/"/g, '""') + '"',
				'"' + date.replace(/"/g, '""') + '"'
			];
			csv.push(row.join(','));
		});

		var csvContent = '\uFEFF' + csv.join('\n');
		var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = 'webtivus_withdrawals_' + new Date().toISOString().slice(0, 10) + '.csv';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
	});

	// 5. Instructor Application Approval & Rejection (Task 6.1)
	$(document).on('click', '.btn-approve-instructor', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var userId = $btn.data('user-id');
		if (!confirm('Are you sure you want to approve this user as an LMS Instructor?')) {
			return;
		}
		$btn.prop('disabled', true).text('Approving...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_approve_instructor_app',
			nonce: webtivusAdmin.nonce,
			user_id: userId
		}, function(res) {
			if (res && res.success) {
				alert(res.data.message || 'Instructor approved successfully!');
				window.location.reload();
			} else {
				alert(res && res.data && res.data.message ? res.data.message : 'Error approving instructor.');
				$btn.prop('disabled', false).text('✓ Approve');
			}
		}).fail(function() {
			alert('Network error approving instructor.');
			$btn.prop('disabled', false).text('✓ Approve');
		});
	});

	$(document).on('click', '.btn-reject-instructor', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var userId = $btn.data('user-id');
		if (!confirm('Are you sure you want to reject this instructor application?')) {
			return;
		}
		$btn.prop('disabled', true).text('Rejecting...');

		$.post(webtivusAdmin.ajaxUrl, {
			action: 'webtivus_reject_instructor_app',
			nonce: webtivusAdmin.nonce,
			user_id: userId
		}, function(res) {
			if (res && res.success) {
				alert(res.data.message || 'Instructor application rejected.');
				window.location.reload();
			} else {
				alert(res && res.data && res.data.message ? res.data.message : 'Error rejecting application.');
				$btn.prop('disabled', false).text('✕ Reject');
			}
		}).fail(function() {
			alert('Network error rejecting application.');
			$btn.prop('disabled', false).text('✕ Reject');
		});
	});

	// ==========================================
	// Lesson CPT Code Playground Toggle
	// ==========================================
	var $playgroundCb = $('#webtivus_enable_code_playground');
	var $sandboxFields = $('#sandbox-fields');
	if ($playgroundCb.length && $sandboxFields.length) {
		$playgroundCb.on('change', function() {
			$sandboxFields.toggle($(this).is(':checked'));
		});
	}

	// ==========================================
	// Admin Settings Tabs, Color Sync & Watermark Preview
	// ==========================================
	if ($('.webtivus-admin-tab-btn').length) {
		$('.webtivus-admin-tab-btn').on('click', function(e) {
			e.preventDefault();
			var tab = $(this).data('tab');
			$('.webtivus-admin-tab-btn').removeClass('active').css({
				'color': '#64748b',
				'border-bottom': 'none',
				'font-weight': '600'
			});
			$(this).addClass('active').css({
				'color': '#0f172a',
				'border-bottom': '3px solid #10b981',
				'font-weight': '700'
			});

			$('.webtivus-admin-tab-pane').hide();
			$('#' + tab).fadeIn(150, function() {
				$(window).trigger('resize');
			});
		});

		function bindColorSync(pickerId, textId) {
			$('#' + pickerId).on('input change', function() {
				$('#' + textId).val($(this).val());
			});
			$('#' + textId).on('input change', function() {
				var val = $(this).val();
				if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
					$('#' + pickerId).val(val);
				}
			});
		}

		bindColorSync('picker_primary', 'webtivus_primary_color');
		bindColorSync('picker_hover', 'webtivus_primary_hover_color');
		bindColorSync('picker_accent', 'webtivus_accent_color');
		bindColorSync('picker_hero_start', 'webtivus_hero_bg_start');
		bindColorSync('picker_hero_end', 'webtivus_hero_bg_end');
		bindColorSync('picker_dark_bg', 'webtivus_player_dark_bg');

		$('.preset-color-btn').on('click', function(e) {
			e.preventDefault();
			var p = $(this).data('primary');
			var h = $(this).data('hover');
			var a = $(this).data('accent');
			var bg = $(this).data('bg');
			var hs = $(this).data('hstart');
			var he = $(this).data('hend');

			$('#picker_primary, #webtivus_primary_color').val(p);
			$('#picker_hover, #webtivus_primary_hover_color').val(h);
			$('#picker_accent, #webtivus_accent_color').val(a);
			$('#picker_dark_bg, #webtivus_player_dark_bg').val(bg);
			if (hs) $('#picker_hero_start, #webtivus_hero_bg_start').val(hs);
			if (he) $('#picker_hero_end, #webtivus_hero_bg_end').val(he);
		});

		$('.btn-insert-wm-tag').on('click', function(e) {
			e.preventDefault();
			var tag = $(this).data('tag');
			var $input = $('#webtivus_watermark_text');
			var cur = $input.val();
			$input.val(cur ? (cur + ' ' + tag) : tag).trigger('input');
		});

		$('.btn-wm-preset').on('click', function(e) {
			e.preventDefault();
			var tpl = $(this).data('template');
			$('#webtivus_watermark_text').val(tpl).trigger('input');
		});

		var wmPreviewCanvas = document.getElementById('webtivus-admin-wm-preview');
		if (wmPreviewCanvas) {
			var wmCtx = wmPreviewCanvas.getContext('2d');
			var wmX = 20, wmY = 40, wmDx = 0.7, wmDy = 0.5;

			function resizeWmPreview() {
				if (wmPreviewCanvas.parentElement) {
					wmPreviewCanvas.width = wmPreviewCanvas.parentElement.clientWidth;
					wmPreviewCanvas.height = wmPreviewCanvas.parentElement.clientHeight;
				}
			}
			resizeWmPreview();
			$(window).on('resize', resizeWmPreview);

			function drawAdminWatermark() {
				if (!wmCtx) return;
				wmCtx.clearRect(0, 0, wmPreviewCanvas.width, wmPreviewCanvas.height);

				if ($('#webtivus_enable_watermark').is(':checked')) {
					var rawText = $('#webtivus_watermark_text').val() || '{username} | {email} | IP: {ip}';
					var sample = rawText
						.replace(/{username}/g, 'john_doe')
						.replace(/{email}/g, 'student@example.com')
						.replace(/{name}/g, 'John Doe')
						.replace(/{ip}/g, '192.168.1.102')
						.replace(/{site_title}/g, 'LearnCraft')
						.replace(/{date}/g, '2026-11-25');

					var op = parseFloat($('#webtivus_watermark_opacity').val()) || 0.22;
					var fs = parseInt($('#webtivus_watermark_fontsize').val(), 10) || 13;
					var col = $('#webtivus_watermark_color').val() || '#ffffff';
					var spMode = $('#webtivus_watermark_speed').val() || 'normal';

					var mult = 1;
					if (spMode === 'slow') mult = 0.5;
					else if (spMode === 'fast') mult = 1.8;
					else if (spMode === 'static') mult = 0;

					var hex = col.replace('#', '');
					if (hex.length === 3) hex = hex.split('').map(function(c) { return c + c; }).join('');
					var r = parseInt(hex.substring(0, 2), 16) || 255;
					var g = parseInt(hex.substring(2, 4), 16) || 255;
					var b = parseInt(hex.substring(4, 6), 16) || 255;

					wmCtx.font = fs + 'px monospace';
					wmCtx.fillStyle = 'rgba(' + r + ',' + g + ',' + b + ',' + op + ')';
					wmCtx.fillText(sample, wmX, wmY);

					if (mult > 0) {
						wmX += wmDx * mult;
						wmY += wmDy * mult;
						var w = wmCtx.measureText(sample).width || 120;
						if (wmX + w > wmPreviewCanvas.width || wmX < 10) wmDx = -wmDx;
						if (wmY > wmPreviewCanvas.height - 15 || wmY < 25) wmDy = -wmDy;
					}
				}
				requestAnimationFrame(drawAdminWatermark);
			}
			drawAdminWatermark();
		}
	}

	// ==========================================
	// Interactive Visual Shortcode Generator
	// ==========================================
	if ($('#sc_gen_type').length) {
		function updateShortcodeGenerator() {
			var type = $('#sc_gen_type').val();
			var code = '';

			if (type === 'single_card') {
				$('#sc_field_single_card').show();
				$('#sc_fields_grid').hide();
				var courseId = $('#sc_gen_single_id').val() || '40';
				code = '[webtivus_course_card id="' + courseId + '"]';
			} else if (type === 'featured') {
				$('#sc_field_single_card').hide();
				$('#sc_fields_grid').show();
				$('#sc_catalog_toggles').hide();
				var fCols = $('#sc_gen_cols').val();
				var fCount = $('#sc_gen_count').val();
				var fCat = $('#sc_gen_cat').val();
				var fPrice = $('#sc_gen_price').val();

				code = '[webtivus_featured_courses';
				if (fCount && fCount !== '3') code += ' count="' + fCount + '"';
				if (fCols && fCols !== '3') code += ' columns="' + fCols + '"';
				if (fCat) code += ' category="' + fCat + '"';
				if (fPrice) code += ' price="' + fPrice + '"';
				code += ']';
			} else {
				$('#sc_field_single_card').hide();
				$('#sc_fields_grid').show();
				$('#sc_catalog_toggles').show();
				var cols = $('#sc_gen_cols').val();
				var count = $('#sc_gen_count').val();
				var cat = $('#sc_gen_cat').val();
				var price = $('#sc_gen_price').val();
				var showHero = $('#sc_gen_show_hero').is(':checked') ? 'yes' : 'no';
				var showSearch = $('#sc_gen_show_search').is(':checked') ? 'yes' : 'no';
				var showFilter = $('#sc_gen_show_filter').is(':checked') ? 'yes' : 'no';

				code = '[webtivus_courses';
				if (count && count !== '12') code += ' count="' + count + '"';
				if (cols && cols !== '3') code += ' columns="' + cols + '"';
				if (cat) code += ' category="' + cat + '"';
				if (price) code += ' price="' + price + '"';
				if (showHero === 'no') code += ' show_hero="no"';
				if (showSearch === 'no') code += ' show_search="no"';
				if (showFilter === 'no') code += ' show_filter="no"';
				code += ']';
			}

			$('#sc_live_code_box').text(code);
		}

		$('#sc_gen_type, #sc_gen_single_id, #sc_gen_cols, #sc_gen_count, #sc_gen_cat, #sc_gen_price, #sc_gen_show_hero, #sc_gen_show_search, #sc_gen_show_filter').on('change input', function() {
			updateShortcodeGenerator();
		});

		updateShortcodeGenerator();

		$('#btn_copy_live_sc').on('click', function(e) {
			e.preventDefault();
			var text = $('#sc_live_code_box').text().trim();
			navigator.clipboard.writeText(text).then(function() {
				$('#sc_copy_toast').fadeIn(200).delay(2000).fadeOut(200);
			});
		});

		$('.btn-quick-copy').on('click', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var text = $btn.data('code');
			navigator.clipboard.writeText(text).then(function() {
				var orig = $btn.text();
				$btn.text('✓ Copied!').css('color', '#10b981');
				setTimeout(function() {
					$btn.text(orig).css('color', '');
				}, 1800);
			});
		});
	}
});