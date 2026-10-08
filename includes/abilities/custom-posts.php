<?php
/**
 * Custom posts capability handlers for WP MCP Helper.
 *
 * @package WP_MCP_Helper
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function wp_mcp_helper_execute_get_custom_posts( array $input ): array|WP_Error {
    $post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : '';
    if ( empty( $post_type ) ) {
        return new WP_Error( 'invalid_post_type', __( 'post_type is required.', 'wp-mcp-helper' ) );
    }

    $options   = get_option( 'wp_mcp_helper_abilities', array() );
    $max_limit = isset( $options['max_posts_per_page'] ) ? absint( $options['max_posts_per_page'] ) : 10;

    $per_page = isset( $input['per_page'] ) ? intval( $input['per_page'] ) : $max_limit;
    if ( $per_page > $max_limit || $per_page <= 0 ) {
        $per_page = $max_limit;
    }
    
    $status   = isset( $input['status'] )   ? sanitize_text_field( wp_unslash( $input['status'] ) ) : 'publish';
    if ( 'all' === $status ) {
        $status = array( 'publish', 'draft', 'pending', 'future', 'private' );
    }

    $q = new WP_Query( array(
        'post_type'      => $post_type,
        'post_status'    => $status,
        'posts_per_page' => $per_page,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ) );

    $posts = array();
    foreach ( $q->posts as $p ) {
        $posts[] = array(
            'id'     => $p->ID,
            'title'  => $p->post_title,
            'url'    => get_permalink( $p->ID ),
            'status' => $p->post_status,
            'date'   => get_the_date( 'Y-m-d', $p->ID ),
        );
    }
    return array( 'posts' => $posts, 'total' => $q->found_posts );
}

function wp_mcp_helper_execute_create_custom_post( array $input ): array|WP_Error {
    $post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : '';
    if ( empty( $post_type ) ) {
        return new WP_Error( 'invalid_post_type', __( 'post_type is required.', 'wp-mcp-helper' ) );
    }

    $status = isset( $input['status'] ) ? sanitize_text_field( wp_unslash( $input['status'] ) ) : 'draft';
    if ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) {
        return new WP_Error( 'cannot_publish', __( 'You do not have permission to publish custom posts.', 'wp-mcp-helper' ) );
    }

    $args = array(
        'post_title'   => sanitize_text_field( wp_unslash( $input['title'] ) ),
        'post_content' => wp_kses_post( wp_unslash( $input['content'] ) ),
        'post_status'  => $status,
        'post_type'    => $post_type,
    );

    if ( ! empty( $input['excerpt'] ) ) {
        $args['post_excerpt'] = sanitize_text_field( wp_unslash( $input['excerpt'] ) );
    }
    if ( ! empty( $input['slug'] ) ) {
        $args['post_name'] = sanitize_title( $input['slug'] );
    }

    $id = wp_insert_post( $args, true );
    if ( is_wp_error( $id ) ) {
        return $id;
    }

    return array(
        'success' => true,
        'id'      => $id,
        'url'     => get_permalink( $id ),
        'status'  => $args['post_status'],
    );
}

function wp_mcp_helper_execute_update_custom_post( array $input ): array|WP_Error {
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
            return new WP_Error( 'cannot_publish', __( 'You do not have permission to publish custom posts.', 'wp-mcp-helper' ) );
        }
        $args['post_status'] = $status;
    }

    $updated_id = wp_update_post( $args, true );
    if ( is_wp_error( $updated_id ) ) {
        return $updated_id;
    }

    return array( 'success' => true, 'id' => $id, 'url' => get_permalink( $id ) );
}

function wp_mcp_helper_execute_delete_custom_post( array $input ): array {
    $id = intval( $input['id'] );
    if ( ! current_user_can( 'delete_post', $id ) ) {
        return array( 'success' => false, 'error' => __( 'You do not have permission to delete this post.', 'wp-mcp-helper' ) );
    }
    return wp_trash_post( $id )
        ? array( 'success' => true, 'message' => sprintf( __( 'Custom post %d moved to trash.', 'wp-mcp-helper' ), $id ) )
        : array( 'success' => false, 'error' => __( 'Could not trash custom post.', 'wp-mcp-helper' ) );
}
