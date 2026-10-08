<?php
/**
 * Admin Connection Page for WP MCP Helper.
 *
 * Provides a step-by-step guide for connecting Claude Desktop using the MCP Adapter plugin.
 *
 * @package WP_MCP_Helper
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Render the Connection / Config Files page. */
function wp_mcp_helper_connection_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $wp_api_url = esc_url(rest_url('mcp/mcp-adapter-default-server'));
    $username = wp_get_current_user()->user_login;

    $server_key = 'wp-mcp-helper-' . sanitize_title(wp_parse_url(home_url(), PHP_URL_HOST));

    $config = wp_json_encode(
        array(
            'mcpServers' => array(
                $server_key => array(
                    'command' => 'npx',
                    'args' => array('-y', '@automattic/mcp-wordpress-remote@latest'),
                    'env' => array(
                        'WP_API_URL' => $wp_api_url,
                        'WP_API_USERNAME' => $username,
                        'WP_API_PASSWORD' => 'replace-with-your-application-password',
                    ),
                ),
            ),
        ),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    );
    ?>
    <style>
        .wmh-conn-wrap {
            max-width: 860px;
            margin: 24px auto 60px 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
        }

        .wmh-conn-wrap h1 {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .wmh-conn-wrap>.wmh-subtitle {
            color: #64748b;
            font-size: 13.5px;
            margin-top: 0;
            margin-bottom: 28px;
        }

        .wmh-section {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 22px 26px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .04);
            margin-bottom: 22px;
        }

        .wmh-section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin: 0 0 14px 0;
        }

        .wmh-step-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            background: #6366f1;
            color: #fff;
            border-radius: 50%;
            font-size: 12px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .wmh-section p {
            font-size: 13.5px;
            color: #334155;
            line-height: 1.7;
            margin: 0 0 10px 0;
        }

        .wmh-section ul,
        .wmh-section ol {
            font-size: 13.5px;
            color: #334155;
            line-height: 1.9;
            margin: 0 0 10px 0;
            padding-left: 20px;
        }

        .wmh-section ul li,
        .wmh-section ol li {
            margin-bottom: 2px;
        }

        .wmh-section a {
            color: #6366f1;
            text-decoration: none;
        }

        .wmh-section a:hover {
            text-decoration: underline;
        }

        code.wmh-inline {
            background: #fef3c7;
            color: #92400e;
            font-size: 12px;
            padding: 2px 7px;
            border-radius: 4px;
            font-family: 'SFMono-Regular', Consolas, monospace;
        }

        .wmh-callout {
            display: flex;
            gap: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 13px;
            color: #1e3a8a;
            line-height: 1.6;
            margin-top: 10px;
        }

        .wmh-callout .wmh-callout-icon {
            flex-shrink: 0;
            font-size: 16px;
        }

        .wmh-callout-warn {
            background: #fffbeb;
            border-color: #fde68a;
            color: #78350f;
        }

        .wmh-path-row {
            display: flex;
            align-items: center;
            margin-top: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            font-size: 12.5px;
        }

        .wmh-path-label {
            background: #f1f5f9;
            padding: 8px 12px;
            font-weight: 600;
            color: #475569;
            white-space: nowrap;
            border-right: 1px solid #e2e8f0;
        }

        .wmh-path-value {
            font-family: 'SFMono-Regular', Consolas, monospace;
            color: #1e293b;
            padding: 8px 14px;
            flex: 1;
            overflow-x: auto;
            white-space: nowrap;
        }

        .wmh-config-block {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 14px;
        }

        .wmh-config-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .wmh-config-header span {
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            font-family: monospace;
        }

        .wmh-copy-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: #6366f1;
            font-size: 12.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 4px 8px;
            border-radius: 5px;
            transition: background .15s;
        }

        .wmh-copy-btn:hover {
            background: #e0e7ff;
        }

        .wmh-copy-btn .dashicons {
            font-size: 15px;
            width: 15px;
            height: 15px;
        }

        .wmh-config-code {
            background: #1e2535;
            color: #e2e8f0;
            font-family: 'SFMono-Regular', Consolas, 'Courier New', monospace;
            font-size: 12.5px;
            line-height: 1.8;
            padding: 20px 22px;
            margin: 0;
            overflow-x: auto;
            white-space: pre;
        }

        .wmh-prompts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 6px;
        }

        @media (max-width: 600px) {
            .wmh-prompts-grid {
                grid-template-columns: 1fr;
            }
        }

        .wmh-prompt-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 13px;
            color: #1e293b;
            line-height: 1.5;
            cursor: pointer;
            transition: border-color .15s, box-shadow .15s;
            position: relative;
        }

        .wmh-prompt-card:hover {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, .1);
        }

        .wmh-prompt-card .wmh-prompt-icon {
            font-size: 18px;
            margin-bottom: 6px;
            display: block;
        }

        .wmh-prompt-copied {
            position: absolute;
            top: 8px;
            right: 10px;
            font-size: 11px;
            color: #10b981;
            font-weight: 700;
            opacity: 0;
            transition: opacity .2s;
        }

        .wmh-prompt-card.copied .wmh-prompt-copied {
            opacity: 1;
        }
    </style>

    <div class="wmh-conn-wrap">
        <h1>&#9881;&#65039; Connect Claude Desktop to WordPress</h1>
        <p class="wmh-subtitle">Follow the three steps below to give Claude AI direct access to your WordPress site via the
            Model Context Protocol (MCP).</p>

        <!-- ─── Step 1: Install MCP Adapter ───────────────────────── -->
        <div class="wmh-section">
            <h2 class="wmh-section-title">
                <span class="wmh-step-badge">1</span>
                Install the MCP Adapter Plugin
            </h2>
            <p>
                The <strong>WP MCP Adapter</strong> plugin exposes your WordPress site as an MCP server over its REST API.
                Claude Desktop connects to this endpoint to read and write content on your site.
            </p>
            <ul>
                <li>Visit the plugin repository on GitHub: <a href="https://github.com/wordpress/mcp-adapter"
                        target="_blank">github.com/wordpress/mcp-adapter</a></li>
                <li>Download or clone the repository into your <code class="wmh-inline">wp-content/plugins/</code>
                    directory.</li>
                <li>In your WordPress dashboard go to <strong>Plugins &#8594; Installed Plugins</strong> and activate
                    <strong>WP MCP Adapter</strong>.</li>
                <li>Once active, your MCP endpoint will be available at the URL shown below &#8212; no extra configuration
                    required.</li>
            </ul>
            <div class="wmh-path-row" style="margin-top:12px">
                <span class="wmh-path-label">MCP Endpoint</span>
                <span class="wmh-path-value"><?php echo esc_html($wp_api_url); ?></span>
            </div>
            <div class="wmh-callout" style="margin-top:14px">
                <span class="wmh-callout-icon">&#128161;</span>
                <span>This endpoint URL is pre-filled from your WordPress installation and will be embedded automatically in
                    the config snippet in Step 3.</span>
            </div>
        </div>

        <!-- ─── Step 2: Generate Application Password ─────────────── -->
        <div class="wmh-section">
            <h2 class="wmh-section-title">
                <span class="wmh-step-badge">2</span>
                Generate a WordPress Application Password
            </h2>
            <p>Claude needs credentials to authenticate with your site&#39;s REST API. WordPress Application Passwords are
                the safest approach &#8212; they can be revoked at any time without touching your main password.</p>
            <ol>
                <li>Go to <strong>Users &#8594; <a href="<?php echo esc_url(admin_url('profile.php')); ?>"
                            target="_blank">Your Profile</a></strong>.</li>
                <li>Scroll down to the <strong>Application Passwords</strong> section.</li>
                <li>Enter a name (e.g. <code class="wmh-inline">Claude Desktop</code>) and click <strong>Add New
                        Application Password</strong>.</li>
                <li>Copy the generated password immediately &#8212; it will only be shown once.</li>
            </ol>
            <div class="wmh-callout wmh-callout-warn">
                <span class="wmh-callout-icon">&#9888;&#65039;</span>
                <span>Application Passwords are only available on sites using HTTPS or on <code
                        class="wmh-inline">localhost</code>. If you don&#39;t see the section, ensure SSL is enabled on
                    your site.</span>
            </div>
        </div>

        <!-- ─── Step 3: Add Config to Claude Desktop ──────────────── -->
        <div class="wmh-section">
            <h2 class="wmh-section-title">
                <span class="wmh-step-badge">3</span>
                Add the Config to Claude Desktop
            </h2>
            <p>Claude Desktop stores its MCP server list in a JSON config file on your computer. You need to open that file
                and paste in the snippet below.</p>

            <p><strong>How to open the config file in Claude Desktop:</strong></p>
            <ol>
                <li>Open the <strong>Claude Desktop</strong> app.</li>
                <li>Click <strong>Claude</strong> in the top menu bar (macOS) or the hamburger menu (Windows).</li>
                <li>Navigate to <strong>Settings &#8594; Developer</strong>.</li>
                <li>Click <strong>&#8220;Edit Config&#8221;</strong> &#8212; this opens <code
                        class="wmh-inline">claude_desktop_config.json</code> in your default text editor.</li>
            </ol>

            <p style="margin-top:12px;"><strong>Config file locations (for manual access):</strong></p>
            <div class="wmh-path-row">
                <span class="wmh-path-label">macOS</span>
                <span class="wmh-path-value">~/Library/Application Support/Claude/claude_desktop_config.json</span>
            </div>
            <div class="wmh-path-row" style="margin-top:6px">
                <span class="wmh-path-label">Windows</span>
                <span class="wmh-path-value">%APPDATA%\Claude\claude_desktop_config.json</span>
            </div>

            <p style="margin-top:16px;">
                Replace <code class="wmh-inline">replace-with-your-application-password</code> with the password from Step
                2, then paste the full block into the file.
            </p>

            <div class="wmh-callout wmh-callout-warn" style="margin-bottom:4px">
                <span class="wmh-callout-icon">&#9888;&#65039;</span>
                <span>If <code class="wmh-inline">claude_desktop_config.json</code> already contains an <code
                        class="wmh-inline">mcpServers</code> key, <strong>merge</strong> this entry into the existing
                    object &#8212; do not overwrite the whole file, or you will lose your other MCP servers.</span>
            </div>

            <div class="wmh-config-block">
                <div class="wmh-config-header">
                    <span>claude_desktop_config.json</span>
                    <button class="wmh-copy-btn" id="wmh-copy-config" onclick="wmhCopyConfig()">
                        <span class="dashicons dashicons-clipboard"></span>
                        Copy to Clipboard
                    </button>
                </div>
                <pre class="wmh-config-code" id="wmh-config-raw"><?php echo esc_html($config); ?></pre>
            </div>

            <div class="wmh-callout" style="margin-top:14px">
                <span class="wmh-callout-icon">&#128260;</span>
                <span><strong>Restart Claude Desktop</strong> after saving the file. New MCP servers are only loaded on
                    startup. You should see your WordPress server listed under the MCP icon (&#128268;) in the chat input
                    bar.</span>
            </div>
        </div>

        <!-- ─── Sample Prompts ────────────────────────────────────── -->
        <div class="wmh-section">
            <h2 class="wmh-section-title">
                <span class="wmh-step-badge" style="background:#10b981;">&#10022;</span>
                Sample Prompts to Get Started
            </h2>
            <p>Once connected, try these prompts in Claude Desktop to interact with your WordPress site. Click any card to
                copy the prompt.</p>

            <p style="font-size:12.5px;color:#64748b;margin:0 0 10px 0;">
                &#128161; <strong>Tip:</strong> Listing posts returns titles &amp; metadata only &mdash; no body content.
                Use <code class="wmh-inline">read-post</code> or <code class="wmh-inline">bulk-read-posts</code> when you need the actual content.
            </p>
            <div class="wmh-prompts-grid">
                <div class="wmh-prompt-card"
                    onclick="wmhCopyPrompt(this, &quot;List my last 10 published posts with their titles, dates, and URLs.&quot;)">
                    <span class="wmh-prompt-icon">&#128203;</span>
                    <strong>List posts (metadata only)</strong><br>
                    &#8220;List my last 10 published posts with their titles, dates, and URLs.&#8221;
                    <span class="wmh-prompt-copied">&#10003; Copied</span>
                </div>
                <div class="wmh-prompt-card"
                    onclick="wmhCopyPrompt(this, &quot;Read the full content of post ID 42.&quot;)">
                    <span class="wmh-prompt-icon">&#128065;&#65039;</span>
                    <strong>Read a single post (full content)</strong><br>
                    &#8220;Read the full content of post ID 42.&#8221;
                    <span class="wmh-prompt-copied">&#10003; Copied</span>
                </div>
                <div class="wmh-prompt-card"
                    onclick="wmhCopyPrompt(this, &quot;List my recent draft posts to get their IDs, then read the full content of the 3 most recent ones and suggest improvements to each.&quot;)">
                    <span class="wmh-prompt-icon">&#9997;&#65039;</span>
                    <strong>List then read &amp; improve</strong><br>
                    &#8220;List my recent draft posts to get their IDs, then read the full content of the 3 most recent ones and suggest improvements to each.&#8221;
                    <span class="wmh-prompt-copied">&#10003; Copied</span>
                </div>
                <div class="wmh-prompt-card"
                    onclick="wmhCopyPrompt(this, &quot;Bulk read posts with IDs 10, 25, and 37, then compare their topics and suggest which one I should promote first.&quot;)">
                    <span class="wmh-prompt-icon">&#128230;</span>
                    <strong>Bulk read multiple posts</strong><br>
                    &#8220;Bulk read posts with IDs 10, 25, and 37, then compare their topics and suggest which one I should promote first.&#8221;
                    <span class="wmh-prompt-copied">&#10003; Copied</span>
                </div>
                <div class="wmh-prompt-card"
                    onclick="wmhCopyPrompt(this, &quot;Write and publish a new blog post titled 'Getting Started with AI in WordPress' with an introduction, three key tips, and a conclusion. Set the category to Tech.&quot;)">
                    <span class="wmh-prompt-icon">&#128221;</span>
                    <strong>Create a post</strong><br>
                    &#8220;Write and publish a new blog post titled &#39;Getting Started with AI in WordPress&#39; with an
                    introduction, three key tips, and a conclusion. Set the category to Tech.&#8221;
                    <span class="wmh-prompt-copied">&#10003; Copied</span>
                </div>
                <div class="wmh-prompt-card"
                    onclick="wmhCopyPrompt(this, &quot;Read the full content of post ID 15, rewrite the introduction to be more engaging and SEO-friendly, then update the post with the improved version.&quot;)">
                    <span class="wmh-prompt-icon">&#128260;</span>
                    <strong>Read then rewrite &amp; update</strong><br>
                    &#8220;Read the full content of post ID 15, rewrite the introduction to be more engaging and SEO-friendly, then update the post with the improved version.&#8221;
                    <span class="wmh-prompt-copied">&#10003; Copied</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        function wmhCopyConfig() {
            var text = document.getElementById('wmh-config-raw').textContent;
            navigator.clipboard.writeText(text).then(function () {
                var btn = document.getElementById('wmh-copy-config');
                btn.innerHTML = '<span class="dashicons dashicons-yes"></span> Copied!';
                btn.style.color = '#10b981';
                setTimeout(function () {
                    btn.innerHTML = '<span class="dashicons dashicons-clipboard"></span> Copy to Clipboard';
                    btn.style.color = '';
                }, 2500);
            });
        }

        function wmhCopyPrompt(card, text) {
            navigator.clipboard.writeText(text).then(function () {
                card.classList.add('copied');
                setTimeout(function () { card.classList.remove('copied'); }, 2000);
            });
        }
    </script>
    <?php
}
