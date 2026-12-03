=== Webtivus LMS - Next-Gen Learning Management System ===
Contributors: webtivus
Tags: lms, courses, education, quiz, elearning
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Next-Gen LMS with interactive live code playground, AI tutor, quizzes, verifiable certificates, and dual payment monetization engine.

== Description ==

**Webtivus LMS** is an enterprise-grade WordPress Learning Management System engineered for online academies, educators, coding bootcamps, and professional training institutes.

Unlike traditional, bloated LMS plugins, Webtivus LMS delivers a modern, high-speed single-page learning experience with interactive coding sandboxes, artificial intelligence assistance, video security, and automated dual monetization.

### 🌟 Key Features

* **Distraction-Free Course Player:** Clean, full-screen YouTube and HTML5 video streaming player with sidebar curriculum navigation and dark mode toggle.
* **Live Interactive Code Playground:** In-lesson interactive HTML, CSS, and JavaScript coding sandbox where students write code and view live results in real-time.
* **In-Player AI Tutor:** Context-aware 24/7 AI learning assistant powered by Google Gemini.
* **Dual Monetization Engine:**
  * **Direct Mobile Banking:** Instant bKash, Nagad, and Rocket TrxID submission with 1-click admin approval dashboard.
  * **Automated WooCommerce Checkout:** Automatic virtual product sync and instant access delivery on payment completion.
* **Advanced Quiz & Examination Engine:** Timed examinations, passing thresholds, instant results, and tab-switch anti-cheat monitoring.
* **Modern Assignment Submissions:** File uploads, GitHub/live links, and instructor grading with feedback.
* **Verifiable QR Certificates:** Automatically generated tamper-evident completion certificates with public verification URLs.
* **Design & Branding Customizer:** Control theme colors, typography, hero banners, and shortcodes directly from the WordPress admin.

== External Services ==

This plugin connects to external third-party services only when enabled or configured by the site administrator or course instructors:

1. **Google Gemini API**
   * **Provider:** Google LLC
   * **Service URL:** https://ai.google.dev/ (API endpoint: `https://generativelanguage.googleapis.com/v1beta/models/`)
   * **Terms of Service:** https://policies.google.com/terms
   * **Privacy Policy:** https://policies.google.com/privacy
   * **When requests happen:** Only when the site administrator supplies a Google Gemini API key in **Webtivus LMS > Settings > Security & Anti-Piracy / AI Powerhouse** and an instructor/administrator runs AI curriculum or quiz generation, or an enrolled student submits a question in the In-Player AI Tutor.
   * **Data sent:** For curriculum generation, the course title; for quiz generation, the quiz title and parent course title; for the In-Player AI Tutor, the course title, current lesson or assignment title, up to 1,000 characters of plain-text lesson content, and the student's question. The plugin does not include student names, email addresses, or other personal account identifiers in the API request.
   * **Why it is needed:** Powers optional AI-assisted course outline creation, automated quiz question generation, and contextual in-player tutoring responses.

2. **Google Fonts**
   * **Provider:** Google LLC
   * **Service URL:** https://fonts.google.com/ (stylesheet endpoint: `https://fonts.googleapis.com/css2`)
   * **Terms of Service:** https://policies.google.com/terms
   * **Privacy Policy:** https://policies.google.com/privacy
   * **When requests happen:** Only on frontend pages when the site administrator selects a custom Google Font (such as Inter, Poppins, Outfit, Montserrat, or Roboto) instead of the default `system` font stack in **Webtivus LMS > Settings**.
   * **Data sent:** The visitor's browser requests the selected font stylesheet from Google Fonts, transmitting standard HTTP request metadata (such as the visitor's IP address and User-Agent) and the chosen font family parameter.
   * **Why it is needed:** Loads optional custom web typography across the course catalog, lesson player, course cards, and dashboards.

3. **YouTube & Vimeo Video Embeds**
   * **Providers:** YouTube (Google LLC) and Vimeo.com, Inc.
   * **Service URLs:** `https://www.youtube.com/embed/` and `https://player.vimeo.com/video/`
   * **Terms of Service:** https://www.youtube.com/t/terms (YouTube) and https://vimeo.com/terms (Vimeo)
   * **Privacy Policies:** https://policies.google.com/privacy (YouTube) and https://vimeo.com/privacy (Vimeo)
   * **When requests happen:** When a visitor or enrolled student opens a lesson whose instructor-configured video source is set to YouTube or Vimeo.
   * **Data sent:** The embedded `<iframe>` loads directly from YouTube or Vimeo in the user's browser, sending the video ID along with standard browser request metadata (such as IP address, User-Agent, referrer, and any active platform cookies).
   * **Why it is needed:** Streams external lesson videos hosted on YouTube or Vimeo inside the distraction-free course lesson player.

== Installation ==

1. Upload the `webtivus-lms` folder to the `/wp-content/plugins/` directory, or install directly through the WordPress plugins dashboard.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **Webtivus LMS > Settings** to configure your branding colors, payment options, and security settings.
4. Add courses using **Webtivus LMS > Add New Course** or use the built-in AI outline generator.
5. Embed courses on any page using the `[webtivus_courses]` shortcode.

== Frequently Asked Questions ==

= Does Webtivus LMS require WooCommerce? =
No. Webtivus LMS includes a built-in direct Mobile Banking engine (bKash, Nagad, Rocket). However, if WooCommerce is installed, Webtivus LMS seamlessly integrates with WooCommerce for automated card and online gateway checkout.

= Can I use Webtivus LMS without AI keys? =
Yes. All core LMS functionality (course player, video streaming, quizzes, assignments, certificates, and code sandboxes) works 100% offline without any AI API key.

= Are course videos protected from screen piracy? =
Yes. Webtivus LMS includes dynamic floating watermarks that display the student's username and IP address across video lessons.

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
* Improvement: Upgraded AI Assistant integration to Gemini 3.8 Flash with header-based authentication and rate limiting.
* Cleanliness: Removed hardcoded placeholder ratings and reviews from single course templates.
* Performance: Optimized admin asset loading to enqueue only on relevant LMS management screens.
