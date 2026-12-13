=== Kommercely Clinical Trials Sync ===
Contributors: kommercely
Tags: clinical trials, research, recruitment, studies, medical
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sync your clinical trials from ClinicalTrials.gov into searchable trial pages on your own site that update and close themselves.

== Description ==

Kommercely Clinical Trials Sync copies the clinical trials you choose from ClinicalTrials.gov into WordPress and keeps them up to date. Every trial becomes a real page on your own domain, styled by your theme, with a searchable list your visitors can filter.

It is made for research sites and site networks, sponsors, hospital research teams, patient groups and the agencies that build their websites.

No API key or account is needed. ClinicalTrials.gov publishes its registry as free public data.

This plugin relies on the ClinicalTrials.gov API. See the "External services" section below for what is sent, when, and to whom.

= Choose your trials =

Select trials in one of four ways:

* **Sponsor or organization**, for example "Mayo Clinic".
* **Research site or facility**, for example your site name as listed in trial locations, optionally narrowed to a city.
* **Condition or disease**, optionally narrowed to a city, state or country.
* **A list of trial IDs** (NCT numbers) you pick by hand.

Choose which recruitment statuses to include (Recruiting and Not yet recruiting by default) and the maximum number of trials. "Preview matching trials" shows how many trials match before you save.

= What it does =

* **Scheduled sync.** Trials are fetched twice daily or daily. New trials are created, changed trials are updated, and trials that stop recruiting or leave your source are closed automatically.
* **Closed trials don't break links.** A closed trial keeps its page with a "no longer recruiting" notice and is hidden from lists and search engines. Or send its visitors to another page with a permanent redirect.
* **Native trial pages.** Each trial shows its status, phase, conditions, ages, sex, sponsor, summary, eligibility criteria, what is being studied, study contacts and sites, with recruiting sites first.
* **Trial list block.** Add the "Clinical Trials: Trial List" block (or the `[kcts_trials]` shortcode) to any page. Visitors can search by keyword or trial ID and filter by condition, location, phase and status.
* **MedicalTrial structured data.** Trial pages include schema.org MedicalTrial data.
* **Source credit built in.** Every trial page credits ClinicalTrials.gov, links to the original record and shows when it was last updated in the registry, as the registry's terms ask.
* **Sync log and manual sync.** See what the last sync did and run one on demand.
* **Theme friendly.** Light markup, one small stylesheet you can turn off, and templates you can override from your theme.

= Shortcode =

`[kcts_trials per_page="20" orderby="date" show_filters="yes" show_facts="yes"]`

* `per_page` – trials per page, 1 to 100.
* `orderby` – `date` (newest first), `updated` (recently updated) or `title`.
* `show_filters` – show search and filters, `yes` or `no`.
* `show_facts` – show status, phase, conditions and locations, `yes` or `no`.

= Template overrides =

Copy any file from the plugin's `templates` folder to a `kommercely-clinical-trials-sync` folder in your theme and edit it there. Keep the source credit in `trial-source.php`: the registry's terms of use require it.

= For developers =

The plugin has filters and actions for adding registries and sources, changing the query, the structured data and the markup. Every hook is documented in the source.

== Data source and attribution ==

Trial data comes from [ClinicalTrials.gov](https://clinicaltrials.gov/), a database of clinical studies run by the U.S. National Library of Medicine (NLM) at the National Institutes of Health. The data is in the public domain and free to use, under the [ClinicalTrials.gov terms and conditions](https://clinicaltrials.gov/about-site/terms-conditions).

As those terms ask, every trial page names ClinicalTrials.gov as the source, links to the original record, and shows the date the record was last updated in the registry and the date your site last checked it. Trials are synced at least once a day to keep them current. The plugin does not change the registry text; it only converts its formatting to HTML.

Kommercely Clinical Trials Sync is an independent plugin. It is not affiliated with, endorsed by or sponsored by ClinicalTrials.gov, the National Library of Medicine or the National Institutes of Health.

== External services ==

This plugin connects to the ClinicalTrials.gov API (`https://clinicaltrials.gov/api/v2/studies`), run by the U.S. National Library of Medicine, to read public clinical study records. The connection is required, because it is how the plugin finds and updates your trials. Nothing is sent until you have saved a trial source or clicked "Preview matching trials".

**When data is sent**

A request is sent from your web server (never from your visitors' browsers):

* on the sync schedule you choose (twice daily or daily),
* when you click "Sync now" on the settings page,
* when you click "Preview matching trials" on the settings page.

**What data is sent**

Each request contains only:

* the search you saved in the settings: the sponsor, facility, condition, location or trial IDs, and the recruitment statuses you chose,
* a user agent with the plugin name, the plugin version and your site address,
* your server's IP address, as with any web request.

No visitor data, user data or personal data is sent. The plugin does not send anything about the people who view your trial pages.

**The service**

ClinicalTrials.gov is provided by the U.S. National Library of Medicine: [terms and conditions](https://clinicaltrials.gov/about-site/terms-conditions), [privacy policy](https://www.nlm.nih.gov/web_policies.html), [API documentation](https://clinicaltrials.gov/data-api/api).

**Links on trial pages**

Trial pages link to the trial's record on ClinicalTrials.gov. Nothing is sent to ClinicalTrials.gov unless a visitor follows that link.

== Medical disclaimer ==

Trial pages show the information published in the registry. Every trial page says that the information is not medical advice and that visitors should check eligibility and the latest details with the study team. The plugin does not give medical advice and does not decide who is eligible for a trial.

== Privacy ==

The plugin has no forms and does not collect, store or send any information about your visitors. Study contact details (names, phone numbers and email addresses) are shown only as published in the registry, can be hidden on the Display tab, and email addresses are encoded to discourage harvesting by spam bots.

== Installation ==

1. Install and activate the plugin.
2. Go to **Clinical Trials > Settings**.
3. Choose how to select trials and enter your search, for example your sponsor name.
4. Click **Preview matching trials** to check the result, then **Save Changes**.
5. Click **Sync now**, or wait for the first scheduled sync.
6. Add the **Clinical Trials: Trial List** block to your trials page.

== Frequently Asked Questions ==

= Do I need an API key or an account? =

No. ClinicalTrials.gov publishes its data openly and its API needs no key.

= Which trials are synced? =

The trials that match your source and recruitment statuses, up to the maximum you set (200 by default, up to 1000). When more trials match, the most recently updated ones are synced. Use "Preview matching trials" to see the count before you save.

= What happens when a trial stops recruiting? =

At the next sync its page is closed. By default the page stays reachable with a notice that the trial is no longer recruiting, so links in emails and ads don't break, and it is hidden from your trial list and from search engines. You can choose to redirect closed trials to another page instead. If the trial starts recruiting again, its page is reopened at the same address.

= Can I edit a synced trial in WordPress? =

You can, but your edit is replaced the next time that trial changes in the registry. Trials you move to Draft or Trash are left alone by the sync.

= How often are trials updated? =

Twice daily or daily. The schedule uses WP-Cron, which runs when your site receives visits. You can also click "Sync now" at any time.

= Do I need approval from an ethics board (IRB) to show these pages? =

That is for you and your institution to decide. The free plugin shows the basic listing information published in the registry, such as the title, summary, eligibility criteria, sites and contacts, and has no forms. If you add your own text to trial pages, or collect information from visitors, check your IRB's rules first.

= Does it work with my theme? =

Trial pages use your theme's single post template and the list uses your theme's fonts, colors and button styles. Turn off the plugin stylesheet on the Display tab if you want full control.

= Does the plugin remove its data when deleted? =

Only if you tick "Delete all synced trials and settings when the plugin is deleted" on the Display tab.

== Screenshots ==

1. Trial source settings with a preview of matching trials.
2. The trial list block with search, condition, location, phase and status filters.
3. A trial page with its facts, eligibility criteria and sites.
4. The source credit and medical disclaimer on every trial page.
5. Sync status and log.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
