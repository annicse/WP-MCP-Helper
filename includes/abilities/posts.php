<?php
/**
 * Posts capability handlers for WP MCP Helper.
 *
 * @package WP_MCP_Helper
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function wp_mcp_helper_execute_get_posts( array $input ): array {
    $options   = get_option( 'wp_mcp_helper_abilities', array() );
    $max_limit = isset( $options['max_posts_per_page'] ) ? absint( $options['max_posts_per_page'] ) : 10;
    
    $per_page = isset( $input['per_page'] ) ? intval( $input['per_page'] ) : $max_limit;
    if ( $per_page > $max_limit || $per_page <= 0 ) {
        $per_page = $max_limit;
    }
    
    $status = isset( $input['status'] ) ? sanitize_text_field( wp_unslash( $input['status'] ) ) : 'publish';
    if ( 'all' === $status ) {
        $status = array( 'publish', 'draft', 'pending', 'future' );
    }

    $q = new WP_Query( array(
        'post_type'      => 'post',
        'post_status'    => $status,
        'posts_per_page' => $per_page,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ) );

    $posts = array();
    foreach ( $q->posts as $p ) {
        $posts[] = array(
            'id'         => $p->ID,
            'title'      => $p->post_title,
            'url'        => get_permalink( $p->ID ),
            'status'     => $p->post_status,
            'date'       => get_the_date( 'Y-m-d', $p->ID ),
            'author'     => get_the_author_meta( 'display_name', $p->post_author ),
            'categories' => wp_get_post_categories( $p->ID, array( 'fields' => 'names' ) ),
            'tags'       => wp_get_post_tags( $p->ID, array( 'fields' => 'names' ) ),
            'excerpt'    => has_excerpt( $p->ID ) ? get_the_excerpt( $p ) : wp_trim_words( $p->post_content, 40 ),
        );
    }
    return array( 'posts' => $posts, 'total' => $q->found_posts );
}

function wp_mcp_helper_execute_create_post( array $input ): array|WP_Error {
    $status = isset( $input['status'] ) ? sanitize_text_field( wp_unslash( $input['status'] ) ) : 'draft';
    if ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) {
        return new WP_Error( 'cannot_publish', __( 'You do not have permission to publish posts.', 'wp-mcp-helper' ) );
    }

    $args = array(
        'post_title'   => sanitize_text_field( wp_unslash( $input['title'] ) ),
        'post_content' => wp_kses_post( wp_unslash( $input['content'] ) ),
        'post_status'  => $status,
        'post_type'    => 'post',
    );

    if ( ! empty( $input['excerpt'] ) ) {
        $args['post_excerpt'] = sanitize_text_field( wp_unslash( $input['excerpt'] ) );
    }
    if ( ! empty( $input['slug'] ) ) {
        $args['post_name'] = sanitize_title( $input['slug'] );
    }
    if ( ! empty( $input['categories'] ) ) {
        $args['post_category'] = array_map( 'intval', $input['categories'] );
    }

    $id = wp_insert_post( $args, true );
    if ( is_wp_error( $id ) ) {
        return $id;
    }

    if ( ! empty( $input['tags'] ) ) {
        wp_set_post_tags( $id, array_map( 'intval', $input['tags'] ) );
    }

    return array(
        'success' => true,
        'id'      => $id,
        'url'     => get_permalink( $id ),
        'status'  => $args['post_status'],
    );
}

function wp_mcp_helper_execute_update_post( array $input ): array|WP_Error {
    $id = intval( $input['id'] );
    if ( ! current_user_can( 'edit_post', $id ) ) {
        return new WP_Error( 'cannot_edit', __( 'You do not have permission to edit this post.', 'wp-mcp-helper' ) );
    }

    $args = array( 'ID' => $id );
    if ( isset( $input['title'] ) ) {
        $args['post_title'] = sanitize_text_field( wp_unslash( $input['title'] ) );
    }
    if ( isset( $input['content'] ) ) {
        $args['post_content'] = wp_kses_post( wp_unslash( $input['content'] ) );
    }
    if ( isset( $input['status'] ) ) {
        $status = sanitize_text_field( wp_unslash( $input['status'] ) );
        if ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) {
            return new WP_Error( 'cannot_publish', __( 'You do not have permission to publish posts.', 'wp-mcp-helper' ) );
        }
        $args['post_status'] = $status;
    }
    if ( isset( $input['categories'] ) ) {
        $args['post_category'] = array_map( 'intval', $input['categories'] );
    }

    $updated_id = wp_update_post( $args, true );
    if ( is_wp_error( $updated_id ) ) {
        return $updated_id;
    }

    if ( isset( $input['tags'] ) ) {
        wp_set_post_tags( $id, array_map( 'intval', $input['tags'] ) );
    }

    return array( 'success' => true, 'id' => $id, 'url' => get_permalink( $id ) );
}

function wp_mcp_helper_execute_delete_post( array $input ): array {
    $id = intval( $input['id'] );
    if ( ! current_user_can( 'delete_post', $id ) ) {
        return array( 'success' => false, 'error' => __( 'You do not have permission to delete this post.', 'wp-mcp-helper' ) );
    }
    return wp_trash_post( $id )
        ? array( 'success' => true, 'message' => sprintf( __( 'Post %d moved to trash.', 'wp-mcp-helper' ), $id ) )
        : array( 'success' => false, 'error' => __( 'Could not trash post.', 'wp-mcp-helper' ) );
}

/**
 * Read the full content of a single post by ID (any post type).
 *
 * @param array $input {
 *   @type int    $id             Post ID (required).
 *   @type bool   $render_content If true, applies the_content filters (renders shortcodes/blocks).
 *                                Default false (returns raw stored HTML).
 * }
 */
function wp_mcp_helper_execute_read_post( array $input ): array|WP_Error {
    $id = intval( $input['id'] ?? 0 );
    if ( ! $id ) {
        return new WP_Error( 'missing_id', __( 'A valid post ID is required.', 'wp-mcp-helper' ) );
    }

    $post = get_post( $id );
    if ( ! $post || 'revision' === $post->post_type ) {
        return new WP_Error( 'not_found', sprintf( __( 'No post found with ID %d.', 'wp-mcp-helper' ), $id ) );
    }

    if ( ! current_user_can( 'read_post', $id ) ) {
        return new WP_Error( 'cannot_read', __( 'You do not have permission to read this post.', 'wp-mcp-helper' ) );
    }

    $render = ! empty( $input['render_content'] );
    $content = $render
        ? apply_filters( 'the_content', $post->post_content )
        : $post->post_content;

    return array(
        'id'           => $post->ID,
        'post_type'    => $post->post_type,
        'title'        => $post->post_title,
        'content'      => $content,
        'excerpt'      => $post->post_excerpt ?: wp_trim_words( $post->post_content, 55 ),
        'status'       => $post->post_status,
        'url'          => get_permalink( $post->ID ),
        'date'         => get_the_date( 'Y-m-d H:i:s', $post ),
        'modified'     => get_the_modified_date( 'Y-m-d H:i:s', $post ),
        'author'       => get_the_author_meta( 'display_name', $post->post_author ),
        'categories'   => wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) ),
        'tags'         => wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) ),
        'featured_image' => get_the_post_thumbnail_url( $post->ID, 'full' ) ?: null,
    );
}

/**
 * Read full content for multiple posts by ID in one call (any post type).
 *
 * @param array $input {
 *   @type int[]  $ids            Array of post IDs (required). Capped at max_posts_per_page setting.
 *   @type bool   $render_content If true, applies the_content filters. Default false.
 * }
 */
function wp_mcp_helper_execute_bulk_read_posts( array $input ): array {
    $ids = isset( $input['ids'] ) && is_array( $input['ids'] )
        ? array_map( 'intval', $input['ids'] )
        : array();

    if ( empty( $ids ) ) {
        return array( 'posts' => array(), 'not_found' => array(), 'error' => __( 'No IDs provided.', 'wp-mcp-helper' ) );
    }

    // Enforce the configured limit.
    $options   = get_option( 'wp_mcp_helper_abilities', array() );
    $max_limit = isset( $options['max_posts_per_page'] ) ? absint( $options['max_posts_per_page'] ) : 10;
    $ids       = array_slice( array_unique( $ids ), 0, $max_limit );

    $posts     = array();
    $not_found = array();

    foreach ( $ids as $id ) {
        $result = wp_mcp_helper_execute_read_post( array(
            'id'             => $id,
            'render_content' => $input['render_content'] ?? false,
        ) );

        if ( is_wp_error( $result ) ) {
            $not_found[] = array( 'id' => $id, 'reason' => $result->get_error_message() );
        } else {
            $posts[] = $result;
        }
    }

    return array(
        'posts'     => $posts,
        'not_found' => $not_found,
        'total'     => count( $posts ),
    );
}
