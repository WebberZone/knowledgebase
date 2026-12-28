---
slug: knowledge-base-rest-api
title: "Knowledge Base REST API"
products: [knowledgebase]
sections: ["03-kb-developer-docs"]
tags: [knowledgebase, rest-api]
status: publish
order: 0
toc: true
---

[toc]

The [WebberZone Knowledge Base](https://webberzone.com/plugins/knowledgebase/) plugin exposes selected functionality via the WordPress REST API.

All endpoints live under the namespace `wzkb/v1` and therefore share the base path:

```text
https://example.com/wp-json/wzkb/v1/
```

> Replace `https://example.com` with your site’s domain.

## Turning the API off

Switch off **Knowledge Base REST API** under **Knowledge Base → Settings → Features** to stop registering these endpoints. In multi-product mode, `/sections` stays available to signed-in users who can edit articles, because the editor needs it. `/ask` follows the **Ask the Docs** switch instead.

## Authentication & Permissions

- The API piggybacks on WordPress capabilities. Standard WordPress authentication mechanisms (cookies for logged-in sessions, app passwords, basic auth plugins, etc.) all work.
- All REST responses follow standard WordPress structures with `code`, `message`, and `data`.
- Cache lifetime is 300 seconds. Cache busts automatically on KB content or taxonomy changes, and when the cache is cleared from **Knowledge Base → Tools** or the settings page.
- When used in a headless context, ensure Gutenberg meta `_wzkb_product_ids` and `_wzkb_section_ids` are synced.
- Permissions can be customized per route via the [`wzkb_rest_route_permission`](https://webberzone.dev/knowledgebase/hooks/wzkb_rest_route_permission/) filter.
- By default, all read-only routes are public. Use the permission filter below to restrict access.

## Permission overrides

Developers can override route-level visibility without replacing the controller. The filter receives the route slug and the default public flag (`true` for read endpoints).

```php
add_filter(
    'wzkb_rest_route_permission',
    static function ( $permission, $route_slug, $is_public ) {
        if ( 'search' === $route_slug ) {
            // Require logged-in users with the custom capability.
            return 'read_private_kb';
        }

        // Fall back to default behavior.
        return $permission;
    },
    10,
    3
);
```

Return values:

1. `bool`: grant/deny outright.
2. `string`: capability checked via `current_user_can()`.
3. `callable`: custom logic returning boolean.

## Multi-product prerequisite

The Sections endpoint requires **multi-product mode** in Knowledge Base. Enable **Knowledge Base → Settings → General → Enable Multi-Product Mode**. If disabled, the Sections endpoint returns a `wzkb_rest_sections_disabled` error.

## TranslatePress translation

Since Knowledge Base 3.1.5, REST responses under `wzkb/v1` are translated when TranslatePress is active. TranslatePress never runs its page output buffer for REST requests, so the plugin translates each response directly before it is sent.

Request a language with the `lang` parameter. It accepts a TranslatePress locale (for example `fr_FR`) or its URL slug (for example `fr`):

```text
GET https://example.com/wp-json/wzkb/v1/knowledgebase?lang=fr
```

When `lang` is omitted, the plugin checks the current request URL and then a referring URL on the same host. Public requests can use published languages. Users with the TranslatePress translating capability can also request configured unpublished languages. An invalid language or the default language leaves the response untranslated.

The optional `lang` argument is available on all six endpoints below. It must be a string no longer than 20 characters. This response-translation parameter is specific to TranslatePress; WPML and Polylang use their own WordPress translation integrations.

Override the resolved language with the `wzkb_trp_rest_language` filter:

```php
add_filter(
    'wzkb_trp_rest_language',
    static function ( string $language, $request ): string {
        // Force all Knowledge Base REST responses to render in Spanish.
        return 'es_ES';
    },
    10,
    2
);
```

| Parameter | Type | Description |
| --- | --- | --- |
| `$language` | string | Language code resolved from the request. |
| `$request` | `\WP_REST_Request`\|null | REST request that produced the response. |

Return the target language code, or an empty string to keep the default language. Content fields such as `title`, `excerpt`, `content`, `name`, and `description` are translated, and `link` and `permalink` URLs are rewritten to the target language.

Use `wzkb_trp_rest_translatable_keys` to change which response fields are translated. The filter receives an array with `content` and `url` lists. The defaults are `html`, `title`, `excerpt`, `content`, `name`, and `description` for content, and `link` and `permalink` for URLs. The plugin leaves `guid` unchanged because it is an identifier.

## Endpoints

- [GET `/wzkb/v1/sections`](#get-wzkbv1sections)
- [GET `/wzkb/v1/knowledgebase`](#get-wzkbv1knowledgebase)
- [GET `/wzkb/v1/knowledgebase/{id}`](#get-wzkbv1knowledgebaseid)
- [GET `/wzkb/v1/products`](#get-wzkbv1products)
- [GET `/wzkb/v1/search`](#get-wzkbv1search)
- [GET `/wzkb/v1/related`](#get-wzkbv1related)
- [POST `/wzkb/v1/ask`](#post-wzkbv1ask) *(Pro)*

### GET `/wzkb/v1/sections`

Fetches Knowledge Base sections (`wzkb_category` terms) filtered by one or more product IDs, preserving parent/child relationships for hierarchical rendering.

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `products` | string | yes | Comma-separated list of `wzkb_product` term IDs. Example: `173,178` |

#### Request example

```text
GET https://example.com/wp-json/wzkb/v1/sections?products=173,178
```

#### Successful response

```text
[
  {
    "id": 201,
    "name": "Advanced",
    "parent": 0,
    "product": 173
  },
  {
    "id": 202,
    "name": "More advanced",
    "parent": 201,
    "product": 173
  },
  {
    "id": 310,
    "name": "Getting Started",
    "parent": 0,
    "product": 178
  }
]
```

- `id`: Section term ID.
- `name`: Section name.
- `parent`: Parent term ID (0 when top-level).
- `product`: Associated product ID pulled from `product_id` term meta (0 when unassigned).

#### Error responses

| HTTP Code | Error code | Reason |
| --- | --- | --- |
| 400 | `wzkb_rest_sections_disabled` | Multi-product mode is disabled. |
| 401 / 403 | `rest_forbidden` | User lacks the capability granted via the `wzkb_rest_route_permission` filter. |

### GET `/wzkb/v1/knowledgebase`

List published Knowledge Base posts with optional filtering.

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `per_page` | int | no | Results per page (1 to 50). Default: 10. |
| `page` | int | no | Page number. Default: 1. |
| `search` | string | no | Free-text search term. |
| `product` | int | no | Filter by `wzkb_product` term ID. |
| `section` | int | no | Filter by `wzkb_category` term ID. |

#### Response

```text
[
  {
    "id": 123,
    "title": "How to configure caching",
    "slug": "configure-caching",
    "excerpt": "Configure caching in three easy steps…",
    "permalink": "https://example.com/kb/configure-caching/",
    "products": [{ "id": 5, "name": "Pro", "slug": "pro" }],
    "sections": [{ "id": 18, "name": "Setup", "slug": "setup" }],
    "date": "2025-10-21T09:30:00",
    "modified": "2025-10-23T14:05:00"
  }
]
```

Headers: `X-WP-Total` (total posts) and `X-WP-TotalPages`.

### GET `/wzkb/v1/knowledgebase/{id}`

Return a single Knowledge Base post including full content when published.

### GET `/wzkb/v1/products`

List all Knowledge Base products.

```text
[
  {
    "id": 5,
    "name": "Contextual Related Posts",
    "slug": "contextual-related-posts",
    "description": "CRP-specific documentation.",
    "count": 34
  }
]
```

### GET `/wzkb/v1/search`

Lightweight search endpoint wrapping Knowledge Base queries.

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `query` | string | yes | Search keywords (min 2 characters). |
| `product` | int | no | Filter by product term ID. |
| `section` | int | no | Filter by section term ID. |
| `limit` | int | no | Results to return (1 to 50). Default: 10. |

`limit` applies only to this endpoint. The number of results on the knowledge base search results page is set separately with the `wzkb_search_posts_per_page` filter (default `12`), which does not override `limit`:

```php
add_filter( 'wzkb_search_posts_per_page', fn() => 20 );
```

### GET `/wzkb/v1/related`

Fetch related articles for a given Knowledge Base post. The source must be publicly viewable or readable by the current user. A missing source, an incorrect post type, or an unreadable article returns HTTP `404` with error code `wzkb_rest_post_not_found`. A public route does not bypass this source check.

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `post_id` | int | yes | Base Knowledge Base post ID. |
| `limit` | int | no | Number of related items (1 to 20). |

### POST `/wzkb/v1/ask`

*Knowledge Base Pro 3.2.0 or later, on WordPress 7.0 or later, with Ask the Docs enabled.* Answer a visitor's question from the knowledge base using the connected AI provider.

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `question` | string | yes | The question (3 to 300 characters). |

This route is meant for your site's own pages. It refuses requests from other origins and from bots. See the [Ask the Docs developer reference](https://webberzone.com/support/knowledgebase/ask-the-docs-developer-reference/) for the response fields, errors and filters.

## Using the API in Gutenberg

The custom Gutenberg panel (`includes/admin/js/editor-sections-panel.js`) consumes `/sections` to show product-aware section lists. Other clients (mobile apps, headless front ends, internal tools) can consume the same endpoint, provided they authenticate and the site is running in multi-product mode.

## Support

The above REST API is a preliminary implementation. If you notice any issue, have any usage questions or to suggest additional endpoints, please [open a ticket](https://webberzone.com/request-support/).

## See also

- [Ask the Docs developer reference](https://webberzone.com/support/knowledgebase/ask-the-docs-developer-reference/)
- [Knowledge Base Abilities API](https://webberzone.com/support/knowledgebase/knowledge-base-abilities-api/)
- [`wzkb_rest_route_permission`](https://webberzone.dev/knowledgebase/hooks/wzkb_rest_route_permission/)
