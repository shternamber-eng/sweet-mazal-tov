<?php
/**
 * Auto-applied by WordPress to a Page with the slug "chalavita" (/chalavita/),
 * the same convention the parent theme uses for menu.php etc.
 */
get_header(null, array('active' => 'chalavita', 'cta' => 'contact'));

$categories = chalavita_get_categories();
$sent  = isset($_GET['chalavita_sent']);
$error = isset($_GET['chalavita_error']) ? sanitize_text_field($_GET['chalavita_error']) : '';
$wa_number  = chalavita_site('chalavita_whatsapp_number');
$wa_display = chalavita_site('chalavita_whatsapp_display');
$contact_email = chalavita_site('chalavita_email');
?>
<section class="hero chalavita-hero">
  <div class="container">
    <div class="chalavita-brand-lockup">
      <p class="chalavita-brand-name">Chalavita</p>
      <p class="chalavita-brand-tagline">Kosher Dairy Catering</p>
      <p class="chalavita-brand-amore"><?php echo wp_kses_post(chalavita_site('chalavita_tagline')); ?></p>
    </div>
    <h1>Every table should feel special.</h1>
    <p class="lead">Elegant kosher dairy catering for celebrations, family gatherings, corporate events and community occasions throughout the Philadelphia area.</p>
    <div class="actions">
      <a class="cta" href="#menu">Explore the Menu</a>
      <a class="cta ghost" href="#build-event">Build Your Event</a>
    </div>
    <p class="chalavita-hero-contact">WhatsApp: <a href="https://api.whatsapp.com/send?phone=<?php echo esc_attr($wa_number); ?>"><?php echo esc_html($wa_display); ?></a> &middot; Email: <a href="mailto:<?php echo esc_attr($contact_email); ?>"><?php echo esc_html($contact_email); ?></a></p>
  </div>
</section>

<section class="section" id="menu" data-chalavita-menu>
  <div class="container">
    <?php if (!$categories || is_wp_error($categories)) : ?>
      <p class="menu-note">No menu categories yet. Add categories and dishes from <strong>Chalavita</strong> in the WordPress admin.</p>
    <?php endif; ?>

    <?php foreach ($categories as $category) :
        $items = chalavita_get_items($category->term_id);
        if (!$items) { continue; }
    ?>
      <div class="chalavita-category">
        <div class="chalavita-category-head">
          <h2><?php echo esc_html(mb_strtoupper($category->name)); ?></h2>
          <?php if ($category->name === 'Desserts by Rivka Cakes') : ?>
            <a class="chalavita-see-more" href="<?php echo esc_url(CHALAVITA_DESSERTS_URL); ?>" target="_blank" rel="noopener">See More Desserts &rarr;</a>
          <?php endif; ?>
        </div>
        <div class="chalavita-slider" data-slider>
          <?php foreach ($items as $item) :
              $tiers = chalavita_item_price_tiers($item->ID);
              $starting = $tiers ? $tiers[0] : array('label' => '', 'amount' => 0);
              $pickup_only = get_post_meta($item->ID, '_chalavita_pickup_only', true);
              $portion_info = get_post_meta($item->ID, '_chalavita_portion_info', true);
              $min_qty = get_post_meta($item->ID, '_chalavita_min_qty', true);
              $thumb = get_the_post_thumbnail_url($item->ID, 'medium_large');
          ?>
            <article class="chalavita-card"
              data-dish-id="<?php echo esc_attr($item->ID); ?>"
              data-dish-name="<?php echo esc_attr($item->post_title); ?>"
              data-dish-price="<?php echo esc_attr($starting['amount']); ?>"
              data-dish-price-label="<?php echo esc_attr(chalavita_item_starting_price_label($item->ID)); ?>">
              <div class="chalavita-card-photo">
                <?php if ($thumb) : ?>
                  <img src="<?php echo esc_url($thumb); ?>" alt="<?php echo esc_attr($item->post_title); ?>" loading="lazy" decoding="async">
                <?php else : ?>
                  <span class="chalavita-photo-placeholder">Photo coming soon</span>
                <?php endif; ?>
                <?php if ($pickup_only) : ?><span class="chalavita-badge">Pickup Only</span><?php endif; ?>
              </div>
              <div class="chalavita-card-body">
                <h3><?php echo esc_html($item->post_title); ?></h3>
                <?php if ($item->post_excerpt || $item->post_content) : ?>
                  <p><?php echo esc_html($item->post_excerpt ?: wp_strip_all_tags($item->post_content)); ?></p>
                <?php endif; ?>
                <?php if ($portion_info) : ?><p class="chalavita-portion"><?php echo esc_html($portion_info); ?></p><?php endif; ?>
                <div class="chalavita-tiers">
                  <?php foreach ($tiers as $tier) : ?>
                    <span><?php echo esc_html($tier['label']); ?> <strong>$<?php echo esc_html(number_format((float) $tier['amount'], fmod($tier['amount'], 1) === 0.0 ? 0 : 2)); ?></strong></span>
                  <?php endforeach; ?>
                </div>
                <?php if ($min_qty) : ?><p class="chalavita-min-qty"><?php echo esc_html($min_qty); ?></p><?php endif; ?>
                <button type="button" class="cta chalavita-add" data-chalavita-add>Add</button>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section cream" id="build-event">
  <div class="container">
    <div class="section-head">
      <span class="badge">Build Your Event</span>
      <h2>Put together your event estimate.</h2>
      <p class="lead">Choose your guest count, add dishes from the menu above, and review a starting total before you request a quote.</p>
    </div>

    <div class="chalavita-guests">
      <span>Guest count:</span>
      <?php foreach (array(20, 30, 50, 100) as $count) : ?>
        <button type="button" class="chalavita-guest-btn" data-guest-count="<?php echo esc_attr($count); ?>"><?php echo esc_html($count); ?></button>
      <?php endforeach; ?>
    </div>

    <div class="chalavita-drawer">
      <div class="chalavita-drawer-list" data-selected-list>
        <p class="chalavita-empty" data-empty-message>No dishes selected yet. Use "Add" on any dish above.</p>
      </div>
      <aside class="chalavita-drawer-summary">
        <p>Selected items: <strong data-selected-count>0</strong></p>
        <p>Guests: <strong data-guest-display>&mdash;</strong></p>
        <h3>Selected-item starting total</h3>
        <strong data-starting-total>$0</strong>
        <p class="chalavita-disclaimer">Starting totals reflect the minimum listed unit for each selected item. Final pricing depends on tray size, quantity, guest count, service level and delivery.</p>
        <a class="cta" href="#request" data-request-quote>Request a Quote</a>
      </aside>
    </div>
  </div>
</section>

<section class="section cream" id="kosher">
  <div class="container">
    <div class="section-head">
      <span class="badge">Kosher Certification</span>
      <h2>Chalav Yisroel &middot; Pas Yisroel</h2>
      <p class="lead">Certified Kosher &mdash; Chalav Yisroel / Pas Yisroel &mdash; by Community Kashrus of Greater Philadelphia (Keystone-K), under the supervision of Rabbi Yonah Gross, Kashrus Administrator. Certificate valid through December 31, 2026, and renewed annually. Certificate available upon request.</p>
    </div>
    <a class="chalavita-cert-card" href="<?php echo esc_url(smt_img('chalavita-kashrus-cert.jpg')); ?>" target="_blank" rel="noopener">
      <img src="<?php echo esc_url(smt_img('chalavita-kashrus-cert.jpg')); ?>" alt="Kashrus certification for Chalavita — Community Kashrus of Greater Philadelphia (Keystone-K), Rabbi Yonah Gross, valid through December 31, 2026" loading="lazy" decoding="async">
      <span>Issued by Community Kashrus of Greater Philadelphia &middot; tap to view full size</span>
    </a>
  </div>
</section>

<section class="section" id="request">
  <div class="container contact-grid">
    <div class="card">
      <div class="card-body">
        <h3>Contact Chalavita</h3>
        <p>WhatsApp: <?php echo esc_html($wa_display); ?><br>Email: <?php echo esc_html($contact_email); ?></p>
        <p>Kosher dairy catering for family celebrations, community events, corporate gatherings and special occasions in the Philadelphia area.</p>
      </div>
    </div>

    <form class="form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-event-request-form>
      <?php if ($sent) : ?><p class="form-note" style="color:#2a7a3d">Thank you — your request has been received. Chalavita will be in touch shortly.</p><?php endif; ?>
      <?php if ($error === 'missing_fields') : ?><p class="form-note">Please fill in your name, phone, and guest count.</p><?php endif; ?>
      <?php if ($error === 'security') : ?><p class="form-note">Your session expired — please try again.</p><?php endif; ?>

      <input type="hidden" name="action" value="chalavita_submit_request">
      <input type="hidden" name="chalavita_redirect" value="<?php echo esc_url(home_url('/chalavita/')); ?>">
      <?php wp_nonce_field('chalavita_submit_request', 'chalavita_request_nonce'); ?>
      <div style="position:absolute;left:-9999px" aria-hidden="true">
        <label>Leave this field blank<input type="text" name="chalavita_website" tabindex="-1" autocomplete="off"></label>
      </div>

      <label>Name<input name="chalavita_name" required></label>
      <label>Phone<input name="chalavita_phone" required></label>
      <label>Email<input name="chalavita_email" type="email"></label>
      <label>Event Date<input name="chalavita_event_date" placeholder="MM/DD/YYYY"></label>
      <label>Guest Count<input name="chalavita_guests" required data-guests-input></label>
      <label>Event Location<input name="chalavita_location"></label>
      <label>Selected Dishes<textarea name="chalavita_dishes" data-dishes-input readonly placeholder="Use Add on the menu above to list dishes here"></textarea></label>
      <label>Notes<textarea name="chalavita_notes" placeholder="Anything else Chalavita should know"></textarea></label>
      <button class="cta" style="width:100%" type="submit">Request a Quote</button>
    </form>
  </div>
</section>

<?php get_footer(); ?>
