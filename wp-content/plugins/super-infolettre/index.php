<?php
/*
 * Plugin Name: Super Infolettre
 * Description: Gestion des inscriptions à une infolettre.
 */

/**
 * Prepare subscription storage and default options on activation.
 *
 * @return void
 */
function infolettre_install() {
    global $wpdb;

    $table_name = infolettre_table_name();
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        email varchar(254) NOT NULL,
        time datetime NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    add_option('infolettre_title', 'Les bonnes nouvelles commencent ici.');
    add_option('infolettre_background', '#193D36');
    add_option('infolettre_color', '#F8F3E9');
}
register_activation_hook(__FILE__, 'infolettre_install');

/**
 * Load the plugin stylesheet.
 *
 * @return void
 */
function infolettre_styles() {
    wp_enqueue_style(
        'infolettre',
        plugin_dir_url(__FILE__) . 'style.css'
    );
}
add_action('wp_enqueue_scripts', 'infolettre_styles');

/**
 * Display the subscription form.
 *
 * @return void
 */
function infolettre_display() {
  $title = get_option('infolettre_title');
  $background = sanitize_hex_color(get_option('infolettre_background')) ?: '#193D36';
  $color = sanitize_hex_color(get_option('infolettre_color')) ?: '#F8F3E9';
  $action_url = admin_url('admin-post.php');
  ?>

  <section class="infolettre"
    style="background-color: <?php echo esc_attr($background); ?>;
            color: <?php echo esc_attr($color); ?>;">

    <div class="infolettre-container">

      <span class="infolettre-icon" aria-hidden="true">✉</span>

      <p class="infolettre-subtitle">
        · Restons en contact ·
      </p>

      <h2><?php echo esc_html($title); ?></h2>

      <p class="infolettre-description">
        Découvrez nos nouveautés avant tout le monde.
      </p>

      <form method="post" action="<?php echo esc_url($action_url); ?>">

        <input type="hidden" name="action" value="infolettre_subscribe">

        <?php wp_nonce_field('infolettre_subscribe', 'infolettre_nonce'); ?>

        <div class="infolettre-fields">
          <label>
            Votre nom
            <input
                type="text"
                name="infolettre_name"
                placeholder="Jean Tremblay"
                autocomplete="name"
                maxlength="255"
                required
            >
          </label>

          <label>
            Votre adresse courriel
            <input
                type="email"
                name="infolettre_email"
                placeholder="jean@exemple.ca"
                autocomplete="email"
                maxlength="254"
                required
            >
          </label>
        </div>

        <button type="submit">
          S'abonner à l'infolettre
        </button>

      </form>
    </div>
  </section>

  <?php
}
add_action('wp_footer', 'infolettre_display');

/**
 * @return string Name of the current site's subscription table.
 */
function infolettre_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'infolettre';
}