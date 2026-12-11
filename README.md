# 🚀 Webtivus LMS - Next-Gen Learning Management System for WordPress

**Webtivus LMS** is a WordPress Learning Management System engineered for modern online academies, instructors, and technical bootcamps with optional AI automation, canvas video watermarking, and interactive developer sandboxes.

---

## ✨ Features Breakdown

### 1. Core LMS Modules
* **Course & Curriculum Builder:** Structured course, topic, lesson, quiz, and assignment creator.
* **Modern Distraction-Free Player:** Fullscreen, responsive player with playlist navigation, dark mode, and progress tracking.
* **Advanced Quiz System:** Multi-choice, Single choice, True/False, and Open-ended questions with passing grades, timers, and attempt limits.
* **Assignments & Grading:** Homework submission, deadlines, and scoring system.
* **Certificate Engine & Verification:** Dynamic certificate generator with unique 64-character SHA-256 verification hash and public online validation.
* **Multi-Instructor Marketplace:** Multi-teacher profiles, automated commission sharing (default 70/30 split), balance tracking, and withdrawal requests (Bank, bKash, Nagad, PayPal, Stripe).
* **Content Drip & Prerequisites:** Progressive module unlocking.

---

### 2. Next-Gen Superpowers (Exclusive to Webtivus LMS) 🛡️ 🤖
* **Anti-Piracy Dynamic Watermarking:** Injects a dynamic HTML5 Canvas watermark over lesson videos containing the student's real username, email, and IP address, floating subtly to prevent screen recording and video theft.
* **Exam Proctoring & Anti-Cheat:** Detects student tab switches and window blur events during quizzes, records switch violations in the database, and alerts students instantly.
* **AI Course Blueprint Generator:** Generates full modules, lesson titles, and quizzes from a single course title in seconds.
* **AI In-Player Tutor:** Students can chat with a contextual AI assistant directly beside any video lesson.
* **Interactive Code Playground:** Allows tech and programming instructors to embed live HTML/CSS/JavaScript and Python sandboxes inside lessons with real-time browser preview.

---

## 🗂️ Database Architecture (Custom Scalable Tables)
Webtivus LMS maintains dedicated custom tables alongside WordPress core post types:
1. `wp_webtivus_topics` - Course topics and module hierarchy
2. `wp_webtivus_topic_items` - Ordered lesson, quiz, and assignment items within topics
3. `wp_webtivus_enrolments` - Student enrollment state and validity
4. `wp_webtivus_progress` - Real-time lesson watch time and completion
5. `wp_webtivus_quiz_attempts` - Attempt scoring, duration, and tab switch count
6. `wp_webtivus_quiz_answers` - Student question responses
7. `wp_webtivus_assignment_submissions` - Assignment files and reviews
8. `wp_webtivus_earnings` - Multi-instructor revenue breakdown
9. `wp_webtivus_withdrawals` - Payout requests and statuses
10. `wp_webtivus_qa` - Course and lesson Q&A discussions
11. `wp_webtivus_issued_certificates` - Unique certificate hashes for public validation

---

## 📌 Shortcodes Included
* `[webtivus_courses]` - Course catalog grid with price badges and enrollment actions.
* `[webtivus_student_dashboard]` - Student learning dashboard with progress bars and certificates.
* `[webtivus_instructor_dashboard]` - Instructor revenue metrics, balance, and withdrawal requests.
