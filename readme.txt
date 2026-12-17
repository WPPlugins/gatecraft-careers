=== Gatecraft Careers ===
Contributors: gatecraftjp
Tags: jobs, careers, job board, recruitment, elementor
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 2026.1.3.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A careers page and hiring workflow for your own company. Candidates apply without an account; your team moves each application through clear stages.

== Description ==

Hiring through email and spreadsheets loses people and leaks resumes. Gatecraft Careers gives your company a careers page and a simple hiring workflow inside your own WordPress site. Applications and resumes stay in your database, not in a third-party service.

**For candidates**

* A careers page that shows each opening as a clear card, with search and filters by department, job type and workplace.
* A job page for every opening, with the job data search engines use for job listings.
* Apply in one page on a phone, with a PDF resume. No account and no password.
* A private link in the confirmation email: check where the application stands, withdraw it, or delete their data at any time.
* Plain stage names on the status page, so nobody is left guessing.

**For your team**

* Jobs with departments, locations, salary, a closing date and your own questions, including screen-out questions.
* A list of applications with filters and bulk actions, and a board where you drag each application to its next stage.
* One page per application: contact details, resume download, answers, team notes, a star rating and the full history.
* Clear stages: New, Screening, Interview, Offer, Hired, Not suitable and Withdrawn. Applications move forward freely and back one stage at a time. Finished applications can be reopened by a Hiring manager, with a reason.
* Emails to applicants you can edit. Interview, Not suitable and Hired emails are shown to you before they are sent, and Not suitable emails wait 24 hours so a mistake can be undone.
* Two roles: Hiring manager (everything) and Recruiter (only the jobs where they are on the hiring team).
* Each person chooses which notifications they get. Notifications carry a link, never answers or resumes.
* CSV export and deleting applications, after signing in again.
* A dashboard widget and an activity log of every change.
* English and Japanese. Japanese arrives as a WordPress language pack.

**Works with your theme and with Elementor**

* Job pages take your theme's fonts and colours, and the job cards use your theme's font with your accent colour, on block themes and classic themes alike. Job pages show the job, not blog extras such as the author, date or comments.
* Tested with the default WordPress themes, Hello Elementor, Astra, Kadence, GeneratePress, OceanWP, Blocksy, Neve and Extendable, on computers and phones.
* Three Elementor widgets in their own Gatecraft Careers group: Job list, Job and apply form, and Apply button. Build your careers page in Elementor and place the apply form or an Apply button anywhere.

**Resumes are handled with care**

* Only PDF files, checked three ways, and refused when they contain scripts or other active content.
* Stored under random names in a private folder, never with a public address.
* Encrypted when you add a key to wp-config.php (see the FAQ).
* Downloaded by your team only, and every download is logged.

== Installation ==

1. In your WordPress admin, go to Plugins, Add New Plugin, and search for "Gatecraft Careers". Install and activate it.
2. Open Gatecraft Careers in the admin menu. The first screen offers to create a Careers page that lists your open jobs.
3. Add your company name under Gatecraft Careers, Settings, and check the consent text applicants agree to.
4. Add a job under Gatecraft Careers, Add job: title, description, department, location, pay, a closing date and any questions of your own.
5. Give your team access: in Users, give each person the Hiring manager or Recruiter role, and add Recruiters to the hiring team of their jobs.
6. Optional: turn on resume encryption with a key in wp-config.php (see the FAQ).

== Frequently Asked Questions ==

= Does it send data to other services? =

No. Nothing leaves your site. Emails go out through your site's own mail settings.

= How do I turn on resume encryption? =

Add a line like this to wp-config.php, with your own 32-byte key in base64 (44 characters):

`define('GCCAREERS_FILE_KEY', 'your key here');`

Keep a copy of the key somewhere safe. Resumes stored with a key cannot be read without it. Until a key is set, resumes are still private but stored without encryption, and the plugin's screens say so.

= Can candidates delete their data? =

Yes, at any time, with the private link in their confirmation email. Your team can also delete applications, with their resumes, from the list of applications.

= How do I add the careers list? =

Add the Job list block in the block editor, the Job list widget in Elementor, or the shortcode `[gccareers_jobs]`. The shortcode can show one department, location or employment type, and hide the search and filters, for example `[gccareers_jobs department="sales" filters="no"]` (use the department's or location's slug, and full_time, part_time, contract, temporary, intern, volunteer or other for type="...").

= Can I use Elementor? =

Yes. With Elementor active, the Gatecraft Careers group in Elementor's panel has a Job list, a Job and apply form, and an Apply button. Applications sent from a form on any page go to that job's own page, which shows the thank-you or any mistakes to fix.

= Does it delete old applications automatically? =

Not yet. Automatic deletion after a period you choose is planned. Until then, delete applications you no longer need from the list of applications.

= What happens to my data if I delete the plugin? =

It stays, unless you turn on "Delete all data when the plugin is deleted" under Gatecraft Careers, Settings.

== Screenshots ==

1. Your careers page: every opening as a clear card, with search and filters.
2. Candidates apply in one page on a phone, with a PDF resume and no account.
3. The private status page: where the application stands, withdraw, or delete my data.
4. Overview: open jobs, new applications and what needs your attention.
5. Applications: filter by job, stage and rating, and act on many at once.
6. The board: drag each application to its next stage.
7. One page per application: answers, resume, notes, rating and the full history.
8. Your own questions on every job, including screen-out questions that set an application aside for review.
9. Settings: company details, the consent text, your accent colour and the emails applicants receive.

== Privacy ==

Gatecraft Careers stores what candidates send in the apply form: name, email address, phone number, answers, resume, the consent text they agreed to and the time. It also keeps notes, ratings, stage changes and the emails sent about each application, and an activity log of every change with the IP address it came from. When an application is deleted, its log entries keep only what happened, without IP addresses. Nothing is sent to other services. Candidates can withdraw and delete their data with their private link.

== Credits ==

The admin screens use the Inter typeface, under the SIL Open Font License 1.1 (assets/fonts/LICENSE-Inter.txt).

== Changelog ==

= 2026.1.3.4 =
* Security and reliability improvements.
* Translations arrive as language packs from translate.wordpress.org.

= 2026.1.3.3 =
* Security and reliability improvements.
* Settings no longer shows the "Powered by" option, which had no effect.
* Readme: installation steps and screenshots.

= 2026.1.3.2 =
* Tested with WordPress 7.2.

= 2026.1.3.1 =
* Translations now load through WordPress language packs.
* Plugin name in the readme matches the plugin.

= 2026.1.3.0 =
* The careers list shows each job as a card: department, title, location, employment type and workplace, pay and the closing date, with a clear View job link. The whole card can be clicked.
* The filter bar, page numbers and the no-jobs message match the new cards.
* Cards use your theme's font and your accent colour, and show three, two or one column depending on the screen.

= 2026.1.2.0 =
* The running version is shown at the top of every Gatecraft Careers screen.
* Settings has a System information section: plugin, WordPress, PHP and database versions, time zone, theme and resume encryption, ready to include when you ask for help.

= 2026.1.1.0 =
* Elementor widgets: Job list, Job and apply form, and Apply button.
* Job pages on classic themes show just the job: no author, date, comments or second title.
* The careers list can show one department, location or employment type, with or without search and filters.
* Buttons and job details keep their look on more themes.

= 2026.1.0.0 =
* First release.
