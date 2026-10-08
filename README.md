# WP MCP Helper

A WordPress plugin that connects your site to **Claude Desktop** (and other AI assistants) via the [Model Context Protocol (MCP)](https://modelcontextprotocol.io/). Give Claude direct read/write access to your posts, pages, custom post types, media, users, and SEO data.

---

## Overview

WP MCP Helper registers your WordPress site as an MCP server using the [WP MCP Adapter](https://github.com/wordpress/mcp-adapter) plugin. Claude Desktop connects to this endpoint and can query and modify your site content through natural language prompts — no code required.

**Architecture:**
```
Claude Desktop  ──MCP──►  WP MCP Adapter (REST endpoint)  ──►  WP MCP Helper (abilities)  ──►  WordPress
```

---

## Requirements

- PHP 8.1 or higher
- WordPress 6.4 or higher
- [WP MCP Adapter](https://github.com/wordpress/mcp-adapter) plugin (active)
- Claude Desktop (or any MCP-compatible client)
- HTTPS (required for WordPress Application Passwords)

---

## Installation

1. Install and activate the **WP MCP Adapter** plugin from [github.com/wordpress/mcp-adapter](https://github.com/wordpress/mcp-adapter).
2. Download or clone **WP MCP Helper** into `wp-content/plugins/wp-mcp-helper/`.
3. Activate **WP MCP Helper** from **Plugins → Installed Plugins**.
4. Go to **WP MCP Helper → Settings** and enable the abilities you want Claude to have.
5. Go to **WP MCP Helper → Config Files** and follow the 3-step setup guide to configure Claude Desktop.

---

## Connecting Claude Desktop

### Step 1 — Generate an Application Password

1. Go to **Users → Your Profile** in WordPress admin.
2. Scroll to **Application Passwords**.
3. Enter a name (e.g. `Claude Desktop`) and click **Add New Application Password**.
4. Copy the password — it's only shown once.

### Step 2 — Add the config to Claude Desktop

Open Claude Desktop → **Settings → Developer → Edit Config** and add your server entry:

```json
{
  "mcpServers": {
    "wp-mcp-helper-yoursite": {
      "command": "npx",
      "args": ["-y", "@automattic/mcp-wordpress-remote@latest"],
      "env": {
        "WP_API_URL": "https://yoursite.com/wp-json/mcp/mcp-adapter-default-server",
        "WP_API_USERNAME": "your-username",
        "WP_API_PASSWORD": "your-application-password"
      }
    }
  }
}
```

> **Config file locations:**
> - macOS: `~/Library/Application Support/Claude/claude_desktop_config.json`
> - Windows: `%APPDATA%\Claude\claude_desktop_config.json`

> ⚠️ If `mcpServers` already exists in your config, **merge** the new entry — don't overwrite the whole file.

### Step 3 — Restart Claude Desktop

New MCP servers load on startup. After restarting, you should see your WordPress site listed under the MCP icon (🔌) in the chat input bar.

---

## Available Abilities

Abilities are enabled per-group in **WP MCP Helper → Settings**. All abilities are read-only or write, annotated appropriately for MCP clients.

### Posts

| Ability | Tool name | What it does |
|---|---|---|
| List | `get-posts` | List posts with title, URL, date, excerpt — **no body content** |
| Read single | `read-post` | Read **full content** of one post/page/CPT by ID |
| Bulk read | `bulk-read-posts` | Read **full content** of multiple posts by ID in one call |
| Create | `create-post` | Create a new blog post |
| Update | `update-post` | Update an existing post by ID |
| Delete | `delete-post` | Move a post to trash |

> **Content reading design:** `get-posts` intentionally returns metadata only (fast, token-efficient). Use `read-post` or `bulk-read-posts` when Claude needs the actual body content. This "list → then read" pattern keeps tool calls lean.

#### `read-post` parameters
| Parameter | Type | Required | Description |
|---|---|---|---|
| `id` | integer | ✅ | Post ID |
| `render_content` | boolean | — | If `true`, renders shortcodes and blocks. Default `false` (raw HTML). |

#### `bulk-read-posts` parameters
| Parameter | Type | Required | Description |
|---|---|---|---|
| `ids` | integer[] | ✅ | Array of post IDs (any post type) |
| `render_content` | boolean | — | Same as above |

`bulk-read-posts` returns `{ posts: [...], not_found: [...], total: N }`. Invalid IDs appear in `not_found` with a reason, so Claude always gets clear feedback.

---

## Pages

| Ability | Tool name | What it does |
|---|---|---|
| List | `get-pages` | List pages with title, URL, parent, status |
| Create | `create-page` | Create a new page |
| Update | `update-page` | Update a page by ID |
| Delete | `delete-page` | Move a page to trash |

> For reading full page content, use `read-post` with the page's ID — it works across all post types.

---

## Custom Post Types

For each public CPT (excluding `post`, `page`, `attachment`), WP MCP Helper dynamically registers:

| Ability | Tool name |
|---|---|
| List | `get-{cpt-slug}` |
| Create | `create-{cpt-slug}` |
| Update | `update-{cpt-slug}` |
| Delete | `delete-{cpt-slug}` |

Use `read-post` / `bulk-read-posts` for full CPT content.

---

## Other Abilities

| Group | Ability | Tool name |
|---|---|---|
| Media | List media library | `get-media` |
| Users | List users | `get-users` |
| Site | Site info | `get-site-info` |
| Site | Active plugins | `get-plugins` |
| SEO | Read TSF metadata | `get-post-seo-data` |
| SEO | Update TSF metadata | `update-post-seo-data` |

---

## Sample Prompts

### List without reading content
```
List my last 10 published posts with their titles, dates, and URLs.
```

### Read a single post's full content
```
Read the full content of post ID 42.
```

### List first, then read content
```
List my recent draft posts to get their IDs, then read the full content
of the 3 most recent ones and suggest improvements to each.
```

### Bulk read multiple posts
```
Bulk read posts with IDs 10, 25, and 37, then compare their topics
and suggest which one I should promote first.
```

### Read then rewrite and update
```
Read the full content of post ID 15, rewrite the introduction to be more
engaging and SEO-friendly, then update the post with the improved version.
```

### Create a post
```
Write and publish a new blog post titled "Getting Started with AI in WordPress"
with an introduction, three key tips, and a conclusion. Set the category to Tech.
```

### SEO audit
```
Get the SEO metadata for posts 10, 25, and 37. Identify which ones are missing
a meta description and suggest one for each.
```

---

## Security

- **Application Passwords**: All requests authenticate via WordPress Application Passwords (revocable, scoped). Your main account password is never exposed.
- **Permission checks**: Every ability checks `current_user_can()` before executing. Claude can only do what the authenticated user is allowed to do in WordPress.
- **Rate limiting**: The `max_posts_per_page` setting caps how many items can be returned or bulk-read in one call.
- **Read-only annotations**: List and read abilities are annotated `readonly: true, destructive: false` so MCP clients know they are safe to call freely.

---

## Troubleshooting

**Claude can't see my WordPress server in the MCP icon**
- Ensure Claude Desktop was fully restarted after saving the config.
- Verify `WP_API_URL` is reachable from your machine (try opening it in a browser).
- Confirm WP MCP Adapter is active in WordPress.

**Authentication errors**
- Regenerate your Application Password in **Users → Profile**.
- Ensure your site uses HTTPS (required for Application Passwords).

**`read-post` returns "You do not have permission"**
- The authenticated WordPress user must have `read_post` capability for that post.
- Private or password-protected posts may require additional caps.

**`bulk-read-posts` returns fewer items than expected**
- Results are capped at the `max_posts_per_page` setting. Increase it in **WP MCP Helper → Settings** if needed.
- Check the `not_found` array in the response for details on missing IDs.

---

## Contributing

1. Fork the repository.
2. Create a feature branch: `git checkout -b feature/my-feature`.
3. Commit your changes: `git commit -m 'Add my feature'`.
4. Push and open a Pull Request.

---

## Author

**Imrul Hasan**

---

## License

This project is licensed under the terms of the GNU General Public License v2.0 or later (GPL-2.0-or-later). See the [LICENSE](LICENSE) file for full details.
