=== EU Withdrawal and Legal Guarantee Compliance ===
Contributors: fernandot, ayudawp
Tags: woocommerce, withdrawal, consumer-rights, legal-guarantee, garan
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.4.6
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
* **Two consent checkboxes at the WooCommerce checkout**: the mandatory one for digital content (Art. 16(m)), which blocks the order until accepted, and the optional one for services started inside the 14-day window (Art. 14(4)(a)), which enables pro-rated billing. Both are persisted on the order with the exact text shown, accepted or declined, timestamp, IP and user agent.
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
* **Withdrawal notice in the transactional emails**, with a direct link to the form. Eligible statuses configurable; admin emails never receive it.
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

Planned for upcoming free versions: the GARAN durability label per product; the checkout consents inside the Checkout block; HTML emails inheriting the WooCommerce theme, and status-change emails in the customer's language; a Gutenberg block and a widget for the withdrawal link; a custom "Withdrawal requested" order status; a PDF of the request with its receipt hash; and a dashboard widget.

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
* **Service started early (Art. 14(4)(a))** — withdrawal still applies, with an optional consent so you can charge a pro-rated amount.
* **Dated services (Art. 16(l))** — accommodation, transport, car rental, catering, leisure: excluded, no consent needed.
* **Other Article 16 exception** — perishable, custom-made, hygiene-sealed, sealed media: excluded, no consent needed.

A request on an order containing excluded items is flagged for you, never auto-rejected, because a partial withdrawal over the rest of the order can still be valid. An order that only holds excluded products shows neither the withdrawal button nor the notice in its emails, and an order that mixes both names the excluded ones in that notice. Untick **Orders with excluded products** under **Eligible order statuses** if you grant the withdrawal on excluded products too. If the **Excluded products notice** is on, a configurable notice also appears on the product page between price and add-to-cart.

= The excluded-product notice does not appear with my page builder (Divi, Elementor, Bricks…). What can I do? =

Page builders such as Divi, Elementor, Bricks or ShopLentor render their own single-product template and skip the standard WooCommerce hook (`woocommerce_single_product_summary`) where the plugin injects the excluded-product notice, so it does not appear automatically. Drop the `[ayudawp_withdrawal_excluded_notice]` shortcode into your product layout (most builders have a "Shortcode" element) and the notice will print for the current product whenever that product is flagged as excluded. With no attributes it resolves the product being viewed; pass `id="123"` to target a specific product.

With Divi 5 product layouts you do not need it: the notice goes next to the price on its own. A layout that already has the shortcode is left as it is.

= How do the checkout consent checkboxes work (Art. 16(m) and Art. 14(4)(a))? =

The plugin injects them when the cart holds products flagged for them:

* **Type A (mandatory, Art. 16(m))**, digital content. The customer must accept it to complete the order; without it recorded, they keep the 14-day right even after accessing the content.
* **Type B (optional, Art. 14(4)(a))**, services started inside the window. Accepted, it lets you charge a pro-rated amount if they withdraw later. Without it, an early withdrawal means a full refund.

Each flag is set per product or per category, with subcategory inheritance. The exact text shown, the accepted or declined state, the timestamp, the IP and the user agent are persisted on the order as proof, and surfaced in the metabox of each request. Both can be switched off and their text edited under **EU Compliance → Settings → Exceptions (Art. 16)**.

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

Yes. From **EU Compliance → Settings → Form and emails** you can set the sender ("From name" and "From address") for the plugin's emails and edit the body of the accepted, rejected and completed status emails; left empty, each text falls back to the bundled default. The admin notification can be tailored with the `ayudawp_euw_admin_email_lines` filter, and all strings remain translatable through the standard WordPress text-domain. The emails are sent in plain text; HTML templates that inherit the WooCommerce email theme are planned for a later release.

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
11. Optional service-start consent (Art. 14(4)(a)) shown at the WooCommerce checkout.
12. Annex I.B model withdrawal form rendered as a collapsible block below the public withdrawal form, with a printable view link.

== Changelog ==

= 2.4.6 =
Large shops: updating from a version older than 2.4.4 no longer runs the order note clean-up inside a page request. It now runs in short background steps on WP-Cron, one process at a time, and WP-CLI can run it at once.

* Improved: New WP-CLI command to run the clean-up of order notes at once: `wp eu-withdrawal clean-order-notes`. Add `--restart` to check every note again from the first one.
* Improved: New "With a withdrawal request" filter on the WooCommerce orders list, to see only the orders that have a withdrawal request. It works with HPOS and with orders stored as posts.
* Improved: New `ayudawp_euw_email_subject` filter to change the subject of the plugin's emails. It receives the subject, the email type (`customer_receipt`, `admin_notification`, `status_accepted`, `status_rejected` or `status_completed`) and an array with the request ID and the order reference.
* Improved: If the clean-up of order notes gives up after 24 failed attempts, administrators now see a notice in the dashboard, with a button to try again and the WP-CLI command to run it by hand.
* Fix: Large shops. Updating from a version older than 2.4.4 ran the clean-up of order notes inside the first request after the update. With millions of rows in the comments table that request could take minutes, and every request arriving meanwhile started the same pass from the first comment, until the server ran out of PHP workers. The pass now runs in the background on WP-Cron, a few seconds at a time and one process at a time, carries on from where it stopped, and schedules itself again if its WP-Cron events get lost. Each step reads a fixed number of comments, however large the table is.
* Fix: The IP address stored with each withdrawal request and each checkout consent is now the address of the connection. Before, the plugin took the one sent in the `CF-Connecting-IP` or `X-Forwarded-For` header, which anyone can set to anything. When one of those headers carries another address, it is stored apart and shown as "Forwarded IP (declared by a proxy header, not verified)" in the request, in the personal data export and in the CSV export with personal data. Behind a proxy or a CDN, the connection address is the proxy's.
* Fix: Characters such as `<`, `&` or quotes typed by the customer showed up as HTML codes (`&lt;`, `&amp;`) in the plugin's emails and in the "Edit data" form. They now show as typed.
* Fix: Activating the plugin over another version (replaced by hand, or updated while deactivated) skipped part of the update: the Permissions were left with the administrator only, and the steps that run once per update did not run. The update now finishes on the next page load, as with a normal update.
* Fix: On a site that keeps no version number (installs from 1.0.0, or each subsite of a network activation), withdrawal requests in the trash now count as a previous install, so the Permissions are seeded from the roles that could see the requests instead of the administrator only.
* Fix: Deactivating the plugin now also removes the scheduled events of the clean-up, and uninstalling it removes its options and events.

= 2.4.5 =
Security release for WordPress 7.2: shortcodes typed in the withdrawal form no longer run with a page builder. On a network activation, subsite editors no longer get the requests. Also retries the order note clean-up and hardens the CSV export, the email link and the Reply-To.

* Fix: Security. On WordPress 7.2, with a page builder that runs shortcodes once more, a shortcode typed in the details of the form could run on the confirmation screen: the new HTML filter of WordPress 7.2 undid the protection added in 2.4.4. Brackets are now written in a form that survives it, and an encoded bracket typed in the form is treated as a bracket.
* Fix: The note from the shop shown in My Account no longer runs shortcodes with a page builder.
* Fix: Multisite. With the plugin activated for the whole network, the editors of every subsite got access to the withdrawal requests, because each subsite was set up as if it were updating from a version without its own permissions. A subsite that never had the plugin now starts like a new install, with access for administrators only. Subsites already set up keep the roles shown in the Permissions section of the settings: check them there.
* Fix: If the database failed during the clean-up of order notes that runs on update, that pass was counted as done. It now tries again every hour, up to 24 times.
* Fix: The CSV export of requests also neutralizes a formula after a semicolon or a comma, with spaces or quotes in between, for spreadsheets that split on ";".
* Fix: The email link in the requests list can no longer carry hidden copies or other fields taken from a crafted address, and it keeps every character an address may have.
* Fix: A customer name with commas and an address in angle brackets can no longer add recipients to the Reply-To of the shop notification, and a lone "<" in the name no longer shows up as an HTML entity.
* Fix: On older WordPress versions, such as 6.0, the details box of the form shown again for editing could turn a character reference typed by the customer into the character it stands for. It now shows exactly what was typed.
* Fix: The screens of the form that show what the customer typed (the confirmation, "Edit data" and the form returned after an error) now tell page caches, proxies and CDNs not to store them. A cache that kept those addresses could show the details after they expired and, if it ignores the query string, to the next visitor of the page.
* Fix: The help text of the comment for the customer no longer says that it is not stored: it is kept, shown to the customer in My Account and included in the personal data export.
* Fix: Right-to-left languages: the admin screens of the plugin now mirror their margins, indents and borders.

= 2.4.4 =
Security release: closes ways for a visitor to run shortcodes through the withdrawal form on sites with a page builder, and cleans order notes that 2.4.3 could leave behind. Update as soon as possible. Also keeps backslashes typed in the form.

* Improved: When the form accepts any reference (unmatched requests allowed, or no WooCommerce), the help under the order number now says so.
* Improved: The suggested privacy policy text cites Directive 2011/83/EU.
* Fix: Security. With some page builders, a visitor could run any shortcode of the site by typing it into the withdrawal form, without placing an order. The form now gives that text back without running it.
* Fix: Security. With a page builder and plain permalinks, shortcodes could also be run through a specially built address of the form page.
* Fix: Security. A shortcode typed in the details of a request could run when the requests list was opened in its extended view.
* Fix: Security. The 2.4.3 clean-up of order notes could leave unsafe code behind: it did not run if activating the plugin stored the new version first (manual replacement, update while deactivated, reinstall), and it skipped a very long note that no longer fitted once escaped. Both cases are now cleaned, with one more pass over the order notes when you update. No note is deleted; in a note too long to be escaped, the "<" of that code becomes a "[".
* Fix: Security. On multisite, whoever managed the plugin settings of a site could put code in the consent text that ran for whoever opened a request. The request screen now filters that text like the checkout does.
* Fix: Backslashes typed in the form are kept in the request, its order notes and its receipt hash.
* Fix: The request title keeps text containing "<" and ">".
* Fix: The form now finds the order when a refund carries the same number.
* Fix: If the withdrawal page is changed to another content type, the settings now warn that it no longer exists.

= 2.4.3 =
Security release: fixes a stored XSS through the details field of the public withdrawal form, which reached the request record and its order note. Update as soon as possible. Order notes saved by earlier versions with such code are cleaned on update.

* Fix: Security. The "Affected products / additional information" field of the public withdrawal form could carry HTML that ran in the browser of whoever opened that withdrawal request, or its WooCommerce order, in the admin (stored cross-site scripting). The field is now stored and shown as plain text, both in the request and in the order note. Reported through Wordfence.
* Fix: Security. The same applied to the comment written when changing the status of a request, which also goes into an order note, for anyone allowed to manage requests but not to publish HTML.
* Fix: When you update, every order note that still holds that kind of code is rewritten so the code shows as text, also when its withdrawal request was deleted. The rest of each note, and any HTML your other plugins put in notes, is left as it was; a "<" followed by a space in any order note is now stored as its HTML entity, which shows the same. Requests already stored with such code show it as text.
* Fix: Text with a "<" and a ">" in that field, such as "size < 40 and > 38", lost everything between both signs when saved. It is now kept as typed.

= 2.4.2 =
Fixes the collapsed and popover legal guarantee notice with themes such as WoodMart and Divi, the excluded-product notice on Divi 5 product layouts and its styles with optimisation plugins. Adds a filter to rename the withdrawal page in My Account. Tested up to WordPress 7.2.

* Improved: Developers can change the address of the "Right of withdrawal" page in My Account with the new `ayudawp_euw_account_endpoint` filter, for example to `/mon-compte/retractation/`. Save Settings > Permalinks once afterwards. The `withdrawal` address keeps working.
* Improved: Tested up to WordPress 7.2.
* Fix: With themes that ship a CSS reset, such as WoodMart and Divi, the collapsed legal guarantee notice showed as a line of bold text without its arrow, so it did not look like something to click, and the popover opened stuck to the top left corner instead of in the middle of the screen. Both now look the same with any theme.
* Fix: On products laid out with Divi 5, the excluded-product notice did not appear. It now shows between the price and the add-to-cart button. If your layout already prints it with the `[ayudawp_withdrawal_excluded_notice]` shortcode, nothing changes, and if you added a snippet to your child theme to move it next to the price, you can remove it.
* Fix: When an optimisation plugin removes Dashicons for visitors, as DietPress or Perfmatters can, the excluded-product notice lost all its styles. Now it only loses its icon.
* Fix: A filter on `ayudawp_euw_legal_conditions_text` that returned something other than text printed "Array" or stopped the page with an error. The note now stays as it was.

= 2.4.1 =
The guarantee order note is now written only when the checkout really showed the notice, and the notice and form shortcodes keep their styles in synced patterns, templates and page builders. The Legal guarantee tab also recommends Scheduled Sales for the Omnibus prior price.

* Improved: The Legal guarantee tab of the settings recommends Scheduled Sales, Discounts and Omnibus Price History for WooCommerce, from the same author, for the EU Omnibus prior price of your sales: it checks the prior price before each sale, shows it on your store and keeps the price history. When it is already active, the tab shows one line with a link to its prior price settings instead. It only appears with WooCommerce active.
* Improved: The FAQ about the Omnibus Directive recommends it for the prior price.
* Improved: A new FAQ lists what to check when the guarantee notice does not show at your checkout.
* Improved: Tested up to WooCommerce 11.3.
* Fix: The private order note about the legal guarantee notice was written whenever your settings and the cart called for the notice, even on orders whose customer never saw it: with a theme, page builder or checkout plugin that skips the place where it goes, or with an express payment button on the product or cart page that never reaches the checkout. It is now written only when that customer's checkout actually showed the notice, with the language and display mode it showed, so an order with goods and no note points to a checkout that is not showing it.
* Fix: The `[ayudawp_guarantee_notice]` and `[ayudawp_withdrawal_form]` shortcodes came out without their styles when placed in a synced pattern, a block theme template, a widget or a page builder layout. They now load their styles wherever they are printed.

= 2.4.0 =
The settings page is now organised in tabs. Also fixes the digital content consent hidden by page builders such as Divi, which blocked those orders: the checkout consents now sit next to the Place order button by default.

* New: You can choose where the checkout consent checkboxes go under **EU Compliance → Settings → Exceptions (Art. 16) → Checkbox location**: next to the Place order button, now the default, or below the order notes, where they were until now. Code that moves them with the `ayudawp_euw_consent_hook` filter still decides, and the setting says so when it finds that filter.
* Improved: The settings page is organised in six tabs (General, Form and emails, Orders and deadline, Exceptions (Art. 16), Legal guarantee and Help), with the sections side by side on wide screens. Longer explanations fold under "More information", labels such as Recommended, Optional or Required show as tags next to each setting, and help that repeated itself in several fields shows once. All tabs are saved together, and saving brings you back to the tab you were on.
* Improved: The consent checkboxes keep their tick when WooCommerce refreshes the order review after the customer changes address, shipping or payment method.
* Fix: With page builders that split the checkout into separate modules, such as Divi, the consent checkboxes ended up inside a section the builder hides, so the digital content consent (Art. 16(m)) could not be ticked and orders with digital content could not be placed. They now sit next to the Place order button by default, a spot every checkout layout keeps.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/eu-withdrawal-compliance/trunk/changelog.txt) file

== Upgrade Notice ==

= 2.4.6 =
Large shops: updating from a version older than 2.4.4 no longer runs the order note clean-up inside a page request. It now runs in short background steps on WP-Cron, one process at a time, and WP-CLI can run it at once.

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