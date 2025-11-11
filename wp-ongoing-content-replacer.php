<?php
/*
Plugin Name: Content Replacer by WP Ongoing
Description: Find and replace text across posts, pages, and custom fields with full logging and one-click revert.
Version: 1.0
Author: WordPress Ongoing
Text Domain: wp-ongoing-content-replacer
Domain Path: /languages
License: GPL2
*/

if (!defined('ABSPATH')) exit;

// ======= Load Text Domain =======
add_action('plugins_loaded', function() {
    load_plugin_textdomain(
        'wp-ongoing-content-replacer',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
});

// ======= Helper functions =======
function wp_ongoing_content_replacer_get_replacements() {
    $items = get_option('wp_ongoing_replace_items', []);
    return is_array($items) ? $items : [];
}

function wp_ongoing_content_replacer_save_replacements($items) {
    update_option('wp_ongoing_replace_items', $items);
}

function wp_ongoing_content_replacer_get_logs() {
    $logs = get_option('wp_ongoing_replace_log', []);
    return is_array($logs) ? $logs : [];
}

// ======= Save logs temporarily =======
function wp_ongoing_content_replacer_add_log($post_id, $type, $find, $replace, $batch_id = null) {
    $logs = get_transient('wp_ongoing_current_logs');
    if (!is_array($logs)) $logs = [];

    $post_title = get_the_title($post_id);
    $logs[] = [
        'time'       => current_time('mysql'),
        'type'       => $type,
        'post_id'    => $post_id,
        'post_title' => $post_title ?: esc_html__('(no title)', 'wp-ongoing-content-replacer'),
        'find'       => $find,
        'replace'    => $replace,
        'batch_id'   => $batch_id ?: time(),
    ];

    set_transient('wp_ongoing_current_logs', $logs);
}

// ======= Log Table =======
function wp_ongoing_content_replacer_render_log_table() {
    $logs = wp_ongoing_content_replacer_get_logs();
    ?>
    <h2><?php esc_html_e('Last Replacement Log', 'wp-ongoing-content-replacer'); ?></h2>
    <table class="wp-list-table widefat striped" style="max-width:1000px;">
        <thead>
            <tr>
                <th><?php esc_html_e('Date', 'wp-ongoing-content-replacer'); ?></th>
                <th><?php esc_html_e('Post / Page', 'wp-ongoing-content-replacer'); ?></th>
                <th><?php esc_html_e('Old Value', 'wp-ongoing-content-replacer'); ?></th>
                <th><?php esc_html_e('New Value', 'wp-ongoing-content-replacer'); ?></th>
                <th><?php esc_html_e('Action', 'wp-ongoing-content-replacer'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)) : ?>
                <tr><td colspan="5"><?php esc_html_e('No replacements logged yet.', 'wp-ongoing-content-replacer'); ?></td></tr>
            <?php else:
                $revert_all_url = wp_nonce_url(
                    admin_url('admin.php?page=wp-ongoing-content-replacer&action=revert_all'),
                    'wp_ongoing_revert_all',
                    'wp_ongoing_nonce'
                );
                foreach (array_reverse($logs, true) as $log): ?>
                <tr>
                    <td><?php echo esc_html($log['time']); ?></td>
                    <td>
                        <?php if (!empty($log['post_id'])): ?>
                            <a href="<?php echo esc_url(get_edit_post_link($log['post_id'])); ?>">
                                <?php echo esc_html($log['post_title']); ?>
                            </a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?php echo esc_html($log['find']); ?></td>
                    <td><?php echo esc_html($log['replace']); ?></td>
                    <td>
                        <a href="<?php echo esc_url($revert_all_url); ?>"
                           onclick="return confirm('<?php echo esc_js(esc_html__('Are you sure you want to revert ALL logged replacements? This cannot be undone.', 'wp-ongoing-content-replacer')); ?>')">
                           <?php esc_html_e('Revert', 'wp-ongoing-content-replacer'); ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <?php if (!empty($logs)) : ?>
        <p style="margin-top:15px;">
            <a href="<?php echo esc_url($revert_all_url); ?>"
               class="button button-secondary"
               onclick="return confirm('<?php echo esc_js(esc_html__('Are you sure you want to revert ALL logged replacements? This cannot be undone.', 'wp-ongoing-content-replacer')); ?>');">
               <?php esc_html_e('Revert All', 'wp-ongoing-content-replacer'); ?>
            </a>
        </p>
    <?php endif;
}

// ======= Admin Menu =======
add_action('admin_menu', function() {
    add_menu_page(
        esc_html__('Content Replacer', 'wp-ongoing-content-replacer'),
        esc_html__('Content Replacer', 'wp-ongoing-content-replacer'),
        'manage_options',
        'wp-ongoing-content-replacer',
        'wp_ongoing_content_replacer_page',
        'dashicons-edit',
        100
    );

    add_submenu_page(
        'wp-ongoing-content-replacer',
        esc_html__('Add New Replacement', 'wp-ongoing-content-replacer'),
        esc_html__('Add New', 'wp-ongoing-content-replacer'),
        'manage_options',
        'wp-ongoing-content-replacer-add',
        'wp_ongoing_content_replacer_add_page'
    );
});

// ======= Main Page =======
function wp_ongoing_content_replacer_page() {
    $items = wp_ongoing_content_replacer_get_replacements(); ?>
    <div class="wrap">
        <h1 class="wp-heading-inline"><?php esc_html_e('Content Replacer', 'wp-ongoing-content-replacer'); ?></h1>
        <a href="<?php echo esc_url(admin_url('admin.php?page=wp-ongoing-content-replacer-add')); ?>" class="page-title-action">
            <?php esc_html_e('Add New', 'wp-ongoing-content-replacer'); ?>
        </a>
        <p><?php esc_html_e('Find and replace text across posts, pages, and custom fields with full logging and one-click revert.', 'wp-ongoing-content-replacer'); ?></p>


        <table class="wp-list-table widefat striped" style="max-width:1000px;">
            <thead>
                <tr>
                    <th><?php esc_html_e('Old Value', 'wp-ongoing-content-replacer'); ?></th>
                    <th><?php esc_html_e('New Value', 'wp-ongoing-content-replacer'); ?></th>
                    <th><?php esc_html_e('Case Sensitive', 'wp-ongoing-content-replacer'); ?></th>
                    <th><?php esc_html_e('Action', 'wp-ongoing-content-replacer'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)) : ?>
                    <tr><td colspan="4"><?php esc_html_e('No replacements added yet.', 'wp-ongoing-content-replacer'); ?></td></tr>
                <?php else: foreach (array_reverse($items) as $key => $item):
                    $delete_url = wp_nonce_url(
                        admin_url('admin.php?page=wp-ongoing-content-replacer&action=delete&id=' . intval($key)),
                        'wp_ongoing_delete_' . intval($key),
                        'wp_ongoing_nonce'
                    );
                ?>
                    <tr>
                        <td><?php echo esc_html($item['find']); ?></td>
                        <td><?php echo esc_html($item['replace']); ?></td>
                        <td><?php echo !empty($item['case_sensitive']) ? esc_html__('Yes', 'wp-ongoing-content-replacer') : esc_html__('No', 'wp-ongoing-content-replacer'); ?></td>
                        <td>
                            <a href="<?php echo esc_url($delete_url); ?>"
                               onclick="return confirm('<?php echo esc_js(esc_html__('Delete this replacement? This cannot be undone.', 'wp-ongoing-content-replacer')); ?>')">
                               <?php esc_html_e('Delete', 'wp-ongoing-content-replacer'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <hr style="margin:40px 0;">
        <?php wp_ongoing_content_replacer_render_log_table(); ?>
    </div>
<?php }

// ======= Add Page =======
function wp_ongoing_content_replacer_add_page() {
    $items = wp_ongoing_content_replacer_get_replacements();

    if (isset($_POST['save_replacement'])) {
        delete_option('wp_ongoing_replace_log');
        delete_transient('wp_ongoing_current_logs');

        $batch_id = time();
        $find = sanitize_text_field($_POST['find']);
        $replace = sanitize_text_field($_POST['replace']);
        $case_sensitive = isset($_POST['case_sensitive']) ? 1 : 0;

        $id = time();
        $items[$id] = compact('find', 'replace', 'case_sensitive');
        wp_ongoing_content_replacer_save_replacements($items);

        // --- Apply replacements (posts + meta) ---
        $post_types = get_post_types(['public' => true], 'names');
        unset($post_types['attachment']);

        foreach ($post_types as $pt) {
            $posts = get_posts(['post_type'=>$pt, 'post_status'=>'any', 'numberposts'=>-1]);
            foreach ($posts as $post) {
                $content = $post->post_content;
                if (!empty($content)) {
                    $new_content = $case_sensitive ? str_replace($find,$replace,$content) : str_ireplace($find,$replace,$content);
                    if ($new_content !== $content) {
                        wp_update_post(['ID'=>$post->ID,'post_content'=>$new_content]);
                        wp_ongoing_content_replacer_add_log($post->ID,'content',$find,$replace,$batch_id);
                    }
                }

                $meta_fields = get_post_meta($post->ID);
                foreach ($meta_fields as $meta_key => $values) {
                    foreach ($values as $value) {
                        if (is_serialized($value)) $value = maybe_unserialize($value);
                        if (is_array($value)) array_walk_recursive($value, function(&$v) use ($find,$replace,$case_sensitive){
                            if (is_string($v)) $v = $case_sensitive ? str_replace($find,$replace,$v) : str_ireplace($find,$replace,$v);
                        });
                        $new_value = is_array($value) ? maybe_serialize($value) : ($case_sensitive ? str_replace($find,$replace,$value) : str_ireplace($find,$replace,$value));
                        if ($new_value !== $value) update_post_meta($post->ID,$meta_key,$new_value);
                    }
                }
            }
        }

        $current_logs = get_transient('wp_ongoing_current_logs');
        if (!empty($current_logs)) {
            update_option('wp_ongoing_replace_log', $current_logs);
            delete_transient('wp_ongoing_current_logs');
        }

        echo '<div class="updated notice"><p>'.esc_html__('Replacement saved and applied. All changes logged.', 'wp-ongoing-content-replacer').'</p></div>';
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Add New Replacement', 'wp-ongoing-content-replacer'); ?></h1>
        <form method="post">
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e('Find', 'wp-ongoing-content-replacer'); ?></th>
                    <td><input type="text" name="find" required></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Replace With', 'wp-ongoing-content-replacer'); ?></th>
                    <td><input type="text" name="replace" required></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Case Sensitive', 'wp-ongoing-content-replacer'); ?></th>
                    <td><input type="checkbox" name="case_sensitive"></td>
                </tr>
            </table>
            <p><input type="submit" name="save_replacement" class="button button-primary" value="<?php esc_attr_e('Save and Apply', 'wp-ongoing-content-replacer'); ?>"></p>
        </form>
    </div>
<?php }

// ======= Delete / Revert =======
add_action('admin_init', function() {
    if (!isset($_GET['page']) || $_GET['page']!=='wp-ongoing-content-replacer') return;

    // Delete
    if (isset($_GET['action'],$_GET['id']) && $_GET['action']==='delete') {
        $id = (int) $_GET['id'];
        if (!check_admin_referer('wp_ongoing_delete_'.$id,'wp_ongoing_nonce')) wp_die(esc_html__('Security check failed (delete).','wp-ongoing-content-replacer'));
        if (!current_user_can('manage_options')) wp_die(esc_html__('Insufficient permissions','wp-ongoing-content-replacer'));
        $items = wp_ongoing_content_replacer_get_replacements();
        if (isset($items[$id])) { unset($items[$id]); wp_ongoing_content_replacer_save_replacements($items); }
        wp_safe_redirect(admin_url('admin.php?page=wp-ongoing-content-replacer')); exit;
    }

    // Revert all
    if (isset($_GET['action']) && $_GET['action']==='revert_all') {
        if (!check_admin_referer('wp_ongoing_revert_all','wp_ongoing_nonce')) wp_die(esc_html__('Security check failed (revert all).','wp-ongoing-content-replacer'));
        if (!current_user_can('manage_options')) wp_die(esc_html__('Insufficient permissions','wp-ongoing-content-replacer'));

        $logs = wp_ongoing_content_replacer_get_logs();
        foreach ($logs as $log) {
            $post = get_post($log['post_id']); if(!$post) continue;
            $find = $log['replace']; $replace = $log['find'];

            if (strpos($log['type'],'meta: ')===0) {
                $meta_key = trim(str_replace('meta: ','',$log['type']));
                $meta_value = get_post_meta($post->ID,$meta_key,true);
                if(!empty($meta_value)) {
                    if(is_serialized($meta_value)) $meta_value = maybe_unserialize($meta_value);
                    if(is_array($meta_value)) array_walk_recursive($meta_value,function(&$v) use($find,$replace){ if(is_string($v)) $v=str_ireplace($find,$replace,$v); });
                    $new_value = is_array($meta_value)?maybe_serialize($meta_value):str_ireplace($find,$replace,$meta_value);
                    if($new_value !== $meta_value) update_post_meta($post->ID,$meta_key,$new_value);
                }
            } else {
                $content = $post->post_content;
                $new_content = str_ireplace($find,$replace,$content);
                if($new_content!==$content) wp_update_post(['ID'=>$post->ID,'post_content'=>$new_content]);
            }
        }
        delete_option('wp_ongoing_replace_log');
        wp_safe_redirect(admin_url('admin.php?page=wp-ongoing-content-replacer')); exit;
    }
});
