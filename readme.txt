=== Afojet New Post Alerts ===
Contributors: afojet
Tags: whatsapp, subscribe, notifications, newsletter, blog
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let readers subscribe to your blog on WhatsApp and send each new post with one click, through the WhatsApp Cloud API or the Afojet WhatsApp API.

== Description ==

Fewer people open blog emails, but almost everyone reads their WhatsApp messages. **New Post Alerts** adds a "Get new posts on WhatsApp" form to your blog. When you publish, one click sends the post to every subscriber's WhatsApp.

It uses the **official WhatsApp Business Platform**, not unofficial tools that can get your number banned. Choose how you send:

* **Meta WhatsApp Cloud API**: your own Meta app. You pay Meta only for the messages you send.
* **Afojet WhatsApp API**: a ready WhatsApp Business API account from afojet.com, with no Meta app or tokens to manage. Connect your number, paste one API key, done.

= How it works =

1. A reader enters their WhatsApp number in the form under your post and ticks the consent box.
2. You publish a new post and click **Send on WhatsApp** in the editor.
3. Each subscriber gets a WhatsApp message with the post title and link. Readers who reply **STOP** are unsubscribed automatically.

= Free features =

* **Two WhatsApp providers:** Meta WhatsApp Cloud API or the Afojet WhatsApp API, switch at any time
* **Subscribe form** under every post, with the `[afpp_subscribe_form]` shortcode, the "New Post Alerts subscribe form" block, or a floating button on every page
* **Clear opt-in:** a consent checkbox, honeypot and rate limit keep your list clean and compliant
* **One-click sending** from the post editor, with a live progress bar
* **Background sending in batches**, so large lists never time out
* **Automatic unsubscribe:** replies like STOP, or taps on WhatsApp's "Stop promotions" button, remove the reader
* **Personal unsubscribe links** (optional)
* **Featured image** as the message header (optional)
* **Delivery receipts** saved for every message
* **Subscriber list** with search, filters, bulk actions and CSV export
* **Broadcast history** showing WhatsApp's exact reason when a message fails
* **Step-by-step setup guide** inside the plugin: creating the WhatsApp Cloud API, the message template (with text to copy) and the webhook
* **Send-test tool** to check your setup with one number
* Works with any theme, on desktop and mobile

= New Post Alerts Pro =

[New Post Alerts Pro](https://www.afojet.com/product/afojet-new-post-alerts-pro) is a paid add-on for blogs that want to grow:

* **Auto-send** every new post a few minutes after publishing, with a "don't send" box on each post
* **Category topics:** readers choose what they care about, and each post goes only to readers who chose its category
* **Daily and weekly digests** for readers who want fewer messages
* **Click analytics:** delivered, read and click rates, plus subscriber growth
* **OTP-verified opt-in:** readers confirm their number with a WhatsApp code
* **More WhatsApp providers:** Wati, Twilio WhatsApp and AiSensy
* **Email newsletters:** readers choose WhatsApp, email or both. Send through Mailchimp Transactional, Mailjet, Twilio SendGrid, Zoho Campaigns, Sendy, Amazon SES, VibeMail or any SMTP server
* **Email composer:** pick the posts (or the latest five) and one of several email designs, preview and send, or let a newsletter go out by itself

= What you need =

* Either a Meta Business account with the WhatsApp Cloud API (free to set up, about 30 minutes with the built-in guide), or an Afojet WhatsApp API account.
* A phone number that is not already used on the WhatsApp app.
* An approved WhatsApp message template. The plugin gives you the text to copy.

== Installation ==

1. In your dashboard go to **Plugins → Add New**, search for "New Post Alerts" and click **Install**, then **Activate**.
2. Open **New Post Alerts → Setup guide** and follow the four parts.
3. In **New Post Alerts → WhatsApp API**, choose your provider, paste its details (Phone number ID and token for Meta, or your Afojet API key) and click **Send test**.
4. The subscribe form now shows under your posts. To send a post, open it and click **Send on WhatsApp**.

== Frequently Asked Questions ==

= Is it free to send messages? =

The plugin is free. Meta charges a small fee for each marketing message delivered, and the price depends on the reader's country. See Meta's WhatsApp pricing page for current rates.

= Why do I need a message template? =

WhatsApp only lets a business start a conversation with a template Meta has approved. You create one template once; New Post Alerts fills in the post title and link every time. The setup guide gives you the exact text.

= Can the plugin create the template for me? =

Yes, with the Meta WhatsApp Cloud API or the Afojet WhatsApp API (and Twilio in Pro). Open New Post Alerts → Setup guide, tick the templates and click "Create the ticked templates". The plugin builds them from your settings, sends them for approval and fills in the template name. Meta also needs your WhatsApp Business Account ID on the WhatsApp API tab.

= Can I use my personal WhatsApp number? =

Only if you remove it from the WhatsApp app first, because a number can be used either in the app or on the Cloud API, not both. Most site owners use a new number.

= Is this an official WhatsApp plugin? =

No. New Post Alerts is made by Afojet Infotech and is not affiliated with or endorsed by WhatsApp or Meta. It uses Meta's public WhatsApp Business Cloud API.

= How do readers unsubscribe? =

They reply STOP, tap "Stop promotions" in WhatsApp, or use their personal unsubscribe link. You can also unsubscribe anyone from the subscriber list.

= Does it work with caching plugins? =

Yes. The form does not depend on nonces that expire in cached pages, and it is protected by a honeypot and a rate limit instead.

= Will it slow down my site? =

No. The form loads one small CSS file and one small script with no jQuery. Messages are sent in the background.

= Where is subscriber data stored? =

In your own WordPress database. The number, post title and link go to your WhatsApp provider (Meta or Afojet) only when a message is sent.

= What is the Afojet WhatsApp API? =

A WhatsApp Business API service by Afojet Infotech, the makers of this plugin. It gives you an official WhatsApp Business number without building your own Meta app. It is optional: the plugin works fully with Meta's Cloud API.

== External services ==

This plugin sends WhatsApp messages through the provider you choose in **New Post Alerts → WhatsApp API**. Only the chosen provider is contacted.

**1. WhatsApp Business Cloud API** by Meta Platforms, Inc. (`graph.facebook.com`), the default provider.

* **When:** when you click "Send on WhatsApp", click "Send test", or when a queued broadcast is sent in the background.
* **What is sent:** the subscriber's phone number, the post title, the post link and, if switched on, the featured image URL and the subscriber's unsubscribe link, together with your Phone number ID and access token.
* **Templates:** only when you click "Create the ticked templates" in the setup guide, the template text, sample values and (for an image header) one sample picture from your Media Library are sent to Meta, with your WhatsApp Business Account ID.
* **Incoming data:** if you set up the webhook, Meta sends replies and delivery receipts to your site's REST API (`/wp-json/afpp/v1/webhook`). Every call must be signed with your Meta app secret; unsigned calls are refused.

Meta terms of service: https://www.whatsapp.com/legal/business-terms
Meta privacy policy: https://www.whatsapp.com/legal/privacy-policy

**2. Afojet WhatsApp API** by Afojet Infotech (`www.afojet.com`), only if you choose it as the provider.

* **When:** the same moments as above.
* **What is sent:** the subscriber's phone number, the template name and language, the post title, the post link and, if switched on, the featured image URL and the subscriber's unsubscribe link, together with your Afojet API key.
* **Templates:** only when you click "Create the ticked templates" in the setup guide, the template text, sample values and (for an image header) one sample picture are sent to Afojet, which submits them to Meta.
* **Incoming data:** if you add the webhook in your Afojet account, it sends delivery receipts and STOP/START changes to `/wp-json/afpp/v1/afojet-webhook`. Every call must be signed with your webhook secret; unsigned calls are refused.

Afojet terms: https://www.afojet.com/terms
Afojet privacy policy: https://www.afojet.com/privacy

No other data leaves your site. The plugin does not track you or your visitors.

== Screenshots ==

1. The subscribe form under a blog post.
2. Pick your WhatsApp provider: Meta WhatsApp Cloud API or the Afojet WhatsApp API.
3. Let New Post Alerts create the message template for you and track its approval.
4. Subscriber list with filters, search and CSV export.
5. Broadcast history with sent and failed counts.
6. Overview with your numbers and a getting-started checklist.
7. Every screen works on your phone.

== Changelog ==

= 1.1.1 =
* New: country picker on the subscribe form. Your default country is picked first; readers can choose any country.
* New: local numbers with a leading 0 (for example UK 07700…) and 11-digit numbers now get the right country code.
* New: GDPR – the exact consent text, date and IP are saved with each subscriber and included in the CSV export; subscribers appear in Tools → Export / Erase Personal Data; a privacy policy text is suggested.

= 1.1.0 =
* New: Afojet WhatsApp API as a second provider, with a signed webhook for delivery receipts and STOP/START.
* New: provider picker in the WhatsApp API settings.
* New: the plugin screens are mobile friendly (swipeable tabs, tables as cards on phones).
* New: Support and Setup guide links in the plugin header, footer and on the Plugins page.
* New: an occasional New Post Alerts Pro panel on the Dashboard (admins only, at most once a month, hidden for 30 days when dismissed; filter afpp_show_pro_panel).
* New: "Create the templates for me" in the setup guide builds the message template from your settings and submits it for approval (Meta Cloud API and Afojet WhatsApp API), then shows its approval status.
* New: quick-start section for the Afojet WhatsApp API in the setup guide.
* New: subscribers can have an email address (used by Pro's email newsletters); email column in the list and CSV export.
* Improved: the subscribe form can offer WhatsApp, email or both when Pro switches email on.
* Tested with WordPress 7.2.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.1 =
Readers can pick their country on the subscribe form, and consent is recorded for GDPR. Your settings and subscribers are kept.

= 1.1.0 =
Adds the Afojet WhatsApp API as a provider and prepares subscribers for email. Your existing settings and subscribers are kept.

= 1.0.0 =
First release.
