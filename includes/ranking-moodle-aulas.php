<?php

defined('ABSPATH') || exit;

// Función para obtener el aula automáticamente basado en el email del usuario autenticado
function obtener_aula_usuario_actual() {
    global $moodle_db;

    // Obtener el correo del usuario autenticado en WordPress
    $current_user = wp_get_current_user();
    if (!$current_user || empty($current_user->user_email)) {
        error_log("Error: No se pudo obtener el correo del usuario autenticado en WordPress.");
        return null;
    }

    $user_email = $current_user->user_email;

    // Buscar el aula asociada al correo en Moodle
    $aula = $moodle_db->get_var($moodle_db->prepare("
        SELECT g.idnumber
        FROM mdl_user u
        JOIN mdl_groups_members gm ON u.id = gm.userid
        JOIN mdl_groups g ON gm.groupid = g.id
        WHERE u.email = %s AND g.idnumber >= 123
        LIMIT 1
    ", $user_email));

    if (!$aula) {
        error_log("Error: No se encontró un aula asociada al correo {$user_email} en Moodle.");
        return null;
    }

    error_log("Éxito: Aula detectada automáticamente para {$user_email}: {$aula}");
    return intval($aula);
}

// Función para obtener el ranking de usuarios en un aula
function obtener_ranking_por_aula($aula_id) {
  global $moodle_db;

  try {
      // Consulta SQL para puntajes de los alumnos en el aula
      $query = "
          SELECT DISTINCT 
              u.id AS user_id, 
              u.firstname, 
              u.lastname, 
              COALESCE(v.scoreTeacher, 0) AS puntaje_profesor, 
              COALESCE(xp.xp, 0) AS puntos_xp, 
              COALESCE((
                  SELECT SUM(qg.grade)
                  FROM mdl_quiz_grades qg
                  WHERE qg.userid = u.id
              ), 0) AS puntos_quiz
          FROM mdl_user u
          JOIN mdl_role_assignments ra ON u.id = ra.userid
          JOIN mdl_role r ON ra.roleid = r.id
          LEFT JOIN mdl_groups_members gm ON u.id = gm.userid
          LEFT JOIN mdl_groups g ON gm.groupid = g.id
          LEFT JOIN mdl_video v ON u.id = v.userID
          LEFT JOIN mdl_block_xp xp ON u.id = xp.userid
          WHERE r.shortname = 'student' 
            AND g.idnumber = %d
          GROUP BY u.id, u.firstname, u.lastname, v.scoreTeacher, xp.xp
      ";

      // Ejecutar la consulta con el filtro del aula
      $usuarios = $moodle_db->get_results($moodle_db->prepare($query, $aula_id));

      $ranking = [];
      foreach ($usuarios as $usuario) {
          // Calcular puntaje total
          $puntaje_total = $usuario->puntaje_profesor + $usuario->puntos_xp + $usuario->puntos_quiz;

          $ranking[] = [
              'user_id' => $usuario->user_id,
              'nombre_completo' => esc_html($usuario->firstname . ' ' . $usuario->lastname),
              'puntaje' => $puntaje_total,
          ];
      }

      // Ordenar por puntaje total
      usort($ranking, fn($a, $b) => $b['puntaje'] - $a['puntaje']);
      return $ranking;

  } catch (Exception $e) {
      error_log("Error al obtener ranking por aula: " . $e->getMessage());
      return [];
  }
}


// Mostrar el ranking por aula
function mostrar_ranking_por_aula($atts) {
    // Validar que la función esté definida
    if (!function_exists('obtener_ranking_por_aula')) {
        return '<p>Error: La función necesaria para el ranking no está disponible.</p>';
    }

    // Extraer el ID del aula desde el shortcode o detectar dinámicamente
    $atts = shortcode_atts(['aula_id' => null], $atts);
    $aula_id = $atts['aula_id'] ? intval($atts['aula_id']) : null;

    if (!$aula_id) {
        $aula_id = obtener_aula_usuario_actual();

        if (!$aula_id) {
            return '<p>No se ha encontrado un aula asociada al usuario actual.</p>';
        }
    }

    $ranking = obtener_ranking_por_aula($aula_id);

    if (empty($ranking)) {
        return '<p>No se encontraron estudiantes matriculados en este aula.</p>';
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

// Registrar el shortcode para el ranking por aula
add_shortcode('ranking_por_aula', 'mostrar_ranking_por_aula');
