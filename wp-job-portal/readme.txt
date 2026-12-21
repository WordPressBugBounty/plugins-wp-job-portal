=== WP Job Portal – AI-Powered Recruitment System for Company or Job Board website ===
Contributors: wpjobportal
Tags: job board, careers, recruitment, job listing, jobs
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 2.9.5
Requires PHP: 7.4
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A smart, AI-powered job board plugin for WordPress. Build a company careers page or a full job board with resumes, applications and smart matching.

== Description ==

**WP Job Portal is a complete recruitment system for WordPress: a careers page for your own company, or a job board for many employers.** Post jobs, receive applications, review resumes and hire from your WordPress dashboard. No coding needed.

* **Hiring for your company?** Publish your openings on a branded careers page, take applications and keep every candidate in one place.
* **Running a job board?** Employers register, post jobs and manage their applicants; job seekers build resumes and apply in a few clicks. Charge for listings when you are ready.

You are live in minutes: the setup wizard prepares the site for a company or a job board, creates the pages and can add sample jobs to show it working.

[View demo](https://demo.wpjobportal.com/) | [Documentation](https://docs.wpjobportal.com/) | [Videos](https://www.youtube.com/channel/UCk_qYTzV6gusKmMHxTrgU2Q) | [Support](https://wpjobportal.com/support/)

https://www.youtube.com/watch?v=UmO6EwsNMZo

= Smarter hiring with AI =

* **AI writing**: draft job and company descriptions, resume skills and cover letters in seconds.
* **AI tools**: job title ideas, a job post check, screening and interview questions and e-mail drafts for employers; resume wording and "how well do I match" for job seekers.
* **Your choice of AI**: create a free Zywrap account from your dashboard (paid plans add monthly credits), or use your own Anthropic (Claude) or OpenAI key. Limits, usage figures and a privacy setting are included.
* **Smart Search & Matching** (premium): relevance-ranked job and resume search, suggested jobs for candidates, suggested resumes for employers and a match score for every application, run on your own server.

= Jobs that get found =

* **Google for Jobs**: every job carries JobPosting structured data, so it can appear in Google's job search.
* Search-engine-friendly job addresses and a jobs XML sitemap
* Share buttons, RSS feeds and a "tell a friend" email for every job
* Weekly job alert emails that bring candidates back

= For job seekers =

* Search by keyword, category, job type, location and salary, and save searches to run again
* Build a resume once and apply in a few clicks, or use Quick Apply with a resume file
* Shortlist jobs and follow every application from a personal dashboard

= For employers =

* Post, copy and manage jobs and company profiles from the front end
* Review applicants, read and print resumes
* A dashboard with their jobs, applications and statistics

= Easy to run and fit to your site =

* Approve jobs, companies and resumes before they go live
* Custom fields for jobs, resumes, companies and registration, with conditional logic
* Gutenberg blocks, an Elementor widget, 30+ shortcodes and seven sidebar widgets
* Works with any theme, with color presets to match your design, and supports right-to-left languages
* Registration and login for employers and job seekers, protected by Google reCAPTCHA or Cloudflare Turnstile
* An email template for every notification, and control over who receives which
* Location data for 186 countries, in English or the local language
* Import companies, jobs, resumes and applications from WP Job Manager, and jobs, companies and applications from Simple Job Board, HireZoot and Job Postings
* Import jobs from a CSV file
* Activity log and a system status page

= Premium products =

Add what your site needs. Each product works with the free plugin on its own and installs from your WordPress dashboard. [Compare plans](https://wpjobportal.com/pricing/).

* **Pro**: advanced resume builder, multiple resumes and cover letters, resume search, visitor applications, messaging, PDF and export, reports, instant job alerts and maps with radius search.
* **Marketplace Suite**: sell job packages, credits and subscriptions through Stripe, PayPal or WooCommerce, with paid featured jobs, companies and resumes.
* **Recruit Suite**: a hiring pipeline for teams, with stages, scorecards, shared notes, offers with approvals and e-signatures, and recruiting reports.
* **Smart Search & Matching**: relevance-ranked job and resume search, suggested jobs and resumes, and match scores, run on your own server with no outside service.

= Translations =

WP Job Portal is available in Arabic, Chinese (China), Czech, Dutch, French, German, Greek, Hebrew, Indonesian, Italian, Japanese, Polish, Portuguese (Brazil), Romanian, Russian, Spanish and Turkish, and installs the one your site uses. Help translate on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/wp-job-portal/).

== External services ==

WP Job Portal runs on your own server. It connects to the services below only in the cases described.

**WP Job Portal translations** (d2cx1dgksy1tik.cloudfront.net, WP Job Portal's download server): when the site language is not English, the plugin downloads that language's translation files and checks daily for updates. It sends nothing but the request for the files. To turn this off, add `define( 'WPJOBPORTAL_TRANSLATIONS_AUTO', false );` to wp-config.php. [Terms](https://wpjobportal.com/terms/), [Privacy policy](https://wpjobportal.com/privacy-policy/).

**Translations screen** (www.joomsky.com, the developer's translation service): only when an administrator opens the plugin's Translations screen to list or download a language. It sends the site address, the plugin and WordPress versions, and the language chosen. Before that, the screen checks the internet connection by requesting www.google.com. [Terms](https://wpjobportal.com/terms/), [Privacy policy](https://wpjobportal.com/privacy-policy/).

**Theme demo import** (wpjobportal.com): only with the WP Job Portal theme, when an administrator imports one of its demos. It requests the demo's content and sends nothing else. [Terms](https://wpjobportal.com/terms/), [Privacy policy](https://wpjobportal.com/privacy-policy/).

**WP Job Portal licences and updates** (wpjobportal.com): only when you enter a licence key or have a premium product installed. It sends the licence key, your site address and the installed product versions, to activate the licence and offer updates. When you claim the monthly AI credits a paid plan includes, it also sends the ID of your connected Zywrap account. [Terms](https://wpjobportal.com/terms/), [Privacy policy](https://wpjobportal.com/privacy-policy/).

**Zywrap** (api.zywrap.com, zywrap.com): when Zywrap is the AI engine. Creating or connecting an account from the AI screen sends the e-mail address and name you enter and your site address. Each time someone uses an AI button, the text it is asked to write about is sent. Resume name and contact fields are never sent, and e-mail addresses and phone numbers are removed from the text by default (a setting on the AI screen). [Terms](https://zywrap.com/terms), [Privacy policy](https://zywrap.com/privacy).

**Anthropic** (api.anthropic.com): only when you add your own Anthropic key and choose it as the AI engine. The same text as for Zywrap is sent. [Terms](https://www.anthropic.com/legal/commercial-terms), [Privacy policy](https://www.anthropic.com/legal/privacy).

**OpenAI** (api.openai.com): only when you add your own OpenAI key and choose it as the AI engine. The same text as for Zywrap is sent. [Terms](https://openai.com/policies/terms-of-use), [Privacy policy](https://openai.com/policies/privacy-policy).

**Google Maps** (maps.googleapis.com): only when you add a Google Maps API key. Map pages load Google's map script in the visitor's browser. [Terms](https://cloud.google.com/maps-platform/terms), [Privacy policy](https://policies.google.com/privacy).

**Google reCAPTCHA** (google.com) or **Cloudflare Turnstile** (challenges.cloudflare.com): only when you turn one on for forms. The form page loads its script in the visitor's browser. [Google privacy policy](https://policies.google.com/privacy), [Cloudflare privacy policy](https://www.cloudflare.com/privacypolicy/).

== Installation ==

1. In your dashboard, go to **Plugins > Add New Plugin**, search for **WP Job Portal**, then click **Install Now** and **Activate**.
2. Follow the setup wizard: choose a company careers site or a job board, answer a few questions and add sample data if you like.
3. Your job pages are created for you. To show jobs, search or dashboards elsewhere, use the blocks or the shortcodes under **WP Job Portal > Shortcodes**.

To install by hand, download the ZIP and upload it under **Plugins > Add New Plugin > Upload Plugin**.

= Updating =

Updates install like any other plugin; back up your site first. Premium products update from your dashboard in the same way.

= Minimum requirements =

* WordPress 6.2 or greater
* PHP 7.4 or greater
* MySQL 5.5.5 or greater, or MariaDB

== Frequently Asked Questions ==

= Is WP Job Portal free? =

Yes. Job posting, resumes, applications, employer and job seeker dashboards, search, job alerts and everything above not marked premium are free. The premium products add paid listings, team hiring tools, advanced resumes and smart matching.

= Can I use it only for my company's careers page? =

Yes. Choose the careers site option in the setup wizard: only your company posts jobs, and candidates apply to you.

= Can employers pay to post or feature jobs? =

Yes, with Marketplace Suite: job packages, credits and subscriptions, paid through Stripe, PayPal or WooCommerce.

= Will my jobs show in Google for Jobs? =

Each job page includes JobPosting structured data, which is what Google reads for its job search. Google decides what it shows; you can check a job page with Google's Rich Results Test.

= Will WP Job Portal work with my theme? =

Yes, it works with any theme. Color presets, blocks and the Elementor widget help it match your design.

= Can I move from WP Job Manager, Simple Job Board, HireZoot or Job Postings? =

Yes. The built-in import (Import in the WP Job Portal menu) brings over companies, jobs, resumes and applications from WP Job Manager, and jobs, companies and applications from Simple Job Board, HireZoot and Job Postings. Jobs from anywhere else can come from a CSV file (a sample is on the screen). Running it again skips what already came over.

= I bought separate add-ons before 2.7.0. What happens to them? =

Twelve of them are now free and part of the plugin. The rest are included in Pro, Marketplace Suite, Recruit Suite and Smart Search & Matching. See [Upgrading to 2.7](https://wpjobportal.com/upgrading-to-2-7/) for what your purchase includes now.

= What are the main shortcodes? =

[wpjobportal_jobseeker_controlpanel], [wpjobportal_employer_controlpanel], [wpjobportal_job_search], [wpjobportal_job], [wpjobportal_job_categories], [wpjobportal_employer_registration], [wpjobportal_jobseeker_registration], [wpjobportal_login_page] and [wpjobportal_searchjob]. The full list, with options, is under WP Job Portal > Shortcodes.

= Which options do the registration shortcodes have? =

The employer and job seeker registration shortcodes can hide the role choice, show or hide the header and title, change the button text, send people to a page after sign-up, and add a CSS class.

Employer example:
[wpjobportal_employer_registration hide_role="1" show_header="1" show_title="1" button_text="Register as Employer" redirect_url="" class=""]

Job seeker example:
[wpjobportal_jobseeker_registration hide_role="1" show_header="1" show_title="1" button_text="Register as Job Seeker" redirect_url="" class=""]

= Where can I get help? =

Read the [documentation](https://docs.wpjobportal.com/), ask in the support forum here on WordPress.org, or contact us through [wpjobportal.com/support](https://wpjobportal.com/support/).

= My site runs on nginx. How do I keep uploaded CVs private? =

CVs and custom-field uploads are stored under random names and handed out only through the plugin's permission-checked download. On Apache and IIS the plugin also blocks direct requests to those folders, but nginx ignores the .htaccess and web.config files that do this. Add this to your site's server block (change wpjobportaldata if you set another data directory):

`location ~* /wp-content/uploads/wpjobportaldata/data/.*/(resume|custom_uploads)/ { deny all; }`

= How can I report a security issue? =

Through the Patchstack Vulnerability Disclosure Program, whose team validates and handles reports. [Report a security vulnerability](https://patchstack.com/database/vdp/wp-job-portal).

== Screenshots ==

1. Job list with keyword and city search, filters and sorting.
2. Job page with company details, salary and an Apply button.
3. Employer dashboard: open jobs, new applicants and applications by month.
4. Employers post jobs from the front end, with a check of the required fields.
5. Applicants for a job, with their stage and resume.
6. Job seeker dashboard: resume status, applications and new jobs.
7. A job seeker's resume.
8. Admin dashboard: what needs attention, key numbers and trends.
9. Admin job list with applicants, salary and status.
10. AI writing tools for employers and job seekers (Zywrap, or your own Claude or OpenAI key).
11. Setup wizard: a careers site for one company, or a job board for many employers.
12. Blocks for the block editor: Jobs, Companies, Resumes and Job Search.
13. Settings grouped by area, with search.

== Changelog ==

= 2.9.5 =
* Fixed: Add-ons stay switched on after you update them from the Licences screen.
* Fixed: The Licences screen says when an add-on update needs a newer WP Job Portal.
* Fixed: Resume lists no longer show "No Experience" when the job seeker left the Employer section empty.
* New: Show or hide the total experience on resume lists (Forms & Fields > Resume > Employer > Show on Listing).
* New: Google for Jobs check. The admin Jobs list and the message after saving a job say what Google still needs, such as a description, a city or a salary.
* New: A short request to review WP Job Portal on WordPress.org, in the admin notifications once your board has live jobs. You can postpone it or turn it off.
* New: Import jobs, companies and applications from Simple Job Board, HireZoot (WP Job Openings) and Job Postings.
* New: Import jobs from a CSV file, such as a spreadsheet or another job board's export. A sample file is on the Import screen.
* Fixed: The WP Job Manager import brings over every company, keeps drafts and pending jobs waiting for approval, and no longer copies jobs twice.
* Fixed: The Companies widget shows "1 Job" and "2 Jobs" instead of "1Jobs".
* Fixed: The Jobs block shows each job's company and salary, and its cards are no longer cut off in themes such as Twenty Twenty-Five.

= 2.9.4 =
A major update with a fully redesigned front end.

* New: Two front-end designs, Standard and Elegant (Elegant needs WP Job Portal Pro 1.1.3), selectable in Settings.
* New: Redesigned Employer and Job Seeker dashboards.
* New: Apply with an existing resume or Quick Apply; screening answers are saved with the application.
* New: Company cover image, short job form option, Urgent job tag and breadcrumb navigation.
* Improved: Mobile-friendly layouts and keyboard-accessible popups on every page.
* Improved: SEO and social sharing for job and company pages, including Google Jobs data.
* Improved: Job alerts, saved searches and the Add Job form.
* Improved: The Job Search widget's Horizontal layout is a one-line search bar.
* Fixed: The Search Job form and widget limited results to the first category, job type and company.
* Fixed: Duplicate guest applications, resume form issues and many smaller bugs.
* Security: important fixes. Please update.

= 2.9.3 =
A security and fix release. All sites should update.

* Fixed: the Elementor editor did not open on pages that show the job list.
* Fixed: job links led to "page not found" when the Jobs page is the site's home page.
* Fixed: the admin job form's "with attachments" e-mail choice jumped back to the first option.
* Fixed: the WordPress Updates menu link shows only to users who may update WordPress.
* Fixed: deleting a section of a resume (address, education, employer, language) in the resume builder did nothing.
* Fixed: Reset on the job list filters brought back the searched city (shown as a number).
* Fixed: the City field of the Job Search block did not work on block themes.
* Fixed: a password with some special characters, chosen at registration, did not work for logging in.
* Fixed: an apostrophe in a category or job type name broke the category popup and the dashboard chart.
* Security: important fixes. Please update.

= 2.9.2 =
A brand-new admin and important security fixes. All sites should update.

* New: a redesigned admin with a simpler menu, quick search, notifications and one searchable Settings page.
* New: smarter lists for jobs, companies, resumes and applications, with status tabs, instant filters, bulk actions and a quick preview.
* New: one clean layout for every add and edit form, plus a refreshed setup wizard, Help center, reports and profiles.
* New: works comfortably on phones and tablets.
* New: a full AI activity log.
* Improved: conditional custom fields, lighter placeholder text, and the job list on block themes such as Twenty Twenty-Five.
* Improved: add-on updates wait until WP Job Portal itself is up to date.
* Fixed: many smaller issues.
* Security: important fixes. Please update.
* Removed: Social Login (discontinued since 2.8.0).
* Translations: all 17 languages updated, with better right-to-left screens.

Update Pro, Recruit Suite and Marketplace Suite too, to get the new design on their screens.

= 2.9.1 =
* Fixed: a job saved without an end date could be dated 1 January 1970 and disappear from listings.
* New: let job seekers and employers add a city that is not in the list yet (Settings > Integrations).
* New: WooCommerce "Sold individually" for package products.
* Fixed: the "Lost your password?" link works with custom login pages.
* Translations: ten languages completed.

= 2.9.0 =
The AI update.

* New: connect Zywrap in one click, or use your own Claude or OpenAI key.
* New: AI tools for employers (job titles, job post check, screening and interview questions, e-mails) and for job seekers (resume wording, job match).
* New: one AI screen with a switch per task, daily limits, a budget and a privacy level. Contact details are never sent to the AI.
* Improved: exact prices everywhere (1,950 instead of 2K).
* Fixed: a job alert's Unsubscribe link stops only that alert, and cities in Greek and other alphabets are found.
* Security: important fixes. Please update.

= 2.8.1 =
* Security: important fixes. Please update.

= 2.8.0 =
A major update with a redesigned admin.

* New: one admin menu, an Approvals page, search and a dashboard of what needs doing.
* New: hiring status separate from approval; candidates can withdraw and employers can close a job early.
* New: saved searches e-mail new jobs; clean job, company and resume addresses; job structured data for Google.
* New: test e-mail button, e-mail failure warning and one-click unsubscribe.
* Improved: resume files are stored privately; faster pages; better keyboard and screen-reader support.
* Changed: maps use your own Google Maps key, and deleting the plugin keeps your data unless you choose otherwise.
* Security: important fixes. Please update.

= 2.7.2 =
* Security: important fix. Please update.

= 2.7.1 =
* Security: important fix. Please update.
* Improved: registration shortcodes and after-registration links.

= 2.7.0 =
The add-ons become four premium products, and twelve are now free.

* New: Pro, Recruit Suite, Marketplace Suite and Smart Search & Matching.
* New: twelve former add-ons are free, including Shortlist, Tags, Job Alert, RSS and Widgets.
* New: a four-step setup wizard with sample data, and saved job searches.

Older versions are listed in changelog.txt in the plugin folder.

== Upgrade Notice ==

= 2.9.5 =
Fixes add-on updates from the Licences screen and the experience shown on resume lists. Adds a Google for Jobs check, a CSV import of jobs, and imports from Simple Job Board, HireZoot and Job Postings.

= 2.9.4 =
New front-end designs and dashboards, and important security fixes. Please update. Using Elegant Design? Also update WP Job Portal Pro to 1.1.3.

= 2.9.3 =
Important security update. Please update WP Job Portal now.
