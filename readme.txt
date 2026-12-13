=== Cuplora – AI Coffee & Tea Advisor for WooCommerce ===
Contributors: codezisoft
Tags: woocommerce, product recommendations, quiz, elementor, ai
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A taste quiz that recommends coffee and tea from your WooCommerce catalog. Elementor widget, block and shortcode included.

== Description ==

Shoppers in a coffee or tea shop often ask the same question: "Which one is right for me?" Cuplora answers it with a quick six-question quiz about taste, strength, caffeine, brewing method and budget, then shows the best-matching products from your store with a short reason for each.

Add it anywhere: with the **Elementor widget** (full style controls), the **block editor** or the `[cuplora_advisor]` shortcode.

**[Try the live demo](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fwordpress.org%2Fplugins%2Fwp-json%2Fplugins%2Fv1%2Fplugin%2Fcuplora%2Fblueprint.json)**: a sample coffee shop with Cuplora opens in your browser. Nothing to install. AI is off in the demo.

**How it picks products**

* With AI (optional, off by default): add an AI provider under Settings → Connectors (WordPress 7.0 and later), then turn on "Use AI" in Cuplora → Settings. Cuplora uses the built-in WordPress AI Client and never stores API keys itself. It asks the AI to choose from your in-stock products and to explain each choice in your site's language. The AI can only choose products from your catalog, and every pick is checked against WooCommerce before it is shown.
* Without AI: Cuplora matches the answers to the taste profile you add to each product. It works with no AI provider and no account.

**Features**

* Guided quiz for coffee and tea, mobile-friendly and keyboard-accessible
* Product cards with image, live price and Add to cart button
* Taste profile fields on the product edit screen (type, flavour notes, strength, caffeine, brewing method)
* Limit recommendations to chosen product categories
* Elementor widget with full style controls: colours, typography, borders, buttons and result cards
* Block and shortcode: `[cuplora_advisor]`, with options for style, colours, alignment, columns and text
* Analytics dashboard: shoppers helped, click-through rate, add-to-carts, paid orders and revenue from recommendations
* Customer insights: what shoppers ask for most, and wishes your range could not meet
* Five-step setup guide with quick product tagging and one-click advisor page
* Per-visitor rate limit to keep AI costs under control
* Professional line icons (or emoji) with an icon picker for every answer
* Add your own questions, with answers linked to your product categories and tags
* Edit every question, answer, icon, button and message from Settings, and hide questions you do not need
* Translation-ready

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate Cuplora from the Plugins screen.
3. The setup guide opens. It walks you through AI, product tagging and adding the advisor to a page. You can reopen it any time under Cuplora → Setup guide.
4. Optional: to use AI, add a provider under Settings → Connectors, then turn on "Use AI" in Cuplora → Settings.
5. Watch results under Cuplora → Dashboard.

== Frequently Asked Questions ==

= Do I need an AI account? =

No. Without one, Cuplora uses matching rules based on the taste profiles you add to your products. With an AI provider connected, recommendations get a personal reason written by the AI.

= Does it work with variable products? =

Yes, variable products can be recommended. Their card links to the product page so the shopper can choose an option, instead of adding to the cart directly.

= Does it work with Elementor? =

Yes. Search for "Cuplora Advisor" in the Elementor panel. The Content tab sets the text and layout; the Style tab controls colours, typography, borders, answer buttons, result cards and the Add to cart button.

= How do I customise the shortcode? =

Add options inside the brackets, for example:
`[cuplora_advisor style="minimal" align="center" accent="#2a6f4e" columns="2" show_title="no"]`

Available options: `style` (card, minimal, dark), `icon_style` (line, emoji, none), `align` (left, center), `accent`, `columns` (1–3), `radius`, `max_width`, `title`, `intro`, `badge`, `show_title`, `show_intro`, `show_badge`, `show_progress`, `show_icons` (yes or no) and `class`. Every colour and size is also a CSS variable (such as `--cuplora-accent` or `--cuplora-radius`) that your theme can override.

= Can I change the questions and texts? =

Yes, without code. Go to Cuplora → Settings → Quiz texts. You can reword every question and answer, change the icon next to each answer, hide questions you do not need (for example the budget question), and change every button and message, such as "Add to cart" or "Start again". In Elementor, the widget's "Button & message texts" section can change the button and message texts for that one widget.

You can also add questions of your own under "Your own questions", for example "Who is it for?" or "Which occasion?". Link each answer to product categories or tags: products in them score higher when a shopper picks that answer, and AI sees the answer too.

Developers can also use the `cuplora_quiz_questions`, `cuplora_catalog_pool_size`, `cuplora_ai_shortlist_size`, `cuplora_option_icons`, `cuplora_option_line_icons` and `cuplora_display_args` filters.

= Can I use professional icons instead of emoji? =

Yes. Under Cuplora → Settings → Questions & texts, choose "Line icons" (the default), "Emoji" or "No icons". With line icons, click any icon to pick another one from the built-in set. Line icons take the accent colour, or the icon colour you set in Elementor.

= Will it recommend products that are out of stock? =

No. Only published, visible, in-stock products are used.

== External services ==

Cuplora does not contact any external service by itself. It has no own AI integration, no license checks and no tracking.

AI is optional and **off by default**. Only when the site owner has set up a provider under Settings → Connectors **and** turned on "Use AI" in Cuplora → Settings does Cuplora send requests, through the built-in WordPress AI Client (`wp_ai_client_prompt()`), to the provider the site owner chose there. That provider's terms of use and privacy policy apply; WordPress shows them on the Connectors screen.

**What is sent, and when.** Each time a shopper finishes the quiz (and the same answers are not already cached), one request is sent containing:

* the shopper's quiz answers (for example "Fruity", "Medium", "French press"), and
* a summary of up to 40 matching products: ID, name, price, taste profile and a short description.

No personal data about the shopper (such as name, email or IP address) is sent. Identical answers are cached for six hours. The "Test connection" button sends one short test request.

== Privacy ==

All analytics are stored in your own WordPress database (table `wp_cuplora_events`) and are never sent anywhere. Cuplora records anonymous events: quiz started, quiz answers, products shown and clicked, recommended products added to the cart, and recommended items in paid orders. It stores no names, emails or IP addresses with these events. Events older than 400 days are deleted automatically.

To link a purchase to a recommendation, Cuplora notes recommended product IDs in the WooCommerce session, which uses WooCommerce's own session cookie. Cuplora sets no cookies of its own.

To apply the rate limit, Cuplora stores a one-way hash of the visitor's IP address in a temporary value that expires after one hour.

Cuplora adds a suggested text to Settings → Privacy → Policy Guide that you can copy into your privacy policy.

Deleting the plugin from the Plugins screen removes its settings, product taste profiles and the analytics table.

== Credits ==

Line icons from [Lucide](https://lucide.dev), ISC License. See `assets/icons/LICENSE-lucide.txt`.

== Screenshots ==

1. The analytics dashboard.
2. The setup guide.
3. The quiz on a shop page.
4. Recommendations with reasons and Add to cart buttons.
5. Add your own questions and link each answer to product categories or tags.
6. Style every part of the quiz with the Elementor widget.

== Changelog ==

= 1.0.0 =
* First public release.