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
 * @return string Name of the current site's subscription table.
 */
function infolettre_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'infolettre';
}