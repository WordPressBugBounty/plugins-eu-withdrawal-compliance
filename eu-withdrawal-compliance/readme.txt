=== EU Withdrawal and Legal Guarantee Compliance ===
Contributors: fernandot, ayudawp
Tags: woocommerce, withdrawal, consumer-rights, legal-guarantee, garan
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free EU consumer-rights toolkit: withdrawal function, harmonised legal guarantee notice (GARAN), checkout consents, Article 16 exclusions.

== Description ==

Two EU deadlines, one plugin. From **19 June 2026**, Directive 2023/2673 obliges every online retailer in the EU to offer a digital withdrawal function at least as easy to use as the purchase flow. From **27 September 2026**, Directive (EU) 2024/825 and Implementing Regulation (EU) 2025/1960 oblige every shop selling goods to display the harmonised notice on the legal guarantee of conformity. Most plugins in the directory stop at "a withdrawal button". This one covers both, free and complete.

= The legal guarantee notice =

The official notice ships bundled in the 24 EU languages and is shown unedited, as the regulation requires: above the place-order button of both the classic and the block checkout, and in your order emails with the official PDF attached, so it survives the mail clients that block remote images. Three display modes (the whole notice, a disclosure, or a native popover for narrow columns), the Spanish three-year note where it applies, a shortcode for your own guarantee page, a footer link, and a private order note recording which notice each buyer saw. Only shown when the cart holds goods: the notice does not cover services or digital content.

= The withdrawal function =

* **Two-step confirmation (Art. 11a(3))**: the form leads to a review screen with a read-only summary and a "Confirm withdrawal" button, and the request is registered only when that button is pressed. Held server-side in a single-use token, so it works without JavaScript.
* **Durable-medium acknowledgement (Art. 11a(4))**: the confirmation email reproduces the full declaration and the exact date and time of submission, with a **verifiable SHA-256 receipt hash** recomputable from the stored fields if a dispute arises.
* **Annex I.B model withdrawal form** generated from your shop data, collapsible below the public form and printable from the same URL. Meets the information obligation of Art. 6(1)(h), which the new directive does not replace.
* **Two consent checkboxes at the WooCommerce checkout**: the mandatory one for digital content (Art. 16(m)), which blocks the order until accepted, and the optional one for services started inside the 14-day window (Art. 14(3)), which enables pro-rated billing. Both are persisted on the order with the exact text shown, accepted or declined, timestamp, IP and user agent, and **confirmed to the customer** in the order emails and on the order screen of My Account, as Art. 8(7) requires.
* **One "Withdrawal status" dropdown per product and per category**, with four options, driving the Article 16 exclusion and the matching checkout consent at once, with full subcategory inheritance. Competing plugins gate this behind a paid tier.
* **Configurable notice on excluded products**, between price and add-to-cart, with its own title and body per type of exception.
* **Native GDPR integration**: Privacy Policy snippet, personal-data exporter and eraser, all keyed on the customer email.
* **Standalone mode**: form, shortcode, request log, emails, receipt hash, Annex I.B and GDPR all run without WooCommerce, in the same **Withdrawals** menu on every install.

= On the front end =

* A withdrawal page created on activation, with a neutral template ready to publish and the reminder to review it with a lawyer kept in the dashboard rather than in the page.
* `[ayudawp_withdrawal_form]` for the form, `[ayudawp_withdrawal_link]` for a permanent link to it from any footer or widget area, `[ayudawp_guarantee_notice]` for the guarantee notice, `[ayudawp_guarantee_link]` for its page, and `[ayudawp_withdrawal_excluded_notice]` for page builders that skip the standard WooCommerce hooks.
* Semantic form with HTML5 validation, honeypot, escaped output, sanitized input and CSRF nonces, plus a privacy-policy checkbox linked to your configured page.

= With WooCommerce =

* **My Account → Right of withdrawal**, with a per-order "Withdraw" button while the order is in an eligible status, deep-linked to the form with the order pre-filled.
* **Request tracking for the customer**: the same screen lists their requests with date, order, scope, status, your resolution note and the receipt code, and the order row shows an open request instead of an empty slot.
* **Withdrawal notice in the transactional emails**, with a direct link to the form, full or as a single line. Eligible statuses configurable; admin emails never receive it.
* **Automatic verification of the order and email pair**, gated by the configured statuses. The 14-day deadline is an advisory flag for you, not an automatic rejection, because for goods the period runs from delivery. Basis and grace days configurable, with an optional strict mode.
* **Optional "Accept unmatched requests"** mode: register what does not match an order as *Unverified* for manual review instead of rejecting it. Off by default.
* **Order-number compatibility** with Sequential Order Numbers and Custom Order Numbers (Tyche and WPFactory), plus a filter for any other scheme.
* **"Withdrawal" column** on the orders screen, private order notes at every step, and HPOS compatibility declared.

= In the admin =

* **Full request log** as a private post type with its status lifecycle, customer details, scope, IP, user agent and UTC timestamp.
* **CSV export** for accounting and consumer-protection audits, by bulk action or filtered by status and date range, with cells escaped against formula injection.
* **Audit trail per request**: resolution timestamp on every status change and whether the acknowledgement was accepted for delivery, in the detail screen and in the CSV.
* **Bulk actions**, a status metabox with a required comment when rejecting, and the captured checkout consents on file.
* **Emails**: acknowledgement to the customer, notification to the shop with reply-to set to the customer, and a follow-up on every status change.
* **Legal disclaimer** in the settings page, and a Mandatory / Recommended / Optional tag on every setting.

= Multilingual stores: WPML and Polylang =

Compliance cannot depend on the language the customer was browsing in, so both are supported with nothing to configure. Set the withdrawal status once, on the product or category in your original language, and it holds across every translation, with an explicit status on a translation still winning. Every link follows the visitor's language, and so does the guarantee notice. The bundled `wpml-config.xml` exposes your own editable texts to String Translation and marks the request log as non-translatable. See the FAQ for the current limitation on the plugin's own emails.

= Built for production =

* CSS only loads where it is needed: the withdrawal page, the checkout, product pages that actually show a notice, and the plugin's own admin screens.
* Delivered as language packs from [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/eu-withdrawal-compliance/). Follows the WordPress Coding Standards, with escaped output, sanitized input, capability checks and nonces.
* **23 documented filters and 4 actions**, so agencies can extend it without forking.
* PHP 7.4+, WordPress 6.0+, WooCommerce 7.0+ (optional).

== Why this plugin? ==

* **Fully free, no paid tier.** No premium add-on, no feature behind an upsell, no "Pro" version on the horizon.
* **The only plugin in the directory** that issues a SHA-256 receipt hash as durable proof of each request, that ships the Annex I.B model form, that injects the two checkout consents with proof on the order, and that gives you Article 16 exclusions with subcategory inheritance without a paid tier.
* **The harmonised guarantee notice included**, in the 24 languages, at the checkout and in the emails, which is the second obligation landing in 2026 and the one most plugins still ignore.
* **Real multilingual support** with WPML and Polylang, and everything configurable from the settings screen without writing a line of code.
* **Maintained by a Spanish WordPress trainer with 20+ years on the platform**, with the es_ES translation kept up to date by the author, replies on the support forum and an active roadmap of free improvements.

== Roadmap ==

Planned for upcoming free versions: the GARAN durability label per product; the checkout consents inside the Checkout block; status-change emails in the customer's language; a Gutenberg block and a widget for the withdrawal link; a custom "Withdrawal requested" order status; a PDF of the request with its receipt hash; and a dashboard widget.

== Privacy ==

For each request the plugin stores the customer name and email, the order reference and date, the IP address and User-Agent, the UTC submission timestamp and the SHA-256 receipt hash. All of it serves the legal traceability the directive asks for and lets the shop handle the request.

Data lives in a private custom post type (`ayudawp_withdrawal`) reachable only by the roles you authorise. Nothing is sent to third-party services: everything happens between your shop and your customer through standard WordPress emails.

Add a section to your privacy policy describing this storage. The plugin contributes a suggested snippet you can paste from **Settings → Privacy → Policy Guide**, and withdrawal data is exposed to **Tools → Export Personal Data** and **Tools → Erase Personal Data**, filtered by customer email.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin from the **Plugins** screen.
3. The plugin creates a "Right of withdrawal" page as a draft, with a sample legal template. Review it from **Pages** and publish it: until then customers cannot reach the form.
4. Go to **EU Compliance → Settings** to configure the notification email address and the page that hosts the form.
5. Add the URL of the withdrawal page to your footer or to the legal links section so it is visible from any page on your site.

== Frequently Asked Questions ==

= What is the harmonised legal guarantee notice, and do I have to show it? =

It is the official EU notice on the legal guarantee of conformity: the one headed "LEGAL GUARANTEE", with the QR code and the GARAN label. Article 22a of Directive 2011/83/EU, added by Directive (EU) 2024/825, makes it mandatory from **27 September 2026** for everyone selling goods to consumers in the EU, and Implementing Regulation (EU) 2025/1960 fixes its design. It does not cover B2B sales, services or digital content, so the plugin only shows it when the cart or the order holds at least one product that is not virtual.

Online the law asks for it in colour, unedited and in a prominent place, and the Commission's guidelines add that it should be shown in full, legible at the default display size and with a clickable link to the same destination as its QR code. The plugin does all of that, in the 24 EU languages, at both checkouts and in your order emails.

It arrives **switched off on sites updating from an earlier version**, with a notice in the dashboard, because it changes what your customers see at the checkout. New installs start with it on. Switch it on under **EU Compliance → Settings → Legal guarantee**.

= Does the plugin show the GARAN label? =

Not yet, and most shops do not need it. GARAN is a different thing from the notice: the notice covers the **legal** guarantee and every shop selling goods has to display it, while GARAN stands for a **commercial durability guarantee** that a *producer* chooses to offer. It is mandatory only when that guarantee costs the consumer nothing, covers the whole product and lasts more than two years. When it does, the producer must use the label and you, as the seller, have to show it on the products that carry one, which in many catalogues is none of them.

It cannot ship bundled the way the notice does, because the producer fills in the years, the trademark and the model identifier. Per-product GARAN fields are the next step for this module. Unlike the notice, the label may be shown online in a nested format that expands on the first click.

= Where do the notice files come from, and under what licence? =

They are the official files from the European Commission [guidelines page](https://commission.europa.eu/publications/practical-guidelines-and-high-resolution-vector-files-eu-notice-and-label-product-guarantees_en), bundled unmodified under `assets/guarantee-notice/` with the md5 of each one in `CHECKSUMS.txt` so you can check that nothing was touched. The one exception is the English PNG: the Commission's PNG package ships 23 languages and no English, so that single file is rendered from the official English PDF at the same size as the other 23, with nothing edited, cropped or added. Its origin is recorded in the same file.

© European Union, 2025. Reused under the [CC BY 4.0 licence](https://creativecommons.org/licenses/by/4.0/), the Commission reuse policy implemented by Decision 2011/833/EU.

= The notice is too big, or too small, in my checkout. What do I do? =

Pick another display mode under **EU Compliance → Settings → Legal guarantee**:

* **The whole notice** (default). The reading nobody disputes: the guidelines do accept showing it behind a first click, but the regulation describes that nested format only for the GARAN label.
* **A disclosure**: a line that expands into the notice, with the native `<details>` element.
* **A popover**: a button that opens the notice large over the page. This is the one for narrow columns, such as the Storefront order review at about 279px, where a full-width notice comes out too small to read.
* **Nothing at the checkout**, for shops that place it themselves. Emails and footer link keep working.

On phones the full notice is around 330px wide, so the image always links to the full-size file.

= The notice says two years and in Spain the legal guarantee is three. Isn't that wrong? =

The notice says "minimum two years" because that is the EU floor, and it cannot be edited: the regulation requires it unaltered. Spain raised the legal guarantee on new goods to three years from delivery (Art. 120.1 TRLGDCU), so the plugin prints a short line **next to** the notice, never inside it, linking to your terms and conditions page and, if you write the `id` of its heading in the settings, to the exact section. Automatic when your WooCommerce base country is Spain, and forceable either way for shops selling into Spain from elsewhere. Second-hand goods can carry a shorter period, never under one year, and the official notice already says so.

= The guarantee notice does not show at my checkout. What do I check? =

* It goes above the Place order button of the checkout, not on the cart page.
* It only shows when the cart holds at least one product that is not virtual.
* Under **EU Compliance → Settings → Legal guarantee**, "How it shows at the checkout" must not be "Nothing at the checkout".
* Checkout plugins that replace the WooCommerce checkout (CartFlows, FunnelKit, CheckoutWC and similar) may skip the place where it goes. You can put `[ayudawp_guarantee_notice]` in their layout instead, but then no order note is written.
* If the shortcode shows as plain text, it sits in a Code block or a raw HTML element. Use a Shortcode or a Paragraph block.

The private order note is only written when the notice was on screen, so an order with goods and no note points to a checkout that is not showing it.

= Can I publish the notice on its own page, or link it from my footer? =

Yes. Put `[ayudawp_guarantee_notice]` on a page for the notice in full (`mode="details"` or `mode="popover"` for the other two), select that page in the settings, and `[ayudawp_guarantee_link]` gives you a permanent link to it, exactly like `[ayudawp_withdrawal_link]` does for the withdrawal page. Both accept `text` and `class`.

You can also replace the bundled file per language from your media library, in the same settings section, for example to serve it from your own CDN. Whatever you pick is shown unedited, so it has to be the official notice in that language, in colour and complete.

= In which language is the notice shown? =

In the language of the page, and in the language of the order for the emails, on shops running WPML or Polylang. The Commission publishes it in the 24 official EU languages; a shop in a language that is not one of them gets the official language of its own member state, so Catalan, Basque and Galician get the Spanish notice and Luxembourgish the French one. Anything else falls back to the language you pick in settings. The `ayudawp_euw_guarantee_fallback_lang` and `ayudawp_euw_guarantee_language_aliases` filters change both rules.

= WooCommerce ships its own order withdrawal page. Do I still need this plugin? =

They solve different halves of the same obligation: the native feature is a form, and this plugin is the toolkit around it.

WooCommerce 11.1 added `order_withdrawal` (off by default, under **WooCommerce > Settings > Advanced > Features**): a two-step public form on its own My Account endpoint, with a review screen and an acknowledgement email. What it does not do is link that form from anywhere: no My Account entry, no button on the order row, no line in the transactional emails, no footer link, which is the part Article 11a is actually about. It also keeps no record you can work with (no statuses, no notes, no export), and knows nothing about the Article 16 exceptions, the checkout consents, the Annex I.B model, the deadline of each order or the legal guarantee notice.

With both switched on, your shop answers with two forms at two addresses, each keeping its own record and sending its own acknowledgement, and nothing merges them. The settings page warns you when that happens. Keep one of the two.

= Can customers see what happened to a request they sent? =

Yes, on WooCommerce sites and for customers with an account. **My Account → Right of withdrawal** opens with their own requests: date, order, scope, current status, the note you write when you resolve it and the receipt code. The row of an order that already has a request shows that status where the button was, and a rejected request keeps its "Contest the rejection" button.

A request is listed when the customer sent it while signed in, or when it is linked to one of their own orders. The address of the account is deliberately not used: WooCommerce lets a customer change it without confirming the new one, so listing by address would expose requests sent as a guest from any address with no account. For guests the trace is the acknowledgement and the status emails, which is the durable medium the directive asks for. You can switch the whole thing off under **EU Compliance → Settings → General**.

= Can I move the checkout consent checkboxes somewhere else? =

Yes, under **EU Compliance → Settings → Exceptions (Art. 16) → Checkbox location**:

* **Next to the Place order button**, the default. Works with any checkout layout, page builders included.
* **Below the order notes**, in the customer details column. Page builders that split the checkout into modules, such as Divi, can hide this spot, and then those orders cannot be placed.

For any other checkout hook, the `ayudawp_euw_consent_hook` filter wins over the setting:

`add_filter( 'ayudawp_euw_consent_hook', function () { return 'woocommerce_checkout_after_customer_details'; } );`

Returning an empty string suppresses the render entirely. `ayudawp_euw_consent_applies` decides per cart and `ayudawp_euw_consent_is_required` makes either one mandatory.

= Will the form check the 14-day deadline? =

It does not auto-reject on it. For goods the period legally runs from delivery, a date the shop cannot detect, so rejecting on the order date would turn away customers still inside their real window. Requests that look late are **flagged** in the admin notification instead, and you check the real delivery date and decide.

You can tune the calculation under **EU Compliance → Settings → Orders and deadline**: order date or completion date as the basis, plus grace days. If your start date is reliable (services, digital content, shop pickup), switch **Deadline enforcement** from *Advisory* to *Strict* and late requests are blocked outright. Advisory is the default and the safe choice for goods.

= How do I mark products that are excluded from the right of withdrawal (Article 16)? =

With a single **Withdrawal status** dropdown, set per category (**Products → Categories**) or per product (General tab). A category applies its status to every product underneath and to its descendant categories; a product overrides it. The four options:

* **Standard** — withdrawal applies normally.
* **Digital content (Art. 16(m))** — excluded, and a mandatory consent checkbox appears at checkout for any cart containing it.
* **Service started early (Art. 14(3))** — withdrawal still applies, with an optional consent so you can charge a pro-rated amount.
* **Dated services (Art. 16(l))** — accommodation, transport, car rental, catering, leisure: excluded, no consent needed.
* **Other Article 16 exception** — perishable, custom-made, hygiene-sealed, sealed media: excluded, no consent needed.

A request on an order containing excluded items is flagged for you, never auto-rejected, because a partial withdrawal over the rest of the order can still be valid. An order that only holds excluded products shows neither the withdrawal button nor the notice in its emails, and an order that mixes both names the excluded ones in that notice. Untick **Orders with excluded products** under **Eligible order statuses** if you grant the withdrawal on excluded products too. If the **Excluded products notice** is on, a configurable notice also appears on the product page between price and add-to-cart.

= The excluded-product notice does not appear with my page builder (Divi, Elementor, Bricks…). What can I do? =

Page builders such as Divi, Elementor, Bricks or ShopLentor render their own single-product template and skip the standard WooCommerce hook (`woocommerce_single_product_summary`) where the plugin injects the excluded-product notice, so it does not appear automatically. Drop the `[ayudawp_withdrawal_excluded_notice]` shortcode into your product layout (most builders have a "Shortcode" element) and the notice will print for the current product whenever that product is flagged as excluded. With no attributes it resolves the product being viewed; pass `id="123"` to target a specific product.

With Divi 5 product layouts you do not need it: the notice goes next to the price on its own. A layout that already has the shortcode is left as it is.

= How do the checkout consent checkboxes work (Art. 16(m) and Art. 14(3))? =

The plugin injects them when the cart holds products flagged for them:

* **Type A (mandatory, Art. 16(m))**, digital content. The customer must accept it to complete the order; without it recorded, they keep the 14-day right even after accessing the content.
* **Type B (optional, Art. 14(3))**, services started inside the window. Accepted, it lets you charge a pro-rated amount if they withdraw later. Without it, an early withdrawal means a full refund.

Each flag is set per product or per category, with subcategory inheritance. The exact text shown, the accepted or declined state, the timestamp, the IP and the user agent are persisted on the order as proof, and surfaced in the metabox of each request.

The customer gets the accepted text back, with its date and time, in the order emails (on hold, processing, completed and invoice) and on the order screen of My Account. That confirmation is part of the exception: without it, a customer who withdraws owes nothing for the digital content. Both can be switched off and their text edited under **EU Compliance → Settings → Exceptions (Art. 16)**.

= I sell to businesses (B2B). Can I exclude them from the right of withdrawal? =

The right of withdrawal protects consumers (natural persons acting outside their trade or profession), not business buyers, but the plugin never decides that for you. Enable **Consumer self-declaration** under **EU Compliance → Settings → Form and emails** and the form shows a required checkbox where the buyer declares they purchased as a consumer; a business that cannot declare it self-excludes, and the declaration is stored with the request as proof. It is off by default. Use the `consumer_check="yes"` shortcode attribute to force it on a specific landing page, or the `ayudawp_euw_show_consumer_check` filter for custom logic (VIES validation, a customer-type field, etc.).

= Does the plugin include the Annex I.B model withdrawal form required by Directive 2011/83/EU? =

Yes, built from your shop name, address (from WooCommerce when available), contact email and an optional phone. It appears as a collapsible block below the public form, with a printable view. Providing it is a pre-contractual duty under Art. 6(1)(h) of Directive 2011/83/EU, which the online function does not replace.

= The withdrawal page cites Directive 2011/83/EU. Isn't the new law Directive 2023/2673? =

Both are right. Directive 2023/2673 is titled after financial services, but it also adds Article 11a to Directive 2011/83/EU, and that article obliges every online shop to offer the withdrawal function from 19 June 2026. The right itself, its 14 days and its exceptions still come from 2011/83/EU.

Financial services contracted at a distance follow their own rules, so the sample page gives them a separate section: delete it if you do not offer them. The plugin does not cover the pre-contractual information those contracts require.

= What is the receipt verification code in the customer email? =

It is a SHA-256 hash computed from the request data (post ID, customer name, email, order reference, scope, order date and submission timestamp). The customer keeps the email as a tamper-evident proof on a durable medium. If a dispute later arises, you can recompute the hash from the stored fields with the `ayudawp_euw_compute_receipt_hash()` helper and confirm the original submission was not altered.

= Can I choose who can manage withdrawal requests? =

Yes, from **EU Compliance → Settings → General → Permissions**: requests hold personal data, so you pick which roles besides the administrator may manage them. New installs start administrator-only; sites updated from an earlier version keep the roles that already had access until you untick them.

= Does it support HPOS (High-Performance Order Storage)? =

Yes. The plugin declares HPOS compatibility on load.

= I run a shop with millions of comments. Will an update slow it down? =

No. Some updates check the order notes already stored, once. That check runs in the background with WP-Cron, a few seconds at a time and one process at a time, never inside a visitor's page. With WP-CLI you can run it at once: `wp eu-withdrawal clean-order-notes`. On a multisite network, add `--url=` with the address of each shop.

= Does the plugin work without WooCommerce? =

Yes. The form, shortcode, request log, emails, receipt hash, Annex I.B and GDPR tools run on their own, under a **Withdrawals** menu. With WooCommerce active you also get order validation, the My Account endpoint, the notice in order emails, the orders column, order notes and the Article 16 exclusions. Activating or deactivating WooCommerce later leaves the standalone features intact.

= Does it work with plugins that change the WooCommerce order number (Sequential Order Numbers, Custom Order Numbers, etc.)? =

Yes. The form accepts both the internal WooCommerce order ID and the displayed order number. The resolver checks a list of known meta keys: the standard `_order_number` and `_order_number_formatted` (WooCommerce Sequential Order Numbers, free and Pro), plus `_alg_wc_full_custom_order_number` and `_alg_wc_custom_order_number` (Tyche / WPFactory "Custom Order Numbers for WooCommerce"). Add other numbering plugins with the `ayudawp_euw_order_number_meta_keys` filter; for schemes computed on the fly (e.g. YITH Sequential Order Number, custom integrations), short-circuit the lookup with the `ayudawp_euw_pre_resolve_wc_order` filter.

= The form says it cannot match the email with the order number. Can I accept those requests anyway? =

Yes, with **Accept unmatched requests** under **EU Compliance → Settings → Orders and deadline**. By default the form rejects a submission whose order number and email match no order. With the option on it is registered anyway and flagged as *Unverified*: the customer sees a notice inviting them to check the reference and can still confirm, and the request arrives highlighted in the notification email, in the list and in its detail screen, so you verify it against your records before deciding. Unverified requests are never linked to an order, and the acknowledgement is still sent. Off by default.

An order with no billing email, such as a phone order keyed in by hand, gives the form nothing to check against. Its requests are always registered as unverified, even with the option off, and the order is suggested to you only when the order date the customer gives matches it.

= The form says the request is no longer awaiting confirmation, right after the customer submitted it. Why? =

The declaration waits on the server, in a 15-minute single-use transient, between the form and the review screen. An object cache that drops transients (a misconfigured Redis or Memcached drop-in, or a plugin flushing them) loses it before the customer confirms. Disable the object cache for a moment and submit again: if it works, fix the cache configuration.

= Will the notice appear on every WooCommerce email? =

No. The notice goes into the customer email WooCommerce sends for each order status ticked under **EU Compliance → Settings → Orders and deadline**: Processing and Completed by default, plus On hold or Refunded if you tick them. So does the manual invoice email, for orders in those statuses. Admin emails never receive it. Change the email list with the `ayudawp_euw_email_ids` filter and the status list with `ayudawp_euw_allowed_statuses`.

= Can I make the withdrawal notice in the emails more discreet? =

Yes. Return an empty array from the `ayudawp_euw_email_ids` filter to remove the notice block (heading, text and button) from every order email:

`add_filter( 'ayudawp_euw_email_ids', '__return_empty_array' );`

The My Account button, the public form and the footer link keep working, so the withdrawal function stays accessible as Article 11a requires. You can then add your own wording with WooCommerce's per-email **Additional content** field (**WooCommerce → Settings → Emails**). Point it at your withdrawal page, and add the `{order_number}` placeholder to keep the order pre-filled, for example `.../withdrawal/?order_id={order_number}`. Do keep some reference in the order confirmation: it is the contract confirmation on a durable medium, so the withdrawal information should stay reachable from it, just not necessarily as a prominent button.

= Does it work on multilingual sites (WPML, Polylang)? =

Yes. The withdrawal status is set once, on the product or category in the site original language, and applies to every translation: excluded-product notice, checkout consents and excluded items on the order all resolve back to the original. An explicit status on a translation still wins. Links to the withdrawal page follow the visitor language whenever a translation exists, and so does the guarantee notice.

The bundled `wpml-config.xml` turns the settings that hold customer-facing copy into translatable strings under **WPML → String Translation** or **Languages → Translations**. A setting shows up there once you write your own text in it: left empty, the text comes from the language pack of each locale and already follows the visitor.

The acknowledgement of receipt follows the language of the page the customer sent the form from, provided the language is part of the URL; the notification to the shop, the request title and the order note stay in the site default language. One limitation: the status-change emails (accepted, rejected, completed) are still composed in the site default language, with per-customer language on the roadmap. The notices injected into the WooCommerce order emails, withdrawal and guarantee alike, follow the order language.

= Does the plugin pass GDPR requirements? =

It asks for explicit acceptance of your privacy policy, stores the IP and user agent only for the legal traceability of the request, and plugs into the WordPress privacy tools. The **Privacy** section above lists the stored fields and those tools.

= What happens if the customer deletes their WordPress user account? =

Nothing: the log is keyed on the customer email, not on the user account. To remove their requests, use **Tools → Erase Personal Data** with that email, or delete the entries by hand if your retention policy requires it.

= Can I change the texts on the withdrawal form? =

Yes, under **EU Compliance → Settings → Form and emails**:

* **Intro text**: the paragraph above the form. You can also hide it.
* **Withdrawal conditions note**: the reminder of deadlines and exceptions. It shows on the form, on the confirmation screen and in the acknowledgement email, the same in all three.

Left empty, each one uses the bundled text, translated for each visitor. The conditions note is your responsibility: it can offer better terms, such as a longer period, but it cannot reduce the customer's statutory rights.

= Can I customise the emails? =

Yes. From **EU Compliance → Settings → Form and emails** you can set the sender ("From name" and "From address") for the plugin's emails and edit the body of the accepted, rejected and completed status emails; left empty, each text falls back to the bundled default. With WooCommerce, the three emails are WooCommerce emails: they use your shop email design, and in **WooCommerce → Settings → Emails** you can change their subject, heading, additional content and format, or override their templates from your theme (`woocommerce/emails/`). Without WooCommerce they are sent in plain text. The plain-text admin notification can be tailored with the `ayudawp_euw_admin_email_lines` filter, and all strings remain translatable through the standard WordPress text-domain.

= Which hooks does the plugin expose for developers? =

23 filters and 4 actions. The withdrawal side: `ayudawp_euw_account_endpoint` (the address of the page in My Account, such as `retractation`; save Settings > Permalinks once), `ayudawp_euw_grace_days` (extra days on the deadline), `ayudawp_euw_allowed_statuses` (order statuses that get the button and the notice), `ayudawp_euw_show_withdrawal` (hide both for specific orders, or bring them back on an order that only holds excluded products), `ayudawp_euw_email_ids` (emails carrying the withdrawal notice), `ayudawp_euw_allow_unverified_order`, `ayudawp_euw_pre_resolve_wc_order` and `ayudawp_euw_resolve_wc_order` (short-circuit or audit the order resolver), `ayudawp_euw_order_number_meta_keys` (meta keys checked when matching a typed order number), `ayudawp_euw_admin_email_lines`, `ayudawp_euw_validation_result` (reject a submission, for a captcha), `ayudawp_euw_form_via_admin_post` (send the form through admin-post.php again), `ayudawp_euw_show_consumer_check` and `ayudawp_euw_legal_conditions_text` (the conditions note on the form, the confirmation screen and the acknowledgement email; an empty string hides it). The checkout consents: `ayudawp_euw_consent_hook`, `ayudawp_euw_consent_hook_priority`, `ayudawp_euw_consent_applies` and `ayudawp_euw_consent_is_required`. The guarantee notice: `ayudawp_euw_guarantee_email_ids`, `ayudawp_euw_guarantee_notice_html`, `ayudawp_euw_guarantee_image_id`, `ayudawp_euw_guarantee_fallback_lang` and `ayudawp_euw_guarantee_language_aliases`.

Actions: `ayudawp_euw_after_submission` (CPT ID, submission data), `ayudawp_euw_after_status_change` (CPT ID, new status, comment), `ayudawp_euw_after_form` (inside the form wrapper, after `</form>`) and `ayudawp_euw_form_before_submit` (before the submit button, for a captcha or an extra field).

`ayudawp_euw_skip_deadline_check` is kept for back-compat and has no effect: the deadline is advisory and gates nothing.

= Is this plugin enough to comply with EU Directive 2023/2673? =

It covers the functional requirements the directive imposes EU-wide from 19 June 2026: a discoverable digital withdrawal function, eligibility by order status with an advisory deadline flag, Article 16 exclusions with inheritance, durable proof through the SHA-256 receipt hash, the Annex I.B model form and the two checkout consents. It adds the operational tools the directive does not mandate but that make requests workable, and the harmonised guarantee notice that becomes mandatory in September.

Member States can layer national requirements on top: the two-step confirmation expected by the strictest of them is built in. **Compliance ultimately depends on your business model, catalogue and jurisdiction; the plugin provides the building blocks, not legal advice. Consult a consumer-law specialist for your case.**

= Is this plugin related to the EU Omnibus Directive? =

Partially. This plugin implements the right of withdrawal requirements of Directive 2011/83/EU on consumer rights, one of the directives amended by Directive (EU) 2019/2161 (the Omnibus Directive).

It does not show the prior price of a price reduction (the lowest price of the 30 days before the sale) or verify customer reviews.

For the prior price, use [Scheduled Sales, Discounts and Omnibus Price History for WooCommerce](https://wordpress.org/plugins/multiple-sale-prices-scheduler/), from the same author. It checks the prior price before each sale, shows it on your store and keeps the price history.

== Screenshots ==

1. Public withdrawal form with all required fields.
2. Withdrawal log inside the WordPress admin.
3. Per-request detail screen with status management, including the captured checkout consents (text, accepted/declined, timestamp, IP, user agent).
4. WooCommerce My Account integration with per-order Withdraw button.
5. EU Withdrawal Settings Page (WooCommerce active), with the Checkout consent, Annex I.B model and Excluded products notice sections.
6. EU Withdrawal Settings Page (Standalone).
7. Per-product "Withdrawal status" dropdown in the WooCommerce product editor (General tab), with the inheritance notice when the value is pulled from the product's category.
8. Per-category "Withdrawal status" dropdown in Products → Categories edit screen.
9. Excluded products notice rendered on the public single product page (between price and add-to-cart button).
10. Mandatory digital-content consent (Art. 16(m)) shown at the WooCommerce checkout.
11. Optional service-start consent (Art. 14(3)) shown at the WooCommerce checkout.
12. Annex I.B model withdrawal form rendered as a collapsible block below the public withdrawal form, with a printable view link.

== Changelog ==

= 2.5.1 =
Fixes from a full test report. Digital content stays excluded only when the order saved the digital content consent and its supply started. Adding a request to an account now asks for confirmation. A request for part of an order must say which products.

* Improved: A request for part of an order now has to say which products it covers: the details field is required when the customer chooses specific products only.
* Improved: The "Withdraw from order" button of an order opens the form directly, with the cursor in the first field to fill in. "Contest the rejection" does the same and the form says which request is contested and when it was rejected, asks why the customer disagrees, and the request screen links the shop to the rejected request. If a newer request for that order is already waiting, the button takes the customer to it instead.
* Improved: After a partial withdrawal is accepted or processed, My account offers to withdraw from the other products of that order.
* Improved: My account shows one line per status ("Accepted on", "Not accepted on", "Processed on") and keeps the paragraphs of the last note from the shop.
* Improved: The request screen shows the last reply sent to the customer, and before accepting an unverified request it explains what happens and where the decision will be emailed.
* Improved: Requests sent after the approximate withdrawal period get a "Check deadline" mark in the list and on the request screen, with the date the period ended and the date it was counted from. The mark is saved when the request is sent and never blocks it.
* Improved: Requests whose order has a company in the billing address get a "Company in billing" mark in the list, on the request screen and in the email to the shop. It is for the shop only: the customer never sees it and it never blocks the request.
* Improved: The checkout says which products each consent applies to, and the order keeps that list. It is shown in the consent confirmation of the emails and My account, and on the request screen.
* Improved: New "Withdrawal consent" box on the WooCommerce order screen, under the items, with the checkout consents of that order: what they cover, whether they were given, when, and the exact text shown to the customer.
* Improved: Optional note under the service consent when it is not mandatory, to tell the customer what happens if they do not tick it. It is off by default and its text can be edited. The setting that makes that consent mandatory now explains its legal risk.
* Improved: The product editor warns when a product classified as digital content is not marked as Virtual, because content supplied on a tangible medium keeps the right of withdrawal. It only warns and changes nothing.
* Improved: Opening the link that adds a request sent without logging in to an account no longer adds it. A screen shows the request and the account it would go to, warns when the request was sent from another email address, and only its button adds it.
* Improved: Every settings field with a default text has a "Restore default text" button, which empties the field so the default text is used again in the language of each reader.
* Improved: The PDF of the legal guarantee notice is attached to order emails with a translatable file name.
* Improved: Dates follow the date format, the time format and the time zone of the site.
* Improved: The status labels and the consent state have a translation context, so each can be translated on its own. The consent state "Declined" is now "Not given".
* Fix: Marking a request as completed told the customer that a refund had been issued, and changing the status never refunds anything. The status is now "Processed" for the customer, the default texts of the accepted and completed emails no longer say a refund was made, and the settings say that refunds are made from the order in WooCommerce.
* Fix: The digital content exception (Art. 16(m) of Directive 2011/83/EU) now applies to an order line only when the order saved the digital content consent and the supply has started: for a downloadable product, once a file of that line was downloaded. Until now the product classification was enough, so orders without that consent (the block checkout, orders created by hand or by another application, orders placed before the consents existed) or with files never downloaded lost the withdrawal button and notices for those products. Those lines now count as regular products. Content without downloads (courses, memberships) still counts as started when the order has the consent, and the `ayudawp_euw_digital_delivery_started` filter can decide otherwise.
* Fix: A comment saved without changing the status was lost without a word. It is now kept in the field, and the screen says that it was not sent or saved.
* Fix: The notice of an unverified request showed the internal ID of the matching order instead of its order number.
* Fix: My account linked the order of a request even when the order belonged to another customer, which led to an error page. It now links only the orders the customer can open.
* Fix: After a validation error, the form forgot which rejected request the customer was contesting.
* Fix: Two requests for the same order sent within the same second could be listed in the wrong order in My account.

= 2.5.0 =
Order emails and My account now confirm the checkout consents the customer accepted, with date and time, as EU law requires. With WooCommerce, the plugin emails use your shop email design. Review your consent text for services if you customised it.

* New: The order emails for the customer (on hold, processing, completed and invoice) now confirm the checkout consents they accepted: the exact text they ticked, with the date and time, for digital content and for a service started within the withdrawal period. Art. 8(7) of Directive 2011/83/EU requires this confirmation on a durable medium, and without it a customer who withdraws owes nothing for the digital content. Declined consents are not shown, and the emails to the shop never carry it. The list of emails can be changed with the `ayudawp_euw_consent_email_ids` filter.
* New: The same confirmation on the order screen of My account and on the order received page, with the classic and the block checkout.
* New: With WooCommerce, the three emails of the plugin (acknowledgement of receipt, status change and the notice of a new request to the shop) are WooCommerce emails. They use the design of your shop emails and are listed in WooCommerce > Settings > Emails, where you can change their subject, heading, additional content and format (HTML or plain text), and their templates can be overridden from the theme, in `woocommerce/emails/`. They have no switch to turn them off, and when no sender is set in the plugin they go out with the sender of your WooCommerce emails. Without WooCommerce they are still sent in plain text, as before.
* New: A request sent without logging in can be added to a customer account. The acknowledgement of receipt carries a link that adds it to the account of whoever opens it after logging in, so it can be followed from My account. The link works once and expires after 30 days (`ayudawp_euw_claim_ttl` filter). It is only sent when My account shows the requests to the customer.
* New: "Withdrawal notice in WooCommerce emails" setting, in Orders and deadline, to choose between the full notice (heading, text and button) and a minimal one (one paragraph with a text link).
* Improved: New default text for the consent to start a service within the withdrawal period. It now also says that the right of withdrawal is lost once the service has been fully provided, as the Directive asks since the Omnibus reform (Arts. 8(8) and 16(a); Arts. 98.8 and 103.a TRLGDCU in Spain), and it cites Art. 14(3) and Art. 108.4 TRLGDCU for the proportionate payment. If you saved your own text, it is kept as it is: review it, above all if it cites Art. 108.3 TRLGDCU, which is about digital content.
* Improved: The plugin texts cited Art. 14(4)(a) of the Directive for the proportionate payment of a service started within the withdrawal period. They now cite Art. 14(3), the article that sets that payment. Art. 14(4)(a) is the case in which the customer pays nothing.
* Improved: With WooCommerce, the `ayudawp_euw_email_subject` filter receives the subject set in WooCommerce > Settings > Emails, with its placeholders already replaced, and what it returns is the final subject.
* Improved: With WooCommerce and the HTML format, the notice of a new request to the shop is built from its template, so the `ayudawp_euw_admin_email_lines` filter only changes the plain-text version. To change the HTML one, override the template.
* Fix: The "Try again" button of the order notes clean-up notice now restarts the clean-up only when the clean-up has really given up.
* Fix: On a network, uninstalling the plugin now removes the scheduled events of the order notes clean-up from every site, not only from the main one.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/eu-withdrawal-compliance/trunk/changelog.txt) file

== Upgrade Notice ==

= 2.5.1 =
Fixes from a full test report. Digital content stays excluded only when the order saved the digital content consent and its supply started. Adding a request to an account now asks for confirmation. A request for part of an order must say which products.

== Support ==

Need private support or custom development?

Do you need one-on-one help, priority troubleshooting, or a custom feature, integration, or tweak built specifically for your site? I offer private support and custom development. Just [contact me](mailto:eu-withdrawal-compliance@ayudawp.com) and tell me what you need.

Need help or have suggestions?

* [Official website](https://servicios.ayudawp.com)
* [WordPress support forum](https://wordpress.org/support/plugin/eu-withdrawal-compliance/)
* [YouTube channel](https://www.youtube.com/AyudaWordPressES)
* [Documentation and tutorials](https://ayudawp.com)

Love the plugin? Please leave us a 5-star review and help spread the word!

== About AyudaWP.com ==

We are specialists in WordPress security, SEO, AI and performance optimization plugins. We create tools that solve real problems for WordPress site owners while maintaining the highest coding standards and accessibility requirements.