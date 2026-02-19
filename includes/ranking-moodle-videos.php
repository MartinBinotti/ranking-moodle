<?php

defined('ABSPATH') || die;

// Función para obtener los datos de los usuarios y generar la tabla de ranking
function obtener_usuarios_ranking() {
    global $moodle_db;

    try {
        // Construir consulta SQL base
        $query = "
            SELECT DISTINCT 
                u.id AS user_id, 
                u.firstname, 
                u.lastname, 
                COALESCE(v.scoreTeacher, 0) AS puntaje
            FROM mdl_user u
            JOIN mdl_role_assignments ra ON u.id = ra.userid
            JOIN mdl_role r ON ra.roleid = r.id
            LEFT JOIN mdl_groups_members gm ON u.id = gm.userid
            LEFT JOIN mdl_groups g ON gm.groupid = g.id
            LEFT JOIN mdl_video v ON u.id = v.userID
            WHERE r.shortname = 'student'
        ";

        // Ejecutar consulta
        $usuarios = $moodle_db->get_results($query);

        // Procesar resultados
        $ranking = [];
        foreach ($usuarios as $usuario) {
            $ranking[] = [
                'user_id' => $usuario->user_id,
                'nombre_completo' => esc_html($usuario->firstname . ' ' . $usuario->lastname),
                'puntaje' => $usuario->puntaje,
            ];
        }

        // Ordenar por puntaje
        usort($ranking, fn($a, $b) => $b['puntaje'] - $a['puntaje']);
        return $ranking;

    } catch (Exception $e) {
        error_log("Error al obtener ranking: " . $e->getMessage());
        return [];
    }
}

// Mostrar la tabla de ranking
function mostrar_ranking_usuarios() {
    $ranking = obtener_usuarios_ranking();

    if (empty($ranking)) {
        return '<p>No se encontraron estudiantes matriculados en el curso.</p>';
    }

    $output = '<div class="custom-table-responsive"><table class="custom-table">';
    $output .= '<thead><tr>';
    $output .= '<th>Posición</th><th>Nombre Completo</th><th>Puntos</th>';
    $output .= '</tr></thead><tbody>';

    $posicion = 1;
    foreach ($ranking as $item) {
        $clase_medalla = '';
        $ruta_medalla = '';
        $clase_numero = '';

        // Asignar ruta y clase según la posición
        if ($posicion == 1) {
            $clase_medalla = 'medalla-oro';
            $clase_numero = 'numero-negro';
            $ruta_medalla = plugin_dir_url(__FILE__) . '../assets/images/medalla-oro.svg';
        } elseif ($posicion == 2) {
            $clase_medalla = 'medalla-plata';
            $clase_numero = 'numero-negro';
            $ruta_medalla = plugin_dir_url(__FILE__) . '../assets/images/medalla-plata.svg';
        } elseif ($posicion == 3) {
            $clase_medalla = 'medalla-bronce';
            $clase_numero = 'numero-negro';
            $ruta_medalla = plugin_dir_url(__FILE__) . '../assets/images/medalla-bronce.svg';
        } else {
            $clase_medalla = 'medalla-generica';
            $clase_numero = 'numero-blanco';
            $ruta_medalla = plugin_dir_url(__FILE__) . '../assets/images/medalla-generica.svg';
        }

        // Generar HTML de la medalla con número
        $medalla = '<div class="medalla ' . esc_attr($clase_medalla) . '" style="background-image: url(' . esc_url($ruta_medalla) . ');">';
        $medalla .= '<span class="numero-medalla ' . esc_attr($clase_numero) . '">' . $posicion . '</span>';
        $medalla .= '</div>';

        $output .= '<tr>';
        $output .= '<td>' . $medalla . '</td>';
        $output .= '<td style="vertical-align: middle; text-align: center;">' . esc_html($item['nombre_completo']) . '</td>';
        $output .= '<td style="vertical-align: middle; text-align: center;">' . esc_html($item['puntaje']) . '</td>';
        $output .= '</tr>';
        $posicion++;
    }

    $output .= '</tbody></table></div>';

    return $output;
}

add_shortcode('mostrar_ranking_video', 'mostrar_ranking_usuarios');
