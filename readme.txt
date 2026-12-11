=== Webtivus LMS - Next-Gen Learning Management System ===
Contributors: webtivus
Tags: lms, courses, education, quiz, elearning
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Next-Gen LMS with interactive live code playground, AI tutor, quizzes, verifiable certificates, and dual payment monetization engine.

== Description ==

**Webtivus LMS** is a WordPress Learning Management System engineered for online academies, educators, coding bootcamps, and professional training institutes.

Webtivus LMS delivers a fast, distraction-free learning experience featuring a structured curriculum builder, interactive HTML/CSS/JS and Python code sandboxes, optional AI assistance, canvas video watermarking, quizzes, assignments, verifiable completion certificates, and dual payment options.

### Key Features

* **Course & Curriculum Builder:** Organize courses with categories, difficulty levels, topics, lessons, quizzes, and assignments from the WordPress dashboard or frontend Instructor Dashboard.
* **Distraction-Free Course Player:** Full-screen lesson player supporting WordPress Media/MP4, YouTube, and Vimeo videos with sidebar curriculum navigation and dark mode toggle.
* **Live Interactive Code Playground:** In-lesson HTML/CSS/JS and Python sandbox where students test code in a sandboxed preview frame.
* **Optional AI Tools:** Context-aware In-Player AI Tutor and AI course/quiz outline generator using the WordPress AI Client (WordPress 7.0+) or an optional site-owner Google Gemini API key.
* **Dual Monetization Engine:**
  * **Direct Mobile Banking:** bKash, Nagad, and Rocket transaction ID submission with admin verification and approval.
  * **WooCommerce Integration:** Optional automatic virtual product creation and enrollment on completed checkout.
* **Advanced Quiz & Examination Engine:** Timed quizzes, passing thresholds, randomized/structured question types, instant grading, and tab-switch monitoring.
* **Assignment Submissions:** File uploads, project URLs, and instructor grading with feedback.
* **Verifiable Certificates:** Completion certificates with unique SHA-256 verification hashes and public verification URLs.
* **Design & Branding Customizer:** Configure brand colors, optional Google Fonts, and enrollment or uninstall preferences directly from **Webtivus LMS > Settings**.

== External Services ==

Webtivus LMS includes **no tracking, telemetry, or automatic background external connections** on plugin activation or normal page loads. Connections to third-party services occur only when explicitly enabled, configured, or embedded by the site administrator or course instructors:

1. **Google Gemini API (Direct or via WordPress AI Client)**
   * **Provider:** Google LLC
   * **Service URL:** https://ai.google.dev/ (API endpoint: `https://generativelanguage.googleapis.com/v1beta/models/`)
   * **Terms of Service:** https://policies.google.com/terms
   * **Privacy Policy:** https://policies.google.com/privacy
   * **When requests happen:** Only when the site administrator explicitly configures an AI provider (either via the WordPress AI Client on WordPress 7.0+ or by saving a Google Gemini API key in **Webtivus LMS > Settings**) and an administrator/instructor clicks to generate a course outline or quiz, or an enrolled student submits a question in the In-Player AI Tutor. No requests are sent when no provider or key is configured.
   * **Data sent:** For curriculum generation, the course title; for quiz generation, the quiz title and parent course title; for the In-Player AI Tutor, the course title, current lesson or assignment title, up to 1,000 characters of plain-text lesson content, and the student's question. The plugin does not send user email addresses, usernames, or account identifiers. (When routing through the WordPress AI Client on WordPress 7.0+, requests are handled by whichever AI provider the site owner configured.)
   * **Why it is needed:** Powers optional AI-assisted course outline creation, quiz question drafting, and contextual in-player tutoring.

2. **Google Fonts**
   * **Provider:** Google LLC
   * **Service URL:** https://fonts.google.com/ (stylesheet endpoint: `https://fonts.googleapis.com/css2`)
   * **Terms of Service:** https://policies.google.com/terms
   * **Privacy Policy:** https://policies.google.com/privacy
   * **When requests happen:** Only on Webtivus LMS frontend pages when the site administrator selects a custom Google Font (such as Inter, Poppins, Outfit, Montserrat, or Roboto) instead of the default `system` font stack in **Webtivus LMS > Settings**.
   * **Data sent:** The visitor's browser requests the selected CSS font stylesheet from Google Fonts, transmitting standard HTTP request metadata (IP address and User-Agent) and the chosen font family query parameter.
   * **Why it is needed:** Loads optional custom typography across the course catalog, lesson player, course cards, and LMS dashboards.

3. **YouTube & Vimeo Video Embeds**
   * **Providers:** YouTube (Google LLC) and Vimeo.com, Inc.
   * **Service URLs:** `https://www.youtube.com/embed/` and `https://player.vimeo.com/video/`
   * **Terms of Service:** https://www.youtube.com/t/terms (YouTube) and https://vimeo.com/terms (Vimeo)
   * **Privacy Policies:** https://policies.google.com/privacy (YouTube) and https://vimeo.com/privacy (Vimeo)
   * **When requests happen:** When a visitor or enrolled student opens a lesson (or intro video preview) whose instructor-configured video URL points to YouTube or Vimeo.
   * **Data sent:** The embedded `<iframe>` loads directly from YouTube or Vimeo in the user's browser, sending the video ID along with standard browser metadata (IP address, User-Agent, referrer, and any active platform cookies).
   * **Why it is needed:** Streams external lesson videos hosted on YouTube or Vimeo inside the course lesson player.

4. **Gravatar**
   * **Provider:** Automattic Inc.
   * **Service URL:** https://gravatar.com/
   * **Terms of Service:** https://wordpress.com/tos/
   * **Privacy Policy:** https://automattic.com/privacy/
   * **When requests happen:** When rendering instructor or student avatars via WordPress core `get_avatar()` / `get_avatar_url()` on the course catalog, single course pages, student/instructor dashboards, and LMS admin tables (according to your site's **Settings > Discussion** avatar preferences).
   * **Data sent:** A cryptographic hash of the user's email address in the avatar URL, plus standard browser HTTP request metadata (IP address and User-Agent) when the browser fetches the image.
   * **Why it is needed:** Displays instructor and student profile photos across course cards and dashboards.

5. **Instructor-Configured External Video Hosts (Optional Direct MP4 URLs)**
   * **When requests happen:** If an instructor specifies an external MP4 URL (such as a Bunny.net CDN, Cloudflare Stream/R2, or another external media server) rather than local WordPress media, the student's browser streams the video directly from that URL.
   * **Data sent:** Standard HTTP media request metadata (IP address and User-Agent) sent directly from the learner's browser to the external host configured by the instructor, governed by that host's terms and privacy policy.

== Installation ==

1. Upload the `webtivus-lms` folder to `/wp-content/plugins/` or install the ZIP file via **Plugins > Add New** in WordPress.
2. Activate **Webtivus LMS** through the **Plugins** screen. On activation, the plugin creates its required database tables and default pages (`Courses`, `Student Dashboard`, `Instructor Dashboard`, `Student Login`, and `Become an Instructor`).
3. Visit **Webtivus LMS > Settings** to configure brand colors, typography, commission/payment settings (WooCommerce or direct Mobile Banking), and optional AI settings.
4. Create courses under **Webtivus LMS > Courses** (or use **Webtivus LMS > Course Builder** to add topics, lessons, quizzes, and assignments).
5. Visit the auto-created `Courses` page (or place `[webtivus_courses]` on any page) to showcase your catalog. Additional shortcodes include `[webtivus_student_dashboard]`, `[webtivus_instructor_dashboard]`, `[webtivus_student_auth]`, and `[webtivus_become_instructor]`.

== Frequently Asked Questions ==

= Does Webtivus LMS require WooCommerce? =
No. Webtivus LMS includes a built-in direct Mobile Banking engine (bKash, Nagad, Rocket). If WooCommerce is active, Webtivus LMS can also integrate with WooCommerce for card and online gateway checkout.

= Can I use Webtivus LMS without AI keys or external APIs? =
Yes. All core LMS functionality (course creation, curriculum builder, self-hosted MP4/WebM videos, quizzes, assignments, verifiable certificates, code sandboxes, and checkout) works without any AI provider or API key. Note that embedded third-party videos hosted on YouTube or Vimeo require an active internet connection for viewers to stream video.

= Are course videos protected from screen piracy? =
Webtivus LMS includes dynamic floating HTML5 Canvas watermarks that display the logged-in student's username, email, and IP address across the video player to deter unauthorized screen recording.

== Changelog ==

= 1.0.0 =
* Initial public release of Webtivus LMS.
* Distraction-free lesson player with dark mode and curriculum navigation.
* Live interactive HTML/CSS/JS code playground.
* Dual checkout monetization engine: Direct Mobile Banking (bKash/Nagad/Rocket TrxID) and WooCommerce auto-sync.
* Anti-cheat tab switch monitoring and floating watermarks.
* Verifiable completion certificates with unique hash verification.
* Security: Hardened guest manual-payment flow; prevented unauthorized session initialization.
* Security: Enforced admin review and approval requirement for instructor account registrations.
* Security: Bound free enrollment verification to course-specific nonces and verified published free course status.
* Security: Added enrollment and item ownership verification before lesson completion and certificate issuance.
* Security: Sanitized quiz questions and option fields server-side to prevent stored XSS.
* Security: Set show_in_rest to false for lessons, quizzes, assignments, and certificates.
* Security: Added password re-authentication for profile email and password changes.
* Improvement: Fixed quiz submission button and restored live interactive code preview in the lesson playground.
* Improvement: Fixed curriculum builder topic and lesson creation with non-blocking inline forms.
* Improvement: Streamlined curriculum rendering to automatically surface assigned lessons even without manual builder topics.
* Improvement: Integrated WordPress 7.0+ AI Client support with optional Google Gemini API fallback and rate limiting.
* Cleanliness: Removed hardcoded placeholder ratings and reviews from single course templates.
* Performance: Optimized admin asset loading to enqueue only on relevant LMS management screens.
