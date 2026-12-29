---
slug: knowledge-base-settings
title: "Knowledge Base Settings"
products: [knowledgebase]
sections: ["01-kb-getting-started"]
tags: [knowledgebase, settings]
status: publish
order: 0
toc: true
---

[toc]

This document describes all available settings for the [Knowledge Base](https://webberzone.com/plugins/knowledgebase/) plugin. Access settings via **Knowledge Base → Settings** in your WordPress admin.

*(Pro only)* Developers can let other roles manage the Knowledge Base settings with the `wzkb_manage_settings_capability` filter. The default capability is `manage_options`.

## Features

The **Features** tab opens first. It turns optional parts of the plugin on or off. All switches are on by default.

| Switch | What happens when it is off |
| --- | --- |
| **Blocks** | Dynamic Knowledge Base blocks stop rendering. Their content remains saved. |
| **Block Patterns** | Knowledge Base patterns are hidden from the inserter. Existing copies are unchanged. |
| **Classic Widgets** | Knowledge Base widgets stop displaying. Their settings are kept. |
| **Knowledge Base REST API** | The [REST endpoints](https://webberzone.com/support/knowledgebase/knowledge-base-rest-api/) for external clients are disabled. The multi-product editor keeps its signed-in sections endpoint. |
| **WordPress Abilities API** | The [Knowledge Base abilities](https://webberzone.com/support/knowledgebase/knowledge-base-abilities-api/) are not registered. |
| **GitHub Integration** *(Pro only)* | [GitHub sync](https://webberzone.com/support/knowledgebase/syncing-docs-with-github/) is unloaded and its settings tab is hidden. |
| **Ask the Docs** *(Pro only)* | The [Ask the Docs](https://webberzone.com/support/knowledgebase/ask-the-docs/) module is unloaded. Its settings are kept. |

## General

### Multi-Product Mode

#### Enable Multi-Product Mode

Enable this option to use a dedicated “Products” menu to organize your knowledge base articles and sections by product. This system allows you to assign each article or section to one or more products, making it easier to manage documentation for different software, hardware, or service lines. If your knowledge base does not need this level of organization, you can leave this option disabled.

#### Use Knowledge Base as Homepage *(Pro only)*

Enable this option to display the Knowledge Base on the site homepage. The Knowledge Base URL will serve as the homepage, and the Knowledge Base archive URL will redirect to it.

### Permalinks

The following settings affect the knowledge base’s permalinks. These are set when registering the custom post type and taxonomy. Please visit the **Permalinks** page in the Settings menu to refresh permalinks if you get 404 errors. Learn [how Permalinks work in Free and Pro](https://webberzone.com/support/knowledgebase/knowledge-base-permalinks-tutorial/).

#### Knowledge Base slug

This sets the default path for the knowledge base URL and is set when registering the custom post type.

**Default:** `knowledgebase`

From 3.1.5, leaving this blank with an empty Article Permalink Structure gives articles root-level URLs such as `https://example.com/getting-started/`. A blank slug disables the dedicated Knowledge Base archive; it does not enable homepage mode.

#### Product slug

This slug forms part of the URL for product pages when Multi-Product Mode is enabled. The value is used when registering the custom taxonomy.

**Default:** `kb/product`

A blank value falls back to this default. Placeholder-based structures require Pro; the free version falls back to the default when the saved value contains placeholders.

#### Section slug

Each section is a section of the knowledge base. This setting is used when registering the custom section and forms a part of the URL when browsing section archives.

**Default:** `kb/section`

A blank value falls back to this default. Placeholder-based structures require Pro; the free version falls back to the default when the saved value contains placeholders.

#### Tags slug

Each article can have multiple tags. This setting is used when registering the custom tag and forms a part of the URL when browsing tag archives.

**Default:** `kb/tags`

A blank value falls back to this default. Placeholder-based structures require Pro; the free version falls back to the default when the saved value contains placeholders.

#### Article Permalink Structure *(Pro only)*

Structure for article URLs. Leave empty to use the Knowledge Base slug followed by the article slug. Set `%postname%` for root-level article URLs. Other custom article structures must include `%postname%` or `%post_id%` to identify the article.

**Default:** Empty

### Performance

#### Enable cache

Cache query results to speed up knowledge base retrieval. From 3.1.5, these cache keys include the current language for WPML, Polylang, and TranslatePress so cached results are kept separate between languages.

**Default:** Disabled

#### Cache Time *(Pro only)*

How long should the knowledge base be cached for? Default is 1 day.

**Options:**

- No expiry
- 1 Hour
- 6 Hours
- 12 Hours
- 1 Day (default)
- 3 Days
- 1 Week
- 2 Weeks
- 30 Days
- 60 Days
- 90 Days
- 1 Year

#### Clearing the cache

To clear the cache, go to **Knowledge Base → Tools** and click **Clear Cache**, or click **Clear cache** next to **Save Changes** on the settings page (Pro only). Both clear the knowledge base output cache and cached REST API responses. In Pro, they also clear cached [Ask the Docs](https://webberzone.com/support/knowledgebase/ask-the-docs/) answers.

### Uninstall options

#### Delete options on uninstall

Check this box to delete the settings on this page when the plugin is deleted via the Plugins page in your WordPress Admin.

**Default:** Enabled

#### Delete all content on uninstall

Check this box to delete all the posts, categories and tags created by the plugin. There is no way to restore the data if you choose this option.

**Default:** Disabled

Neither option runs while the paired version of the plugin is still active. From 3.1.4, deleting the free plugin leaves your data alone if Knowledge Base Pro is active, and deleting Pro leaves it alone if the free plugin is active. This means switching between the free and Pro versions never destroys your articles or settings.

### Feed options

#### Include in feed

Adds the knowledge base articles to the main RSS feed for your site. Individual post and page comment feeds keep their own post type. Leaving the Knowledge Base slug blank does not turn the main feed into a Knowledge Base-only feed.

**Default:** Enabled

#### Disable KB feed

The knowledge base articles have a default feed. This option will disable the feed. You might need to refresh your permalinks when changing this option.

**Default:** Disabled

## Output

### Knowledge base title

This will be displayed as the archive title and in other relevant places.

**Default:** `Knowledge Base`

### First section level

Knowledge Base supports an unlimited hierarchy of sections. Set to 1 if using multi-product mode (with sections as the first level for each product). Set to 2 for traditional mode (top-level sections as product categories). This determines which section level is displayed in the grid layout. The default is 2, which was the behavior before version 3.0.

**Default:** `2`

### Use stored order

Sort articles by menu order, and sections and products by their saved positions, lowest first. See [Ordering Products, Sections and Articles](https://webberzone.com/support/knowledgebase/ordering-products-sections-and-articles/).

**Default:** Disabled

### Show article count

If selected, the number of articles is displayed in a badge next to the header. The badge color depends on the Knowledge Base style. You can override it by styling `.wzkb-section-count`.

**Default:** Enabled

### Show excerpt

Select to include the post excerpt after the article link.

**Default:** Disabled

### Link section title

If selected, the title of each knowledge base section will link to its own page.

**Default:** Enabled

### Show empty sections

If selected, sections with no articles will also be displayed.

**Default:** Disabled

### Max articles per section

Enter the number of articles that should be displayed in each section when viewing the knowledge base. Use -1 to display all articles (no limit). Once this limit is reached, the footer displays a “more link” to view the category.

**Default:** `5`

**Range:** -1 to 500

### Show sidebar

Add the sidebar of your theme to the built-in templates for archives, sections, and search. This will not work with Block Themes. You will need to select an appropriate block template if you are using a block theme.

**Default:** Disabled

### Show related articles

Add related articles at the bottom of the knowledge base article. Only works when using the inbuilt template.

**Default:** Enabled

### Search

#### Enable live search

Show real-time search suggestions as the visitor types in the knowledge base search form. Results appear in a dropdown below the search input with keyboard navigation and screen reader support.

**Default:** Enabled

### Table of Contents

#### Show table of contents

Auto-generate a table of contents from headings in article content. The TOC is inserted above the article body and only displays when the article has enough headings (see Minimum headings for TOC below).

**Default:** Disabled

#### TOC heading depth

Maximum heading level to include in the table of contents. `2` includes only H2; `3` includes H2 and H3, and so on.

**Default:** `4` **Range:** 2 to 6

#### Minimum headings for TOC

Minimum number of headings required before the table of contents is displayed. Articles with fewer headings than this threshold will not show a TOC.

**Default:** `3` **Range:** 1 to 20

#### TOC title

Title displayed above the table of contents. Leave empty to hide the title.

**Default:** `Table of Contents`

#### Show floating table of contents *(Pro only)*

Display a sticky/floating TOC panel that follows the reader as they scroll through a KB article. Highlights the active section automatically.

**Default:** Disabled

#### Floating TOC position *(Pro only)*

Side of the viewport where the floating TOC panel is anchored.

**Options:** Right (default), Left

## Styles

### Product archive layout

Choose how products appear on the main Knowledge Base archive when Multi-Product Mode is enabled. **Sections list** shows each product with its sections. **Product cards grid** displays products as cards that link to their product pages. **Product grid with articles** displays each product in a card with its articles and sections inside. When article counts are enabled, each card also shows the product's article count automatically.

The **Number of columns** setting controls the number of product cards per row in the **Product grid with articles** layout. The layout adapts to smaller screens. The article lists inside each product card use one column.

**Default:** Sections list

### Show featured image on archive pages *(Pro only)*

Display the term featured image in the header of product and section archive pages. Images are set per term via the Featured Image field on the product/section edit screen. See [Term Featured Images](https://webberzone.com/support/knowledgebase/term-featured-images/) for full details.

**Default:** Enabled

### Include inbuilt styles

Uncheck this to disable this plugin from adding the inbuilt styles. You will need to add your own CSS styles if you disable this option.

**Default:** Enabled

### Documentation layout *(Pro only)*

Display the entire knowledge base as a three-column documentation site: a categorized navigation sidebar, the article content, and an "On this page" outline. Works alongside your chosen style. See [Documentation Layout](https://webberzone.com/support/knowledgebase/documentation-layout/) for full details.

**Default:** Disabled

### Knowledge Base Style

Select a visual style for your knowledge base display. Premium styles are available in the Pro version.

**Default:** `Vibrant`

**Available Styles:**

- Classic
- Vibrant
- Modern *(Pro only)*
- Minimal *(Pro only)*
- Boxed *(Pro only)*
- Gradient *(Pro only)*
- Compact *(Pro only)*
- Magazine *(Pro only)*
- Professional *(Pro only)*

### Number of columns

Set the number of columns to display the knowledge base archives. *This will be overridden on smaller screens to optimize display.*

**Default:** `2`

**Range:** 1 to 5

### Custom CSS

Enter any custom valid CSS without any wrapping `<style>` tags.

## Article Rating

*(Pro only)*

[Learn how the Article Rating system works in Knowledge Base.](https://webberzone.com/support/knowledgebase/knowledge-base-rating-system/)

### Enable Rating System

Allow visitors to rate the quality of knowledge base articles.

**Options:**

- Disabled (default)
- Useful / Not Useful
- 1-5 Star Rating

### Vote Tracking Method

Choose how to prevent duplicate votes. Each method has different privacy implications. [Learn more about tracking methods and GDPR compliance](https://webberzone.com/support/knowledgebase/knowledge-base-rating-system/#tracking-methods--gdpr-compliance).

**Options:**

- **No Tracking**: Allows multiple votes (most privacy-friendly)
- **Cookie Only**: Requires consent (default)
- **IP Address Only**: Stores personal data
- **Cookie + IP Address**: Requires both
- **Logged-in Users Only**: Best for authenticated sites

### Show Rating Statistics

Display the average rating and vote count below the rating buttons.

**Default:** Enabled

## Help Widget

*(Pro only)*

A floating help widget that provides self-service support with search, suggested articles, and a contact form. Learn more about the [Knowledge Base Help Widget](https://webberzone.com/support/knowledgebase/knowledge-base-help-widget/).

### Enable Help Widget

Display a floating help widget on your site for self-service support.

**Default:** Disabled

### Display Location

Choose where the help widget appears on your site.

**Options:**

- Knowledge Base Only (default)
- Entire Site

### Button Position

Choose where the help widget button appears on the screen.

**Options:**

- Bottom Right (default)
- Bottom Left

### Button Style

Choose how the help widget button is displayed.

**Options:**

- Icon Only (default)
- Text Only
- Icon and Text

### Button Text

Text to display on the help widget button (when text style is selected).

**Default:** `Help`

### Help Widget Color

Primary color for the help widget button and interface elements.

**Default:** `#617DEC`

### Help Widget Hover Color

Hover color for buttons and interactive elements.

**Default:** `#4c63d2`

### Help Widget Text Color

Text color for the help widget button and interface elements.

**Default:** `#ffffff`

### Help Widget Hover Text Color

Text color for the help widget button on hover.

**Default:** `#ffffff`

### Panel Background Color

Background color for the help widget panel.

**Default:** `#ffffff`

### Panel Text Color

Default text color within the help widget panel.

**Default:** `#1a1a1a`

### Link Hover Background

Background color when hovering over help widget links and list items.

**Default:** `#f3f4f6`

### Greeting Message

Welcome message shown when the help widget opens.

**Default:** `Hi! How can we help you?`

### Search Placeholder

Placeholder text for the search input field.

**Default:** `Search for answers...`

### Enable Contact Form

Allow visitors to send messages through the help widget. Anonymous visitors are rate-limited using a salted hash of their IP address, held only for the hour and never logged. See [Privacy Policy Text for Knowledge Base Pro](https://webberzone.com/support/knowledgebase/privacy-policy-text-for-knowledge-base-article-ratings/#help-widget-contact-form) for copy-ready policy wording.

**Default:** Enabled

### Contact Email

Email address where help widget contact form submissions will be sent.

**Default:** Site admin email

### Show on Mobile

Display the help widget on mobile devices.

**Default:** Enabled

### Enable button pulse

Enable a subtle pulsing animation on the help widget button to draw attention. Disable to keep the button static.

**Default:** Enabled

## GitHub *(Pro only)*

Settings for [GitHub sync](https://webberzone.com/support/knowledgebase/syncing-docs-with-github/). This tab is hidden when the **GitHub Integration** switch on the Features tab is off.

| Setting | Default | Description |
| --- | --- | --- |
| **Webhook Secret** | Empty | Validates incoming push webhooks from GitHub. |
| **GitHub Personal Access Token** | Empty | Used by any repository mapping that does not set its own token. |
| **Import external media** | On | Copies images in imported Markdown into the Media Library. |
| **Auto-push on save** | Off | Pushes a linked article to GitHub each time it is saved. |
| **Repository Mappings** | None | Maps GitHub repository folders to Knowledge Base products. |

See [Syncing Docs with GitHub](https://webberzone.com/support/knowledgebase/syncing-docs-with-github/) for the full setup.

## AI (Beta) *(Pro only)*

Settings for [Ask the Docs](https://webberzone.com/support/knowledgebase/ask-the-docs/), which answers visitors' questions from your knowledge base using the AI provider connected under **Settings → Connectors**. This tab appears on WordPress 7.0 or later.

| Setting | Default | Description |
| --- | --- | --- |
| **Enable Ask the Docs** | Off | Turns the feature on. |
| **AI provider** | Automatic | Which connected provider answers questions. |
| **Model** | Provider default | The model used with the chosen provider. Shown when a provider is chosen. |
| **Fallback provider** | No fallback | Used when the AI provider fails. Shown when two or more providers are connected. |
| **Fallback model** | Provider default | The model used with the fallback provider. Shown when a fallback provider is chosen. |
| **Articles sent as context** | 4 | Matching articles sent with each question (1 to 8). |
| **Maximum characters per article** | 3,000 | Each article is trimmed to this length before it is sent (500 to 10,000). |
| **Answer length** | Short | Short (two or three sentences) or Medium (one or two paragraphs). |
| **Show sources** | On | List links to the articles the answer is based on. |
| **Fallback message** | Empty | Shown when there is no answer. Leave blank to use the default. |
| **Use in knowledge base search boxes** | On | Let knowledge base search boxes answer questions. |
| **Use in the Help widget** | On | Show an answer above the Help widget's article results. |
| **Daily request cap** | 200 | Maximum provider requests per day across the site (1 to 100,000). |
| **Questions per visitor per hour** | 10 | Per-visitor limit (1 to 1,000). |
| **Record questions for Content gaps** | Off | Store question text for the Content gaps report. |
| **Log retention (days)** | 90 | How long recorded questions are kept (1 to 3,650). |

See [Ask the Docs](https://webberzone.com/support/knowledgebase/ask-the-docs/#settings) for details on each setting.
