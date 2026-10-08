<?php
/**
 * Admin Settings Page for WP MCP Helper.
 *
 * Provides a modern, premium settings dashboard categorized by capabilities with accordion cards.
 *
 * @package WP_MCP_Helper
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Enqueue admin assets. */
function wp_mcp_helper_enqueue_admin_assets( $hook_suffix ) {
    if ( 'toplevel_page_wp-mcp-helper' === $hook_suffix ) {
        wp_enqueue_style( 'wp-mcp-helper-settings-css', WP_MCP_HELPER_URL . 'assets/css/settings.css', array(), WP_MCP_HELPER_VERSION );
        wp_enqueue_script( 'wp-mcp-helper-settings-js', WP_MCP_HELPER_URL . 'assets/js/settings.js', array(), WP_MCP_HELPER_VERSION, true );
    }
}
add_action( 'admin_enqueue_scripts', 'wp_mcp_helper_enqueue_admin_assets' );

/** Register settings. */
function wp_mcp_helper_register_settings() {
    register_setting(
        'wp_mcp_helper_settings_group',
        'wp_mcp_helper_abilities',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'wp_mcp_helper_sanitize_abilities',
            'default'           => array(
                'max_posts_per_page' => 10,
            ),
        )
    );
}

/** Sanitizes capabilities settings. */
function wp_mcp_helper_sanitize_abilities( $input ): array {
    if ( ! is_array( $input ) ) {
        return array();
    }

    $sanitized = array();
    $groups = array( 'posts', 'pages', 'media', 'users', 'site', 'seo' );
    foreach ( $groups as $g ) {
        if ( isset( $input[ $g ] ) && is_array( $input[ $g ] ) ) {
            $sanitized[ $g ] = array();
            foreach ( $input[ $g ] as $action => $val ) {
                $sanitized[ $g ][ sanitize_key( $action ) ] = 1;
            }
        }
    }

    if ( isset( $input['custom_posts'] ) && is_array( $input['custom_posts'] ) ) {
        $sanitized['custom_posts'] = array();
        foreach ( $input['custom_posts'] as $type => $actions ) {
            $type = sanitize_key( $type );
            if ( is_array( $actions ) ) {
                $sanitized['custom_posts'][ $type ] = array();
                foreach ( $actions as $action => $val ) {
                    $sanitized['custom_posts'][ $type ][ sanitize_key( $action ) ] = 1;
                }
            }
        }
    }

    if ( isset( $input['max_posts_per_page'] ) ) {
        $sanitized['max_posts_per_page'] = absint( $input['max_posts_per_page'] );
    }

    return $sanitized;
}

/** Render the premium settings dashboard. */
function wp_mcp_helper_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $abilities = get_option( 'wp_mcp_helper_abilities', array() );

    // Build the registry of standard abilities
    $registry = array(
        'posts' => array(
            'title' => '📁 Posts',
            'items' => array(
                'read'   => array( 'label' => __( 'Read Posts', 'wp-mcp-helper' ), 'desc' => __( 'List published blog posts (title, URL, date, excerpt, categories, tags).', 'wp-mcp-helper' ), 'access' => 'read' ),
                'create' => array( 'label' => __( 'Create Post', 'wp-mcp-helper' ), 'desc' => __( 'Create a new blog post (title, content, status, categories, tags, slug).', 'wp-mcp-helper' ), 'access' => 'write' ),
                'update' => array( 'label' => __( 'Update Post', 'wp-mcp-helper' ), 'desc' => __( 'Update an existing post by ID.', 'wp-mcp-helper' ), 'access' => 'write' ),
                'delete' => array( 'label' => __( 'Delete Post', 'wp-mcp-helper' ), 'desc' => __( 'Move a post to trash by ID.', 'wp-mcp-helper' ), 'access' => 'write' ),
            ),
        ),
        'pages' => array(
            'title' => '📄 Pages',
            'items' => array(
                'read'   => array( 'label' => __( 'Read Pages', 'wp-mcp-helper' ), 'desc' => __( 'List published pages (title, URL, parent, status).', 'wp-mcp-helper' ), 'access' => 'read' ),
                'create' => array( 'label' => __( 'Create Page', 'wp-mcp-helper' ), 'desc' => __( 'Create a new WordPress page (title, content, status, parent, slug).', 'wp-mcp-helper' ), 'access' => 'write' ),
                'update' => array( 'label' => __( 'Update Page', 'wp-mcp-helper' ), 'desc' => __( 'Update an existing page by ID.', 'wp-mcp-helper' ), 'access' => 'write' ),
                'delete' => array( 'label' => __( 'Delete Page', 'wp-mcp-helper' ), 'desc' => __( 'Move a page to trash by ID.', 'wp-mcp-helper' ), 'access' => 'write' ),
            ),
        ),
        'media' => array(
            'title' => '🖼️ Media',
            'items' => array(
                'read' => array( 'label' => __( 'Read Media', 'wp-mcp-helper' ), 'desc' => __( 'List media library items (title, URL, MIME type, date).', 'wp-mcp-helper' ), 'access' => 'read' ),
            ),
        ),
        'users' => array(
            'title' => '👥 Users',
            'items' => array(
                'read' => array( 'label' => __( 'Read Users', 'wp-mcp-helper' ), 'desc' => __( 'List users with display name, email, and role.', 'wp-mcp-helper' ), 'access' => 'read' ),
            ),
        ),
        'site' => array(
            'title' => '⚙️ Site',
            'items' => array(
                'read_info'    => array( 'label' => __( 'Read Site Info', 'wp-mcp-helper' ), 'desc' => __( 'Return site name, URL, tagline, WP version, and language.', 'wp-mcp-helper' ), 'access' => 'read' ),
                'read_plugins' => array( 'label' => __( 'Read Plugins', 'wp-mcp-helper' ), 'desc' => __( 'List all active plugins with name, version, and author.', 'wp-mcp-helper' ), 'access' => 'read' ),
            ),
        ),
        'seo' => array(
            'title' => '🔍 SEO (The SEO Framework)',
            'items' => array(
                'read'   => array( 'label' => __( 'Read Post SEO Data', 'wp-mcp-helper' ), 'desc' => __( 'Reads SEO metadata for a specific post from The SEO Framework (TSF) plugin.', 'wp-mcp-helper' ), 'access' => 'read' ),
                'update' => array( 'label' => __( 'Update Post SEO Data', 'wp-mcp-helper' ), 'desc' => __( 'Updates The SEO Framework (TSF) metadata for a specific post.', 'wp-mcp-helper' ), 'access' => 'write' ),
            ),
        ),
    );

    // Get dynamic custom post types
    $all_post_types = get_post_types( array( 'public' => true ), 'objects' );
    $custom_types = array();
    foreach ( $all_post_types as $slug => $obj ) {
        if ( in_array( $slug, array( 'post', 'page', 'attachment' ), true ) ) {
            continue;
        }
        $custom_types[ $slug ] = $obj;
    }

    // Precalculate totals
    $total_count   = 0;
    $enabled_count = 0;
    $write_active  = 0;

    // Standard counts
    foreach ( $registry as $group => $meta ) {
        foreach ( $meta['items'] as $action => $item ) {
            $total_count++;
            $is_on = isset( $abilities[ $group ][ $action ] ) ? (bool) $abilities[ $group ][ $action ] : false;
            if ( $is_on ) {
                $enabled_count++;
                if ( 'write' === $item['access'] ) {
                    $write_active++;
                }
            }
        }
    }

    // Custom post types counts
    foreach ( $custom_types as $slug => $obj ) {
        $actions = array( 'read', 'create', 'update', 'delete' );
        foreach ( $actions as $action ) {
            $total_count++;
            $is_on = isset( $abilities['custom_posts'][ $slug ][ $action ] ) ? (bool) $abilities['custom_posts'][ $slug ][ $action ] : false;
            if ( $is_on ) {
                $enabled_count++;
                if ( 'read' !== $action ) {
                    $write_active++;
                }
            }
        }
    }
    ?>
    <div class="wmh-wrap">
        <div class="wmh-header">
            <div class="wmh-header-row">
                <h1>⚙️ WP MCP Helper Abilities</h1>
            </div>
            <p><?php esc_html_e( 'Control exactly what your AI agents can read and write on your WordPress site via MCP. Write abilities modify your live site — enable with care.', 'wp-mcp-helper' ); ?></p>
        </div>

        <div class="wmh-stats">
            <div class="wmh-stat-card">
                <div class="wmh-stat-val" id="stats-total-count"><?php echo esc_html( $total_count ); ?></div>
                <div class="wmh-stat-lbl">Total Abilities</div>
            </div>
            <div class="wmh-stat-card wmh-stat-on">
                <div class="wmh-stat-val" id="stats-enabled-count"><?php echo esc_html( $enabled_count ); ?></div>
                <div class="wmh-stat-lbl">Enabled</div>
            </div>
            <div class="wmh-stat-card wmh-stat-danger">
                <div class="wmh-stat-val" id="stats-write-count"><?php echo esc_html( $write_active ); ?></div>
                <div class="wmh-stat-lbl">Write Access Active</div>
            </div>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields( 'wp_mcp_helper_settings_group' ); ?>

            <div class="wmh-card wmh-collapsed">
                <div class="wmh-card-header">
                    <h3>
                        <span class="wmh-chevron dashicons dashicons-arrow-down-alt2"></span>
                        ⚙️ General Settings
                    </h3>
                </div>
                <div class="wmh-card-body" style="padding: 20px;">
                    <div style="margin-bottom: 15px;">
                        <label for="wp_mcp_helper_max_posts" style="font-weight: 600; display: block; margin-bottom: 6px;">Max Posts Per Fetch</label>
                        <input type="number" id="wp_mcp_helper_max_posts" name="wp_mcp_helper_abilities[max_posts_per_page]" value="<?php echo esc_attr( isset( $abilities['max_posts_per_page'] ) ? $abilities['max_posts_per_page'] : 10 ); ?>" min="1" max="100" style="padding: 6px 12px; border: 1px solid var(--wmh-border); border-radius: 6px;">
                        <p class="description" style="color: var(--wmh-muted); font-size: 12px; margin-top: 4px;">Limit the maximum number of posts/pages returned in a single read request.</p>
                    </div>
                </div>
            </div>

            <!-- Standard Ability Groups -->
            <?php foreach ( $registry as $group => $meta ) :
                // Calculate group total/enabled counts
                $group_total = count( $meta['items'] );
                $group_enabled = 0;
                foreach ( $meta['items'] as $action => $item ) {
                    $is_on = isset( $abilities[ $group ][ $action ] ) ? (bool) $abilities[ $group ][ $action ] : false;
                    if ( $is_on ) {
                        $group_enabled++;
                    }
                }
                ?>
                <div class="wmh-card wmh-collapsed">
                    <div class="wmh-card-header">
                        <h3>
                            <span class="wmh-chevron dashicons dashicons-arrow-down-alt2"></span>
                            <?php echo esc_html( $meta['title'] ); ?>
                            <span class="wmh-pill-badge" id="badge-<?php echo esc_attr( $group ); ?>">
                                <?php echo esc_html( $group_enabled . ' / ' . $group_total ); ?>
                            </span>
                        </h3>
                        <a class="wmh-toggle-all" data-target="<?php echo esc_attr( $group ); ?>"><?php esc_html_e( 'Toggle All', 'wp-mcp-helper' ); ?></a>
                    </div>
                    <div class="wmh-card-body">
                        <?php foreach ( $meta['items'] as $action => $item ) :
                            $is_on = isset( $abilities[ $group ][ $action ] ) ? (bool) $abilities[ $group ][ $action ] : false;
                            ?>
                            <div class="wmh-ability-row">
                                <div>
                                    <div class="wmh-ability-meta">
                                        <span class="wmh-ability-title"><?php echo esc_html( $item['label'] ); ?></span>
                                        <span class="wmh-access-badge wmh-<?php echo esc_attr( $item['access'] ); ?>"><?php echo esc_html( $item['access'] ); ?></span>
                                    </div>
                                    <div class="wmh-ability-desc"><?php echo esc_html( $item['desc'] ); ?></div>
                                </div>
                                <div>
                                    <label class="wmh-switch">
                                        <input type="checkbox"
                                               class="wmh-ability-toggle"
                                               name="wp_mcp_helper_abilities[<?php echo esc_attr( $group ); ?>][<?php echo esc_attr( $action ); ?>]"
                                               value="1"
                                               data-access="<?php echo esc_attr( $item['access'] ); ?>"
                                               data-group="<?php echo esc_attr( $group ); ?>"
                                               <?php checked( $is_on ); ?>>
                                        <span class="wmh-slider"></span>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Dynamic Custom Post Types -->
            <?php if ( ! empty( $custom_types ) ) : ?>
                <?php foreach ( $custom_types as $slug => $obj ) :
                    $group_total = 4;
                    $group_enabled = 0;
                    $actions = array(
                        'read'   => array( 'label' => sprintf( __( 'Read %s', 'wp-mcp-helper' ), $obj->label ), 'desc' => sprintf( __( 'List published %s entries.', 'wp-mcp-helper' ), $obj->label ), 'access' => 'read' ),
                        'create' => array( 'label' => sprintf( __( 'Create %s', 'wp-mcp-helper' ), $obj->labels->singular_name ), 'desc' => sprintf( __( 'Create a new %s entry.', 'wp-mcp-helper' ), $obj->labels->singular_name ), 'access' => 'write' ),
                        'update' => array( 'label' => sprintf( __( 'Update %s', 'wp-mcp-helper' ), $obj->labels->singular_name ), 'desc' => sprintf( __( 'Update an existing %s entry.', 'wp-mcp-helper' ), $obj->labels->singular_name ), 'access' => 'write' ),
                        'delete' => array( 'label' => sprintf( __( 'Delete %s', 'wp-mcp-helper' ), $obj->labels->singular_name ), 'desc' => sprintf( __( 'Move a %s entry to trash.', 'wp-mcp-helper' ), $obj->labels->singular_name ), 'access' => 'write' ),
                    );

                    foreach ( $actions as $action => $item ) {
                        $is_on = isset( $abilities['custom_posts'][ $slug ][ $action ] ) ? (bool) $abilities['custom_posts'][ $slug ][ $action ] : false;
                        if ( $is_on ) {
                            $group_enabled++;
                        }
                    }
                    ?>
                    <div class="wmh-card wmh-collapsed">
                        <div class="wmh-card-header">
                            <h3>
                                <span class="wmh-chevron dashicons dashicons-arrow-down-alt2"></span>
                                💼 <?php echo esc_html( $obj->label ); ?>
                                <span class="wmh-pill-badge" id="badge-custom-<?php echo esc_attr( $slug ); ?>">
                                    <?php echo esc_html( $group_enabled . ' / ' . $group_total ); ?>
                                </span>
                            </h3>
                            <a class="wmh-toggle-all" data-target="custom-<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Toggle All', 'wp-mcp-helper' ); ?></a>
                        </div>
                        <div class="wmh-card-body">
                            <?php foreach ( $actions as $action => $item ) :
                                $is_on = isset( $abilities['custom_posts'][ $slug ][ $action ] ) ? (bool) $abilities['custom_posts'][ $slug ][ $action ] : false;
                                ?>
                                <div class="wmh-ability-row">
                                    <div>
                                        <div class="wmh-ability-meta">
                                            <span class="wmh-ability-title"><?php echo esc_html( $item['label'] ); ?></span>
                                            <span class="wmh-access-badge wmh-<?php echo esc_attr( $item['access'] ); ?>"><?php echo esc_html( $item['access'] ); ?></span>
                                        </div>
                                        <div class="wmh-ability-desc"><?php echo esc_html( $item['desc'] ); ?></div>
                                    </div>
                                    <div>
                                        <label class="wmh-switch">
                                            <input type="checkbox"
                                                   class="wmh-ability-toggle"
                                                   name="wp_mcp_helper_abilities[custom_posts][<?php echo esc_attr( $slug ); ?>][<?php echo esc_attr( $action ); ?>]"
                                                   value="1"
                                                   data-access="<?php echo esc_attr( $item['access'] ); ?>"
                                                   data-group="custom-<?php echo esc_attr( $slug ); ?>"
                                                   <?php checked( $is_on ); ?>>
                                            <span class="wmh-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Action Bar -->
            <div class="wmh-action-bar">
                <?php submit_button( '💾 Save Settings', 'primary', 'submit', false ); ?>
                <span class="wmh-action-note"><?php esc_html_e( 'Changes take effect immediately for all active MCP client sessions.', 'wp-mcp-helper' ); ?></span>
            </div>
        </form>
    </div>
    <?php
}
