=== Webtivus LMS - Next-Gen Learning Management System ===
Contributors: webtivusteam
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

This plugin provides optional integrations with third-party Artificial Intelligence (AI) service providers. These services are only utilized when the site administrator explicitly supplies their own API credentials in **Webtivus LMS > Settings > Security & Anti-Piracy / AI Powerhouse**:

1. **Google Gemini API**
   * **Provider:** Google LLC
   * **Service URL:** https://ai.google.dev/
   * **Terms of Service:** https://policies.google.com/terms
   * **Privacy Policy:** https://policies.google.com/privacy
   * **What it does:** Generates course curriculum outlines, automates quiz question creation, and provides interactive in-player AI tutoring responses.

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
