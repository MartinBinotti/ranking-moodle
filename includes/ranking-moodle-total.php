<?php

defined('ABSPATH') || die;

// Función para obtener los datos de los usuarios y generar la tabla de ranking
function ranking_alumnos_obtener_usuarios() {
  global $moodle_db;

  try {
      // Consulta SQL para puntajes de los alumnos y su plan (grupo)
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
            ), 0) AS puntos_quiz,
            (SELECT g.name FROM mdl_groups g 
             JOIN mdl_groups_members gm ON g.id = gm.groupid 
             WHERE gm.userid = u.id 
               AND g.name IN ('Basic', 'Estandar', 'Plus', 'Premium', 'Profesional')
             LIMIT 1) AS plan
          FROM mdl_user u
          JOIN mdl_role_assignments ra ON u.id = ra.userid
          JOIN mdl_role r ON ra.roleid = r.id
          LEFT JOIN mdl_video v ON u.id = v.userID
          LEFT JOIN mdl_block_xp xp ON u.id = xp.userid
          WHERE r.shortname = 'student'
          GROUP BY u.id, u.firstname, u.lastname, v.scoreTeacher, xp.xp;
      ";

      // Ejecutar consulta
      error_log("Ejecutando consulta SQL: $query");
      $usuarios = $moodle_db->get_results($query);

      // Procesar resultados
      if (!$usuarios) {
          error_log("No se encontraron estudiantes.");
          return [];
      }

      $ranking = [];
      foreach ($usuarios as $usuario) {
          // Sumar puntajes totales
          $puntaje_total = $usuario->puntaje_profesor + $usuario->puntos_xp + $usuario->puntos_quiz;

          $ranking[] = [
              'user_id' => $usuario->user_id,
              'nombre_completo' => esc_html($usuario->firstname . ' ' . $usuario->lastname),
              'puntaje' => $puntaje_total,
              'plan' => esc_html($usuario->plan ?? 'No asignado'),
          ];
      }

      // Ordenar por puntaje total
      usort($ranking, fn($a, $b) => $b['puntaje'] - $a['puntaje']);
      return $ranking;

  } catch (Exception $e) {
      error_log("Error al obtener ranking: " . $e->getMessage());
      return [];
  }
}

// Mostrar la tabla de ranking
function ranking_alumnos_mostrar() {
  $ranking = ranking_alumnos_obtener_usuarios();

  if (empty($ranking)) {
      return '<p>No se encontraron estudiantes matriculados en el curso.</p>';
  }

  $output = '<div class="custom-table-responsive"><table class="custom-table">';
  $output .= '<thead><tr>';
  $output .= '<th>Posición</th><th>Nombre Completo</th><th>Modalidad</th><th>Puntos</th>';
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
      $output .= '<td style="vertical-align: middle; text-align: center;">' . esc_html($item['plan']) . '</td>';
      $output .= '<td style="vertical-align: middle; text-align: center;">' . esc_html($item['puntaje']) . '</td>';
      $output .= '</tr>';
      $posicion++;
  }

  $output .= '</tbody></table></div>';

  return $output;
}

add_shortcode('mostrar_ranking', 'ranking_alumnos_mostrar');
