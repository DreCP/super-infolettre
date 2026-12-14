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

  infolettre_default_options();
}
register_activation_hook(__FILE__, 'infolettre_install');

/**
 * Create the default plugin options.
 *
 * @return void
 */
function infolettre_default_options() {
  add_option('infolettre_title', 'Les bonnes nouvelles commencent ici.');
  add_option('infolettre_background', '#193D36');
  add_option('infolettre_color', '#F8F3E9');
}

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
 * Handle form submission.
 *
 * @return never
 */
function infolettre_handle_post() {
  $raw_nonce = wp_unslash($_POST['infolettre_nonce'] ?? '');
  $nonce = sanitize_text_field($raw_nonce);

  $raw_name = wp_unslash($_POST['infolettre_name'] ?? '');
  $name = sanitize_text_field($raw_name);

  $email = wp_unslash($_POST['infolettre_email'] ?? '');
  $is_email_valid = is_string($email) && is_email($email);

  $was_saved = false;

  if (
    wp_verify_nonce($nonce, 'infolettre_subscribe')
    && $is_email_valid
    && $name !== ''
  ) {
    $was_saved = infolettre_save_subscription($name, $email);
  }

  $status = $was_saved ? 'sent' : 'error';
  $form_url = wp_get_referer() ?: home_url('/');
  $redirect_url = add_query_arg('infolettre_status', $status, $form_url);

  wp_safe_redirect($redirect_url, 303);
  exit();
}
add_action('admin_post_infolettre_subscribe', 'infolettre_handle_post');
add_action('admin_post_nopriv_infolettre_subscribe', 'infolettre_handle_post');

/**
 * Store a subscription with its registration time.
 *
 * @param string $name Sanitized subscriber name.
 * @param string $email Validated email address.
 * @return bool Whether the subscription was saved.
 */
function infolettre_save_subscription($name, $email) {
  global $wpdb;

  $table_name = infolettre_table_name();

  $row = [
      'name' => $name,
      'email' => $email,
      'time' => current_time('mysql'),
  ];

  $result = $wpdb->insert($table_name, $row);

  return $result !== false;
}

/**
 * Display the subscription form.
 *
 * @return void
 */
function infolettre_display() {
  $raw_status = wp_unslash($_GET['infolettre_status'] ?? '');
  $status = sanitize_key($raw_status);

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

      <?php if ($status === 'sent') { ?>
        <p class="infolettre-success">
          Merci! Vous êtes inscrit!
        </p>
      <?php } elseif ($status === 'error') { ?>
        <p class="infolettre-error">
          Votre inscription n'a pas pu être enregistrée.
          Veuillez réessayer.
        </p>
      <?php } ?>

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
 * Delete stored subscriptions and settings when the plugin is uninstalled.
 *
 * @return void
 */
function infolettre_uninstall() {
  global $wpdb;

  $table_name = infolettre_table_name();
  $wpdb->query("DROP TABLE IF EXISTS $table_name");

  delete_option('infolettre_title');
  delete_option('infolettre_background');
  delete_option('infolettre_color');
}
register_uninstall_hook(__FILE__, 'infolettre_uninstall');

/**
 * @return string Name of the current site's subscription table.
 */
function infolettre_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'infolettre';
}

/**
 * Add the newsletter page to the WordPress Tools menu.
 *
 * @return void
 */
function infolettre_menu() {
  add_management_page(
      'Super Infolettre',
      'Super Infolettre',
      'manage_options',
      'infolettre',
      'infolettre_page',
  );
}
add_action('admin_menu', 'infolettre_menu');

/**
 * Register the newsletter settings.
 *
 * @return void
 */
function infolettre_settings() {
  register_setting('infolettre', 'infolettre_title', [
      'sanitize_callback' => 'sanitize_text_field',
  ]);
  register_setting('infolettre', 'infolettre_background', [
      'sanitize_callback' => 'sanitize_hex_color',
  ]);
  register_setting('infolettre', 'infolettre_color', [
      'sanitize_callback' => 'sanitize_hex_color',
  ]);
}
add_action('admin_init', 'infolettre_settings');

/**
 * Get all newsletter subscriptions.
 *
 * @return stdClass[] Subscriptions with name, email, and time properties.
 */
function infolettre_get_subscriptions() {
  global $wpdb;

  $table_name = infolettre_table_name();
  return $wpdb->get_results("SELECT name, email, time
      FROM $table_name
      ORDER BY time DESC, id DESC");
}

/**
 * Display the newsletter administration page.
 *
 * @return void
 */
function infolettre_page() {
  if (!current_user_can('manage_options')) {
    return;
  }

  $subscriptions = infolettre_get_subscriptions();
  ?>
  <div class="wrap">
    <h1>Super Infolettre</h1>

    <h2>Inscriptions</h2>
    <table class="widefat striped">
      <thead>
        <tr>
          <th scope="col">Nom</th>
          <th scope="col">Courriel</th>
          <th scope="col">Date d'inscription</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subscriptions)) { ?>
          <tr>
            <td colspan="3">Aucune inscription pour le moment.</td>
          </tr>
        <?php } else { ?>
          <?php foreach ($subscriptions as $subscription) { ?>
            <tr>
              <td><?php echo esc_html($subscription->name); ?></td>
              <td><?php echo esc_html($subscription->email); ?></td>
              <td><?php echo esc_html($subscription->time); ?></td>
            </tr>
          <?php } ?>
        <?php } ?>
      </tbody>
    </table>

    <?php infolettre_settings_form(); ?>
  </div>
  <?php
}

/**
 * Display the newsletter settings form.
 *
 * @return void
 */
function infolettre_settings_form() {
  $title = get_option('infolettre_title');
  $background = sanitize_hex_color(get_option('infolettre_background')) ?: '#193D36';
  $color = sanitize_hex_color(get_option('infolettre_color')) ?: '#F8F3E9';
  ?>

  <h2>Options</h2>

  <p>Personnalisez l'apparence de votre formulaire d'inscription.</p>

  <form method="post" action="options.php">
    <?php settings_fields('infolettre'); ?>

    <table class="form-table" role="presentation">
      <tr>
        <th scope="row">
          <label for="infolettre_title">Titre du formulaire</label>
        </th>
        <td>
          <input
              type="text"
              id="infolettre_title"
              name="infolettre_title"
              class="regular-text"
              value="<?php echo esc_attr($title); ?>"
              required
          >
        </td>
      </tr>

      <tr>
        <th scope="row">
          <label for="infolettre_background">Couleur de fond</label>
        </th>
        <td>
          <input
              type="color"
              id="infolettre_background"
              name="infolettre_background"
              value="<?php echo esc_attr($background); ?>"
          >
        </td>
      </tr>

      <tr>
        <th scope="row">
          <label for="infolettre_color">Couleur du texte</label>
        </th>
        <td>
          <input
              type="color"
              id="infolettre_color"
              name="infolettre_color"
              value="<?php echo esc_attr($color); ?>"
          >
        </td>
      </tr>
    </table>

    <?php submit_button('Enregistrer les modifications'); ?>
  </form>
  <?php
}