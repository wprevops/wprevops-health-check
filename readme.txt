=== WPRevOps Health Check – Speed, Security & Maintenance Score ===
Contributors: wprevops
Tags: site health, security, performance, speed, maintenance
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A 60-second health score for your WordPress site, with plain-English fixes.

== Description ==

Is your site slow, out of date or one bad plugin away from trouble?

WPRevOps Health Check runs 15 checks that WordPress's built-in Site Health screen doesn't, gives you a score out of 100, and tells you exactly what to fix and why it matters.

**What it checks**

* Abandoned and closed plugins (optional WordPress.org lookup)
* Public debug logs, open file editor, risky admin accounts
* Missing security headers and SSL certificate expiry
* Server response time and page weight
* Heavy images and database bloat
* Backup freshness, pending updates and XML-RPC

**What you get**

* A single score out of 100 and a grade from A to F
* Your top 3 fixes, explained in business terms
* For every issue: what we found, why it matters and a free how-to guide
* Three extra tests in Tools → Site Health
* An optional dashboard widget
* An optional weekly health summary by email
* A print-friendly report you can save as PDF, generated on your own site

Every issue comes with a free how-to guide. If you'd rather not do it yourself, WPRevOps can fix it for a fixed price, but the plugin and all checks are completely free.

**Read-only.** The plugin never changes anything on your site. It only reads and reports.

== Privacy & external requests ==

By default the plugin only talks to your own site. Checks such as response time, security headers, the debug log and XML-RPC work by loading your own site's pages from your server ("loopback requests"). Nothing about your site is sent anywhere else.

* **api.wordpress.org (opt-in, off by default).** If you turn on "Check my plugins against WordPress.org", the folder names (slugs) of your active plugins are sent to api.wordpress.org to find abandoned or closed plugins. Nothing else is sent. Answers are cached for 12 hours. [WordPress.org privacy policy](https://wordpress.org/about/privacy/).
* **wprevops.com (only when you click).** "Fix it yourself" guides, "Fix it for me" and "Get my free review" are normal links that open wprevops.com in a new tab. The link contains your score, grade, the short codes of the issues found (for example S2,P1) and the plugin version. It never contains your site address, user names or email addresses. [WPRevOps privacy policy](https://wprevops.com/privacy-policy/).
* **Weekly email (opt-in, off by default).** Sent by your own site with wp_mail() to the address you choose.

The plugin adds nothing to your public website: no scripts, no tracking and no credit links.

== Installation ==

1. Install the plugin from Plugins → Add New, or upload the `wprevops-health-check` folder to `/wp-content/plugins/`.
2. Activate it.
3. Go to Tools → Health Score and click "Run health check".

== Frequently Asked Questions ==

= Does it slow down my site? =

No. Checks only run when you click "Run health check" or on the weekly schedule, if you turn the weekly email on. Nothing is loaded on the front end of your site.

= Does it change anything on my site? =

No. It only reads and reports.

= Is it really free? =

Yes. All 15 checks are free, with no locked features and no "Pro" version.

= A check says "Couldn't run". Is something wrong? =

Some checks load your own site from your server. If a firewall, security plugin or your host blocks these "loopback" requests, the check is marked "Couldn't run" instead of failed, and it doesn't affect your score. Tools → Site Health usually tells you why loopback requests fail.

= How is the score calculated? =

Every site starts at 100. Each critical issue takes off 12 points and each warning 5 points. Info items are shown but not scored. Grades: A 90–100, B 75–89, C 60–74, D 40–59, F under 40.

= My host makes backups. Why does the backup check fail? =

The backup check looks for well-known backup plugins (UpdraftPlus, BackWPup, Jetpack Backup/VaultPress, BlogVault and All-in-One WP Migration). It can't see backups made by your host. If your host backs up daily and you know how to restore one, you're covered.

= What's different from the built-in Site Health screen? =

Site Health already checks your WordPress and PHP versions, HTTPS, debug mode, inactive plugins and themes, background updates, loopbacks and scheduled events. This plugin doesn't repeat those. It checks things Site Health doesn't, turns them into one score and tells you what to do about each one.

== Screenshots ==

1. The score card with your grade and top fixes.
2. An expanded issue with both fix options.
3. Extra tests in Tools → Site Health.
4. The weekly health summary email.

== Changelog ==

= 1.0.0 =
* First release: 15 checks, score and grade, Site Health integration, dashboard widget, weekly email and print-friendly report.

== Upgrade Notice ==

= 1.0.0 =
First release.
