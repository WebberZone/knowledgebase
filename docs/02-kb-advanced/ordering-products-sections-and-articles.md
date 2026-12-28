---
slug: ordering-products-sections-and-articles
title: "Ordering Products, Sections and Articles"
products: [knowledgebase]
sections: ["02-kb-advanced"]
tags: [knowledgebase, order, products, sections]
status: publish
order: 0
toc: true
---

[toc]

[Knowledge Base](https://webberzone.com/plugins/knowledgebase/) 3.4.0 can list products, sections and articles in a saved order, so you can put the most important content first.

## Use stored order

Turn on **Use stored order** under **Knowledge Base → Settings → Output**. It is off by default.

With the setting on:

- **Articles** sort by their order value, lowest first. Articles with the same value sort by title.
- **Products and sections** sort by their saved position, lowest first. Those with the same position sort by slug. Those without a position appear last.

## Where it applies

- The knowledge base listing, including product and section listings.
- The knowledge base, product, section and tag archives. A query that sets its own order keeps it, and search results and feeds are not affected.
- The [Section Tree](https://webberzone.com/support/knowledgebase/documentation-layout/) *(Pro)*.

The Popular Articles and Recent Articles [lists](https://webberzone.com/support/knowledgebase/popular-and-recent-articles/) keep their own sorting.

## Where the order comes from

The setting reads values already stored on your content. Turning it on does not change them.

| Source | Article order | Product and section positions |
| --- | --- | --- |
| `order` frontmatter in a [GitHub sync](https://webberzone.com/support/knowledgebase/syncing-docs-with-github/) *(Pro)* | Yes | No |
| [Markdown ZIP import](https://webberzone.com/support/knowledgebase/exporting-importing-articles/) *(Pro)* | Yes | Yes, for terms that the import creates |
| [BasePress, BetterDocs and Echo Knowledge Base importers](https://webberzone.com/support/knowledgebase/importing-from-other-knowledge-base-plugins/) | Yes | Yes, where the source plugin stored them |

## Set the order with WP-CLI

Knowledge Base 3.4.0 has no order field for articles and no position field for products or sections. To set or change the order on existing content, use [WP-CLI](https://developer.wordpress.org/cli/commands/). An article's order value is its `menu_order`. A product or section position is stored in the `wzkb_position` term meta.

```bash
wp post update 123 --menu_order=10
wp term meta update 456 wzkb_position 10
```

Replace `123` with the article ID and `456` with the product or section term ID. On multisite, add `--url=<site-url>` to choose the site.

Set a value on every item in the list you are ordering, not only the ones you want to move. Articles without a value have `0`, so they sort before articles numbered from 1. Products and sections without a position sort after those that have one.
