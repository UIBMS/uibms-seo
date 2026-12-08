<?php
namespace UIBMS\SEO;

defined('ABSPATH') || exit;

function term_fields(): array {
    return [
        '_uibms_seo_title' => 'text',
        '_uibms_seo_description' => 'textarea',
        '_uibms_seo_canonical' => 'url',
        '_uibms_seo_index' => 'index',
        '_uibms_seo_follow' => 'follow',
        '_uibms_seo_sitemap_exclude' => 'exclude',
    ];
}

function current_term(): ?\WP_Term {
    if (!frontend_context() || !(is_category() || is_tag() || is_tax())) {
        return null;
    }
    $term = get_queried_object();
    return $term instanceof \WP_Term && eligible_taxonomy($term->taxonomy) ? $term : null;
}

function term_metadata(\WP_Term $term): array {
    $meta = [];
    foreach (term_fields() as $key => $kind) {
        $meta[$key] = sanitize_value($kind, get_term_meta($term->term_id, $key, true));
    }
    $name = plain($term->name);
    $description = plain($term->description);
    $tokens = ['{title}' => $name, '{site}' => plain(get_bloginfo('name', 'raw')), '{tagline}' => plain(get_bloginfo('description', 'raw')), '{excerpt}' => $description];
    $options = settings();
    $title = template((string) $options['title_template'], $tokens);
    if ($options['title_template'] === defaults()['title_template']) {
        $title = $name . ($tokens['{site}'] && $tokens['{site}'] !== $name ? ' – ' . $tokens['{site}'] : '');
    }
    $title = plain($meta['_uibms_seo_title']) ?: ($title ?: $name);
    $description = plain($meta['_uibms_seo_description']) ?: template((string) $options['description_template'], $tokens);
    return ['title' => $title, 'description' => $description, 'canonical' => $meta['_uibms_seo_canonical'],
        'noindex' => $meta['_uibms_seo_index'] === 'noindex', 'nofollow' => $meta['_uibms_seo_follow'] === 'nofollow',
        'social_title' => $title, 'social_description' => $description, 'image' => public_image((int) $options['social_image'])];
}

function archive_url(bool $override = true): string {
    if (!frontend_context() || !is_archive() || is_author()) {
        // Author archives get native titles; no invented author canonical.
        return '';
    }
    $term = current_term();
    if ($term) {
        $url = get_term_link($term);
        if (is_wp_error($url)) {
            return '';
        }
        if ($override && !paginated()) {
            $custom = absolute_url(get_term_meta($term->term_id, '_uibms_seo_canonical', true));
            if ($custom) {
                return $custom;
            }
        }
    } elseif (is_post_type_archive()) {
        $type = get_queried_object();
        $url = $type instanceof \WP_Post_Type && eligible_type($type->name) ? get_post_type_archive_link($type->name) : '';
    } elseif (is_day()) {
        $url = get_day_link((int) get_query_var('year'), (int) get_query_var('monthnum'), (int) get_query_var('day'));
    } elseif (is_month()) {
        $url = get_month_link((int) get_query_var('year'), (int) get_query_var('monthnum'));
    } elseif (is_year()) {
        $url = get_year_link((int) get_query_var('year'));
    } else {
        return '';
    }
    // Preserve pagination rather than canonically collapsing archives to page 1.
    if (paginated()) {
        return '';
    }
    return absolute_url($url);
}

function archive_metadata(): ?array {
    $term = current_term();
    if ($term) {
        return term_metadata($term);
    }
    if (!archive_url()) {
        return null;
    }
    // Core provides the title; do not make up archive descriptions.
    return ['title' => '', 'description' => '', 'canonical' => '',
        'noindex' => false, 'nofollow' => false, 'social_title' => '', 'social_description' => '',
        'image' => public_image((int) settings()['social_image'])];
}

function register_term_editor(): void {
    foreach (public_taxonomies() as $taxonomy => $object) {
        foreach (term_fields() as $key => $kind) {
            register_term_meta($taxonomy, $key, ['type' => 'string', 'single' => true,
                'show_in_rest' => false, 'default' => '',
                'sanitize_callback' => static fn($value) => sanitize_value($kind, $value)]);
        }
        if (is_admin()) {
            add_action($taxonomy . '_edit_form_fields', __NAMESPACE__ . '\term_editor', 10, 2);
            add_action('edited_' . $taxonomy, __NAMESPACE__ . '\save_term_editor', 10, 1);
        }
    }
}

function term_editor(\WP_Term $term, string $taxonomy): void {
    $object = get_taxonomy($taxonomy);
    if (!$object || !current_user_can($object->cap->edit_terms)) {
        return;
    }
    ?>
    <tr class="form-field"><th scope="row"><?php esc_html_e('SEO', 'uibms-seo'); ?></th><td>
        <?php wp_nonce_field('uibms_seo_term_' . $term->term_id, 'uibms_seo_term_nonce'); ?>
        <?php foreach (['_uibms_seo_title' => __('SEO title', 'uibms-seo'), '_uibms_seo_description' => __('Meta description', 'uibms-seo'), '_uibms_seo_canonical' => __('Canonical URL', 'uibms-seo')] as $key => $label) : ?>
            <p><label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
            <?php $value = (string) get_term_meta($term->term_id, $key, true); ?>
            <?php if ($key === '_uibms_seo_description') : ?>
                <textarea id="<?php echo esc_attr($key); ?>" name="uibms_term_meta[<?php echo esc_attr($key); ?>]" rows="3" placeholder="<?php esc_attr_e('Automatic', 'uibms-seo'); ?>"><?php echo esc_textarea($value); ?></textarea>
            <?php else : ?>
                <input type="text" id="<?php echo esc_attr($key); ?>" name="uibms_term_meta[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($value); ?>" placeholder="<?php esc_attr_e('Automatic', 'uibms-seo'); ?>">
            <?php endif; ?></p>
        <?php endforeach; ?>
        <details><summary><?php esc_html_e('Advanced', 'uibms-seo'); ?></summary>
            <?php foreach (['_uibms_seo_index' => ['noindex', __('Do not index', 'uibms-seo')], '_uibms_seo_follow' => ['nofollow', __('Do not follow links', 'uibms-seo')], '_uibms_seo_sitemap_exclude' => ['1', __('Exclude from sitemap', 'uibms-seo')]] as $key => [$value, $label]) : ?>
                <p><input type="hidden" name="uibms_term_meta[<?php echo esc_attr($key); ?>]" value="">
                <label><input type="checkbox" name="uibms_term_meta[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($value); ?>" <?php checked(get_term_meta($term->term_id, $key, true), $value); ?>> <?php echo esc_html($label); ?></label></p>
            <?php endforeach; ?>
        </details>
        <p class="description"><?php esc_html_e('Empty values inherit automatically. Sitemap exclusion does not mean noindex.', 'uibms-seo'); ?></p>
    </td></tr>
    <?php
}

function save_term_editor(int $id): void {
    $term = get_term($id);
    if (!$term instanceof \WP_Term || !eligible_taxonomy($term->taxonomy) || !current_user_can('edit_term', $id)
        || !isset($_POST['uibms_seo_term_nonce'], $_POST['uibms_term_meta'])
        || !is_string($_POST['uibms_seo_term_nonce']) || !is_array($_POST['uibms_term_meta'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['uibms_seo_term_nonce'])), 'uibms_seo_term_' . $id)) {
        return;
    }
    $values = wp_unslash($_POST['uibms_term_meta']);
    foreach (term_fields() as $key => $kind) {
        if (!array_key_exists($key, $values)) {
            continue;
        }
        $value = sanitize_value($kind, $values[$key]);
        if ($value === '') {
            delete_term_meta($id, $key);
        } else {
            update_term_meta($id, $key, wp_slash($value));
        }
    }
}
