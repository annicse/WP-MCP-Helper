<?php
/**
 * Pages capability handlers for WP MCP Helper.
 *
 * @package WP_MCP_Helper
 */

if (!defined('ABSPATH')) {
    exit;
}

function wp_mcp_helper_execute_get_pages(array $input): array
{
    $options = get_option('wp_mcp_helper_abilities', array());
    $max_limit = isset($options['max_posts_per_page']) ? absint($options['max_posts_per_page']) : 10;

    $per_page = isset($input['per_page']) ? intval($input['per_page']) : $max_limit;
    if ($per_page > $max_limit || $per_page <= 0) {
        $per_page = $max_limit;
    }

    $status = isset($input['status']) ? sanitize_text_field(wp_unslash($input['status'])) : 'publish';
    if ('all' === $status) {
        $status = array('publish', 'draft', 'pending', 'private');
    }

    $q = new WP_Query(array(
        'post_type' => 'page',
        'post_status' => $status,
        'posts_per_page' => $per_page,
        'orderby' => 'date',
        'order' => 'DESC',
    ));

    $pages = array();
    foreach ($q->posts as $p) {
        $pages[] = array(
            'id' => $p->ID,
            'title' => $p->post_title,
            'url' => get_permalink($p->ID),
            'parent' => $p->post_parent,
            'status' => $p->post_status,
            'date' => get_the_date('Y-m-d', $p->ID),
        );
    }
    return array('pages' => $pages, 'total' => $q->found_posts);
}

function wp_mcp_helper_execute_create_page(array $input): array|WP_Error
{
    $status = isset($input['status']) ? sanitize_text_field(wp_unslash($input['status'])) : 'draft';
    if ('publish' === $status && !current_user_can('publish_pages')) {
        return new WP_Error('cannot_publish', __('You do not have permission to publish pages.', 'wp-mcp-helper'));
    }

    $args = array(
        'post_title' => sanitize_text_field(wp_unslash($input['title'])),
        'post_content' => wp_kses_post(wp_unslash($input['content'])),
        'post_status' => $status,
        'post_type' => 'page',
    );

    if (!empty($input['parent'])) {
        $args['post_parent'] = intval($input['parent']);
    }
    if (!empty($input['slug'])) {
        $args['post_name'] = sanitize_title($input['slug']);
    }

    $id = wp_insert_post($args, true);
    if (is_wp_error($id)) {
        return $id;
    }

    return array(
        'success' => true,
        'id' => $id,
        'url' => get_permalink($id),
        'status' => $args['post_status'],
    );
}

function wp_mcp_helper_execute_update_page(array $input): array|WP_Error
{
    $id = intval($input['id']);
    if (!current_user_can('edit_page', $id)) {
        return new WP_Error('cannot_edit', __('You do not have permission to edit this page.', 'wp-mcp-helper'));
    }

    $args = array('ID' => $id);
    if (isset($input['title'])) {
        $args['post_title'] = sanitize_text_field(wp_unslash($input['title']));
    }
    if (isset($input['content'])) {
        $args['post_content'] = wp_kses_post(wp_unslash($input['content']));
    }
    if (isset($input['status'])) {
        $status = sanitize_text_field(wp_unslash($input['status']));
        if ('publish' === $status && !current_user_can('publish_pages')) {
            return new WP_Error('cannot_publish', __('You do not have permission to publish pages.', 'wp-mcp-helper'));
        }
        $args['post_status'] = $status;
    }
    if (isset($input['parent'])) {
        $args['post_parent'] = intval($input['parent']);
    }

    $updated_id = wp_update_post($args, true);
    if (is_wp_error($updated_id)) {
        return $updated_id;
    }

    return array('success' => true, 'id' => $id, 'url' => get_permalink($id));
}

function wp_mcp_helper_execute_delete_page(array $input): array
{
    $id = intval($input['id']);
    if (!current_user_can('delete_page', $id)) {
        return array('success' => false, 'error' => __('You do not have permission to delete this page.', 'wp-mcp-helper'));
    }
    return wp_trash_post($id)
        ? array('success' => true, 'message' => sprintf(__('Page %d moved to trash.', 'wp-mcp-helper'), $id))
        : array('success' => false, 'error' => __('Could not trash page.', 'wp-mcp-helper'));
}
