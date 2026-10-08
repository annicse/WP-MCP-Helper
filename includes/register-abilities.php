<?php
/**
 * Registers all enabled WP MCP Helper abilities with the wp-abilities API.
 *
 * This file is loaded on the `wp_abilities_api_init` hook (fired by mcp-adapter)
 * and calls wp_register_ability() for each ability that has been enabled in the
 * WP MCP Helper settings panel.
 *
 * @package WP_MCP_Helper
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Helper: check if a specific ability action is enabled in settings.
 */
function wp_mcp_helper_is_enabled( string $group, string $action ): bool {
    static $options = null;
    if ( null === $options ) {
        $options = get_option( 'wp_mcp_helper_abilities', array() );
    }
    return ! empty( $options[ $group ][ $action ] );
}

/**
 * Helper: check if a custom post type action is enabled.
 */
function wp_mcp_helper_cpt_is_enabled( string $slug, string $action ): bool {
    static $options = null;
    if ( null === $options ) {
        $options = get_option( 'wp_mcp_helper_abilities', array() );
    }
    return ! empty( $options['custom_posts'][ $slug ][ $action ] );
}

/**
 * Shared MCP meta for read-only tools.
 */
function wp_mcp_helper_meta_readonly(): array {
    return array(
        'mcp' => array( 'public' => true, 'type' => 'tool' ),
        'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
    );
}

/**
 * Shared MCP meta for write tools.
 */
function wp_mcp_helper_meta_write(): array {
    return array(
        'mcp' => array( 'public' => true, 'type' => 'tool' ),
        'annotations' => array( 'readonly' => false, 'destructive' => true, 'idempotent' => false ),
    );
}

/**
 * Register all enabled abilities on the wp_abilities_api_init hook.
 */
function wp_mcp_helper_register_all_abilities(): void {

    // -------------------------------------------------------------------------
    // POSTS
    // -------------------------------------------------------------------------
    if ( wp_mcp_helper_is_enabled( 'posts', 'read' ) ) {
        wp_register_ability(
            'ai-content-tools/get-posts',
            array(
                'label'               => __( 'Get Posts', 'wp-mcp-helper' ),
                'description'         => __( 'List blog posts with title, URL, date, excerpt, categories and tags. Does NOT include full post content — use read-post or bulk-read-posts for that.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_get_posts',
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'per_page' => array( 'type' => 'integer', 'description' => 'Number of posts to return.' ),
                        'status'   => array( 'type' => 'string',  'description' => 'Post status: publish, draft, all.' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );

        wp_register_ability(
            'ai-content-tools/read-post',
            array(
                'label'               => __( 'Read Post', 'wp-mcp-helper' ),
                'description'         => __( 'Read the full content of a single post, page, or custom post type by ID. Returns title, full body content, excerpt, author, categories, tags, featured image, and dates.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_read_post',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'id' ),
                    'properties' => array(
                        'id'             => array( 'type' => 'integer', 'description' => 'The post ID to read.' ),
                        'render_content' => array( 'type' => 'boolean', 'description' => 'If true, renders shortcodes and blocks before returning content. Default false (raw HTML).' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );

        wp_register_ability(
            'ai-content-tools/bulk-read-posts',
            array(
                'label'               => __( 'Bulk Read Posts', 'wp-mcp-helper' ),
                'description'         => __( 'Read full content for multiple posts/pages/CPTs by ID in a single call. Returns an array of full post objects and a not_found list for any invalid IDs. Capped at the max_posts_per_page setting.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_bulk_read_posts',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'ids' ),
                    'properties' => array(
                        'ids'            => array(
                            'type'        => 'array',
                            'description' => 'Array of post IDs to read (any post type).',
                            'items'       => array( 'type' => 'integer' ),
                        ),
                        'render_content' => array( 'type' => 'boolean', 'description' => 'If true, renders shortcodes and blocks. Default false.' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'posts', 'create' ) ) {
        wp_register_ability(
            'ai-content-tools/create-post',
            array(
                'label'               => __( 'Create Post', 'wp-mcp-helper' ),
                'description'         => __( 'Create a new blog post.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_create_post',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'title', 'content' ),
                    'properties' => array(
                        'title'      => array( 'type' => 'string' ),
                        'content'    => array( 'type' => 'string' ),
                        'status'     => array( 'type' => 'string' ),
                        'excerpt'    => array( 'type' => 'string' ),
                        'slug'       => array( 'type' => 'string' ),
                        'categories' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
                        'tags'       => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_write(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'posts', 'update' ) ) {
        wp_register_ability(
            'ai-content-tools/update-post',
            array(
                'label'               => __( 'Update Post', 'wp-mcp-helper' ),
                'description'         => __( 'Update an existing blog post by ID.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_update_post',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'id' ),
                    'properties' => array(
                        'id'         => array( 'type' => 'integer' ),
                        'title'      => array( 'type' => 'string' ),
                        'content'    => array( 'type' => 'string' ),
                        'status'     => array( 'type' => 'string' ),
                        'categories' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
                        'tags'       => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_write(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'posts', 'delete' ) ) {
        wp_register_ability(
            'ai-content-tools/delete-post',
            array(
                'label'               => __( 'Delete Post', 'wp-mcp-helper' ),
                'description'         => __( 'Move a blog post to trash by ID.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_delete_post',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'id' ),
                    'properties' => array(
                        'id' => array( 'type' => 'integer', 'description' => 'Post ID to trash.' ),
                    ),
                ),
                'meta' => wp_mcp_meta_write(),
            )
        );
    }

    // -------------------------------------------------------------------------
    // PAGES
    // -------------------------------------------------------------------------
    if ( wp_mcp_helper_is_enabled( 'pages', 'read' ) ) {
        wp_register_ability(
            'ai-content-tools/get-pages',
            array(
                'label'               => __( 'Get Pages', 'wp-mcp-helper' ),
                'description'         => __( 'List WordPress pages with title, URL, parent, and status.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_get_pages',
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'per_page' => array( 'type' => 'integer' ),
                        'status'   => array( 'type' => 'string' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'pages', 'create' ) ) {
        wp_register_ability(
            'ai-content-tools/create-page',
            array(
                'label'               => __( 'Create Page', 'wp-mcp-helper' ),
                'description'         => __( 'Create a new WordPress page.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_create_page',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'title' ),
                    'properties' => array(
                        'title'   => array( 'type' => 'string' ),
                        'content' => array( 'type' => 'string' ),
                        'status'  => array( 'type' => 'string' ),
                        'parent'  => array( 'type' => 'integer' ),
                        'slug'    => array( 'type' => 'string' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_write(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'pages', 'update' ) ) {
        wp_register_ability(
            'ai-content-tools/update-page',
            array(
                'label'               => __( 'Update Page', 'wp-mcp-helper' ),
                'description'         => __( 'Update an existing WordPress page by ID.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_update_page',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'id' ),
                    'properties' => array(
                        'id'      => array( 'type' => 'integer' ),
                        'title'   => array( 'type' => 'string' ),
                        'content' => array( 'type' => 'string' ),
                        'status'  => array( 'type' => 'string' ),
                        'parent'  => array( 'type' => 'integer' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_write(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'pages', 'delete' ) ) {
        wp_register_ability(
            'ai-content-tools/delete-page',
            array(
                'label'               => __( 'Delete Page', 'wp-mcp-helper' ),
                'description'         => __( 'Move a WordPress page to trash by ID.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_delete_page',
                'input_schema'        => array(
                    'type'     => 'object',
                    'required' => array( 'id' ),
                    'properties' => array(
                        'id' => array( 'type' => 'integer' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_write(),
            )
        );
    }

    // -------------------------------------------------------------------------
    // MEDIA
    // -------------------------------------------------------------------------
    if ( wp_mcp_helper_is_enabled( 'media', 'read' ) ) {
        wp_register_ability(
            'ai-content-tools/get-media',
            array(
                'label'               => __( 'Get Media', 'wp-mcp-helper' ),
                'description'         => __( 'List media library items with title, URL, MIME type and date.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_get_media',
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'per_page'  => array( 'type' => 'integer' ),
                        'mime_type' => array( 'type' => 'string', 'description' => 'Filter by MIME type e.g. image/jpeg' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );
    }

    // -------------------------------------------------------------------------
    // USERS
    // -------------------------------------------------------------------------
    if ( wp_mcp_helper_is_enabled( 'users', 'read' ) ) {
        wp_register_ability(
            'ai-content-tools/get-users',
            array(
                'label'               => __( 'Get Users', 'wp-mcp-helper' ),
                'description'         => __( 'List WordPress users with display name, email, and roles.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_get_users',
                'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );
    }

    // -------------------------------------------------------------------------
    // SITE
    // -------------------------------------------------------------------------
    if ( wp_mcp_helper_is_enabled( 'site', 'read_info' ) ) {
        wp_register_ability(
            'ai-content-tools/get-site-info',
            array(
                'label'               => __( 'Get Site Info', 'wp-mcp-helper' ),
                'description'         => __( 'Return site name, URL, tagline, WordPress version, and language.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_get_site_info',
                'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'site', 'read_plugins' ) ) {
        wp_register_ability(
            'ai-content-tools/get-plugins',
            array(
                'label'               => __( 'Get Active Plugins', 'wp-mcp-helper' ),
                'description'         => __( 'List all active plugins with name, version, and author.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_execute_get_plugins',
                'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );
    }

    // -------------------------------------------------------------------------
    // SEO (The SEO Framework)
    // -------------------------------------------------------------------------
    if ( wp_mcp_helper_is_enabled( 'seo', 'read' ) ) {
        wp_register_ability(
            'ai-content-tools/get-post-seo-data',
            array(
                'label'               => __( 'Get Post SEO Data', 'wp-mcp-helper' ),
                'description'         => __( 'Read The SEO Framework (TSF) metadata for a specific post.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_get_post_seo_data',
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
                        'title'   => array( 'type' => 'string',  'description' => 'Partial title search.' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_readonly(),
            )
        );
    }

    if ( wp_mcp_helper_is_enabled( 'seo', 'update' ) ) {
        wp_register_ability(
            'ai-content-tools/update-post-seo-data',
            array(
                'label'               => __( 'Update Post SEO Data', 'wp-mcp-helper' ),
                'description'         => __( 'Update The SEO Framework (TSF) metadata for a specific post.', 'wp-mcp-helper' ),
                'category'            => 'ai-content-tools',
                'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                'execute_callback'    => 'wp_mcp_helper_update_post_seo_data',
                'input_schema'        => array(
                    'type'       => 'object',
                    'required'   => array( 'post_id' ),
                    'properties' => array(
                        'post_id'          => array( 'type' => 'integer' ),
                        'meta_title'       => array( 'type' => 'string' ),
                        'meta_description' => array( 'type' => 'string' ),
                        'canonical_url'    => array( 'type' => 'string' ),
                        'is_noindex'       => array( 'type' => 'boolean' ),
                        'is_nofollow'      => array( 'type' => 'boolean' ),
                        'social_image_url' => array( 'type' => 'string' ),
                    ),
                ),
                'meta' => wp_mcp_helper_meta_write(),
            )
        );
    }

    // -------------------------------------------------------------------------
    // CUSTOM POST TYPES (dynamic)
    // -------------------------------------------------------------------------
    $all_post_types = get_post_types( array( 'public' => true ), 'objects' );
    foreach ( $all_post_types as $slug => $obj ) {
        if ( in_array( $slug, array( 'post', 'page', 'attachment' ), true ) ) {
            continue;
        }

        if ( wp_mcp_helper_cpt_is_enabled( $slug, 'read' ) ) {
            wp_register_ability(
                "ai-content-tools/get-{$slug}",
                array(
                    'label'               => sprintf( __( 'Get %s', 'wp-mcp-helper' ), $obj->label ),
                    'description'         => sprintf( __( 'List published %s entries.', 'wp-mcp-helper' ), $obj->label ),
                    'category'            => 'ai-content-tools',
                    'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                    'execute_callback'    => 'wp_mcp_helper_execute_get_custom_posts',
                    'input_schema'        => array(
                        'type'       => 'object',
                        'properties' => array(
                            'post_type' => array( 'type' => 'string', 'description' => $slug, 'default' => $slug ),
                            'per_page'  => array( 'type' => 'integer' ),
                            'status'    => array( 'type' => 'string' ),
                        ),
                    ),
                    'meta' => wp_mcp_helper_meta_readonly(),
                )
            );
        }

        if ( wp_mcp_helper_cpt_is_enabled( $slug, 'create' ) ) {
            wp_register_ability(
                "ai-content-tools/create-{$slug}",
                array(
                    'label'               => sprintf( __( 'Create %s', 'wp-mcp-helper' ), $obj->labels->singular_name ),
                    'description'         => sprintf( __( 'Create a new %s entry.', 'wp-mcp-helper' ), $obj->labels->singular_name ),
                    'category'            => 'ai-content-tools',
                    'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                    'execute_callback'    => 'wp_mcp_helper_execute_create_custom_post',
                    'input_schema'        => array(
                        'type'       => 'object',
                        'required'   => array( 'post_type', 'title' ),
                        'properties' => array(
                            'post_type' => array( 'type' => 'string', 'default' => $slug ),
                            'title'     => array( 'type' => 'string' ),
                            'content'   => array( 'type' => 'string' ),
                            'status'    => array( 'type' => 'string' ),
                        ),
                    ),
                    'meta' => wp_mcp_helper_meta_write(),
                )
            );
        }

        if ( wp_mcp_helper_cpt_is_enabled( $slug, 'update' ) ) {
            wp_register_ability(
                "ai-content-tools/update-{$slug}",
                array(
                    'label'               => sprintf( __( 'Update %s', 'wp-mcp-helper' ), $obj->labels->singular_name ),
                    'description'         => sprintf( __( 'Update an existing %s entry.', 'wp-mcp-helper' ), $obj->labels->singular_name ),
                    'category'            => 'ai-content-tools',
                    'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                    'execute_callback'    => 'wp_mcp_helper_execute_update_custom_post',
                    'input_schema'        => array(
                        'type'       => 'object',
                        'required'   => array( 'post_type', 'id' ),
                        'properties' => array(
                            'post_type' => array( 'type' => 'string', 'default' => $slug ),
                            'id'        => array( 'type' => 'integer' ),
                            'title'     => array( 'type' => 'string' ),
                            'content'   => array( 'type' => 'string' ),
                            'status'    => array( 'type' => 'string' ),
                        ),
                    ),
                    'meta' => wp_mcp_helper_meta_write(),
                )
            );
        }

        if ( wp_mcp_helper_cpt_is_enabled( $slug, 'delete' ) ) {
            wp_register_ability(
                "ai-content-tools/delete-{$slug}",
                array(
                    'label'               => sprintf( __( 'Delete %s', 'wp-mcp-helper' ), $obj->labels->singular_name ),
                    'description'         => sprintf( __( 'Move a %s entry to trash.', 'wp-mcp-helper' ), $obj->labels->singular_name ),
                    'category'            => 'ai-content-tools',
                    'permission_callback' => 'wp_mcp_helper_check_edit_posts_permission',
                    'execute_callback'    => 'wp_mcp_helper_execute_delete_custom_post',
                    'input_schema'        => array(
                        'type'       => 'object',
                        'required'   => array( 'post_type', 'id' ),
                        'properties' => array(
                            'post_type' => array( 'type' => 'string', 'default' => $slug ),
                            'id'        => array( 'type' => 'integer' ),
                        ),
                    ),
                    'meta' => wp_mcp_helper_meta_write(),
                )
            );
        }
    }
}
add_action( 'wp_abilities_api_init', 'wp_mcp_helper_register_all_abilities', 20 );
