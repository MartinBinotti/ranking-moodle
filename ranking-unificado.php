<?php
/*
Plugin Name: Rankings de alumnos unificados
Description: Muestra los rankings de alumnos basados en puntajes totales (profesor, Level Up XP, y cuestionarios) y sus divisiones por aula y grupo.
Version: 2.0.0
Author: Martin Augusto Binotti
*/

defined('ABSPATH') || die;

require_once plugin_dir_path(__FILE__) . 'db-connection.php';

// Incluir los archivos de rankings
require_once plugin_dir_path(__FILE__) . 'includes/ranking-moodle-total.php';
require_once plugin_dir_path(__FILE__) . 'includes/ranking-moodle-videos.php';
require_once plugin_dir_path(__FILE__) . 'includes/ranking-moodle-planes.php';
require_once plugin_dir_path(__FILE__) . 'includes/ranking-moodle-aulas.php';

// Agregar CSS personalizado
function ranking_alumnos_agregar_css() {
  wp_enqueue_style('ranking-styles', plugin_dir_url(__FILE__) . 'assets/css/ranking-styles.css');
}
add_action('wp_enqueue_scripts', 'ranking_alumnos_agregar_css');

