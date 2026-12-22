---
slug: migration-guide-knowledge-base-v2-3-to-v3-0
title: "Migration Guide: Knowledge Base v2.3 to v3.0"
products: [knowledgebase]
sections: ["02-kb-advanced"]
tags: [knowledgebase]
status: publish
order: 0
toc: true
---

[toc]

[Knowledge Base](https://webberzone.com/plugins/knowledgebase/) 3.0 introduced Multi-Product Mode. It lets you organize articles and sections by product instead of treating the top-level sections as products.

The Product Migration Wizard was removed in 3.4.0. Upgrading does not change products or article assignments. If you still use the old section structure and want to move to Multi-Product Mode, follow the manual steps below.

## Decide whether to switch

Use Multi-Product Mode if your knowledge base covers separate products or services. Keep single-product mode if your current section structure works. You do not need to move anything to keep using it.

## Assign existing content to products

1. Back up your database and try the change on a staging site first.
2. Go to **Knowledge Base → Settings → General**, turn on **Enable Multi-Product Mode**, and save.
3. Go to **Knowledge Base → Products** and create one product for each group of articles you want to organize.
4. Under **Knowledge Base → Sections**, edit each existing section and choose its **Product**. Keep your existing sections and their parent relationships.
5. Under **Knowledge Base → All Articles**, edit each article and select the relevant product in the **Products** panel. Keep its existing sections. Repeat for any article that belongs to more than one product.

## Verify the new structure

Open the knowledge base, each product archive, and a few article links. Check that articles appear under the right products and sections. If you customized the permalink structure to include product or section names, check the old URLs and add redirects where needed.
