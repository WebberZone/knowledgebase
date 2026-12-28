---
slug: popular-and-recent-articles
title: "Popular and Recent Articles"
products: [knowledgebase]
sections: ["01-kb-getting-started"]
tags: [blocks, knowledgebase, top-10, widgets]
status: publish
order: 0
---

Use **Popular Articles** or **Recent Articles** to show a list of published [Knowledge Base](https://webberzone.com/plugins/knowledgebase/) articles in the block editor or in a widget area.

## Add an article list

1. In the block inserter, search for **Popular Articles** or **Recent Articles**. For a classic widget area, go to **Appearance → Widgets** and look for **Knowledge Base: Popular Articles** or **Knowledge Base: Recent Articles**.
2. Set the number of articles to show, from 1 to 20.
3. Turn on **Show excerpts** if you want a short summary below each link. Leave the title blank to use the default heading, or enter your own. In the block editor, you can also hide the heading.

## How Popular Articles works

**Popular Articles** ranks published Knowledge Base articles on the current site by their overall views. It needs [Top 10](https://wordpress.org/plugins/top-10/) (Free or Pro) to be active, and takes the counts from the source that Top 10 is set to use:

- **Top 10:** counts that Top 10 has recorded. With funnel tracking, new views appear after the background aggregation job has processed them.
- **Hybrid** or **Koko Analytics only:** counts from [Koko Analytics](https://wordpress.org/plugins/koko-analytics/). If Koko Analytics is not available, Top 10 uses its own counts.

Only articles with at least one view in that source are listed. When Top 10 is inactive or no article has a view, the Popular Articles block and widget do not appear on the public site. The block editor explains the requirement.

**Recent Articles** sorts by publication date, newest first, and does not require Top 10. It is a separate list that you add yourself: Popular Articles does not fall back to it. Both lists exclude password-protected articles.
