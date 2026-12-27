---
slug: knowledge-base-styles-customization-guide
title: "Knowledge Base Styles Customization Guide"
products: [knowledgebase]
sections: ["02-kb-advanced"]
tags: [css, knowledgebase, styles]
status: publish
order: 0
toc: true
---

[toc]

[Knowledge Base](https://webberzone.com/plugins/knowledgebase/) styles set the layout, colors and spacing of your knowledge base. You can change the colors of any style with a few lines of CSS, without editing plugin files.

## Available styles

Choose a style in the **Knowledge Base Style** setting under **Knowledge Base → Settings → Styles**. **Vibrant** is the default.

- **Free:** Classic and Vibrant.
- **Pro:** Modern, Minimal, Boxed, Gradient, Compact, Magazine and Professional.

Only the selected style loads. If you select a Pro style and later deactivate Pro, the plugin falls back to Classic. Each style includes right-to-left (RTL) and minified stylesheets.

## Where to add custom CSS

### Plugin settings

1. Go to **Knowledge Base → Settings → Styles**.
2. Paste your CSS into the **Custom CSS** field, without `<style>` tags.
3. Click **Save Changes**.

The plugin adds this CSS after the stylesheet of the selected style. It loads only while **Include inbuilt styles** is on.

The plugin escapes `>`, `&` and quotation marks in this field, so rules that use them do not work. Put those rules in Additional CSS or your child theme.

### Additional CSS or a child theme

You can also use the **Additional CSS** box in the Customizer or Site Editor, or your child theme’s `style.css`. If a variable override has no effect there, use `html:root` instead of `:root` so that your rule takes priority.

## Change the colors

Override the CSS variables for your style in a `:root` block. These are the main color variables and their defaults.

| Style | Variables and defaults |
| --- | --- |
| Classic | `--wzkb-color-primary`: `#4c51bf`, `--wzkb-fill-accent`: `#9a3412`, `--wzkb-breadcrumb-link`: `#1630a2` |
| Vibrant | `--wzkb-fill-accent`: `#9a3412`, `--wzkb-color-accent`: `#f59e0b`, `--wzkb-border-accent`: `#fbbf24` |
| Modern | `--wzkb-color-primary`: `#3732a0`, `--wzkb-color-dark`: `#1f2937`, `--wzkb-fill-accent`: `#9a3412` |
| Minimal | `--wzkb-color-primary`: `#4c51bf`, `--wzkb-color-dark`: `#2c3e50`, `--wzkb-breadcrumb-link`: `#4c51bf` |
| Boxed | `--wzkb-color-primary`: `#1f2937`, `--wzkb-color-dark`: `#111827`, `--wzkb-breadcrumb-link`: `#374151` |
| Gradient | `--wzkb-gradient-start`: `#4c51bf`, `--wzkb-gradient-middle`: `#5b21b6`, `--wzkb-link-color`: `#4c51bf` |
| Compact | `--wzkb-color-primary`: `#1e5f8e`, `--wzkb-breadcrumb-link`: `#1e5f8e` |
| Magazine | `--wzkb-color-primary`: `#111111`, `--wzkb-color-link`: `#1e5f8e`, `--wzkb-border-accent`: `#c0392b` |
| Professional | `--wzkb-color-primary`: `#0066cc`, `--wzkb-color-dark`: `#1a3a52`, `--wzkb-border-primary`: `#0066cc` |

For example, this changes the primary color and breadcrumb links in Classic:

```css
:root {
    --wzkb-color-primary: #0066cc;
    --wzkb-breadcrumb-link: #0066cc;
}
```

Vibrant takes its primary color from the fill accent, so change these two instead:

```css
:root {
    --wzkb-fill-accent: #1d4ed8;
    --wzkb-fill-accent-hover: #1e40af;
}
```

Gradient builds its accents from the gradient colors:

```css
:root {
    --wzkb-gradient-start: #0f766e;
    --wzkb-gradient-middle: #115e59;
    --wzkb-link-color: #0f766e;
    --wzkb-breadcrumb-link: #0f766e;
}
```

### Change one product

In a multi-product knowledge base listing, each product block has a class with the product’s term ID. Replace `12` with your ID.

```css
.wzkb-product-12 {
    --wzkb-color-primary: #047857;
}
```

### Dark mode

Use a media query to set colors for visitors who prefer a dark scheme. Check the result, because some styles use other variables. Gradient, for example, uses `--wzkb-text-primary` for text.

```css
@media (prefers-color-scheme: dark) {
    :root {
        --wzkb-color-primary: #a5b4fc;
        --wzkb-color-text: #f3f4f6;
        --wzkb-bg-white: #1f2937;
        --wzkb-bg-light: #111827;
        --wzkb-border-light: #374151;
    }
}
```

### Style a specific element

Target the element’s class when a variable does not reach it. This styles the top-level section headings:

```css
.wzkb .wzkb-section-name-level-1 {
    background: #1f2937;
    color: #ffffff;
}
```

## Troubleshooting

### My colors do not change

- Clear your page, object and CDN caches, then force reload with `Ctrl+Shift+R` (Windows) or `Cmd+Shift+R` (Mac).
- If you use the **Custom CSS** field, check that **Include inbuilt styles** is on.
- Check that you changed the variables for the style you selected.
- Check the syntax. Every declaration ends with a semicolon, and the selector is `:root`, not `.root`.
- If your theme sets the same property, add `!important` to that declaration.

### Text is hard to read

Aim for a contrast ratio of at least 4.5:1 for normal text (WCAG AA). The [WebAIM Contrast Checker](https://webaim.org/resources/contrastchecker/) tests a pair of colors.
