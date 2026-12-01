<?php
/**
 * SEO (The SEO Framework) capability handlers for WP MCP Helper.
 *
 * @package WP_MCP_Helper
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Execute callback for retrieving The SEO Framework metadata for a post.
 * Supports loading by ID or partial title match.
 *
 * @param array $input Ability input parameters.
 * @return array|WP_Error Array with matched status and SEO metadata, or WP_Error.
 */
function wp_mcp_helper_get_post_seo_data( array $input ): array|WP_Error {
    $post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
    $title   = isset( $input['title'] ) ? trim( $input['title'] ) : '';

    if ( empty( $post_id ) && empty( $title ) ) {
        return new WP_Error(
            'missing_parameters',
            __( 'Either post_id or title must be provided.', 'wp-mcp-helper' ),
            array( 'status' => 400 )
        );
    }

    // Ensure The SEO Framework (TSF) is active
    if ( ! function_exists( 'tsf' ) ) {
        return new WP_Error(
            'tsf_inactive',
            __( 'The SEO Framework (TSF) plugin is not active.', 'wp-mcp-helper' ),
            array( 'status' => 500 )
        );
    }

    $matched_post_id = 0;
    $matched_title   = '';
    $multiple_matches = null;

    if ( ! empty( $post_id ) ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array(
                'matched'          => false,
                'post_id'          => null,
                'title'            => null,
                'multiple_matches' => null,
                'seo'              => null,
            );
        }
        $matched_post_id = $post->ID;
        $matched_title   = $post->post_title;
    } else {
        // Run partial title search
        $query_args = array(
            'posts_per_page'      => 10,
            'post_status'         => array( 'publish', 'draft' ),
            'post_type'           => array_any(), // Searches active post types
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
            'title_search_like'   => $title,
        );

        $where_filter = function( $where, $wp_query ) {
            global $wpdb;
            $title_search = $wp_query->get( 'title_search_like' );
            if ( ! empty( $title_search ) ) {
                $like  = '%' . $wpdb->esc_like( $title_search ) . '%';
                $where .= $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s", $like );
            }
            return $where;
        };

        add_filter( 'posts_where', $where_filter, 10, 2 );
        $query = new WP_Query( $query_args );
        remove_filter( 'posts_where', $where_filter, 10 );

        $posts = $query->posts;
        $count = count( $posts );

        if ( $count === 0 ) {
            return array(
                'matched'          => false,
                'post_id'          => null,
                'title'            => null,
                'multiple_matches' => null,
                'seo'              => null,
            );
        } elseif ( $count > 1 ) {
            $matches = array();
            foreach ( $posts as $p ) {
                $matches[] = array(
                    'ID'    => (int) $p->ID,
                    'title' => $p->post_title,
                );
            }
            return array(
                'matched'          => false,
                'post_id'          => null,
                'title'            => null,
                'multiple_matches' => $matches,
                'seo'              => null,
            );
        } else {
            $matched_post_id = $posts[0]->ID;
            $matched_title   = $posts[0]->post_title;
        }
    }

    $post_id = $matched_post_id;
    $tsf     = tsf();

    $meta_title = '';
    if ( is_object( $tsf ) && method_exists( $tsf, 'data' ) ) {
        $meta_title = $tsf->data()->plugin()->post()->get_meta_item( '_genesis_title', $post_id );
    }
    if ( empty( $meta_title ) ) {
        $meta_title = get_post_meta( $post_id, '_genesis_title', true );
    }

    $meta_desc = '';
    if ( is_object( $tsf ) && method_exists( $tsf, 'data' ) ) {
        $meta_desc = $tsf->data()->plugin()->post()->get_meta_item( '_genesis_description', $post_id );
    }
    if ( empty( $meta_desc ) ) {
        $meta_desc = get_post_meta( $post_id, '_genesis_description', true );
    }

    $canonical_uri = '';
    if ( is_object( $tsf ) && method_exists( $tsf, 'data' ) ) {
        $canonical_uri = $tsf->data()->plugin()->post()->get_meta_item( '_genesis_canonical_uri', $post_id );
    }
    if ( empty( $canonical_uri ) ) {
        $canonical_uri = get_post_meta( $post_id, '_genesis_canonical_uri', true );
    }

    $noindex = 0;
    if ( is_object( $tsf ) && method_exists( $tsf, 'data' ) ) {
        $noindex = $tsf->data()->plugin()->post()->get_meta_item( '_genesis_noindex', $post_id );
    }
    if ( ! $noindex ) {
        $noindex = get_post_meta( $post_id, '_genesis_noindex', true );
    }

    $nofollow = 0;
    if ( is_object( $tsf ) && method_exists( $tsf, 'data' ) ) {
        $nofollow = $tsf->data()->plugin()->post()->get_meta_item( '_genesis_nofollow', $post_id );
    }
    if ( ! $nofollow ) {
        $nofollow = get_post_meta( $post_id, '_genesis_nofollow', true );
    }

    $social_image = '';
    if ( is_object( $tsf ) && method_exists( $tsf, 'data' ) ) {
        $social_image = $tsf->data()->plugin()->post()->get_meta_item( '_social_image_url', $post_id );
    }
    if ( empty( $social_image ) ) {
        $social_image = get_post_meta( $post_id, '_social_image_url', true );
    }

    $resolved_title = '';
    if ( is_object( $tsf ) && method_exists( $tsf, 'title' ) ) {
        $resolved_title = $tsf->title()->get_title( array( 'id' => $post_id ) );
    }

    $resolved_desc = '';
    if ( is_object( $tsf ) && method_exists( $tsf, 'description' ) ) {
        $resolved_desc = $tsf->description()->get_description( array( 'id' => $post_id ) );
    }

    $meta_title_length = mb_strlen( $resolved_title );
    $meta_desc_length  = mb_strlen( $resolved_desc );

    $has_custom_title = ! empty( tsf()->data()->plugin()->post()->get_meta_item( '_genesis_title', $post_id ) );
    $has_custom_desc  = ! empty( tsf()->data()->plugin()->post()->get_meta_item( '_genesis_description', $post_id ) );

    $title_flag = 'ok';
    if ( $meta_title_length < 30 ) {
        $title_flag = 'too_short';
    } elseif ( $meta_title_length > 60 ) {
        $title_flag = 'too_long';
    }

    $desc_flag = 'ok';
    if ( $meta_desc_length < 70 ) {
        $desc_flag = 'too_short';
    } elseif ( $meta_desc_length > 160 ) {
        $desc_flag = 'too_long';
    }

    return array(
        'matched'          => true,
        'post_id'          => (int) $post_id,
        'title'            => $matched_title,
        'multiple_matches' => null,
        'seo'              => array(
            'meta_title'              => $resolved_title,
            'meta_description'        => $resolved_desc,
            'canonical_url'           => $canonical_uri ?: '',
            'is_noindex'              => (bool) $noindex,
            'is_nofollow'             => (bool) $nofollow,
            'social_image_url'        => $social_image ?: '',
            'meta_title_length'       => $meta_title_length,
            'meta_description_length' => $meta_desc_length,
            'has_custom_title'        => $has_custom_title,
            'has_custom_description'  => $has_custom_desc,
            'title_length_flag'       => $title_flag,
            'description_length_flag' => $desc_flag,
        ),
    );
}

/**
 * Execute callback for updating The SEO Framework metadata for a post.
 *
 * @param array $input Ability input parameters.
 * @return array|WP_Error Array with success status and updated SEO data, or WP_Error.
 */
function wp_mcp_helper_update_post_seo_data( array $input ): array|WP_Error {
    $post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
    if ( $post_id <= 0 ) {
        return new WP_Error(
            'invalid_post_id',
            __( 'A valid post_id is required.', 'wp-mcp-helper' ),
            array( 'status' => 400 )
        );
    }

    // Ensure The SEO Framework (TSF) is active
    if ( ! function_exists( 'tsf' ) ) {
        return new WP_Error(
            'tsf_inactive',
            __( 'The SEO Framework (TSF) plugin is not active.', 'wp-mcp-helper' ),
            array( 'status' => 500 )
        );
    }

    $post = get_post( $post_id );
    if ( ! $post ) {
        return new WP_Error(
            'post_not_found',
            __( 'The specified post was not found.', 'wp-mcp-helper' ),
            array( 'status' => 404 )
        );
    }

    // Enforce post type capability check
    $post_type = $post->post_type;
    if ( 'post' === $post_type ) {
        if ( ! wp_mcp_helper_is_enabled( 'posts', 'update' ) ) {
            return new WP_Error( 'disallowed_post_type', __( 'Posts update capability is disabled.', 'wp-mcp-helper' ), array( 'status' => 403 ) );
        }
    } elseif ( 'page' === $post_type ) {
        if ( ! wp_mcp_helper_is_enabled( 'pages', 'update' ) ) {
            return new WP_Error( 'disallowed_post_type', __( 'Pages update capability is disabled.', 'wp-mcp-helper' ), array( 'status' => 403 ) );
        }
    } else {
        if ( ! wp_mcp_helper_cpt_is_enabled( $post_type, 'update' ) ) {
            return new WP_Error( 'disallowed_post_type', sprintf( __( 'Custom post type %s update capability is disabled.', 'wp-mcp-helper' ), $post_type ), array( 'status' => 403 ) );
        }
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return new WP_Error(
            'cannot_edit_post',
            __( 'You do not have permission to edit this post.', 'wp-mcp-helper' ),
            array( 'status' => 403 )
        );
    }

    if ( isset( $input['meta_title'] ) ) {
        update_post_meta( $post_id, '_genesis_title', wp_slash( sanitize_text_field( $input['meta_title'] ) ) );
    }

    if ( isset( $input['meta_description'] ) ) {
        update_post_meta( $post_id, '_genesis_description', wp_slash( sanitize_text_field( $input['meta_description'] ) ) );
    }

    if ( isset( $input['canonical_url'] ) ) {
        update_post_meta( $post_id, '_genesis_canonical_uri', esc_url_raw( $input['canonical_url'] ) );
    }

    if ( isset( $input['is_noindex'] ) ) {
        update_post_meta( $post_id, '_genesis_noindex', $input['is_noindex'] ? 1 : 0 );
    }

    if ( isset( $input['is_nofollow'] ) ) {
        update_post_meta( $post_id, '_genesis_nofollow', $input['is_nofollow'] ? 1 : 0 );
    }

    if ( isset( $input['social_image_url'] ) ) {
        update_post_meta( $post_id, '_social_image_url', esc_url_raw( $input['social_image_url'] ) );
    }

    return wp_mcp_helper_get_post_seo_data( array( 'post_id' => $post_id ) );
}
