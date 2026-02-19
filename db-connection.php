<?php
// Protegemos el archivo de accesos directos
defined('ABSPATH') || exit('Acceso denegado');

// Verificar si ya existe la conexión global
if (!isset($GLOBALS['moodle_db'])) {
    // Crear la conexión a la base de datos de Moodle usando las constantes de wp-config.php
    global $wpdb;
    $GLOBALS['moodle_db'] = new wpdb(MOODLE_DB_USER, MOODLE_DB_PASSWORD, MOODLE_DB_NAME, MOODLE_DB_HOST);

    // Verificar si la conexión fue exitosa
    if ($GLOBALS['moodle_db']->dbh === null) {
        error_log('Error al conectar a la base de datos de Moodle.');
        wp_die('No se pudo establecer conexión con la base de datos.');
    }
}

// Alias para facilitar el uso de la conexión
$moodle_db = $GLOBALS['moodle_db'];
