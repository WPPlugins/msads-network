=== MS Ads Network ===
Contributors: msadsnetwork
Tags: ads, advertising, ads.txt, monetization, earnings
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Official MS Ads Network plugin: earnings dashboard, one-click site verification, ad units, placements, ads.txt and advertiser campaigns.

== Description ==

MS Ads Network is the official WordPress plugin for publishers and advertisers of [MS Ads Network](https://msadsnetwork.com/). Connect your account once and manage everything from your WordPress admin.

**For publishers**

* **Dashboard** - earnings for today, yesterday, the last 7 and 30 days and this month, impressions, clicks, CTR, eCPM, a daily earnings chart, top ad units, available balance and payout status. The numbers are the same net figures your MS Ads publisher panel shows.
* **Sites & verification** - see whether this site is added, verified and approved. Add it with one click and verify the domain with one click: the plugin publishes the verification meta tag (and a verification line in the virtual ads.txt) for you and asks MS Ads Network to check it.
* **Ad units** - list your ad units with 7-day stats, create new units for this site, and place them before, in the middle of, or after post content, or manually with the shortcode `[msads unit="CODE"]` or the "MS Ads unit" widget.
* **ads.txt** - off until you check the box. Then it serves a virtual `/ads.txt` (your own lines plus the MS Ads line) when the site has no physical file, or adds the MS Ads line to an existing writable `ads.txt` with one click. It never answers `/ads.txt` with an empty file.
* **Caching friendly** - the ad script is excluded from WP Rocket, Autoptimize, LiteSpeed Cache and SiteGround Optimizer minify, combine, defer and delay. It loads asynchronously in the footer, only on pages that show an ad unit.

**For advertisers (Advertise tab)**

* Connect your MS Ads DSP advertiser account to see your campaigns with spend, impressions, clicks and status, and your wallet balance.
* Pause and resume campaigns.
* "Create campaign" opens the campaign wizard in the MS Ads DSP.

**Connecting is your choice.** Until you click "Connect account" (or paste an API key), the plugin does not contact MS Ads Network from your WordPress admin. You approve every connection on msadsnetwork.com and can revoke it at any time from your MS Ads account (Connected sites) or the plugin's Settings tab.

== External services ==

This plugin relies on services run by MS Ads Network. Showing ads and the account features cannot work without them.

**1. MS Ads Network ad script - msadsnetwork.com**

* **What:** the ad script `https://msadsnetwork.com/t.js`, which loads and displays ads.
* **When:** in the visitor's browser, only on front-end pages that contain an MS Ads ad unit (shortcode, widget or automatic placement). The WordPress admin and pages without ad units never load it.
* **Data sent:** the ad unit code, the page URL and referrer, viewport size, pixel ratio, browser language and page visibility state, the browser user agent and IP address (part of any web request), and a random first-party visitor ID stored in the `_msads_uid` cookie (up to 365 days). Impression, viewability and click events for the ads shown are also sent so that publishers can be paid and invalid traffic filtered.

**2. MS Ads Network publisher API - msadsnetwork.com**

* **What:** `https://msadsnetwork.com/api/wp/v1/` and the connect screen `https://msadsnetwork.com/panel/wp-connect`.
* **When:** only after a site administrator clicks "Connect account" or saves an API key, and then only when an administrator opens the plugin's screens or uses their buttons (dashboard, sites, verification, ad units, disconnect). When the plugin is deleted it asks the service to revoke its key.
* **Data sent:** this site's address and name (when connecting and when adding the site), the connection key, the one-time connect code, and the details you submit (ad unit name, format and size). During verification MS Ads Network fetches your home page and `/ads.txt` to look for the verification tag.

**3. MS Ads DSP advertiser API - dsp.msadsnetwork.com**

* **What:** `https://dsp.msadsnetwork.com/api/wp/v1/` and the connect screen `https://dsp.msadsnetwork.com/advertiser/wp-connect`.
* **When:** only after a site administrator connects an advertiser account on the Advertise tab, and then only when the Advertise tab is opened or a campaign is paused or resumed.
* **Data sent:** this site's address and name (when connecting), the connection key, the one-time connect code and the ID of the campaign you pause or resume.

Terms and privacy:

* MS Ads Network: [Terms of Service](https://msadsnetwork.com/terms), [Privacy Policy](https://msadsnetwork.com/privacy-policy)
* MS Ads DSP: [Terms of Service](https://dsp.msadsnetwork.com/terms), [Privacy Policy](https://dsp.msadsnetwork.com/privacy-policy)

== Installation ==

1. In WordPress go to Plugins > Add New, search for "MS Ads Network", then install and activate it. (Or upload the `msads-network` folder to `/wp-content/plugins/`.)
2. Open **MS Ads Network** in the admin menu and click **Connect account**. Sign in to your publisher account on msadsnetwork.com and approve the connection.
3. On **Sites & verification**, add this site and click **Verify domain**.
4. On **Ad units**, create a unit (once the site is approved) and choose where to place it, or use the shortcode `[msads unit="CODE"]` or the "MS Ads unit" widget.
5. Optional: on **Advertise**, connect your MS Ads DSP advertiser account.

== Frequently Asked Questions ==

= Do I need an MS Ads Network account? =

Yes. Sign up for free as a publisher at https://msadsnetwork.com/publisher/register or as an advertiser at https://dsp.msadsnetwork.com/advertiser/register.

= The Connect button does not work for my site. =

Create an API key under Account > Connected sites in your MS Ads publisher panel (or Connected sites in the DSP) and paste it under "Use an API key instead" in the plugin.

= Are the dashboard numbers the same as in my MS Ads panel? =

Yes. The dashboard reads the same net publisher earnings, balance and payout figures your MS Ads publisher panel shows.

= Where do I find my Publisher ID and unit codes? =

They are filled in when you connect. Without connecting, find the Publisher ID on the ads.txt page of your publisher panel and unit codes on each ad unit.

= My site already has an ads.txt file. Will the plugin overwrite it? =

No. Virtual ads.txt is off after activation. If a physical ads.txt exists, the plugin never replaces it. It shows whether the MS Ads line is present and, if the file is writable, offers a button that appends only that line. If another plugin serves a virtual ads.txt, leave the box unchecked.

= Does it work with caching plugins? =

Yes. The ad script is excluded from WP Rocket, Autoptimize, LiteSpeed Cache and SiteGround Optimizer optimisation. Clear your page cache before verifying the domain so the home page shows the verification tag.

= How do I disconnect? =

Use Disconnect on the plugin's Settings tab, or revoke the site under Connected sites in your MS Ads account. Deleting the plugin also revokes its keys and removes its settings.

== Screenshots ==

1. Dashboard: earnings, impressions, clicks, eCPM, daily chart, balance and payout status.
2. Sites & verification: one-click add and domain verification for this site.
3. Ad units: list, create and place ad units, plus ads.txt settings.
4. Advertise: campaigns with spend, impressions, clicks and pause / resume.
5. Connect screen before an account is linked.

== Changelog ==

= 2.0.2 =
* Plugin URI now points at the WordPress plugin guide. Author URI stays the MS Ads Network site.

= 2.0.1 =
* Virtual ads.txt stays off until a site administrator checks the box.
* The plugin no longer answers /ads.txt with an empty file, so another plugin's seller records stay visible.

= 2.0.0 =
* New: connect your MS Ads Network publisher account (Connect button or API key).
* New: Dashboard with earnings, impressions, clicks, CTR, eCPM, daily chart, top ad units, balance and payout status.
* New: Sites & verification with one-click add and domain verification.
* New: list and create ad units from WordPress and place them with one click.
* New: Advertise tab for MS Ads DSP campaigns (spend, impressions, clicks, pause / resume, create campaign).
* New: MS Ads Network admin menu with its own icon. Placements and ads.txt settings moved to MS Ads Network > Ad units.
* Requires WordPress 6.3 and PHP 7.4.

= 1.0.1 =
* The ad script is loaded once per page through the WordPress script loader (async, footer). Ad output is unchanged.
* Translation-ready strings, stricter input sanitising, WordPress coding standards.

= 1.0.0 =
* First release: shortcode, widget, automatic placements, ads.txt management, caching plugin exclusions.

== Upgrade Notice ==

= 2.0.0 =
Adds the account dashboard, site verification, ad unit management and the Advertise tab. Existing placements and ads.txt settings are kept.
