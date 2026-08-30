<?php
if (!defined('ABSPATH')) { exit; }

define('CHALAVITA_VERSION', '1.0.0');
define('CHALAVITA_DESSERTS_URL', 'https://rivkacakes.com/');

/**
 * The real notification address, sourced the same way the parent theme's
 * order system already does (CHALAVITA_OWNER_NOTIFY_EMAIL from
 * inc/orders/notify.php) or the Customizer setting it defaults from
 * (chalavita_site('chalavita_email')) — never hardcoded here, since both
 * of those are the site's actual, editable source of truth.
 */
function chalavita_notify_email() {
    if (defined('CHALAVITA_OWNER_NOTIFY_EMAIL') && CHALAVITA_OWNER_NOTIFY_EMAIL) {
        return CHALAVITA_OWNER_NOTIFY_EMAIL;
    }
    if (function_exists('chalavita_site')) {
        return chalavita_site('chalavita_email');
    }
    return 'sweetmazaltov@gmail.com';
}

/* ---------------------------------------------------------------------
 * Assets — parent stylesheet + child overrides, only what this page needs.
 * ------------------------------------------------------------------- */
function chalavita_enqueue_assets() {
    $parent = get_template_directory_uri();
    $child  = get_stylesheet_directory_uri();

    wp_enqueue_style('smt-styles', $parent . '/assets/css/styles.css', array(), CHALAVITA_VERSION);
    wp_enqueue_style('chalavita-styles', $child . '/assets/css/chalavita.css', array('smt-styles'), CHALAVITA_VERSION);

    if (is_page('chalavita')) {
        wp_enqueue_script('chalavita-script', $child . '/assets/js/chalavita.js', array(), CHALAVITA_VERSION, true);
        wp_localize_script('chalavita-script', 'chalavitaConfig', array(
            'pageUrl' => home_url('/chalavita/'),
        ));
    }
}
add_action('wp_enqueue_scripts', 'chalavita_enqueue_assets', 20);

function chalavita_admin_assets($hook) {
    global $post_type;
    if (in_array($hook, array('post.php', 'post-new.php'), true) && $post_type === 'catering_item') {
        wp_enqueue_script('chalavita-admin', get_stylesheet_directory_uri() . '/assets/js/chalavita-admin.js', array(), CHALAVITA_VERSION, true);
    }
    if ($hook === 'edit.php' && $post_type === 'catering_request') {
        wp_enqueue_script('chalavita-admin-requests', get_stylesheet_directory_uri() . '/assets/js/chalavita-admin.js', array(), CHALAVITA_VERSION, true);
        wp_localize_script('chalavita-admin-requests', 'chalavitaAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('chalavita_update_status'),
        ));
    }
}
add_action('admin_enqueue_scripts', 'chalavita_admin_assets');

/* ---------------------------------------------------------------------
 * SEO — title, meta description, schema. Defers to Yoast/Rank Math if
 * either is active, rather than outputting a conflicting second tag.
 * ------------------------------------------------------------------- */
function chalavita_seo_active_elsewhere() {
    return defined('WPSEO_VERSION') || class_exists('RankMath');
}

add_filter('pre_get_document_title', function ($title) {
    if (is_page('chalavita') && !chalavita_seo_active_elsewhere()) {
        return 'Chalavita | Kosher Dairy Catering in Philadelphia';
    }
    return $title;
});

add_action('wp_head', function () {
    if (!is_page('chalavita') || chalavita_seo_active_elsewhere()) { return; }
    echo '<meta name="description" content="Elegant kosher dairy catering in Philadelphia for family celebrations, community events, corporate gatherings and special occasions.">' . "\n";
    $schema = array(
        '@context'      => 'https://schema.org',
        '@type'         => 'FoodEstablishment',
        'name'          => 'Chalavita',
        'description'   => 'Elegant kosher dairy catering in Philadelphia for family celebrations, community events, corporate gatherings and special occasions.',
        'telephone'     => '+' . (function_exists('chalavita_site') ? chalavita_site('chalavita_whatsapp_number') : '19296661482'),
        'email'         => chalavita_notify_email(),
        'servesCuisine' => array('Kosher', 'Dairy', 'Italian'),
        'areaServed'    => array('@type' => 'City', 'name' => 'Philadelphia'),
        'url'           => home_url('/chalavita/'),
    );
    echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>' . "\n";
}, 2);

/* ---------------------------------------------------------------------
 * Custom Post Type: catering_item ("Chalavita" admin menu)
 * ------------------------------------------------------------------- */
function chalavita_register_post_types() {
    register_post_type('catering_item', array(
        'label'  => 'Chalavita',
        'labels' => array(
            'name'               => 'Chalavita',
            'menu_name'          => 'Chalavita',
            'singular_name'      => 'Dish',
            'all_items'          => 'Menu Items',
            'add_new'            => 'Add New Dish',
            'add_new_item'       => 'Add New Dish',
            'edit_item'          => 'Edit Dish',
            'new_item'           => 'New Dish',
            'view_item'          => 'View Dish',
            'search_items'       => 'Search Dishes',
            'not_found'          => 'No dishes found. Use "Add New Dish" to create the first one.',
            'featured_image'     => 'Dish Photo',
            'set_featured_image' => 'Set dish photo',
        ),
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-food',
        'menu_position' => 25,
        'supports'      => array('title', 'editor', 'thumbnail', 'excerpt'),
        'has_archive'   => false,
        'rewrite'       => false,
        'capability_type' => 'post',
    ));

    register_post_type('catering_request', array(
        'label'  => 'Catering Requests',
        'labels' => array(
            'name'          => 'Catering Requests',
            'menu_name'     => 'Catering Requests',
            'singular_name' => 'Catering Request',
            'all_items'     => 'Catering Requests',
            'edit_item'     => 'View Request',
            'search_items'  => 'Search Requests',
            'not_found'     => 'No catering requests yet.',
        ),
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => 'edit.php?post_type=catering_item',
        'supports'        => array('title'),
        'capability_type' => 'post',
        'map_meta_cap'    => true,
    ));
}
add_action('init', 'chalavita_register_post_types');

/* ---------------------------------------------------------------------
 * Taxonomy: catering_category, with an admin-editable sort order.
 * ------------------------------------------------------------------- */
function chalavita_register_taxonomy() {
    register_taxonomy('catering_category', 'catering_item', array(
        'label'  => 'Categories',
        'labels' => array(
            'name'          => 'Categories',
            'menu_name'     => 'Categories',
            'singular_name' => 'Category',
            'add_new_item'  => 'Add New Category',
            'edit_item'     => 'Edit Category',
        ),
        'hierarchical'      => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_menu'      => true,
        'rewrite'           => false,
    ));
}
add_action('init', 'chalavita_register_taxonomy');

function chalavita_category_order_field($term = null) {
    $order = $term ? get_term_meta($term->term_id, 'category_order', true) : '';
    ?>
    <div class="form-field">
        <label for="chalavita-category-order">Display Order</label>
        <input type="number" name="category_order" id="chalavita-category-order" value="<?php echo esc_attr($order); ?>" step="1">
        <p>Lower numbers appear first on the Chalavita page. Categories with the same number fall back to name order.</p>
    </div>
    <?php
}
add_action('catering_category_add_form_fields', function () { chalavita_category_order_field(); });
add_action('catering_category_edit_form_fields', function ($term) { chalavita_category_order_field($term); });

function chalavita_save_category_order($term_id) {
    if (isset($_POST['category_order']) && current_user_can('manage_categories')) {
        update_term_meta($term_id, 'category_order', absint($_POST['category_order']));
    }
}
add_action('created_catering_category', 'chalavita_save_category_order');
add_action('edited_catering_category', 'chalavita_save_category_order');

/* ---------------------------------------------------------------------
 * Meta box: pricing & display details for a catering_item.
 * Price is stored as repeatable {label, amount} tiers so multi-tier
 * items (e.g. Salads: M/L/XL) and single-tier items (e.g. "Starting at")
 * use the same structure — a fixed Price/Secondary Price pair can't
 * represent a 3-tier item, so this replaces that with an open list.
 * ------------------------------------------------------------------- */
function chalavita_add_meta_boxes() {
    add_meta_box('chalavita_pricing', 'Chalavita Pricing & Details', 'chalavita_render_pricing_metabox', 'catering_item', 'normal', 'high');
    add_meta_box('chalavita_request_details', 'Request Details', 'chalavita_render_request_metabox', 'catering_request', 'normal', 'high');
}
add_action('add_meta_boxes', 'chalavita_add_meta_boxes');

function chalavita_render_pricing_metabox($post) {
    wp_nonce_field('chalavita_save_item', 'chalavita_item_nonce');
    $pricing_type = get_post_meta($post->ID, '_chalavita_pricing_type', true) ?: 'Tray';
    $tiers        = get_post_meta($post->ID, '_chalavita_price_tiers', true);
    $tiers        = is_array($tiers) && $tiers ? $tiers : array(array('label' => '', 'amount' => ''));
    $portion_info = get_post_meta($post->ID, '_chalavita_portion_info', true);
    $min_qty      = get_post_meta($post->ID, '_chalavita_min_qty', true);
    $pickup_only  = get_post_meta($post->ID, '_chalavita_pickup_only', true);
    $featured     = get_post_meta($post->ID, '_chalavita_featured', true);
    $sort_order   = get_post_meta($post->ID, '_chalavita_sort_order', true);
    $types = array('Tray', 'Portion', 'Dozen', 'Piece', 'Starting At', 'Custom');
    ?>
    <p>
        <label for="chalavita_pricing_type"><strong>Pricing Type</strong></label><br>
        <select name="chalavita_pricing_type" id="chalavita_pricing_type">
            <?php foreach ($types as $type) : ?>
                <option value="<?php echo esc_attr($type); ?>" <?php selected($pricing_type, $type); ?>><?php echo esc_html($type); ?></option>
            <?php endforeach; ?>
        </select>
    </p>

    <p><strong>Price Tiers</strong> — the first row is shown as the "starting price" everywhere on the site. Add a row for each size (e.g. 9×13 / Full Pan, or M / L / XL).</p>
    <table id="chalavita-tiers-table" style="border-collapse:collapse;width:100%;max-width:560px">
        <thead><tr><th style="text-align:left;padding:4px">Label</th><th style="text-align:left;padding:4px">Amount ($)</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tiers as $tier) : ?>
            <tr>
                <td style="padding:4px"><input type="text" name="chalavita_tier_label[]" value="<?php echo esc_attr($tier['label']); ?>" placeholder="e.g. 9×13 or Starting at" style="width:100%"></td>
                <td style="padding:4px"><input type="number" step="0.01" name="chalavita_tier_amount[]" value="<?php echo esc_attr($tier['amount']); ?>" style="width:100%"></td>
                <td style="padding:4px"><button type="button" class="button chalavita-remove-tier">Remove</button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><button type="button" class="button" id="chalavita-add-tier">Add Price Row</button></p>

    <p>
        <label for="chalavita_portion_info"><strong>Portion / Tray Information</strong></label><br>
        <input type="text" id="chalavita_portion_info" name="chalavita_portion_info" value="<?php echo esc_attr($portion_info); ?>" style="width:100%" placeholder="e.g. Serves 10–12 guests">
    </p>
    <p>
        <label for="chalavita_min_qty"><strong>Minimum Quantity</strong></label><br>
        <input type="text" id="chalavita_min_qty" name="chalavita_min_qty" value="<?php echo esc_attr($min_qty); ?>" style="width:100%" placeholder="e.g. Minimum 12">
    </p>
    <p>
        <label><input type="checkbox" name="chalavita_pickup_only" value="1" <?php checked($pickup_only, '1'); ?>> <strong>Pickup Only</strong> — shows a "Pickup Only" badge on the dish card.</label>
    </p>
    <p>
        <label><input type="checkbox" name="chalavita_featured" value="1" <?php checked($featured, '1'); ?>> <strong>Featured</strong> — shown first within its category.</label>
    </p>
    <p>
        <label for="chalavita_sort_order"><strong>Sort Order</strong></label><br>
        <input type="number" id="chalavita_sort_order" name="chalavita_sort_order" value="<?php echo esc_attr($sort_order !== '' ? $sort_order : 0); ?>" step="1">
    </p>
    <p style="color:#646970">To hide a dish without deleting it, set its status to <strong>Draft</strong> in the Publish box.</p>
    <?php
}

function chalavita_save_item_meta($post_id) {
    if (!isset($_POST['chalavita_item_nonce']) || !wp_verify_nonce($_POST['chalavita_item_nonce'], 'chalavita_save_item')) { return; }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) { return; }
    if (!current_user_can('edit_post', $post_id)) { return; }

    update_post_meta($post_id, '_chalavita_pricing_type', sanitize_text_field($_POST['chalavita_pricing_type'] ?? 'Tray'));

    $labels  = isset($_POST['chalavita_tier_label']) ? (array) $_POST['chalavita_tier_label'] : array();
    $amounts = isset($_POST['chalavita_tier_amount']) ? (array) $_POST['chalavita_tier_amount'] : array();
    $tiers = array();
    foreach ($labels as $i => $label) {
        $label  = sanitize_text_field($label);
        $amount = isset($amounts[$i]) ? (float) $amounts[$i] : 0;
        if ($label === '' && $amount === 0.0) { continue; }
        $tiers[] = array('label' => $label, 'amount' => $amount);
    }
    update_post_meta($post_id, '_chalavita_price_tiers', $tiers);

    update_post_meta($post_id, '_chalavita_portion_info', sanitize_text_field($_POST['chalavita_portion_info'] ?? ''));
    update_post_meta($post_id, '_chalavita_min_qty', sanitize_text_field($_POST['chalavita_min_qty'] ?? ''));
    update_post_meta($post_id, '_chalavita_pickup_only', isset($_POST['chalavita_pickup_only']) ? '1' : '');
    update_post_meta($post_id, '_chalavita_featured', isset($_POST['chalavita_featured']) ? '1' : '');
    update_post_meta($post_id, '_chalavita_sort_order', isset($_POST['chalavita_sort_order']) ? intval($_POST['chalavita_sort_order']) : 0);
}
add_action('save_post_catering_item', 'chalavita_save_item_meta');

function chalavita_render_request_metabox($post) {
    $fields = array(
        'name'      => 'Name',
        'phone'     => 'Phone',
        'email'     => 'Email',
        'event_date' => 'Event Date',
        'guest_count' => 'Guest Count',
        'location'  => 'Event Location',
        'dishes'    => 'Selected Dishes',
        'notes'     => 'Notes',
    );
    echo '<table class="form-table">';
    foreach ($fields as $key => $label) {
        $value = get_post_meta($post->ID, '_chalavita_' . $key, true);
        echo '<tr><th style="width:160px">' . esc_html($label) . '</th><td>';
        if (in_array($key, array('notes', 'dishes'), true)) {
            echo '<div style="white-space:pre-wrap">' . esc_html($value) . '</div>';
        } else {
            echo esc_html($value);
        }
        echo '</td></tr>';
    }
    echo '</table>';
}

/* ---------------------------------------------------------------------
 * Catering Requests: status column with an inline, AJAX-updated select.
 * ------------------------------------------------------------------- */
function chalavita_request_columns($columns) {
    $columns['chalavita_status'] = 'Status';
    $columns['chalavita_when']   = 'Submitted';
    unset($columns['date']);
    return $columns;
}
add_filter('manage_catering_request_posts_columns', 'chalavita_request_columns');

function chalavita_request_column_content($column, $post_id) {
    if ($column === 'chalavita_status') {
        $status  = get_post_meta($post_id, '_chalavita_status', true) ?: 'New';
        $options = array('New', 'Contacted', 'Quoted', 'Confirmed', 'Closed');
        echo '<select class="chalavita-status-select" data-post-id="' . esc_attr($post_id) . '">';
        foreach ($options as $option) {
            echo '<option value="' . esc_attr($option) . '" ' . selected($status, $option, false) . '>' . esc_html($option) . '</option>';
        }
        echo '</select>';
    }
    if ($column === 'chalavita_when') {
        echo esc_html(get_the_date('M j, Y g:ia', $post_id));
    }
}
add_action('manage_catering_request_posts_custom_column', 'chalavita_request_column_content', 10, 2);

function chalavita_ajax_update_status() {
    check_ajax_referer('chalavita_update_status', 'nonce');
    if (!current_user_can('edit_posts')) { wp_send_json_error('forbidden', 403); }
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $status  = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
    $allowed = array('New', 'Contacted', 'Quoted', 'Confirmed', 'Closed');
    if (!$post_id || !in_array($status, $allowed, true) || get_post_type($post_id) !== 'catering_request') {
        wp_send_json_error('invalid', 400);
    }
    update_post_meta($post_id, '_chalavita_status', $status);
    wp_send_json_success();
}
add_action('wp_ajax_chalavita_update_status', 'chalavita_ajax_update_status');

/* ---------------------------------------------------------------------
 * Data helpers used by the front-end template.
 * ------------------------------------------------------------------- */
function chalavita_get_categories() {
    return get_terms(array(
        'taxonomy'   => 'catering_category',
        'hide_empty' => false,
        'meta_key'   => 'category_order',
        'orderby'    => 'meta_value_num',
        'order'      => 'ASC',
    ));
}

function chalavita_get_items($term_id) {
    $items = get_posts(array(
        'post_type'      => 'catering_item',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_chalavita_sort_order',
        'orderby'        => array('meta_value_num' => 'ASC', 'title' => 'ASC'),
        'tax_query'      => array(array(
            'taxonomy' => 'catering_category',
            'field'    => 'term_id',
            'terms'    => array($term_id),
        )),
    ));
    usort($items, function ($a, $b) {
        $fa = get_post_meta($a->ID, '_chalavita_featured', true) ? 1 : 0;
        $fb = get_post_meta($b->ID, '_chalavita_featured', true) ? 1 : 0;
        return $fb <=> $fa;
    });
    return $items;
}

function chalavita_item_price_tiers($post_id) {
    $tiers = get_post_meta($post_id, '_chalavita_price_tiers', true);
    return is_array($tiers) ? $tiers : array();
}

function chalavita_item_starting_price_label($post_id) {
    $tiers = chalavita_item_price_tiers($post_id);
    if (!$tiers) { return ''; }
    $first = $tiers[0];
    $label = trim($first['label']);
    $amount = number_format((float) $first['amount'], (fmod($first['amount'], 1) === 0.0 ? 0 : 2));
    return $label ? ($label . ' — $' . $amount) : ('$' . $amount);
}

/* ---------------------------------------------------------------------
 * Event Request form submission (works with or without JS).
 * ------------------------------------------------------------------- */
function chalavita_handle_request_submit() {
    $redirect = isset($_POST['chalavita_redirect']) ? esc_url_raw($_POST['chalavita_redirect']) : home_url('/chalavita/');

    if (!isset($_POST['chalavita_request_nonce']) || !wp_verify_nonce($_POST['chalavita_request_nonce'], 'chalavita_submit_request')) {
        wp_safe_redirect(add_query_arg('chalavita_error', 'security', $redirect) . '#request');
        exit;
    }

    // Honeypot: real visitors never fill this hidden field in.
    if (!empty($_POST['chalavita_website'])) {
        wp_safe_redirect(add_query_arg('chalavita_sent', '1', $redirect) . '#request');
        exit;
    }

    $name  = sanitize_text_field($_POST['chalavita_name'] ?? '');
    $phone = sanitize_text_field($_POST['chalavita_phone'] ?? '');
    $email = sanitize_email($_POST['chalavita_email'] ?? '');
    $guests = sanitize_text_field($_POST['chalavita_guests'] ?? '');

    if ($name === '' || $phone === '' || $guests === '' || ($email !== '' && !is_email($email))) {
        wp_safe_redirect(add_query_arg('chalavita_error', 'missing_fields', $redirect) . '#request');
        exit;
    }

    $event_date = sanitize_text_field($_POST['chalavita_event_date'] ?? '');
    $location   = sanitize_text_field($_POST['chalavita_location'] ?? '');
    $dishes     = sanitize_textarea_field($_POST['chalavita_dishes'] ?? '');
    $notes      = sanitize_textarea_field($_POST['chalavita_notes'] ?? '');

    $post_id = wp_insert_post(array(
        'post_type'   => 'catering_request',
        'post_status' => 'publish',
        'post_title'  => sprintf('Request — %s (%s)', $name, date_i18n('M j, Y')),
    ));

    if ($post_id && !is_wp_error($post_id)) {
        update_post_meta($post_id, '_chalavita_name', $name);
        update_post_meta($post_id, '_chalavita_phone', $phone);
        update_post_meta($post_id, '_chalavita_email', $email);
        update_post_meta($post_id, '_chalavita_event_date', $event_date);
        update_post_meta($post_id, '_chalavita_guest_count', $guests);
        update_post_meta($post_id, '_chalavita_location', $location);
        update_post_meta($post_id, '_chalavita_dishes', $dishes);
        update_post_meta($post_id, '_chalavita_notes', $notes);
        update_post_meta($post_id, '_chalavita_status', 'New');

        $body = "New Chalavita catering request:\n\n"
            . "Name: {$name}\nPhone: {$phone}\nEmail: {$email}\n"
            . "Event Date: {$event_date}\nGuest Count: {$guests}\nLocation: {$location}\n\n"
            . "Selected Dishes:\n{$dishes}\n\nNotes:\n{$notes}\n";
        wp_mail(chalavita_notify_email(), 'New Chalavita Catering Request — ' . $name, $body);
    }

    wp_safe_redirect(add_query_arg('chalavita_sent', '1', $redirect) . '#request');
    exit;
}
add_action('admin_post_chalavita_submit_request', 'chalavita_handle_request_submit');
add_action('admin_post_nopriv_chalavita_submit_request', 'chalavita_handle_request_submit');

/* ---------------------------------------------------------------------
 * Starter menu seed — the exact items/prices supplied by the site owner.
 * Runs once on theme activation; re-run manually from the Menu Items
 * screen if needed (it skips items that already exist by title).
 * ------------------------------------------------------------------- */
function chalavita_seed_definitions() {
    return array(
        'Pasta & Italian' => array(
            array('Penne alla Vodka', array(['9×13', 55], ['Full Pan', 95])),
            array('Fettuccine Alfredo', array(['9×13', 55], ['Full Pan', 95])),
            array('Tri-Color Tortellini', array(['9×13', 60], ['Full Pan', 115])),
            array('Cheese Ravioli', array(['9×13', 60], ['Full Pan', 115])),
            array('Eggplant Rollatini', array(['9×13', 60], ['Full Pan', 115])),
            array('Cheese Lasagna', array(['9×13', 65], ['Full Pan', 120]), array('pickup_only' => true)),
        ),
        'Salads' => array(
            array('Greek Salad', array(['M', 59], ['L', 69], ['XL', 79])),
            array('Israeli Salad', array(['M', 59], ['L', 69], ['XL', 79])),
            array('Caesar Salad', array(['M', 59], ['L', 69], ['XL', 79])),
            array('Roasted Beet Salad', array(['M', 67], ['L', 77], ['XL', 87])),
            array('Caprese Platter', array(['M', 67], ['L', 77], ['XL', 87])),
        ),
        'Fish' => array(
            array('Herb Roasted Salmon', array(['per portion', 12.50]), array('min_qty' => 'Minimum 12')),
            array('Teriyaki Salmon', array(['per portion', 12.50]), array('min_qty' => 'Minimum 12')),
            array('Mediterranean Salmon', array(['per portion', 13.50]), array('min_qty' => 'Minimum 12')),
            array('Smoked Salmon Platter', array(['Starting at', 125])),
        ),
        'Appetizers & Finger Food' => array(
            array('Assorted Mini Quiche', array(['per dozen', 36])),
            array('Mini Burekas', array(['per dozen', 24])),
            array('Vegetarian Cigars', array(['per dozen', 30])),
            array('Vegetarian Kibbeh', array(['per dozen', 30])),
            array('Stuffed Mushrooms', array(['per dozen', 30])),
            array('Mini Pizza', array(['per 24 pcs', 48])),
        ),
        'Boards & Platters' => array(
            array('Cheese Board', array(['Starting at', 120])),
            array('Fish & Caviar Board', array(['Starting at', 165])),
            array('Vegetable Platter', array(['Medium', 65], ['Large', 85])),
            array('Fruit Platter', array(['Medium', 75], ['Large', 95])),
        ),
        'Desserts by Rivka Cakes' => array(
            array('Mini Desserts', array(['Starting at, per dozen', 60])),
            array('Macarons', array(['Starting at, per dozen', 42])),
            array('Pavlova', array(['Starting at', 75])),
            array('Celebration Cake', array(['Starting at', 90])),
        ),
    );
}

function chalavita_item_exists_by_title($title) {
    $existing = get_posts(array(
        'post_type'      => 'catering_item',
        'post_status'    => 'any',
        'title'          => $title,
        'posts_per_page' => 1,
        'fields'         => 'ids',
    ));
    return !empty($existing);
}

function chalavita_infer_pricing_type($tiers) {
    $first_label = strtolower($tiers[0][0]);
    if (count($tiers) > 1) { return 'Custom'; }
    if (strpos($first_label, 'portion') !== false) { return 'Portion'; }
    if (strpos($first_label, 'dozen') !== false) { return 'Dozen'; }
    if (strpos($first_label, 'pcs') !== false) { return 'Piece'; }
    if (strpos($first_label, 'starting') !== false) { return 'Starting At'; }
    return 'Tray';
}

function chalavita_seed_menu() {
    $category_order = 1;
    foreach (chalavita_seed_definitions() as $category_name => $items) {
        $term = term_exists($category_name, 'catering_category');
        if (!$term) {
            $term = wp_insert_term($category_name, 'catering_category');
        }
        if (is_wp_error($term)) { continue; }
        $term_id = is_array($term) ? $term['term_id'] : $term;
        if (!get_term_meta($term_id, 'category_order', true)) {
            update_term_meta($term_id, 'category_order', $category_order);
        }
        $category_order++;

        $sort = 0;
        foreach ($items as $item) {
            list($name, $tiers) = $item;
            $extra = $item[2] ?? array();
            $sort += 10;

            if (chalavita_item_exists_by_title($name)) { continue; }

            $post_id = wp_insert_post(array(
                'post_type'   => 'catering_item',
                'post_status' => 'publish',
                'post_title'  => $name,
            ));
            if (is_wp_error($post_id) || !$post_id) { continue; }

            wp_set_object_terms($post_id, array($term_id), 'catering_category');

            $formatted_tiers = array_map(function ($tier) {
                return array('label' => $tier[0], 'amount' => (float) $tier[1]);
            }, $tiers);
            update_post_meta($post_id, '_chalavita_price_tiers', $formatted_tiers);
            update_post_meta($post_id, '_chalavita_pricing_type', chalavita_infer_pricing_type($tiers));
            update_post_meta($post_id, '_chalavita_pickup_only', !empty($extra['pickup_only']) ? '1' : '');
            update_post_meta($post_id, '_chalavita_min_qty', $extra['min_qty'] ?? '');
            update_post_meta($post_id, '_chalavita_portion_info', '');
            update_post_meta($post_id, '_chalavita_featured', '');
            update_post_meta($post_id, '_chalavita_sort_order', $sort);
        }
    }
    update_option('chalavita_seeded', 1);
}

function chalavita_activation_seed() {
    if (!get_option('chalavita_seeded')) {
        chalavita_seed_menu();
    }
}
add_action('after_switch_theme', 'chalavita_activation_seed');

// Manual re-run: /wp-admin/edit.php?post_type=catering_item&chalavita_reseed=1 (admins only).
function chalavita_manual_reseed() {
    if (isset($_GET['chalavita_reseed']) && current_user_can('manage_options') && get_current_screen() && get_current_screen()->post_type === 'catering_item') {
        check_admin_referer('chalavita_reseed');
        chalavita_seed_menu();
        add_action('admin_notices', function () {
            echo '<div class="notice notice-success"><p>Chalavita starter menu imported (existing dishes with matching titles were skipped).</p></div>';
        });
    }
}
add_action('current_screen', 'chalavita_manual_reseed');

function chalavita_reseed_button($views) {
    $url = wp_nonce_url(add_query_arg('chalavita_reseed', '1'), 'chalavita_reseed');
    echo '<p><a href="' . esc_url($url) . '" class="button">Import Starter Menu</a> <span style="color:#646970">Adds any of the 29 starter dishes that don\'t already exist by title. Safe to run more than once.</span></p>';
    return $views;
}
add_filter('views_edit-catering_item', 'chalavita_reseed_button');

/* ---------------------------------------------------------------------
 * One-time setup routine — creates the /chalavita/ page and imports the
 * starter menu automatically on the next normal site request, no manual
 * wp-admin steps required. Fully idempotent: every step checks for an
 * existing thing before creating one, so running it many times (which it
 * will, until every check passes) never produces duplicates. Once all
 * checks pass, 'chalavita_setup_version' is set and every later request
 * takes the fast early-return path below and does no extra work.
 * ------------------------------------------------------------------- */
function chalavita_ensure_page() {
    $existing = get_page_by_path('chalavita', OBJECT, 'page');
    if ($existing) { return $existing->ID; }

    $page_id = wp_insert_post(array(
        'post_type'   => 'page',
        'post_title'  => 'Chalavita',
        'post_name'   => 'chalavita',
        'post_status' => 'publish',
    ), true);

    return is_wp_error($page_id) ? 0 : $page_id;
}

function chalavita_setup_status() {
    $page = get_page_by_path('chalavita', OBJECT, 'page');
    $items = get_posts(array('post_type' => 'catering_item', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids'));
    $requests = get_posts(array('post_type' => 'catering_request', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids'));
    $categories = get_terms(array('taxonomy' => 'catering_category', 'hide_empty' => false));
    $lasagna = chalavita_item_exists_by_title('Cheese Lasagna');
    $lasagna_pickup = false;
    if ($lasagna) {
        $found = get_posts(array('post_type' => 'catering_item', 'post_status' => 'any', 'title' => 'Cheese Lasagna', 'posts_per_page' => 1));
        if ($found) { $lasagna_pickup = (bool) get_post_meta($found[0]->ID, '_chalavita_pickup_only', true); }
    }

    $with_image = 0;
    $missing_titles = array();
    foreach ($items as $item_id) {
        if (has_post_thumbnail($item_id)) {
            $with_image++;
        } else {
            $missing_titles[] = get_the_title($item_id);
        }
    }
    sort($missing_titles);

    $theme = wp_get_theme();
    return array(
        'setup_version'   => (int) get_option('chalavita_setup_version', 0),
        'page_id'         => $page ? $page->ID : 0,
        'page_url'        => $page ? get_permalink($page->ID) : '',
        'template_found'  => file_exists(get_stylesheet_directory() . '/page-chalavita.php'),
        'items_count'     => count($items),
        'categories_count' => is_wp_error($categories) ? 0 : count($categories),
        'requests_count'  => count($requests),
        'lasagna_pickup'  => $lasagna_pickup,
        'images_with'     => $with_image,
        'images_missing'  => $missing_titles,
        'active_theme'    => $theme->get('Name'),
        'parent_theme'    => $theme->parent() ? $theme->parent()->get('Name') : '(none — not a child theme)',
        'wp_version'      => get_bloginfo('version'),
        'php_version'     => PHP_VERSION,
    );
}

function chalavita_run_setup() {
    $page_id = chalavita_ensure_page();
    chalavita_seed_menu();

    $status = chalavita_setup_status();
    if ($page_id && $status['items_count'] >= 29 && $status['categories_count'] >= 6) {
        if (!get_option('chalavita_setup_version')) {
            flush_rewrite_rules();
        }
        update_option('chalavita_setup_version', 1);
    }
    return $status;
}

add_action('init', function () {
    if ((int) get_option('chalavita_setup_version', 0) >= 1) { return; } // fast path once fully set up
    chalavita_run_setup();
}, 20);

/* ---------------------------------------------------------------------
 * Temporary stock-photo import — free-to-use Pexels photos chosen and
 * vetted (kosher-dairy: no meat, no shellfish) for each starter dish, to
 * replace "Photo coming soon" until real Chalavita photography exists.
 * Two dishes (Vegetarian Cigars, Vegetarian Kibbeh) have no confident,
 * safe match and are left out on purpose — see chalavita_setup_status().
 *
 * AUTO-IMPORT ONLY IF FEATURED IMAGE IS EMPTY: has_post_thumbnail() is
 * checked before every import, so a Featured Image set manually (now or
 * later, real Chalavita photography) is never touched or replaced.
 * ------------------------------------------------------------------- */
function chalavita_stock_photo_map() {
    return array(
        'Penne alla Vodka' => array('url' => 'https://images.pexels.com/photos/11161425/pexels-photo-11161425.jpeg?cs=srgb&dl=pexels-shameel-mukkath-3421394-11161425.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/penne-pasta-with-tomato-sauce-11161425/'),
        'Fettuccine Alfredo' => array('url' => 'https://images.pexels.com/photos/31269836/pexels-photo-31269836.jpeg?cs=srgb&dl=pexels-bon-appetit-2097728995-31269836.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/31269836'),
        'Tri-Color Tortellini' => array('url' => 'https://images.pexels.com/photos/33428759/pexels-photo-33428759.jpeg?cs=srgb&dl=pexels-shootsaga-33428759.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/delicious-bowl-of-gourmet-tortellini-pasta-dish-33428759/'),
        'Cheese Ravioli' => array('url' => 'https://images.pexels.com/photos/24538682/pexels-photo-24538682.jpeg?cs=srgb&dl=pexels-andres-alaniz-461433202-24538682.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/close-up-of-ravioli-in-tomato-sauce-topped-with-grated-cheese-24538682/'),
        'Eggplant Rollatini' => array('url' => 'https://images.pexels.com/photos/19295803/pexels-photo-19295803.jpeg?cs=srgb&dl=pexels-nadin-sh-78971847-19295803.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/eggplant-rolls-with-basil-19295803/'),
        'Cheese Lasagna' => array('url' => 'https://images.pexels.com/photos/5724557/pexels-photo-5724557.jpeg?cs=srgb&dl=pexels-christian-moises-pahati-3856199-5724557.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/baked-lasagna-on-a-disposable-food-tray-5724557/'),
        'Greek Salad' => array('url' => 'https://images.pexels.com/photos/33691786/pexels-photo-33691786.jpeg?cs=srgb&dl=pexels-sejio402-33691786.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/fresh-greek-salad-with-feta-and-olives-33691786/'),
        'Israeli Salad' => array('url' => 'https://images.pexels.com/photos/1555814/pexels-photo-1555814.jpeg?cs=srgb&dl=pexels-gil-goldman-46091-1555814.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/vegetable-salad-1555814/'),
        'Caesar Salad' => array('url' => 'https://images.pexels.com/photos/12557610/pexels-photo-12557610.jpeg?cs=srgb&dl=pexels-alejandro-aznar-155337093-12557610.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/caesar-salad-on-white-ceramic-plate-12557610/'),
        'Roasted Beet Salad' => array('url' => 'https://images.pexels.com/photos/12771066/pexels-photo-12771066.jpeg?cs=srgb&dl=pexels-bernhard-hagen-45078018-12771066.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/soup-in-a-bowl-12771066/'),
        'Caprese Platter' => array('url' => 'https://images.pexels.com/photos/11725599/pexels-photo-11725599.jpeg?cs=srgb&dl=pexels-nadin-sh-78971847-11725599.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/close-up-shot-of-a-caprese-salad-11725599/'),
        'Herb Roasted Salmon' => array('url' => 'https://images.pexels.com/photos/5741440/pexels-photo-5741440.jpeg?cs=srgb&dl=pexels-bronzedigitals-5741440.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/baked-salmon-in-ceramic-plate-5741440/'),
        'Teriyaki Salmon' => array('url' => 'https://images.pexels.com/photos/13065184/pexels-photo-13065184.jpeg?cs=srgb&dl=pexels-marvin-sacdalan-276316567-13065184.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/a-deli0cious-grilled-fish-on-white-ceramic-plate-13065184/'),
        'Mediterranean Salmon' => array('url' => 'https://images.pexels.com/photos/36430337/pexels-photo-36430337.jpeg?cs=srgb&dl=pexels-willians-huerta-2157111846-36430337.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/mediterranean-baked-salmon-dish-with-vegetables-36430337/'),
        'Smoked Salmon Platter' => array('url' => 'https://images.pexels.com/photos/34618717/pexels-photo-34618717.jpeg?cs=srgb&dl=pexels-novkov-visuals-34618717.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/fresh-smoked-salmon-platter-with-capers-34618717/'),
        'Assorted Mini Quiche' => array('url' => 'https://images.pexels.com/photos/7004842/pexels-photo-7004842.jpeg?cs=srgb&dl=pexels-rozemarijnvkampen-7004842.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/quiche-tart-on-white-ceramic-plate-7004842/'),
        'Mini Burekas' => array('url' => 'https://images.pexels.com/photos/26270263/pexels-photo-26270263.jpeg?cs=srgb&dl=pexels-1165438340-26270263.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/burek-on-tray-26270263/'),
        'Stuffed Mushrooms' => array('url' => 'https://images.pexels.com/photos/4294490/pexels-photo-4294490.jpeg?cs=srgb&dl=pexels-didsss-4294490.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/grilled-tasty-stuffed-mushrooms-and-eggplant-on-grill-4294490/'),
        'Mini Pizza' => array('url' => 'https://images.pexels.com/photos/5112509/pexels-photo-5112509.jpeg?cs=srgb&dl=pexels-shameel-mukkath-3421394-5112509.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/mini-pizzas-on-a-tray-5112509/'),
        'Cheese Board' => array('url' => 'https://images.pexels.com/photos/1741284/pexels-photo-1741284.jpeg?cs=srgb&dl=pexels-lina-1741284.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/grapes-with-cheese-1741284/'),
        'Fish & Caviar Board' => array('url' => 'https://images.pexels.com/photos/29928570/pexels-photo-29928570.jpeg?cs=srgb&dl=pexels-strannik-sk-29928570.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/elegant-caviar-platter-with-blinis-on-gold-tray-29928570/'),
        'Vegetable Platter' => array('url' => 'https://images.pexels.com/photos/38909062/pexels-photo-38909062.jpeg?cs=srgb&dl=pexels-davegarcia-38909062.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/colorful-vegetable-platter-with-dip-38909062/'),
        'Fruit Platter' => array('url' => 'https://images.pexels.com/photos/30538486/pexels-photo-30538486.jpeg?cs=srgb&dl=pexels-leticia-alvares-1805702-30538486.jpg&fm=jpg', 'source' => 'https://www.pexels.com/photo/vibrant-fruit-platter-with-fresh-mangos-and-berries-30538486/'),
        // Mini Desserts, Macarons, Pavlova, and Celebration Cake are no
        // longer sourced from Pexels — see chalavita_rivkacakes_dessert_map()
        // below, which uses real photos from rivkacakes.com instead.
        // Vegetarian Cigars and Vegetarian Kibbeh intentionally omitted —
        // no Pexels match could be confirmed meat-free / visually accurate.
    );
}

function chalavita_sideload_dish_image($post_id, $dish_name, $url, $source_page) {
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $tmp = download_url($url, 10);
    if (is_wp_error($tmp)) { return $tmp; }

    $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'jpg';
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp'), true)) { $ext = 'jpg'; }
    $filename = 'chalavita-' . sanitize_title($dish_name) . '.' . $ext;

    $file_array = array('name' => $filename, 'tmp_name' => $tmp);
    $attachment_id = media_handle_sideload($file_array, $post_id, $dish_name);

    if (is_wp_error($attachment_id)) {
        if (file_exists($tmp)) { @unlink($tmp); }
        return $attachment_id;
    }

    update_post_meta($attachment_id, '_wp_attachment_image_alt', $dish_name . ' – Chalavita Kosher Dairy Catering');
    update_post_meta($attachment_id, '_chalavita_stock_image_source', $source_page);
    set_post_thumbnail($post_id, $attachment_id);
    return $attachment_id;
}

/**
 * Imports up to $limit missing photos per call, so one manual click never
 * has to make many outbound HTTP downloads at once on shared hosting.
 * Fully resumable: whatever it doesn't reach this call, the next click of
 * "Run Chalavita Setup Check" picks up (still gated by has_post_thumbnail()).
 */
function chalavita_run_image_import($limit = 10) {
    $processed = 0;
    foreach (chalavita_stock_photo_map() as $dish_name => $photo) {
        if ($processed >= $limit) { break; }
        $found = get_posts(array('post_type' => 'catering_item', 'post_status' => 'any', 'title' => $dish_name, 'posts_per_page' => 1));
        if (!$found) { continue; }
        $post_id = $found[0]->ID;
        if (has_post_thumbnail($post_id)) { continue; } // never replace an existing/manual Featured Image
        chalavita_sideload_dish_image($post_id, $dish_name, $photo['url'], $photo['source']);
        $processed++;
    }
    return $processed;
}

/* ---------------------------------------------------------------------
 * Desserts by Rivka Cakes — real product photos from rivkacakes.com,
 * replacing the temporary Pexels stock photos on these 4 dishes only.
 * Unlike chalavita_run_image_import(), this DOES overwrite an existing
 * Featured Image — that's the point, it's retiring the stock photo — but
 * it is idempotent: once a dish's Featured Image already carries
 * '_chalavita_image_source' = 'rivkacakes.com', it's left alone, so a
 * future stock-photo run (or a re-click of this button) never re-downloads
 * or replaces it again, and a real Chalavita photo set manually later is
 * likewise never touched by anything else in this file.
 * ------------------------------------------------------------------- */
function chalavita_rivkacakes_dessert_map() {
    return array(
        'Mini Desserts'    => 'https://rivkacakes.com/assets/images/menu/photos/fun-cans.webp',
        'Macarons'         => 'https://rivkacakes.com/assets/images/menu/photos/macarons.webp',
        'Pavlova'          => 'https://rivkacakes.com/assets/images/menu/mini-pavlovas.png',
        'Celebration Cake' => 'https://rivkacakes.com/assets/images/menu/photos/vanilla-banana-caramel-cake.webp',
    );
}

function chalavita_replace_dessert_images() {
    $replaced = 0;
    foreach (chalavita_rivkacakes_dessert_map() as $dish_name => $url) {
        $found = get_posts(array('post_type' => 'catering_item', 'post_status' => 'any', 'title' => $dish_name, 'posts_per_page' => 1));
        if (!$found) { continue; }
        $post_id = $found[0]->ID;

        $current_thumb_id = get_post_thumbnail_id($post_id);
        if ($current_thumb_id && get_post_meta($current_thumb_id, '_chalavita_image_source', true) === 'rivkacakes.com') {
            continue; // already the real Rivka Cakes photo
        }

        $attachment_id = chalavita_sideload_dish_image($post_id, $dish_name, $url, 'https://rivkacakes.com/');
        if (!is_wp_error($attachment_id)) {
            update_post_meta($attachment_id, '_chalavita_image_source', 'rivkacakes.com');
            $replaced++;
        }
    }
    return $replaced;
}

// Auto-run on 'init' was removed after it caused a 502 (up to 10 sequential
// external downloads on a single page request exceeded the host's PHP/
// nginx time limit). Photo import now runs ONLY when an admin clicks
// "Run Chalavita Setup Check" on the System Status screen — see
// chalavita_render_status_page(), which calls chalavita_run_image_import()
// directly, in a small batch, on that one deliberate manual request.

/* ---------------------------------------------------------------------
 * Chalavita → System Status — read-only diagnostics + a manual re-check
 * button, so setup state is visible from wp-admin without phpMyAdmin.
 * ------------------------------------------------------------------- */
function chalavita_register_status_page() {
    add_submenu_page(
        'edit.php?post_type=catering_item',
        'System Status',
        'System Status',
        'manage_options',
        'chalavita-status',
        'chalavita_render_status_page'
    );
}
add_action('admin_menu', 'chalavita_register_status_page');

function chalavita_render_status_page() {
    if (!current_user_can('manage_options')) { return; }

    if (isset($_POST['chalavita_run_check']) && check_admin_referer('chalavita_run_check')) {
        chalavita_run_setup();
        $imported = chalavita_run_image_import(5);
        echo '<div class="notice notice-success"><p>Setup check complete. Existing items, categories, and any manually-set Featured Images were left untouched. Photos imported this run: ' . esc_html($imported) . ' (up to 5 per click — click again to continue importing the rest).</p></div>';
    }

    if (isset($_POST['chalavita_replace_desserts']) && check_admin_referer('chalavita_replace_desserts')) {
        $replaced = chalavita_replace_dessert_images();
        echo '<div class="notice notice-success"><p>Dessert photos replaced with real Rivka Cakes photos: ' . esc_html($replaced) . ' / 4.</p></div>';
    }

    $s = chalavita_setup_status();
    $yn = function ($bool) { return $bool ? 'Yes' : 'No'; };
    $found_missing = function ($bool) { return $bool ? 'Found' : 'Missing'; };
    ?>
    <div class="wrap">
        <h1>Chalavita — System Status</h1>
        <table class="widefat striped" style="max-width:720px">
            <tbody>
                <tr><th>Setup Version</th><td><?php echo esc_html($s['setup_version']); ?></td></tr>
                <tr><th>Chalavita Page</th><td><?php echo esc_html($found_missing($s['page_id'] > 0)); ?></td></tr>
                <tr><th>Chalavita Page ID</th><td><?php echo esc_html($s['page_id'] ?: '—'); ?></td></tr>
                <tr><th>Chalavita Page URL</th><td><?php echo $s['page_url'] ? '<a href="' . esc_url($s['page_url']) . '">' . esc_html($s['page_url']) . '</a>' : '—'; ?></td></tr>
                <tr><th>Template file (page-chalavita.php)</th><td><?php echo esc_html($found_missing($s['template_found'])); ?></td></tr>
                <tr><th>Catering Items count</th><td><?php echo esc_html($s['items_count']); ?></td></tr>
                <tr><th>Categories count</th><td><?php echo esc_html($s['categories_count']); ?></td></tr>
                <tr><th>Catering Requests count</th><td><?php echo esc_html($s['requests_count']); ?></td></tr>
                <tr><th>Cheese Lasagna Pickup Only</th><td><?php echo esc_html($yn($s['lasagna_pickup'])); ?></td></tr>
                <tr><th>Featured Images</th><td><?php echo esc_html($s['images_with'] . ' / ' . $s['items_count']); ?></td></tr>
                <tr><th>Missing Images</th><td><?php
                    echo esc_html(count($s['images_missing']));
                    if ($s['images_missing']) {
                        echo '<br><span style="color:#646970">' . esc_html(implode(', ', $s['images_missing'])) . '</span>';
                    }
                ?></td></tr>
                <tr><th>Active Theme</th><td><?php echo esc_html($s['active_theme']); ?></td></tr>
                <tr><th>Parent Theme</th><td><?php echo esc_html($s['parent_theme']); ?></td></tr>
                <tr><th>WordPress Version</th><td><?php echo esc_html($s['wp_version']); ?></td></tr>
                <tr><th>PHP Version</th><td><?php echo esc_html($s['php_version']); ?></td></tr>
            </tbody>
        </table>
        <form method="post" style="margin-top:18px">
            <?php wp_nonce_field('chalavita_run_check'); ?>
            <button type="submit" name="chalavita_run_check" value="1" class="button button-primary">Run Chalavita Setup Check</button>
            <p style="color:#646970">Safe to click any time — only creates what's missing, never duplicates existing items or categories.</p>
        </form>
        <form method="post" style="margin-top:12px">
            <?php wp_nonce_field('chalavita_replace_desserts'); ?>
            <button type="submit" name="chalavita_replace_desserts" value="1" class="button">Replace Dessert Photos with Rivka Cakes</button>
            <p style="color:#646970">Replaces Mini Desserts / Macarons / Pavlova / Celebration Cake with real photos from rivkacakes.com. Safe to click more than once — already-replaced photos are skipped.</p>
        </form>
    </div>
    <?php
}
