<?php
// modelo/Modulo144Model.php
require_once 'config/config.php';

class Modulo144Model {
    private $db;
    
    // Definición de módulos disponibles - AHORA AMBOS USAN LA MISMA TABLA
    private $modulos = [
        'formulacion' => [
            'tabla' => 'formulacion_144',
            'nombre' => 'FORMULACIÓN DEL PLAN DE ACCIÓN FOR-DE-144',
            'icono' => 'fa-clipboard-list',
            'color' => '#2C3E50',
            'color_header' => 'linear-gradient(135deg, #2C3E50 0%, #34495E 100%)',
            'descripcion' => 'Planificación y formulación estratégica',
            'campo_estado' => 'estado_formulacion',
            'campo_solicitud' => 'solicitud_estado_formulacion',
            'campo_semaforo' => 'semaforo_etapa_formulacion',
            'campo_semaforo_rechazo' => 'semaforo_rechazo_etapa_formulacion',
            'fecha_publicacion' => 'fecha_publicacion_formulacion',
            'campos_editables' => [
                'anio', 'linea_estrategica', 'objetivo', 'estrategia', 'motor_desarrollo', 
                'proyecto', 'meta_resultado', 'ponderacion_proyectos', 'actividad_proyecto', 
                'ponderacion_actividades', 'responsable_formulacion', 'id_indicador', 
                'gestionado_facultades',
                'nombre_indicador', 'formula_medicion', 'frecuencia_medicion', 
                'unidad_medida', 'tipo_medicion', 'descripcion_indicador',
                'planes_institucionales',
                'linea_base_meta', 'anio_base_meta', 'meta_s1', 'meta_s2',
                'facultad_id',
                'gestion_sem1', 'gestion_sem2', 'vigencia', 'descripcion_gestion',
                'tabla_fila1_sem1', 'tabla_fila1_sem2',
                'tabla_fila2_sem1', 'tabla_fila2_sem2',
                'tabla_fila3_sem1', 'tabla_fila3_sem2'
            ],
            'campos_vista' => [
                'AÑO' => 'anio',
                'LÍNEA ESTRATÉGICA' => 'linea_estrategica',
                'OBJETIVO' => 'objetivo',
                'ESTRATEGIA' => 'estrategia',
                'MOTOR DE DESARROLLO' => 'motor_desarrollo',
                'PROYECTO' => 'proyecto',
                'META DE RESULTADO' => 'meta_resultado',
                'PONDERACIÓN PROYECTOS' => 'ponderacion_proyectos',
                'ACTIVIDAD DEL PROYECTO' => 'actividad_proyecto',
                'PONDERACIÓN ACTIVIDADES' => 'ponderacion_actividades',
                'RESPONSABLE' => 'responsable_formulacion',
                'ID INDICADOR' => 'id_indicador',
                'GESTIONADO EN FACULTADES' => 'gestionado_facultades',
                'NOMBRE DEL INDICADOR' => 'nombre_indicador',
                'FÓRMULA DE MEDICIÓN' => 'formula_medicion',
                'FRECUENCIA DE MEDICIÓN' => 'frecuencia_medicion',
                'UNIDAD DE MEDIDA' => 'unidad_medida',
                'TIPO DE MEDICIÓN' => 'tipo_medicion',
                'DESCRIPCIÓN DEL INDICADOR' => 'descripcion_indicador',
                'PLANES INSTITUCIONALES' => 'planes_institucionales',
                'LÍNEA BASE META' => 'linea_base_meta',
                'AÑO BASE META' => 'anio_base_meta',
                'META SEMESTRE 1' => 'meta_s1',
                'META SEMESTRE 2' => 'meta_s2',
                'FACULTAD' => 'facultad_id',
                'GESTIÓN SEMESTRE 1' => 'gestion_sem1',
                'GESTIÓN SEMESTRE 2' => 'gestion_sem2',
                'VIGENCIA' => 'vigencia',
                'DESCRIPCIÓN GESTIÓN' => 'descripcion_gestion'
            ]
        ],
        'seguimiento' => [
            'tabla' => 'formulacion_144',
            'nombre' => 'SEGUIMIENTO DEL PLAN DE ACCIÓN FOR-DE-144',
            'icono' => 'fa-chart-line',
            'color' => '#27AE60',
            'color_header' => 'linear-gradient(135deg, #27AE60 0%, #2ECC71 100%)',
            'descripcion' => 'Seguimiento y monitoreo de avances',
            'campo_estado' => 'estado_seguimiento',
            'campo_solicitud' => 'solicitud_estado_seguimiento',
            'campo_semaforo' => 'semaforo_etapa_seguimiento',
            'campo_semaforo_rechazo' => 'semaforo_rechazo_etapa_seguimiento',
            'fecha_publicacion' => 'fecha_publicacion_seguimiento',
            'campos_editables' => ['indicador', 'meta_programada', 'meta_ejecutada', 'porcentaje_avance',
                                   'fecha_seguimiento', 'observaciones', 'responsable_seguimiento',
                                   'semestre1_seguimiento', 'semestre2_seguimiento', 'descripcion_sem1', 'descripcion_sem2',
                                   'trimestre1_seguimiento', 'trimestre2_seguimiento', 'trimestre3_seguimiento', 'trimestre4_seguimiento',
                                   'logros', 'limites', 'observacion_estado', 'acciones_fortalecimiento',
                                   'logros_sem2', 'limites_sem2', 'observacion_estado_sem2', 'acciones_fortalecimiento_sem2'],
            'campos_vista' => [
                'INDICADOR' => 'indicador',
                'META PROGRAMADA' => 'meta_programada',
                'META EJECUTADA' => 'meta_ejecutada',
                '% AVANCE' => 'porcentaje_avance',
                'FECHA SEGUIMIENTO' => 'fecha_seguimiento',
                'OBSERVACIONES' => 'observaciones',
                'RESPONSABLE' => 'responsable_seguimiento',
                'SEGUIMIENTO SEMESTRE 1' => 'semestre1_seguimiento',
                'SEGUIMIENTO SEMESTRE 2' => 'semestre2_seguimiento',
                'LOGROS' => 'logros',
                'LÍMITES' => 'limites',
                'OBSERVACIÓN' => 'observacion_estado',
                'ACCIONES DE FORTALECIMIENTO' => 'acciones_fortalecimiento'
            ]
        ]
    ];

    public function __construct() {
        $this->conectarDB();
    }

    private function conectarDB() {
        try {
            $dsn = "mysql:host=" . Config::DB_HOST . ";dbname=" . Config::DB_NAME . ";charset=" . Config::DB_CHARSET;
            $this->db = new PDO($dsn, Config::DB_USER, Config::DB_PASS);
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $this->db;
        } catch (PDOException $e) {
            error_log("Error de conexión: " . $e->getMessage());
            return false;
        }
    }

    public function getModulos() {
        return $this->modulos;
    }

    public function getAnos() {
        try {
            $stmt = $this->db->prepare("SELECT id, anio FROM `ano-for-de-144` WHERE activo = 1 ORDER BY anio DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getAnos: " . $e->getMessage());
            return [];
        }
    }

    public function verificarFormulario($id) {
        self::asegurarColumnasBloqueoTrimestres($this->db);
        $this->asegurarColumnasDescripcionSemestres();
        try {
            $stmt = $this->db->prepare("SELECT *, 
                                        CASE WHEN tipo_tiempo = 'libre' THEN NULL ELSE fecha_fin END as fecha_cierre,
                                        NOW() as fecha_actual,
                                        CASE WHEN tipo_tiempo = 'rango' AND fecha_fin IS NOT NULL 
                                             THEN TIMESTAMPDIFF(SECOND, NOW(), fecha_fin) 
                                             ELSE NULL END as segundos_restantes,
                                        CASE 
                                            WHEN tipo_tiempo = 'libre' THEN 'sin_fechas'
                                            WHEN tipo_tiempo = 'rango' AND fecha_inicio IS NOT NULL AND NOW() < fecha_inicio THEN 'no_iniciado'
                                            WHEN tipo_tiempo = 'rango' AND fecha_fin IS NOT NULL AND NOW() > fecha_fin THEN 'expirado'
                                            WHEN tipo_tiempo = 'rango' AND fecha_inicio IS NOT NULL AND fecha_fin IS NOT NULL AND NOW() BETWEEN fecha_inicio AND fecha_fin THEN 'vigente'
                                            ELSE 'sin_fechas'
                                        END as estado_fecha
                                        FROM formularios 
                                        WHERE id = :id AND estado = 1");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error verificarFormulario: " . $e->getMessage());
            return null;
        }
    }

    public function verificarFechaHabil($formulario) {
        if (!$formulario) {
            return [
                'valido' => false,
                'mensaje' => 'Formulario no encontrado',
                'clase' => 'error'
            ];
        }

        // Formulario con tiempo libre: siempre disponible, sin fechas
        if (($formulario['tipo_tiempo'] ?? '') === 'libre') {
            return [
                'valido' => true,
                'mensaje' => 'Siempre disponible',
                'clase' => 'sin-fechas'
            ];
        }

        $fecha_actual = date('Y-m-d H:i:s');

        // Formulario con rango: verificar fechas
        $fi = $formulario['fecha_inicio'] ?? null;
        $ff = $formulario['fecha_fin']    ?? null;

        if (empty($fi) && empty($ff)) {
            // Rango pero sin fechas cargadas → tratar como libre
            return [
                'valido' => true,
                'mensaje' => 'Sin restricción de fechas',
                'clase' => 'sin-fechas'
            ];
        }

        if (!empty($fi) && !empty($ff)) {
            if ($fecha_actual < $fi) {
                return [
                    'valido' => false,
                    'mensaje' => 'Disponible desde: ' . date('d/m/Y H:i', strtotime($fi)),
                    'clase' => 'no-iniciado'
                ];
            } elseif ($fecha_actual > $ff) {
                return [
                    'valido' => false,
                    'mensaje' => '⚠️ EXPIRADO: ' . date('d/m/Y H:i', strtotime($ff)),
                    'clase' => 'expirado'
                ];
            } else {
                return [
                    'valido' => true,
                    'mensaje' => 'Vigente hasta: ' . date('d/m/Y H:i', strtotime($ff)),
                    'clase' => 'vigente'
                ];
            }
        }

        return ['valido' => true, 'mensaje' => 'Vigente', 'clase' => 'vigente'];
    }

    public function getLineasEstrategicas() {
        try {
            $stmt = $this->db->prepare("SELECT id, codigo, nombre, objetivo FROM lineas_estrategicas WHERE activo = 1 ORDER BY codigo");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getLineasEstrategicas: " . $e->getMessage());
            return [];
        }
    }

    public function getEstrategias() {
        try {
            $stmt = $this->db->prepare("SELECT e.id, e.linea_id, e.descripcion, l.codigo as linea_codigo, l.nombre as linea_nombre 
                                        FROM estrategias e 
                                        INNER JOIN lineas_estrategicas l ON e.linea_id = l.id 
                                        WHERE e.activo = 1 
                                        ORDER BY l.codigo, e.id");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getEstrategias: " . $e->getMessage());
            return [];
        }
    }

    public function getEstrategiasPorLinea($linea_id) {
        try {
            $stmt = $this->db->prepare("SELECT id, descripcion FROM estrategias WHERE linea_id = :linea_id AND activo = 1 ORDER BY id");
            $stmt->execute([':linea_id' => $linea_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getEstrategiasPorLinea: " . $e->getMessage());
            return [];
        }
    }

    public function getMotoresPorLinea($linea_id) {
        try {
            $stmt = $this->db->prepare("SELECT id, codigo, nombre FROM motores WHERE linea_id = :linea_id AND activo = 1 ORDER BY codigo ASC");
            $stmt->execute([':linea_id' => $linea_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getMotoresPorLinea: " . $e->getMessage());
            return [];
        }
    }

    public function getProyectosPorLineaYMotor($linea_id, $motor_id) {
        try {
            $stmt = $this->db->prepare("SELECT id, codigo, nombre FROM proyectos WHERE linea_id = :linea_id AND motor_id = :motor_id AND activo = 1 ORDER BY codigo");
            $stmt->execute([
                ':linea_id' => $linea_id,
                ':motor_id' => $motor_id
            ]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getProyectosPorLineaYMotor: " . $e->getMessage());
            return [];
        }
    }

    public function getPonderacionProyecto($proyecto_id, $anio) {
        try {
            // La llave real del dato guardado es proyecto_id + anio (ver config144Model::guardarDataProyecto).
            // No se filtra por motor_id porque no forma parte de esa llave y puede no coincidir.
            $stmt = $this->db->prepare("SELECT porcentaje FROM data_proyectos WHERE proyecto_id = :proyecto_id AND anio = :anio LIMIT 1");
            $stmt->execute([
                ':proyecto_id' => $proyecto_id,
                ':anio'        => $anio
            ]);
            $row = $stmt->fetch();
            return $row ? $row['porcentaje'] : null;
        } catch (PDOException $e) {
            error_log("Error getPonderacionProyecto: " . $e->getMessage());
            return null;
        }
    }

    // Todos los proyectos activos con su línea y motor, para el buscador del modal de Formulación
    public function getCatalogoProyectos() {
        try {
            $stmt = $this->db->prepare("SELECT p.id, p.codigo, p.nombre, p.linea_id, p.motor_id,
                                        l.codigo AS linea_codigo, l.nombre AS linea_nombre,
                                        m.codigo AS motor_codigo, m.nombre AS motor_nombre
                                        FROM proyectos p
                                        INNER JOIN lineas_estrategicas l ON p.linea_id = l.id AND l.activo = 1
                                        INNER JOIN motores m ON p.motor_id = m.id AND m.activo = 1
                                        WHERE p.activo = 1
                                        ORDER BY l.codigo, m.codigo, p.codigo");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getCatalogoProyectos: " . $e->getMessage());
            return [];
        }
    }

    public function getProyectos() {
        try {
            $stmt = $this->db->prepare("SELECT p.id, p.linea_id, p.motor_id, p.codigo, p.nombre,
                                        l.codigo as linea_codigo, l.nombre as linea_nombre,
                                        m.nombre as motor_nombre
                                        FROM proyectos p
                                        INNER JOIN lineas_estrategicas l ON p.linea_id = l.id
                                        INNER JOIN motores m ON p.motor_id = m.id
                                        WHERE p.activo = 1 
                                        ORDER BY l.codigo, m.id, p.codigo");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getProyectos: " . $e->getMessage());
            return [];
        }
    }

    public function getCargos() {
        try {
            $stmt = $this->db->prepare("SELECT id, nombre FROM cargos WHERE activo = 1 ORDER BY nombre");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getCargos: " . $e->getMessage());
            return [];
        }
    }

    public function getCargoNombre($cargo_id) {
        try {
            $stmt = $this->db->prepare("SELECT nombre FROM cargos WHERE id = :id");
            $stmt->execute([':id' => (int)$cargo_id]);
            return (string)($stmt->fetchColumn() ?: '');
        } catch (PDOException $e) {
            error_log("Error getCargoNombre: " . $e->getMessage());
            return '';
        }
    }

    // Nombres de las dependencias del usuario: la principal (usuarios.cargo_id) y las asociadas en
    // "Responsable de" (usuario_dependencias). Con ellas se decide de qué indicadores es responsable.
    public function getNombresDependenciasUsuario($usuarioId, $cargoId) {
        $nombres = [];
        $principal = $this->getCargoNombre($cargoId);
        if ($principal !== '') $nombres[] = $principal;
        try {
            $stmt = $this->db->prepare(
                "SELECT c.nombre FROM usuario_dependencias ud JOIN cargos c ON c.id = ud.cargo_id WHERE ud.usuario_id = :u"
            );
            $stmt->execute([':u' => (int)$usuarioId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $n) $nombres[] = $n;
        } catch (PDOException $e) {
            // Sin la migración todavía: solo la dependencia principal
        }
        return array_values(array_unique(array_filter(array_map('trim', $nombres), 'strlen')));
    }

    // Usuarios activos con su rol y todas sus dependencias (principal + "Responsable de"), para mostrar
    // quién debe aprobar cada etapa del semáforo: [['nombre' => , 'rol' => , 'dependencias' => []], ...]
    public function getUsuariosAprobadores() {
        try {
            $filas = $this->db->query(
                "SELECT u.id, u.nombre, u.rol, c.nombre AS cargo FROM usuarios u LEFT JOIN cargos c ON c.id = u.cargo_id WHERE u.activo = 1"
            )->fetchAll();
            $extra = [];
            try {
                foreach ($this->db->query("SELECT ud.usuario_id, c.nombre FROM usuario_dependencias ud JOIN cargos c ON c.id = ud.cargo_id")->fetchAll() as $r) {
                    $extra[(int)$r['usuario_id']][] = $r['nombre'];
                }
            } catch (PDOException $e) {
                // Sin la migración todavía: solo la dependencia principal
            }
            $res = [];
            foreach ($filas as $f) {
                $deps = array_merge([$f['cargo']], $extra[(int)$f['id']] ?? []);
                $res[] = [
                    'id' => (int)$f['id'],
                    'nombre' => (string)$f['nombre'],
                    'dependencia_principal' => trim((string)$f['cargo']),
                    'rol' => strtr(mb_strtolower(trim((string)$f['rol']), 'UTF-8'), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u']),
                    'dependencias' => array_values(array_unique(array_filter(array_map('trim', array_map('strval', $deps)), 'strlen'))),
                ];
            }
            return $res;
        } catch (PDOException $e) {
            error_log('Error getUsuariosAprobadores: ' . $e->getMessage());
            return [];
        }
    }

    // Nombre en minúsculas, sin tildes ni ü/ñ y con los espacios (incluido el duro) colapsados: para comparar nombres
    private function normalizarNombre($s) {
        $s = (string)$s;
        if (class_exists('Normalizer')) { $c = Normalizer::normalize($s, Normalizer::FORM_C); if ($c !== false) $s = $c; }
        $s = mb_strtolower(preg_replace('/[\s\x{A0}]+/u', ' ', $s), 'UTF-8');
        return trim(strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']));
    }

    // [nombre normalizado de la dependencia => nombre normalizado de la dependencia a la que reporta] (cargos.reporta_a_id).
    // Se calcula una vez por petición: la lista de indicadores lo consulta por cada fila.
    private $padresDependenciasCache = null;
    private function getPadresDependencias() {
        if ($this->padresDependenciasCache !== null) return $this->padresDependenciasCache;
        $map = [];
        try {
            if ($this->db->query("SHOW COLUMNS FROM cargos LIKE 'reporta_a_id'")->rowCount() > 0) {
                foreach ($this->db->query("SELECT c.nombre, p.nombre AS padre FROM cargos c JOIN cargos p ON p.id = c.reporta_a_id")->fetchAll() as $r) {
                    $map[$this->normalizarNombre($r['nombre'])] = $this->normalizarNombre($r['padre']);
                }
            }
        } catch (PDOException $e) {
            error_log('Error getPadresDependencias: ' . $e->getMessage());
        }
        return $this->padresDependenciasCache = $map;
    }

    // Ids de los vicerrectores (rol "responsable de linea") que deben aprobar un indicador según el organigrama de dependencias:
    // los usuarios de las dependencias superiores (cargos.reporta_a_id, hacia arriba) de las dependencias responsables del
    // indicador y de la de quien lo creó. Devuelve null si el organigrama no llega a ningún vicerrector (aún sin configurar):
    // ahí aprueba cualquiera con el rol.
    public function idsVicerrectoresDelIndicador(array $usuarios, $responsables, $creadorId) {
        $padres = $this->getPadresDependencias();
        if (!$padres) return null;
        // "responsable_formulacion" separa las dependencias con ", " pero algunos nombres llevan coma ("Vice de Invest, Ext y
        // Proy Social"): en vez de partir el texto, se busca cada dependencia conocida dentro de él
        $lista = ', ' . $this->normalizarNombre($responsables) . ', ';
        $conocidas = array_unique(array_merge(array_keys($padres), array_values($padres)));
        $dependencias = [];
        foreach ($conocidas as $nombre) {
            if ($nombre !== '' && strpos($lista, ', ' . $nombre . ', ') !== false) $dependencias[$nombre] = true;
        }
        foreach ($usuarios as $u) {
            if ($u['id'] === (int)$creadorId && !empty($u['dependencia_principal'])) $dependencias[$this->normalizarNombre($u['dependencia_principal'])] = true;
        }
        $superiores = [];
        foreach (array_keys($dependencias) as $d) {
            for ($i = 0, $cur = $padres[$d] ?? null; $cur && $i < 50; $i++, $cur = $padres[$cur] ?? null) $superiores[$cur] = true;
        }
        $vice = [];
        foreach ($usuarios as $u) {
            if ($u['rol'] !== 'responsable de linea') continue;
            foreach ($u['dependencias'] as $d) {
                if (isset($superiores[$this->normalizarNombre($d)])) { $vice[] = $u['id']; break; }
            }
        }
        return $vice ?: null;
    }

    public function getPlanesInstitucionales() {
        try {
            $stmt = $this->db->prepare("SELECT id, nombre FROM planes_institucionales WHERE activo = 1 ORDER BY nombre");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getPlanesInstitucionales: " . $e->getMessage());
            return [];
        }
    }

    // Opciones del select "ID INDICADOR". Si el catálogo aún no existe o está vacío,
    // se devuelven las opciones base para que el formulario no quede sin opciones.
    public function getIdIndicadores() {
        $porDefecto = ['PR', 'PDI', 'PA', 'PR-PDI', 'PR-PA', 'PDI-PA'];
        try {
            $stmt = $this->db->prepare("SELECT nombre FROM id_indicadores WHERE activo = 1 ORDER BY id");
            $stmt->execute();
            $nombres = $stmt->fetchAll(PDO::FETCH_COLUMN);
            return $nombres ?: $porDefecto;
        } catch (PDOException $e) {
            error_log("Error getIdIndicadores: " . $e->getMessage());
            return $porDefecto;
        }
    }

    public function getFacultades() {
        try {
            $stmt = $this->db->prepare("SELECT id, codigo, nombre, estado FROM facultades WHERE estado = 1 ORDER BY codigo, nombre");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getFacultades: " . $e->getMessage());
            return [];
        }
    }

    public function getBorradoresPorFacultad($facultad_id, $formulario_id) {
        try {
            $tabla = $this->modulos['formulacion']['tabla'];
            $stmt = $this->db->prepare("SELECT * FROM {$tabla} 
                                        WHERE formulario_id = :formulario_id 
                                        AND facultad_id = :facultad_id 
                                        ORDER BY fecha_creacion DESC");
            $stmt->execute([
                ':formulario_id' => $formulario_id,
                ':facultad_id' => $facultad_id
            ]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getBorradoresPorFacultad: " . $e->getMessage());
            return [];
        }
    }

    // $porTrimestre (solo seguimiento, estado 2): en vez de exigir los cuatro trimestres aprobados, trae los indicadores con ALGÚN
    // trimestre aprobado y en trimestres_aprobados los lista (p. ej. "1,3")
    public function getByEstado($modulo, $formulario_id, $estado, $porTrimestre = false) {
        try {
            $modulo_config = $this->modulos[$modulo];
            $tabla = $modulo_config['tabla'];
            $campo_estado = $modulo_config['campo_estado'];
            $porTrimestre = $porTrimestre && $modulo === 'seguimiento' && (int)$estado === 2;
            if ($porTrimestre) $this->asegurarTablaTrimestres();
            $subAprobados = "SELECT GROUP_CONCAT(t.trimestre ORDER BY t.trimestre) FROM seguimiento_trimestres_144 t WHERE t.formulacion_id = f.id AND t.estado = 2";

            $stmt = $this->db->prepare("SELECT f.*" . ($porTrimestre ? ", ({$subAprobados}) AS trimestres_aprobados" : "") . ",
                                        le.codigo  AS linea_codigo,
                                        m.id       AS motor_id_num,
                                        m.codigo   AS motor_codigo,
                                        p.codigo   AS proyecto_codigo,
                                        u.nombre   AS creado_por_nombre,
                                        u.cargo_id AS creado_por_cargo_id,
                                        u.rol      AS creado_por_rol,
                                        c.nombre   AS creado_por_cargo_nombre
                                        FROM {$tabla} f
                                        LEFT JOIN lineas_estrategicas le ON f.linea_estrategica = le.nombre AND le.activo = 1
                                        LEFT JOIN motores m ON f.motor_desarrollo = m.nombre AND m.linea_id = le.id AND m.activo = 1
                                        LEFT JOIN proyectos p ON f.proyecto = p.nombre AND p.motor_id = m.id AND p.activo = 1
                                        LEFT JOIN usuarios u ON f.creado_por = u.id
                                        LEFT JOIN cargos c ON u.cargo_id = c.id
                                        WHERE f.formulario_id = :formulario_id AND " . ($porTrimestre
                                            ? "(f.{$campo_estado} = 2 OR (f.{$campo_estado} != 1 AND EXISTS (SELECT 1 FROM seguimiento_trimestres_144 t2 WHERE t2.formulacion_id = f.id AND t2.estado = 2)))"
                                            : "f.{$campo_estado} = :estado") . "
                                        " . ($modulo === 'seguimiento' ? "AND f.estado_formulacion = 2" : "") . "
                                        ORDER BY le.codigo ASC, m.id ASC, p.codigo ASC, f.fecha_creacion DESC");
            $params = [':formulario_id' => $formulario_id];
            if (!$porTrimestre) $params[':estado'] = $estado;
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getByEstado [{$modulo}]: " . $e->getMessage());
            return [];
        }
    }

    public function getBorradores($modulo, $formulario_id) {
        return $this->getByEstado($modulo, $formulario_id, 0);
    }

    // Devuelve id, proyecto y ponderacion_actividades de TODAS las formulaciones del formulario
    public function getPonderacionesPorFormulario($formulario_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT id, proyecto, ponderacion_actividades
                 FROM formulacion_144
                 WHERE formulario_id = :fid
                   AND estado_formulacion != 1"
            );
            $stmt->execute([':fid' => $formulario_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getPonderacionesPorFormulario: " . $e->getMessage());
            return [];
        }
    }

    // Suma la ponderacion_actividades de un proyecto excluyendo un id dado
    // Todos los registros no cancelados del formulario, para la plantilla de importación/exportación
    public function getRegistrosParaPlantilla($formulario_id) {
        $this->asegurarColumnasDescripcionSemestres(); // las columnas de trimestre deben existir antes de exportar o importar
        try {
            $stmt = $this->db->prepare(
                "SELECT f.*, le.codigo AS linea_codigo, m.codigo AS motor_codigo, p.codigo AS proyecto_codigo
                 FROM formulacion_144 f
                 LEFT JOIN lineas_estrategicas le ON f.linea_estrategica = le.nombre AND le.activo = 1
                 LEFT JOIN motores m ON f.motor_desarrollo = m.nombre AND m.linea_id = le.id AND m.activo = 1
                 LEFT JOIN proyectos p ON f.proyecto = p.nombre AND p.motor_id = m.id AND p.activo = 1
                 WHERE f.formulario_id = :fid AND f.estado_formulacion != 1
                 ORDER BY le.codigo ASC, m.codigo ASC, p.codigo ASC, f.id ASC"
            );
            $stmt->execute([':fid' => $formulario_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getRegistrosParaPlantilla: " . $e->getMessage());
            return [];
        }
    }

    public function ultimoIdInsertado() {
        return (int)$this->db->lastInsertId();
    }

    // Transacción para escrituras de varias partes (p. ej. una fila importada: registro + distribución por facultad)
    public function iniciarTransaccion() {
        if (!$this->db->inTransaction()) $this->db->beginTransaction();
    }

    public function confirmarTransaccion() {
        if ($this->db->inTransaction()) $this->db->commit();
    }

    public function revertirTransaccion() {
        if ($this->db->inTransaction()) $this->db->rollBack();
    }

    public function getAcumuladoProyecto($formulario_id, $proyecto, $excluir_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(ponderacion_actividades), 0) as total
                 FROM formulacion_144
                 WHERE formulario_id = :fid
                   AND proyecto = :proyecto
                   AND id != :excluir
                   AND estado_formulacion != 1"
            );
            $stmt->execute([':fid' => $formulario_id, ':proyecto' => $proyecto, ':excluir' => $excluir_id]);
            $row = $stmt->fetch();
            return (float)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log("Error getAcumuladoProyecto: " . $e->getMessage());
            return 0;
        }
    }

    // Cuenta el total de registros del formulario (para polling de cambios)
    public function contarRegistros($formulario_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) as total FROM formulacion_144 WHERE formulario_id = :fid"
            );
            $stmt->execute([':fid' => $formulario_id]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function getPublicados($modulo, $formulario_id) {
        return $this->getByEstado($modulo, $formulario_id, 2, true);
    }

    public function getCancelados($modulo, $formulario_id) {
        return $this->getByEstado($modulo, $formulario_id, 1);
    }

    public function esAdministradorFormulario($usuario_id, $formulario_id) {
        if ((int)$usuario_id === 1) return true;
        try {
            $stmt = $this->db->prepare(
                "SELECT 1 FROM formulario_administradores WHERE formulario_id = :fid AND usuario_id = :uid LIMIT 1"
            );
            $stmt->execute([':fid' => $formulario_id, ':uid' => $usuario_id]);
            return (bool)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error esAdministradorFormulario: " . $e->getMessage());
            return false;
        }
    }

    public function crearBorrador($modulo, $formulario_id, $nombre_borrador, $creado_por = 1, $facultad_id = null) {
        try {
            if ($modulo !== 'formulacion') {
                error_log("Error: Solo se pueden crear borradores desde formulación");
                return false;
            }
            
            $tabla = $this->modulos['formulacion']['tabla'];
            
            $checkTable = $this->db->prepare("SHOW TABLES LIKE '{$tabla}'");
            $checkTable->execute();
            if ($checkTable->rowCount() == 0) {
                error_log("Error: La tabla '{$tabla}' no existe");
                return false;
            }

            // Obtener el año del formulario padre automáticamente
            $stmtAnio = $this->db->prepare("SELECT anio FROM formularios WHERE id = :formulario_id LIMIT 1");
            $stmtAnio->execute([':formulario_id' => $formulario_id]);
            $rowAnio = $stmtAnio->fetch();
            $anio = $rowAnio ? $rowAnio['anio'] : null;
            
            if ($facultad_id) {
                $stmt = $this->db->prepare("INSERT INTO {$tabla} 
                                            (formulario_id, nombre_borrador, facultad_id, anio, estado_formulacion, estado_seguimiento, creado_por) 
                                            VALUES (:formulario_id, :nombre, :facultad_id, :anio, 0, 0, :creado_por)");
                return $stmt->execute([
                    ':formulario_id' => $formulario_id,
                    ':nombre' => $nombre_borrador,
                    ':facultad_id' => $facultad_id,
                    ':anio' => $anio,
                    ':creado_por' => $creado_por
                ]);
            } else {
                $stmt = $this->db->prepare("INSERT INTO {$tabla} 
                                            (formulario_id, nombre_borrador, anio, estado_formulacion, estado_seguimiento, creado_por) 
                                            VALUES (:formulario_id, :nombre, :anio, 0, 0, :creado_por)");
                return $stmt->execute([
                    ':formulario_id' => $formulario_id,
                    ':nombre' => $nombre_borrador,
                    ':anio' => $anio,
                    ':creado_por' => $creado_por
                ]);
            }
            
        } catch (PDOException $e) {
            error_log("Error crearBorrador [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    public function getById($modulo, $id) {
        $this->asegurarColumnasDescripcionSemestres();
        try {
            $tabla = $this->modulos[$modulo]['tabla'];
            $stmt = $this->db->prepare("SELECT f.*,
                                        le.codigo  AS linea_codigo,
                                        m.codigo   AS motor_codigo,
                                        p.codigo   AS proyecto_codigo
                                        FROM {$tabla} f
                                        LEFT JOIN lineas_estrategicas le ON f.linea_estrategica = le.nombre AND le.activo = 1
                                        LEFT JOIN motores m ON f.motor_desarrollo = m.nombre AND m.linea_id = le.id AND m.activo = 1
                                        LEFT JOIN proyectos p ON f.proyecto = p.nombre AND p.motor_id = m.id AND p.activo = 1
                                        WHERE f.id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error getById [{$modulo}]: " . $e->getMessage());
            return null;
        }
    }

    public function actualizar($modulo, $id, $data) {
        try {
            $modulo_config = $this->modulos[$modulo];
            $tabla = $modulo_config['tabla'];
            $campos = $modulo_config['campos_editables'];
            
            $sets = [];
            $params = [':id' => $id];

            // Columnas numéricas: un campo vacío se guarda como NULL (si no, MySQL lo convierte en 0.00
            // y el formulario vuelve a abrir mostrando "0,00" en vez de vacío)
            $camposNumericos = [
                'semestre1_seguimiento', 'semestre2_seguimiento', 'porcentaje_avance',
                'trimestre1_seguimiento', 'trimestre2_seguimiento', 'trimestre3_seguimiento', 'trimestre4_seguimiento',
                'ponderacion_proyectos', 'ponderacion_actividades', 'anio_base_meta',
            ];

            foreach ($campos as $campo) {
                if (isset($data[$campo])) {
                    $valor = $data[$campo];
                    if (in_array($campo, $camposNumericos, true) && trim((string)$valor) === '') {
                        $valor = null;
                    }
                    $sets[] = "{$campo} = :{$campo}";
                    $params[":{$campo}"] = $valor;
                }
            }
            
            // El objetivo depende de la línea estratégica: si se guarda una línea sin objetivo, se toma del catálogo
            if ($modulo === 'formulacion' && !empty($data['linea_estrategica']) && trim((string)($data['objetivo'] ?? '')) === '') {
                $q = $this->db->prepare("SELECT objetivo FROM lineas_estrategicas WHERE nombre = :n AND activo = 1 LIMIT 1");
                $q->execute([':n' => $data['linea_estrategica']]);
                $obj = $q->fetchColumn();
                if ($obj !== false && trim((string)$obj) !== '') {
                    $sets = array_values(array_filter($sets, function ($x) { return strpos($x, 'objetivo = ') !== 0; }));
                    unset($params[':objetivo']);
                    $sets[] = "objetivo = :objetivo";
                    $params[':objetivo'] = $obj;
                }
            }

            if (isset($data['nombre_borrador'])) {
                $sets[] = "nombre_borrador = :nombre_borrador";
                $params[':nombre_borrador'] = $data['nombre_borrador'];
            }
            
            if (empty($sets)) {
                return true;
            }
            
            $sets[] = "fecha_actualizacion = NOW()";
            $sql = "UPDATE {$tabla} SET " . implode(', ', $sets) . " WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $ok = $stmt->execute($params);
            // Al tocar un trimestre, los semestres, la meta ejecutada y el % de avance se recalculan aquí con lo guardado
            if ($ok && $modulo === 'seguimiento') {
                foreach ([1, 2, 3, 4] as $t) {
                    if (array_key_exists('trimestre' . $t . '_seguimiento', $data)) {
                        $this->recalcularSeguimientoDesdeTrimestres($id);
                        break;
                    }
                }
            }
            return $ok;
        } catch (PDOException $e) {
            error_log("Error actualizar [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    public function cambiarEstado($modulo, $id, $estado) {
        try {
            $modulo_config = $this->modulos[$modulo];
            $tabla = $modulo_config['tabla'];
            $campo_estado = $modulo_config['campo_estado'];
            $campo_fecha = $modulo_config['fecha_publicacion'];
            
            if ($modulo === 'formulacion' && $estado == 1) {
                $stmt = $this->db->prepare("UPDATE {$tabla} 
                                            SET estado_formulacion = 1, 
                                                estado_seguimiento = 1,
                                                fecha_actualizacion = NOW() 
                                            WHERE id = :id");
                return $stmt->execute([':id' => $id]);
            } elseif ($estado == 0) {
                // Devolver a borrador: se reinicia el flujo de aprobación (semáforo y solicitud)
                // para que el creador pueda editarlo y volver a solicitar aprobación.
                // En formulación, un seguimiento que quedó cancelado junto con ella vuelve a borrador (si no, al
                // republicar la formulación el seguimiento seguiría cancelado para siempre).
                $reviveSeguimiento = $modulo === 'formulacion'
                    ? ", estado_seguimiento = CASE WHEN estado_seguimiento = 1 THEN 0 ELSE estado_seguimiento END"
                    : '';
                $stmt = $this->db->prepare("UPDATE {$tabla}
                                            SET {$campo_estado} = 0,
                                                {$modulo_config['campo_solicitud']} = 0,
                                                {$modulo_config['campo_semaforo']} = 0,
                                                {$modulo_config['campo_semaforo_rechazo']} = 0{$reviveSeguimiento},
                                                fecha_actualizacion = NOW()
                                            WHERE id = :id");
                $ok = $stmt->execute([':id' => $id]);
                if ($ok && $modulo === 'seguimiento') $this->fijarTrimestres($id, 0); // los cuatro trimestres vuelven a borrador
                return $ok;
            } else {
                // Publicar (2) deja el flujo completo y coherente: solicitado y con las 4 etapas aprobadas
                $stmt = $this->db->prepare("UPDATE {$tabla}
                                            SET {$campo_estado} = :estado,
                                                {$campo_fecha} = CASE WHEN :estado = 2 THEN NOW() ELSE {$campo_fecha} END,
                                                {$modulo_config['campo_solicitud']} = CASE WHEN :estado = 2 THEN 1 ELSE {$modulo_config['campo_solicitud']} END,
                                                {$modulo_config['campo_semaforo']} = CASE WHEN :estado = 2 THEN 4 ELSE {$modulo_config['campo_semaforo']} END,
                                                {$modulo_config['campo_semaforo_rechazo']} = CASE WHEN :estado = 2 THEN 0 ELSE {$modulo_config['campo_semaforo_rechazo']} END,
                                                fecha_actualizacion = NOW() 
                                            WHERE id = :id");
                $ok = $stmt->execute([
                    ':id' => $id,
                    ':estado' => $estado
                ]);
                if ($ok && $modulo === 'seguimiento' && (int)$estado === 2) $this->fijarTrimestres($id, 2); // publicar = los cuatro aprobados
                return $ok;
            }
        } catch (PDOException $e) {
            error_log("Error cambiarEstado [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    // Devuelve a borrador TODOS los publicados del módulo en este formulario, reiniciando su
    // flujo de aprobación igual que cambiarEstado(..., 0). Devuelve cuántos se movieron (o false).
    public function devolverTodosABorrador($modulo, $formulario_id) {
        try {
            $c = $this->modulos[$modulo];
            if ($modulo === 'seguimiento') {
                // Se devuelven todos los indicadores con ALGÚN trimestre aprobado (no solo los de los cuatro): los que aparecen en
                // «Aprobados». Sus trimestres vuelven a borrador junto con el resumen del indicador. Los cancelados no se tocan.
                $this->asegurarTablaTrimestres();
                $q = $this->db->prepare("SELECT f.id FROM formulacion_144 f
                                         WHERE f.formulario_id = :fid AND f.estado_seguimiento != 1
                                           AND (f.estado_seguimiento = 2 OR EXISTS (SELECT 1 FROM seguimiento_trimestres_144 t WHERE t.formulacion_id = f.id AND t.estado = 2))");
                $q->execute([':fid' => $formulario_id]);
                $ids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
                if (!$ids) return 0;
                $lista = implode(',', $ids);
                $this->db->exec("UPDATE seguimiento_trimestres_144
                                 SET estado = 0, solicitud = 0, semaforo_etapa = 0, semaforo_rechazo_etapa = 0, fecha_publicacion = NULL, fecha_actualizacion = NOW()
                                 WHERE formulacion_id IN ($lista)");
                $this->db->exec("UPDATE formulacion_144
                                 SET estado_seguimiento = 0, solicitud_estado_seguimiento = 0, semaforo_etapa_seguimiento = 0,
                                     semaforo_rechazo_etapa_seguimiento = 0, fecha_actualizacion = NOW()
                                 WHERE id IN ($lista)");
                return count($ids);
            }
            $stmt = $this->db->prepare("UPDATE {$c['tabla']}
                                        SET {$c['campo_estado']} = 0,
                                            {$c['campo_solicitud']} = 0,
                                            {$c['campo_semaforo']} = 0,
                                            {$c['campo_semaforo_rechazo']} = 0,
                                            fecha_actualizacion = NOW()
                                        WHERE formulario_id = :fid AND {$c['campo_estado']} = 2");
            $stmt->execute([':fid' => $formulario_id]);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Error devolverTodosABorrador [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    // Publica en bloque los borradores de FORMULACIÓN del formulario (o solo los $ids dados), sin pasar por las
    // 4 etapas del semáforo: lo hace el administrador al cargar el plan por plantilla. Un borrador incompleto
    // (sin línea, motor, proyecto, indicador, tipo de medición o responsable) no se publica y se devuelve en
    // "omitidos" con el motivo. Devuelve ['publicados' => [ids], 'omitidos' => [[id, nombre, motivo]]] o false.
    public function publicarBorradores($formulario_id, array $ids = null, $usuarioId = 0, $usuarioNombre = '', $rol = null) {
        try {
            $c = $this->modulos['formulacion'];
            $sql = "SELECT id, nombre_borrador, linea_estrategica, motor_desarrollo, proyecto, nombre_indicador, formula_medicion,
                           tipo_medicion, responsable_formulacion
                    FROM {$c['tabla']}
                    WHERE formulario_id = :fid AND {$c['campo_estado']} = 0";
            $params = [':fid' => $formulario_id];
            if ($ids !== null) {
                $ids = array_values(array_filter(array_map('intval', $ids)));
                if (!$ids) return ['publicados' => [], 'omitidos' => []];
                $marcas = [];
                foreach ($ids as $i => $id) { $marcas[] = ":id{$i}"; $params[":id{$i}"] = $id; }
                $sql .= " AND id IN (" . implode(',', $marcas) . ")";
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $borradores = $stmt->fetchAll();

            $publicar = [];
            $omitidos = [];
            foreach ($borradores as $b) {
                $faltan = [];
                if (trim((string)$b['linea_estrategica']) === '') $faltan[] = 'línea estratégica';
                if (trim((string)$b['motor_desarrollo']) === '') $faltan[] = 'motor de desarrollo';
                if (trim((string)$b['proyecto']) === '') $faltan[] = 'proyecto';
                if (trim((string)$b['nombre_indicador']) === '' && trim((string)$b['formula_medicion']) === '') $faltan[] = 'nombre o fórmula del indicador';
                if (trim((string)$b['tipo_medicion']) === '') $faltan[] = 'tipo de medición';
                if (trim((string)$b['responsable_formulacion']) === '') $faltan[] = 'responsable';
                if ($faltan) {
                    $nombre = trim((string)$b['nombre_indicador']) !== '' ? $b['nombre_indicador'] : $b['nombre_borrador'];
                    $omitidos[] = ['id' => (int)$b['id'], 'nombre' => $nombre, 'motivo' => 'Falta: ' . implode(', ', $faltan)];
                } else {
                    $publicar[] = (int)$b['id'];
                }
            }

            $this->db->beginTransaction();
            $upd = $this->db->prepare(
                "UPDATE {$c['tabla']}
                 SET {$c['campo_estado']} = 2,
                     {$c['fecha_publicacion']} = NOW(),
                     {$c['campo_solicitud']} = 1,
                     {$c['campo_semaforo']} = 4,
                     {$c['campo_semaforo_rechazo']} = 0,
                     fecha_actualizacion = NOW()
                 WHERE id = :id AND {$c['campo_estado']} = 0"
            );
            $publicados = [];
            foreach ($publicar as $id) {
                $upd->execute([':id' => $id]);
                if ($upd->rowCount() > 0) $publicados[] = $id;
            }
            $this->db->commit();

            foreach ($publicados as $id) {
                $this->registrarHistorialSemaforo('formulacion', $id, 4, 'aprobado', $usuarioId, $usuarioNombre, $rol,
                    'Publicado por el administrador (carga del plan)');
            }
            return ['publicados' => $publicados, 'omitidos' => $omitidos];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log("Error publicarBorradores: " . $e->getMessage());
            return false;
        }
    }

    // Publica el seguimiento de un indicador sin pasar por las etapas del semáforo que le faltan (superadministrador).
    // Equivale a que Planeación lo apruebe: queda como reportado.
    public function publicarSeguimientoIndicador($id, $usuarioId = 0, $usuarioNombre = '', $rol = null) {
        try {
            $c = $this->modulos['seguimiento'];
            $stmt = $this->db->prepare(
                "UPDATE {$c['tabla']}
                 SET {$c['campo_estado']} = 2,
                     {$c['fecha_publicacion']} = NOW(),
                     {$c['campo_solicitud']} = 1,
                     {$c['campo_semaforo']} = 4,
                     {$c['campo_semaforo_rechazo']} = 0,
                     fecha_actualizacion = NOW()
                 WHERE id = :id AND estado_formulacion = 2 AND {$c['campo_estado']} != 2"
            );
            $stmt->execute([':id' => (int)$id]);
            if ($stmt->rowCount() === 0) return false;
            $this->fijarTrimestres((int)$id, 2); // los cuatro trimestres quedan aprobados
            $this->registrarHistorialSemaforo('seguimiento', (int)$id, 4, 'aprobado', $usuarioId, $usuarioNombre, $rol,
                'Publicado por el superadministrador');
            return true;
        } catch (PDOException $e) {
            error_log("Error publicarSeguimientoIndicador: " . $e->getMessage());
            return false;
        }
    }

    public function actualizarSolicitudEstado($modulo, $id, $solicitud_estado, $nivelCreador = null) {
        try {
            $tabla = $this->modulos[$modulo]['tabla'];
            $campo_solicitud = $this->modulos[$modulo]['campo_solicitud'];
            $campo_rechazo = $this->modulos[$modulo]['campo_semaforo_rechazo'];
            $campo_semaforo = $this->modulos[$modulo]['campo_semaforo'];
            // Al reenviar (solicitud_estado = 1) se limpia la marca roja de rechazo pendiente
            // y el semáforo avanza al menos al nivel del creador, para que el siguiente rol lo vea.
            if ($solicitud_estado == 1) {
                if ($nivelCreador !== null && $nivelCreador > 0) {
                    $stmt = $this->db->prepare(
                        "UPDATE {$tabla} SET {$campo_solicitud} = :se, {$campo_rechazo} = 0,
                                {$campo_semaforo} = GREATEST({$campo_semaforo}, :nivel), fecha_actualizacion = NOW()
                         WHERE id = :id"
                    );
                    return $stmt->execute([':se' => $solicitud_estado, ':id' => $id, ':nivel' => $nivelCreador]);
                }
                $stmt = $this->db->prepare(
                    "UPDATE {$tabla} SET {$campo_solicitud} = :se, {$campo_rechazo} = 0, fecha_actualizacion = NOW() WHERE id = :id"
                );
            } else {
                // Reiniciar la solicitud (0) deja el flujo limpio: sin etapas ya aprobadas ni marca de rechazo
                $reinicio = (int)$solicitud_estado === 0 ? ", {$campo_semaforo} = 0, {$campo_rechazo} = 0" : '';
                $stmt = $this->db->prepare("UPDATE {$tabla} SET {$campo_solicitud} = :se{$reinicio}, fecha_actualizacion = NOW() WHERE id = :id");
            }
            return $stmt->execute([':se' => $solicitud_estado, ':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error actualizarSolicitudEstado [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    // Estado del flujo de aprobación de un registro: estado, solicitud, etapa del semáforo y rol de quien lo creó.
    // La etapa vigente nunca se toma de lo que mande el navegador: se calcula aquí a partir de estos datos.
    public function getEstadoFlujo($modulo, $id) {
        try {
            $c = $this->modulos[$modulo];
            $stmt = $this->db->prepare(
                "SELECT f.{$c['campo_estado']} AS estado, f.{$c['campo_solicitud']} AS solicitud, f.{$c['campo_semaforo']} AS semaforo,
                        u.rol AS creado_por_rol
                 FROM {$c['tabla']} f LEFT JOIN usuarios u ON u.id = f.creado_por
                 WHERE f.id = :id"
            );
            $stmt->execute([':id' => (int)$id]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log("Error getEstadoFlujo [{$modulo}]: " . $e->getMessage());
            return null;
        }
    }

    // Aprueba la etapa $etapaNueva solo si el registro es un borrador solicitado y la etapa vigente (la guardada,
    // o el nivel de quien lo creó si es mayor) es exactamente la anterior. Todo bajo bloqueo de fila y en una
    // transacción: la etapa 4 publica en el mismo UPDATE (semáforo, estado y fecha), sin estados intermedios.
    // Devuelve ['ok' => bool, 'motivo' => string].
    public function transicionarSemaforo($modulo, $id, $etapaNueva, $nivelCreador) {
        try {
            $c = $this->modulos[$modulo];
            $this->db->beginTransaction();
            $q = $this->db->prepare(
                "SELECT {$c['campo_estado']} AS estado, {$c['campo_solicitud']} AS solicitud, {$c['campo_semaforo']} AS semaforo
                 FROM {$c['tabla']} WHERE id = :id FOR UPDATE"
            );
            $q->execute([':id' => (int)$id]);
            $r = $q->fetch();
            if (!$r) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'El registro no existe']; }
            if ((int)$r['estado'] !== 0) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'El registro ya no es un borrador']; }
            if ((int)$r['solicitud'] !== 1) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'Primero se debe solicitar la aprobación']; }
            $actual = max((int)$r['semaforo'], (int)$nivelCreador);
            if ((int)$etapaNueva !== $actual + 1) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'El indicador cambió de etapa: recarga la página']; }

            if ((int)$etapaNueva === 4) {
                $u = $this->db->prepare(
                    "UPDATE {$c['tabla']} SET {$c['campo_semaforo']} = 4, {$c['campo_estado']} = 2, {$c['fecha_publicacion']} = NOW(),
                            fecha_actualizacion = NOW() WHERE id = :id"
                );
            } else {
                $u = $this->db->prepare(
                    "UPDATE {$c['tabla']} SET {$c['campo_semaforo']} = " . (int)$etapaNueva . ", fecha_actualizacion = NOW() WHERE id = :id"
                );
            }
            $u->execute([':id' => (int)$id]);
            $this->db->commit();
            return ['ok' => true, 'motivo' => ''];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log("Error transicionarSemaforo [{$modulo}]: " . $e->getMessage());
            return ['ok' => false, 'motivo' => 'No se pudo guardar'];
        }
    }

    public function rechazarSemaforo($modulo, $id, $etapaActual, $etapaQueRechaza) {
        try {
            $tabla = $this->modulos[$modulo]['tabla'];
            $campo_semaforo = $this->modulos[$modulo]['campo_semaforo'];
            $campo_solicitud = $this->modulos[$modulo]['campo_solicitud'];
            $campo_rechazo = $this->modulos[$modulo]['campo_semaforo_rechazo'];
            // Tolerante: rechaza mientras la etapa guardada no haya llegado/pasado ya la etapa
            // que está rechazando (evita pisar una aprobación real que ya avanzó más).
            $stmt = $this->db->prepare(
                "UPDATE {$tabla} SET {$campo_semaforo} = 0, {$campo_solicitud} = 2, {$campo_rechazo} = :rechazo, fecha_actualizacion = NOW()
                 WHERE id = :id AND {$campo_semaforo} < :rechazo2
                   AND {$this->modulos[$modulo]['campo_estado']} = 0 AND {$campo_solicitud} = 1"
            );
            $stmt->execute([':id' => $id, ':rechazo' => $etapaQueRechaza, ':rechazo2' => $etapaQueRechaza]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error rechazarSemaforo [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    // $trimestre (1 a 4): el movimiento es de ese trimestre del seguimiento; 0 = del indicador completo
    public function registrarHistorialSemaforo($modulo, $formulacionId, $etapa, $accion, $usuarioId, $usuarioNombre, $rol = null, $motivo = null, $trimestre = 0) {
        try {
            $this->asegurarTablaTrimestres();
            $stmt = $this->db->prepare(
                "INSERT INTO semaforo_historial_144 (modulo, formulacion_id, trimestre, etapa, accion, usuario_id, usuario_nombre, rol, motivo)
                 VALUES (:modulo, :formulacion_id, :trimestre, :etapa, :accion, :usuario_id, :usuario_nombre, :rol, :motivo)"
            );
            return $stmt->execute([
                ':modulo' => $modulo,
                ':formulacion_id' => $formulacionId,
                ':trimestre' => (int)$trimestre,
                ':etapa' => $etapa,
                ':accion' => $accion,
                ':usuario_id' => $usuarioId,
                ':usuario_nombre' => $usuarioNombre,
                ':rol' => $rol,
                ':motivo' => $motivo
            ]);
        } catch (PDOException $e) {
            error_log("Error registrarHistorialSemaforo: " . $e->getMessage());
            return false;
        }
    }

    // ───────── Cambios hechos al seguimiento (para que el administrador vea los últimos al pasar el cursor) ─────────
    const CAMPOS_CAMBIO = [
        'trimestre1_seguimiento' => 'T1', 'trimestre2_seguimiento' => 'T2', 'trimestre3_seguimiento' => 'T3', 'trimestre4_seguimiento' => 'T4',
        'descripcion_sem1' => 'Descripción S1', 'descripcion_sem2' => 'Descripción S2',
        'logros' => 'Logros S1', 'logros_sem2' => 'Logros S2', 'limites' => 'Limitaciones S1', 'limites_sem2' => 'Limitaciones S2',
        'observacion_estado' => 'Observación S1', 'observacion_estado_sem2' => 'Observación S2',
        'acciones_fortalecimiento' => 'Acciones S1', 'acciones_fortalecimiento_sem2' => 'Acciones S2',
    ];

    private function asegurarTablaCambios() {
        $this->db->exec("CREATE TABLE IF NOT EXISTS seguimiento_cambios_144 (
            id INT AUTO_INCREMENT PRIMARY KEY,
            formulacion_id INT NOT NULL,
            usuario_id INT NULL,
            usuario_nombre VARCHAR(150) NULL,
            cambios TEXT NOT NULL,
            fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cambios_form (formulacion_id, fecha)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    // Compara el registro antes y después de guardar y deja constancia de qué campos del seguimiento cambiaron
    public function registrarCambioSeguimiento($formulacionId, $antes, $despues, $usuarioId, $usuarioNombre) {
        try {
            if (!is_array($antes) || !is_array($despues)) return;
            $norm = function ($v) { return trim((string)$v); };
            $dif = [];
            foreach (self::CAMPOS_CAMBIO as $col => $etq) {
                $a = $norm($antes[$col] ?? ''); $d = $norm($despues[$col] ?? '');
                if ($a === $d) continue;
                $corto = function ($s) { return mb_strlen($s, 'UTF-8') > 60 ? mb_substr($s, 0, 60, 'UTF-8') . '…' : $s; };
                $dif[] = ['campo' => $etq, 'antes' => $corto($a), 'despues' => $corto($d)];
            }
            if (!$dif) return;
            $this->asegurarTablaCambios();
            $this->db->prepare("INSERT INTO seguimiento_cambios_144 (formulacion_id, usuario_id, usuario_nombre, cambios) VALUES (:f, :u, :n, :c)")
                ->execute([':f' => (int)$formulacionId, ':u' => (int)$usuarioId, ':n' => mb_substr((string)$usuarioNombre, 0, 150, 'UTF-8'),
                           ':c' => json_encode($dif, JSON_UNESCAPED_UNICODE)]);
        } catch (PDOException $e) { error_log('registrarCambioSeguimiento: ' . $e->getMessage()); }
    }

    public function getUltimosCambiosSeguimiento($formulacionId, $limite = 3) {
        try {
            $this->asegurarTablaCambios();
            $q = $this->db->prepare("SELECT usuario_nombre, cambios, fecha FROM seguimiento_cambios_144 WHERE formulacion_id = :f ORDER BY id DESC LIMIT " . (int)$limite);
            $q->execute([':f' => (int)$formulacionId]);
            return array_map(function ($r) { return ['usuario' => $r['usuario_nombre'], 'fecha' => $r['fecha'], 'cambios' => json_decode($r['cambios'], true) ?: []]; }, $q->fetchAll());
        } catch (PDOException $e) { error_log('getUltimosCambiosSeguimiento: ' . $e->getMessage()); return []; }
    }

    // Quién aprobó cada etapa del semáforo del seguimiento: [formulacion_id][trimestre][etapa] => ['nombre', 'fecha'].
    // Cuenta la última aprobación de cada etapa posterior al último rechazo de ese trimestre (un rechazo reinicia el semáforo).
    public function getAprobadoresSeguimiento(array $ids) {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) return [];
        $out = [];
        try {
            $q = $this->db->query("SELECT formulacion_id, trimestre, etapa, accion, usuario_nombre, fecha_creacion
                                   FROM semaforo_historial_144
                                   WHERE modulo = 'seguimiento' AND formulacion_id IN (" . implode(',', $ids) . ")
                                   ORDER BY fecha_creacion ASC, id ASC");
            foreach ($q->fetchAll() as $r) {
                $f = (int)$r['formulacion_id']; $t = (int)$r['trimestre'];
                if ($r['accion'] === 'rechazado') { unset($out[$f][$t]); continue; }
                if ($r['accion'] === 'aprobado') $out[$f][$t][(int)$r['etapa']] = ['nombre' => $r['usuario_nombre'], 'fecha' => $r['fecha_creacion']];
            }
        } catch (PDOException $e) {
            error_log('getAprobadoresSeguimiento: ' . $e->getMessage());
        }
        return $out;
    }

    public function getHistorialSemaforo($modulo, $formulacionId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM semaforo_historial_144
                 WHERE modulo = :modulo AND formulacion_id = :formulacion_id
                 ORDER BY fecha_creacion ASC, id ASC"
            );
            $stmt->execute([':modulo' => $modulo, ':formulacion_id' => $formulacionId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getHistorialSemaforo: " . $e->getMessage());
            return [];
        }
    }

    // ───────────────────────── Aprobación del seguimiento por trimestre ─────────────────────────
    // Cada trimestre (1 a 4) tiene su propio flujo (estado, solicitud, etapa del semáforo y rechazo) en seguimiento_trimestres_144.
    // Las columnas de seguimiento de formulacion_144 quedan como RESUMEN del indicador, para que listas, informes y tablero sigan
    // igual: el seguimiento es «reportado» (estado 2) solo cuando los cuatro trimestres están aprobados.
    public function asegurarTablaTrimestres() {
        static $listo = false;
        if ($listo) return;
        try {
            if ($this->db->query("SHOW TABLES LIKE 'seguimiento_trimestres_144'")->rowCount() === 0) {
                $this->db->exec("CREATE TABLE seguimiento_trimestres_144 (
                    formulacion_id INT NOT NULL,
                    trimestre TINYINT NOT NULL,
                    estado TINYINT NOT NULL DEFAULT 0,
                    solicitud TINYINT NOT NULL DEFAULT 0,
                    semaforo_etapa TINYINT NOT NULL DEFAULT 0,
                    semaforo_rechazo_etapa TINYINT NOT NULL DEFAULT 0,
                    fecha_publicacion DATETIME NULL,
                    fecha_actualizacion DATETIME NULL,
                    PRIMARY KEY (formulacion_id, trimestre)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                $listo = true; // evita volver a entrar mientras se migra
                try {
                    // Lo que ya había pasa a los trimestres así:
                    //  · un seguimiento APROBADO (o cancelado) queda igual en los cuatro: era el indicador completo, y no debe perder
                    //    su condición de reportado por la migración;
                    //  · uno en construcción, en revisión o devuelto pasa al primer trimestre de cada semestre (T1 y T3), igual que
                    //    los valores y las evidencias; T2 y T4 empiezan en construcción.
                    $this->db->exec("INSERT INTO seguimiento_trimestres_144
                            (formulacion_id, trimestre, estado, solicitud, semaforo_etapa, semaforo_rechazo_etapa, fecha_publicacion, fecha_actualizacion)
                        SELECT f.id, t.n,
                               CASE WHEN f.estado_seguimiento IN (1, 2) THEN f.estado_seguimiento WHEN t.n IN (1, 3) THEN f.estado_seguimiento ELSE 0 END,
                               CASE WHEN f.estado_seguimiento = 2 OR t.n IN (1, 3) THEN f.solicitud_estado_seguimiento ELSE 0 END,
                               CASE WHEN f.estado_seguimiento = 2 OR t.n IN (1, 3) THEN f.semaforo_etapa_seguimiento ELSE 0 END,
                               CASE WHEN f.estado_seguimiento = 2 OR t.n IN (1, 3) THEN f.semaforo_rechazo_etapa_seguimiento ELSE 0 END,
                               CASE WHEN f.estado_seguimiento = 2 OR t.n IN (1, 3) THEN f.fecha_publicacion_seguimiento ELSE NULL END,
                               NOW()
                        FROM formulacion_144 f
                        JOIN (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4) t");
                    foreach ($this->db->query("SELECT id FROM formulacion_144")->fetchAll(PDO::FETCH_COLUMN) as $fid) {
                        $this->recalcularAgregadoSeguimiento((int)$fid);
                    }
                } catch (PDOException $e) {
                    $this->db->exec("DROP TABLE IF EXISTS seguimiento_trimestres_144"); // se vuelve a intentar en la próxima carga
                    $listo = false;
                    throw $e;
                }
            }
            // El historial de aprobación indica a qué trimestre corresponde cada movimiento (0 = el indicador completo)
            if ($this->db->query("SHOW TABLES LIKE 'semaforo_historial_144'")->rowCount() > 0
                && $this->db->query("SHOW COLUMNS FROM semaforo_historial_144 LIKE 'trimestre'")->rowCount() === 0) {
                $this->db->exec("ALTER TABLE semaforo_historial_144 ADD COLUMN trimestre TINYINT NOT NULL DEFAULT 0 AFTER formulacion_id");
            }
            $listo = true;
        } catch (PDOException $e) {
            error_log('Error asegurarTablaTrimestres: ' . $e->getMessage());
        }
    }

    // ───────────────────────── Cálculo del seguimiento (única fuente: servidor) ─────────────────────────
    // El valor de cada semestre sale de sus dos trimestres según el tipo de medición, y el cumplimiento de los semestres frente a la
    // meta anual de la formulación. Es la misma regla que muestra la pantalla (calcularCumplimientoSeguimiento en el JS), pero aquí
    // se aplica al guardar: así el semestre nunca queda distinto de sus trimestres (dos pestañas, un trimestre aprobado que no se
    // puede cambiar, una importación...).
    private static function numero($v) {
        if ($v === null) return null;
        $v = str_replace(',', '.', trim((string)$v));
        return ($v !== '' && is_numeric($v)) ? (float)$v : null;
    }

    // Combina los dos trimestres de un semestre: Promedio → promedio de los reportados; Último valor y Límite → el del último con dato;
    // Acumulado y Nuevo gestionado → suma. Sin ninguno reportado: null.
    public static function combinarTrimestres($a, $b, $tipo) {
        if ($a === null && $b === null) return null;
        if ($tipo === 'Promedio') {
            $vals = array_values(array_filter([$a, $b], function ($x) { return $x !== null; }));
            return array_sum($vals) / count($vals);
        }
        if ($tipo === 'Último valor reportado' || $tipo === 'Límite') return $b !== null ? $b : $a;
        return ($a ?? 0) + ($b ?? 0);
    }

    // Meta anual del indicador según su tipo de medición y las metas de formulación (lo que la pantalla llama «valor anual»)
    public static function metaAnual(array $f) {
        $tipo = (string)($f['tipo_medicion'] ?? '');
        $lb = self::numero($f['linea_base_meta'] ?? null);
        $m1 = self::numero($f['meta_s1'] ?? null);
        $m2 = self::numero($f['meta_s2'] ?? null);
        if ($tipo === 'Acumulado') return ($lb ?? 0) + ($m1 ?? 0) + ($m2 ?? 0);
        if ($tipo === 'Nuevo gestionado durante la vigencia') return ($m1 ?? 0) + ($m2 ?? 0);
        if ($tipo === 'Promedio') {
            $vals = array_values(array_filter([$m1, $m2], function ($x) { return $x !== null; }));
            return $vals ? array_sum($vals) / count($vals) : 0.0;
        }
        if ($tipo === 'Último valor reportado') return $m2 ?? ($m1 ?? $lb);
        if ($tipo === 'Límite') return $m2;
        return null;
    }

    // ['s1', 's2' (null si no hay dato), 'logrado', 'meta', 'pct'] de una fila con tipo_medicion, linea_base_meta, meta_s1/s2 y trimestre1..4_seguimiento
    public static function calcularSeguimiento(array $f) {
        $tipo = (string)($f['tipo_medicion'] ?? '');
        $t = [];
        foreach ([1, 2, 3, 4] as $i) $t[$i] = self::numero($f['trimestre' . $i . '_seguimiento'] ?? null);
        $s1 = $tipo === 'Límite' ? null : self::combinarTrimestres($t[1], $t[2], $tipo); // en «Límite» no se registra el semestre 1
        $s2 = self::combinarTrimestres($t[3], $t[4], $tipo);
        $lb = self::numero($f['linea_base_meta'] ?? null);

        $logrado = null;
        if ($tipo === 'Acumulado') {
            $logrado = ($s1 === null && $s2 === null) ? 0.0 : ($lb ?? 0) + ($s1 ?? 0) + ($s2 ?? 0); // la línea base sola no cuenta como avance
        } elseif ($tipo === 'Nuevo gestionado durante la vigencia') {
            $logrado = ($s1 ?? 0) + ($s2 ?? 0);
        } elseif ($tipo === 'Promedio') {
            $vals = array_values(array_filter([$s1, $s2], function ($x) { return $x !== null; }));
            $logrado = $vals ? array_sum($vals) / count($vals) : 0.0;
        } elseif ($tipo === 'Último valor reportado') {
            $logrado = $s2 !== null ? $s2 : $s1;
        } elseif ($tipo === 'Límite') {
            $logrado = $s2;
        }
        $logradoNum = $logrado ?? 0.0;

        $meta = self::metaAnual($f);
        if ($tipo === 'Límite') {
            // Lo declarado (semestre 2) no debe pasar el límite: igual o por debajo cumple; un 0 es el mejor resultado
            $pct = ($logrado !== null && $meta !== null && $logrado <= $meta) ? 100.0 : 0.0;
        } else {
            $pct = ($meta !== null && $meta > 0) ? ($logradoNum / $meta) * 100 : 0.0;
        }
        return ['s1' => $s1, 's2' => $s2, 'logrado' => $logradoNum, 'meta' => $meta, 'pct' => $pct];
    }

    // Recalcula y guarda semestre 1 y 2, meta ejecutada y % de avance a partir de los trimestres guardados
    public function recalcularSeguimientoDesdeTrimestres($id) {
        $q = $this->db->prepare("SELECT tipo_medicion, linea_base_meta, meta_s1, meta_s2,
                                        trimestre1_seguimiento, trimestre2_seguimiento, trimestre3_seguimiento, trimestre4_seguimiento
                                 FROM formulacion_144 WHERE id = :id");
        $q->execute([':id' => (int)$id]);
        $f = $q->fetch();
        if (!$f) return false;
        $c = self::calcularSeguimiento($f);
        $u = $this->db->prepare("UPDATE formulacion_144
                                 SET semestre1_seguimiento = :s1, semestre2_seguimiento = :s2, meta_ejecutada = :me, porcentaje_avance = :pct
                                 WHERE id = :id");
        return $u->execute([
            ':s1' => $c['s1'] === null ? null : round($c['s1'], 2),
            ':s2' => $c['s2'] === null ? null : round($c['s2'], 2),
            ':me' => round($c['logrado'], 2),
            ':pct' => round($c['pct'], 2),
            ':id' => (int)$id,
        ]);
    }

    // Trimestre vigente del plan (0 a 4): el que fijó a mano un administrador en el Dashboard o, si no, el del calendario. El seguimiento
    // se reporta trimestre vencido: T1 rige desde el 1 de abril, T2 desde el 1 de julio, T3 desde el 1 de octubre y T4 desde el 1 de febrero.
    public function getTrimestreVigente($formularioId, $anio) {
        try {
            $s = $this->db->prepare("SELECT valor FROM dashboard_config_144 WHERE clave = :c");
            $s->execute([':c' => 'trimestre_vigente_' . (int)$formularioId]);
            $manual = (int)$s->fetchColumn();
            if ($manual >= 1 && $manual <= 4) return $manual;
        } catch (PDOException $e) { /* sin la tabla del Dashboard todavía: se usa el calendario */ }
        $anio = (int)$anio ?: (int)date('Y');
        $ahora = time();
        if ($ahora >= strtotime(($anio + 1) . '-02-01')) return 4;
        if ($ahora >= strtotime($anio . '-10-01')) return 3;
        if ($ahora >= strtotime($anio . '-07-01')) return 2;
        if ($ahora >= strtotime($anio . '-04-01')) return 1;
        return 0;
    }

    // Flujo de aprobación de cada trimestre de varios indicadores: id => [trimestre => ['estado', 'solicitud', 'semaforo', 'rechazo']]
    public function getFlujoTrimestresVarios(array $ids) {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        $out = [];
        if (!$ids) return $out;
        try {
            $this->asegurarTablaTrimestres();
            $q = $this->db->query("SELECT formulacion_id, trimestre, estado, solicitud, semaforo_etapa, semaforo_rechazo_etapa
                                   FROM seguimiento_trimestres_144 WHERE formulacion_id IN (" . implode(',', $ids) . ")");
            foreach ($q->fetchAll() as $r) {
                $out[(int)$r['formulacion_id']][(int)$r['trimestre']] = ['estado' => (int)$r['estado'], 'solicitud' => (int)$r['solicitud'],
                    'semaforo' => (int)$r['semaforo_etapa'], 'rechazo' => (int)$r['semaforo_rechazo_etapa']];
            }
        } catch (PDOException $e) {
            error_log('Error getFlujoTrimestresVarios: ' . $e->getMessage());
        }
        return $out;
    }

    // Estado crudo de los cuatro trimestres tal como está guardado (los que no tienen fila están en construcción)
    private function leerTrimestres($id) {
        $out = [];
        foreach ([1, 2, 3, 4] as $t) $out[$t] = ['estado' => 0, 'solicitud' => 0, 'semaforo' => 0, 'rechazo' => 0, 'fecha_publicacion' => null];
        $q = $this->db->prepare("SELECT trimestre, estado, solicitud, semaforo_etapa, semaforo_rechazo_etapa, fecha_publicacion
                                 FROM seguimiento_trimestres_144 WHERE formulacion_id = :id");
        $q->execute([':id' => (int)$id]);
        foreach ($q->fetchAll() as $r) {
            $t = (int)$r['trimestre'];
            if (!isset($out[$t])) continue;
            $out[$t] = ['estado' => (int)$r['estado'], 'solicitud' => (int)$r['solicitud'], 'semaforo' => (int)$r['semaforo_etapa'],
                        'rechazo' => (int)$r['semaforo_rechazo_etapa'], 'fecha_publicacion' => $r['fecha_publicacion']];
        }
        return $out;
    }

    // [1..4 => ['estado', 'solicitud', 'semaforo', 'rechazo', 'fecha_publicacion']]. Un seguimiento cancelado lo está en los cuatro.
    public function getFlujoTrimestres($id) {
        try {
            $this->asegurarTablaTrimestres();
            $t = $this->leerTrimestres($id);
            $q = $this->db->prepare("SELECT estado_seguimiento FROM formulacion_144 WHERE id = :id");
            $q->execute([':id' => (int)$id]);
            if ((int)$q->fetchColumn() === 1) foreach ($t as $n => $x) $t[$n]['estado'] = 1;
            return $t;
        } catch (PDOException $e) {
            error_log('Error getFlujoTrimestres: ' . $e->getMessage());
            return [];
        }
    }

    // Misma forma que getEstadoFlujo (estado, solicitud, semaforo, creado_por_rol) pero de un trimestre
    public function getEstadoFlujoTrimestre($id, $trimestre) {
        try {
            $t = $this->getFlujoTrimestres($id)[(int)$trimestre] ?? null;
            if (!$t) return null;
            $q = $this->db->prepare("SELECT u.rol FROM formulacion_144 f LEFT JOIN usuarios u ON u.id = f.creado_por WHERE f.id = :id");
            $q->execute([':id' => (int)$id]);
            return ['estado' => $t['estado'], 'solicitud' => $t['solicitud'], 'semaforo' => $t['semaforo'], 'creado_por_rol' => $q->fetchColumn() ?: null];
        } catch (PDOException $e) {
            error_log('Error getEstadoFlujoTrimestre: ' . $e->getMessage());
            return null;
        }
    }

    private function guardarTrimestre($id, $trimestre, array $s) {
        $stmt = $this->db->prepare(
            "INSERT INTO seguimiento_trimestres_144 (formulacion_id, trimestre, estado, solicitud, semaforo_etapa, semaforo_rechazo_etapa, fecha_publicacion, fecha_actualizacion)
             VALUES (:id, :t, :e, :s, :sem, :rech, :fp, NOW())
             ON DUPLICATE KEY UPDATE estado = VALUES(estado), solicitud = VALUES(solicitud), semaforo_etapa = VALUES(semaforo_etapa),
                 semaforo_rechazo_etapa = VALUES(semaforo_rechazo_etapa), fecha_publicacion = VALUES(fecha_publicacion), fecha_actualizacion = NOW()"
        );
        $stmt->execute([':id' => (int)$id, ':t' => (int)$trimestre, ':e' => $s['estado'], ':s' => $s['solicitud'], ':sem' => $s['semaforo'],
                        ':rech' => $s['rechazo'], ':fp' => $s['fecha_publicacion']]);
    }

    // Deja los cuatro trimestres en el mismo estado (publicar o devolver a borrador el seguimiento completo)
    public function fijarTrimestres($id, $estado) {
        try {
            $this->asegurarTablaTrimestres();
            $aprobado = (int)$estado === 2;
            foreach ([1, 2, 3, 4] as $t) {
                $this->guardarTrimestre($id, $t, ['estado' => (int)$estado, 'solicitud' => $aprobado ? 1 : 0, 'semaforo' => $aprobado ? 4 : 0,
                                                  'rechazo' => 0, 'fecha_publicacion' => $aprobado ? date('Y-m-d H:i:s') : null]);
            }
            $this->recalcularAgregadoSeguimiento($id);
            return true;
        } catch (PDOException $e) {
            error_log('Error fijarTrimestres: ' . $e->getMessage());
            return false;
        }
    }

    // Publica solo los trimestres indicados (superadministrador), sin esperar las etapas que les faltan: quedan aprobados por Planeación.
    // Devuelve los trimestres publicados, o false si la formulación no está publicada.
    public function publicarTrimestres($id, array $trimestres, $usuarioId = 0, $usuarioNombre = '', $rol = null) {
        try {
            $this->asegurarTablaTrimestres();
            $q = $this->db->prepare("SELECT estado_formulacion FROM formulacion_144 WHERE id = :id");
            $q->execute([':id' => (int)$id]);
            if ((int)$q->fetchColumn() !== 2) return false;
            $actual = $this->getFlujoTrimestres($id);
            $publicados = [];
            foreach (array_unique(array_map('intval', $trimestres)) as $t) {
                if ($t < 1 || $t > 4 || ($actual[$t]['estado'] ?? 0) !== 0) continue;
                $this->guardarTrimestre($id, $t, ['estado' => 2, 'solicitud' => 1, 'semaforo' => 4, 'rechazo' => 0, 'fecha_publicacion' => date('Y-m-d H:i:s')]);
                $this->registrarHistorialSemaforo('seguimiento', (int)$id, 4, 'aprobado', $usuarioId, $usuarioNombre, $rol,
                    'Publicado por el superadministrador', $t);
                $publicados[] = $t;
            }
            if ($publicados) $this->recalcularAgregadoSeguimiento($id);
            return $publicados;
        } catch (PDOException $e) {
            error_log('Error publicarTrimestres: ' . $e->getMessage());
            return false;
        }
    }

    // Cuántos indicadores del formulario tienen cada trimestre (1 a 4) SIN aprobar: [1 => n, 2 => n, 3 => n, 4 => n]. Es lo que todavía se puede
    // publicar con «Publicar todos»: un trimestre aprobado en todos los indicadores queda en 0 y no se ofrece. Los cancelados no cuentan.
    public function getPendientesPublicarTrimestres($formularioId) {
        $pend = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        try {
            $this->asegurarTablaTrimestres();
            $q = $this->db->prepare("SELECT id, tipo_medicion FROM formulacion_144 WHERE formulario_id = :f AND estado_formulacion = 2 AND estado_seguimiento != 1");
            $q->execute([':f' => (int)$formularioId]);
            $filas = $q->fetchAll();
            $flujos = $this->getFlujoTrimestresVarios(array_map('intval', array_column($filas, 'id')));
            foreach ($filas as $f) {
                foreach ([1, 2, 3, 4] as $t) {
                    if ($f['tipo_medicion'] === 'Límite' && $t <= 2) continue; // no aplica: no cuenta como pendiente
                    if ((($flujos[(int)$f['id']][$t]['estado'] ?? 0)) !== 2) $pend[$t]++;
                }
            }
        } catch (PDOException $e) {
            error_log('Error getPendientesPublicarTrimestres: ' . $e->getMessage());
        }
        return $pend;
    }

    // Publica los trimestres indicados en TODOS los indicadores del formulario (administrador), aunque estén vacíos o no apliquen
    // (T1 y T2 de «Límite»). Solo se omiten los ya aprobados y los seguimientos cancelados.
    // Devuelve ['indicadores' => n, 'trimestres' => n, 'sin_valor' => 0] o false.
    public function publicarTrimestresFormulario($formularioId, array $trimestres, $usuarioId = 0, $usuarioNombre = '', $rol = null) {
        try {
            $this->asegurarColumnasDescripcionSemestres();
            $q = $this->db->prepare("SELECT id, tipo_medicion, trimestre1_seguimiento, trimestre2_seguimiento, trimestre3_seguimiento, trimestre4_seguimiento
                                     FROM formulacion_144 WHERE formulario_id = :f AND estado_formulacion = 2 AND estado_seguimiento != 1");
            $q->execute([':f' => (int)$formularioId]);
            $res = ['indicadores' => 0, 'trimestres' => 0, 'sin_valor' => 0];
            foreach ($q->fetchAll() as $r) {
                $flujo = $this->getFlujoTrimestres((int)$r['id']);
                $validos = [];
                foreach (array_unique(array_map('intval', $trimestres)) as $t) {
                    if ($t < 1 || $t > 4 || ($flujo[$t]['estado'] ?? 0) !== 0) continue;
                    $validos[] = $t; // se publica todo, aunque el trimestre esté vacío o no aplique (T1 y T2 de «Límite»)
                }
                if (!$validos) continue;
                $pub = $this->publicarTrimestres((int)$r['id'], $validos, $usuarioId, $usuarioNombre, $rol);
                if ($pub) { $res['indicadores']++; $res['trimestres'] += count($pub); }
            }
            return $res;
        } catch (PDOException $e) {
            error_log('Error publicarTrimestresFormulario: ' . $e->getMessage());
            return false;
        }
    }

    // Resume los cuatro trimestres en las columnas de seguimiento del indicador:
    //  · estado: 2 (reportado) solo con los cuatro aprobados; un cancelado (1) se mantiene
    //  · solicitud: 1 si algún trimestre está en revisión, si no 2 si alguno está devuelto, si no 0
    //  · semáforo: la etapa más atrasada entre los que están en revisión; 4 si todos están aprobados
    public function recalcularAgregadoSeguimiento($id) {
        $t = $this->leerTrimestres($id);
        // En «Límite» el semestre 1 (T1 y T2) no aplica: basta con T3 y T4
        $q = $this->db->prepare("SELECT tipo_medicion, estado_seguimiento FROM formulacion_144 WHERE id = :id");
        $q->execute([':id' => (int)$id]);
        $fila = $q->fetch();
        if (!$fila) return;
        // Un seguimiento cancelado se queda cancelado: aunque sus trimestres lleguen a 2 no pasa a «reportado»
        if ((int)$fila['estado_seguimiento'] === 1) return;
        $aplican = $fila['tipo_medicion'] === 'Límite' ? [3, 4] : [1, 2, 3, 4];
        $todos = count(array_filter($t, function ($x, $n) use ($aplican) { return in_array($n, $aplican, true) && $x['estado'] === 2; }, ARRAY_FILTER_USE_BOTH)) === count($aplican);
        $enRev = array_filter($t, function ($x) { return $x['estado'] === 0 && $x['solicitud'] === 1; });
        $dev   = array_filter($t, function ($x) { return $x['estado'] === 0 && $x['solicitud'] === 2; });
        $sol   = $todos || $enRev ? 1 : ($dev ? 2 : 0);
        $sem   = $todos ? 4 : ($enRev ? min(array_column($enRev, 'semaforo')) : 0);
        $rech  = $dev ? max(array_column($dev, 'rechazo')) : 0;
        // La fecha va antes que el estado: MySQL evalúa las asignaciones de izquierda a derecha
        $stmt = $this->db->prepare(
            "UPDATE formulacion_144
             SET fecha_publicacion_seguimiento = CASE WHEN :todos1 = 1 AND estado_seguimiento != 2 THEN NOW() ELSE fecha_publicacion_seguimiento END,
                 estado_seguimiento = CASE WHEN :todos2 = 1 THEN 2 WHEN estado_seguimiento = 1 THEN 1 ELSE 0 END,
                 solicitud_estado_seguimiento = :sol, semaforo_etapa_seguimiento = :sem, semaforo_rechazo_etapa_seguimiento = :rech,
                 fecha_actualizacion = NOW()
             WHERE id = :id"
        );
        $stmt->execute([':todos1' => $todos ? 1 : 0, ':todos2' => $todos ? 1 : 0, ':sol' => $sol, ':sem' => $sem, ':rech' => $rech, ':id' => (int)$id]);
    }

    // Solicita la aprobación de un trimestre (1) o reinicia su solicitud (0): como actualizarSolicitudEstado, pero de un trimestre
    public function actualizarSolicitudTrimestre($id, $trimestre, $solicitud, $nivelCreador = null) {
        try {
            $this->asegurarTablaTrimestres();
            // Lectura y escritura bajo bloqueo de fila: si otro usuario aprueba este trimestre justo ahora, no se le pisa
            $this->db->beginTransaction();
            $this->db->prepare("INSERT IGNORE INTO seguimiento_trimestres_144 (formulacion_id, trimestre) VALUES (:id, :t)")
                     ->execute([':id' => (int)$id, ':t' => (int)$trimestre]);
            $q = $this->db->prepare("SELECT estado, solicitud, semaforo_etapa, semaforo_rechazo_etapa, fecha_publicacion
                                     FROM seguimiento_trimestres_144 WHERE formulacion_id = :id AND trimestre = :t FOR UPDATE");
            $q->execute([':id' => (int)$id, ':t' => (int)$trimestre]);
            $r = $q->fetch();
            if (!$r || (int)$r['estado'] !== 0) { $this->db->rollBack(); return false; } // solo un trimestre sin aprobar se solicita o reinicia
            $s = ['estado' => 0, 'solicitud' => (int)$solicitud, 'semaforo' => (int)$r['semaforo_etapa'],
                  'rechazo' => (int)$r['semaforo_rechazo_etapa'], 'fecha_publicacion' => $r['fecha_publicacion']];
            if ((int)$solicitud === 1) {
                $s['rechazo'] = 0;
                if ($nivelCreador !== null && $nivelCreador > 0) $s['semaforo'] = max($s['semaforo'], (int)$nivelCreador);
            } elseif ((int)$solicitud === 0) {
                $s['semaforo'] = 0;
                $s['rechazo'] = 0;
            }
            $this->guardarTrimestre($id, $trimestre, $s);
            $this->db->commit();
            $this->recalcularAgregadoSeguimiento($id);
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('Error actualizarSolicitudTrimestre: ' . $e->getMessage());
            return false;
        }
    }

    // Aprueba la etapa $etapaNueva de un trimestre (la 4 lo deja aprobado). Igual que transicionarSemaforo, bajo bloqueo de fila.
    public function transicionarSemaforoTrimestre($id, $trimestre, $etapaNueva, $nivelCreador) {
        try {
            $this->asegurarTablaTrimestres();
            $this->db->beginTransaction();
            $this->db->prepare("INSERT IGNORE INTO seguimiento_trimestres_144 (formulacion_id, trimestre) VALUES (:id, :t)")
                     ->execute([':id' => (int)$id, ':t' => (int)$trimestre]);
            $q = $this->db->prepare("SELECT estado, solicitud, semaforo_etapa FROM seguimiento_trimestres_144 WHERE formulacion_id = :id AND trimestre = :t FOR UPDATE");
            $q->execute([':id' => (int)$id, ':t' => (int)$trimestre]);
            $r = $q->fetch();
            if (!$r) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'El trimestre no existe']; }
            if ((int)$r['estado'] !== 0) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'El trimestre ya no es un borrador']; }
            if ((int)$r['solicitud'] !== 1) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'Primero se debe solicitar la aprobación']; }
            $actual = max((int)$r['semaforo_etapa'], (int)$nivelCreador);
            if ((int)$etapaNueva !== $actual + 1) { $this->db->rollBack(); return ['ok' => false, 'motivo' => 'El trimestre cambió de etapa: recarga la página']; }
            $u = $this->db->prepare("UPDATE seguimiento_trimestres_144
                                     SET semaforo_etapa = :e, estado = :est, fecha_publicacion = CASE WHEN :est2 = 2 THEN NOW() ELSE fecha_publicacion END, fecha_actualizacion = NOW()
                                     WHERE formulacion_id = :id AND trimestre = :t");
            $u->execute([':e' => (int)$etapaNueva, ':est' => (int)$etapaNueva === 4 ? 2 : 0, ':est2' => (int)$etapaNueva === 4 ? 2 : 0, ':id' => (int)$id, ':t' => (int)$trimestre]);
            $this->db->commit();
            $this->recalcularAgregadoSeguimiento($id);
            return ['ok' => true, 'motivo' => ''];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('Error transicionarSemaforoTrimestre: ' . $e->getMessage());
            return ['ok' => false, 'motivo' => 'No se pudo guardar'];
        }
    }

    public function rechazarSemaforoTrimestre($id, $trimestre, $etapaQueRechaza) {
        try {
            $this->asegurarTablaTrimestres();
            $stmt = $this->db->prepare(
                "UPDATE seguimiento_trimestres_144 SET semaforo_etapa = 0, solicitud = 2, semaforo_rechazo_etapa = :rechazo, fecha_actualizacion = NOW()
                 WHERE formulacion_id = :id AND trimestre = :t AND semaforo_etapa < :rechazo2 AND estado = 0 AND solicitud = 1"
            );
            $stmt->execute([':id' => (int)$id, ':t' => (int)$trimestre, ':rechazo' => (int)$etapaQueRechaza, ':rechazo2' => (int)$etapaQueRechaza]);
            if ($stmt->rowCount() === 0) return false;
            $this->recalcularAgregadoSeguimiento($id);
            return true;
        } catch (PDOException $e) {
            error_log('Error rechazarSemaforoTrimestre: ' . $e->getMessage());
            return false;
        }
    }

    public function getDistribucionFacultades($formulacionId) {
        // Se prueba de la versión más completa a la más simple, por si aún no se ejecutó toda la
        // migración de seguimiento por facultad (así lo que ya existe se sigue cargando)
        $this->asegurarColumnasDescripcionSemestres();
        $columnas = [
            'facultad_id, observacion, distribucion, seguimiento_sem1, seguimiento_sem2, seguimiento_descripcion, seguimiento_descripcion2',
            'facultad_id, observacion, distribucion, seguimiento_sem1, seguimiento_sem2, seguimiento_descripcion',
            'facultad_id, observacion, distribucion, seguimiento_sem1, seguimiento_sem2',
            'facultad_id, observacion, distribucion',
        ];
        foreach ($columnas as $i => $cols) {
            try {
                $stmt = $this->db->prepare(
                    "SELECT {$cols} FROM formulacion_distribucion_facultad_144 WHERE formulacion_id = :fid"
                );
                $stmt->execute([':fid' => $formulacionId]);
                return $stmt->fetchAll();
            } catch (PDOException $e) {
                if ($i === count($columnas) - 1) {
                    error_log("Error getDistribucionFacultades: " . $e->getMessage());
                }
            }
        }
        return [];
    }

    // Facultades con valor en la distribución de cada indicador del formulario: [formulacion_id => [facultad_id, ...]]
    public function getFacultadesConDistribucion($formularioId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT d.formulacion_id, d.facultad_id
                 FROM formulacion_distribucion_facultad_144 d
                 JOIN formulacion_144 f ON f.id = d.formulacion_id
                 WHERE f.formulario_id = :fid AND d.distribucion > 0"
            );
            $stmt->execute([':fid' => $formularioId]);
            $mapa = [];
            foreach ($stmt->fetchAll() as $r) $mapa[(int)$r['formulacion_id']][] = (int)$r['facultad_id'];
            return $mapa;
        } catch (PDOException $e) {
            error_log("Error getFacultadesConDistribucion: " . $e->getMessage());
            return [];
        }
    }

    // Facultades que pueden ver y registrar el seguimiento de cada indicador: las que tienen meta en la distribución y,
    // en los indicadores gestionados desde facultades, todas (una facultad sin meta también puede reportar lo que hace)
    public function getFacultadesConAcceso($formularioId) {
        $mapa = $this->getFacultadesConDistribucion($formularioId);
        try {
            $stmt = $this->db->prepare(
                "SELECT f.id AS formulacion_id, fa.id AS facultad_id
                 FROM formulacion_144 f JOIN facultades fa ON fa.estado = 1
                 WHERE f.formulario_id = :fid AND f.estado_formulacion = 2 AND f.gestionado_facultades = '1'"
            );
            $stmt->execute([':fid' => $formularioId]);
            foreach ($stmt->fetchAll() as $r) {
                $mapa[(int)$r['formulacion_id']][] = (int)$r['facultad_id'];
            }
            foreach ($mapa as $k => $ids) $mapa[$k] = array_values(array_unique($ids));
        } catch (PDOException $e) {
            error_log('Error getFacultadesConAcceso: ' . $e->getMessage());
        }
        return $mapa;
    }

    // La facultad del usuario es la que tiene el mismo nombre que su dependencia (sin acentos ni mayúsculas)
    // Ids de las facultades del usuario: las que tienen el mismo nombre que cualquiera de sus dependencias
    // (la principal y las asociadas en "Responsable de"), sin importar mayúsculas ni tildes.
    public function getFacultadesDelUsuario($usuarioId, $cargoId) {
        $ids = [];
        foreach ($this->getNombresDependenciasUsuario($usuarioId, $cargoId) as $nombre) {
            $id = $this->getFacultadIdPorNombre($nombre);
            if ($id > 0) $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    public function getFacultadIdPorNombre($nombre) {
        $norm = function ($s) { return $this->normalizarNombre($s); };
        $buscado = $norm($nombre);
        if ($buscado === '') return 0;
        foreach ($this->getFacultades() as $fac) {
            if ($norm($fac['nombre']) === $buscado) return (int)$fac['id'];
        }
        return 0;
    }

    // $descripcion = descripción del semestre 1; $descripcion2 = descripción del semestre 2
    public function guardarSeguimientoFacultad($formulacionId, $facultadId, $sem1, $sem2, $descripcion = null, $descripcion2 = null) {
        $this->asegurarColumnasDescripcionSemestres();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO formulacion_distribucion_facultad_144 (formulacion_id, facultad_id, distribucion, seguimiento_sem1, seguimiento_sem2, seguimiento_descripcion, seguimiento_descripcion2)
                 VALUES (:fid, :facid, 0, :s1, :s2, :descr, :descr2)
                 ON DUPLICATE KEY UPDATE seguimiento_sem1 = VALUES(seguimiento_sem1), seguimiento_sem2 = VALUES(seguimiento_sem2),
                                         seguimiento_descripcion = VALUES(seguimiento_descripcion),
                                         seguimiento_descripcion2 = VALUES(seguimiento_descripcion2)"
            );
            return $stmt->execute([':fid' => $formulacionId, ':facid' => $facultadId, ':s1' => $sem1, ':s2' => $sem2, ':descr' => $descripcion, ':descr2' => $descripcion2]);
        } catch (PDOException $e) {
            error_log("Error guardarSeguimientoFacultad: " . $e->getMessage());
            return false;
        }
    }

    public function guardarDistribucionFacultad($formulacionId, $facultadId, $observacion, $distribucion) {
        if (!is_finite((float)$distribucion) || (float)$distribucion < 0) return false;
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO formulacion_distribucion_facultad_144 (formulacion_id, facultad_id, observacion, distribucion)
                 VALUES (:fid, :facid, :obs, :dist)
                 ON DUPLICATE KEY UPDATE observacion = VALUES(observacion), distribucion = VALUES(distribucion)"
            );
            return $stmt->execute([
                ':fid' => $formulacionId,
                ':facid' => $facultadId,
                ':obs' => $observacion,
                ':dist' => $distribucion,
            ]);
        } catch (PDOException $e) {
            error_log("Error guardarDistribucionFacultad: " . $e->getMessage());
            return false;
        }
    }

    public function eliminar($modulo, $id) {
        try {
            $tabla = $this->modulos[$modulo]['tabla'];
            $stmt = $this->db->prepare("DELETE FROM {$tabla} WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error eliminar [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    public function duplicar($modulo, $id, $nuevo_nombre, $creado_por = 1) {
        try {
            $original = $this->getById($modulo, $id);
            if (!$original) return false;
            
            $tabla = $this->modulos[$modulo]['tabla'];
            
            $stmt = $this->db->prepare("INSERT INTO {$tabla} 
                                        (formulario_id, nombre_borrador, facultad_id, anio, linea_estrategica, objetivo, 
                                         estrategia, motor_desarrollo, proyecto, meta_resultado, 
                                         ponderacion_proyectos, actividad_proyecto, ponderacion_actividades, 
                                         responsable_formulacion, id_indicador, gestionado_facultades,
                                         nombre_indicador, formula_medicion, frecuencia_medicion,
                                         unidad_medida, tipo_medicion, descripcion_indicador,
                                         planes_institucionales,
                                         linea_base_meta, anio_base_meta, meta_s1, meta_s2,
                                         indicador, meta_programada, meta_ejecutada, 
                                         porcentaje_avance, fecha_seguimiento, observaciones, responsable_seguimiento,
                                         gestion_sem1, gestion_sem2, vigencia, descripcion_gestion,
                                         tabla_fila1_sem1, tabla_fila1_sem2, tabla_fila2_sem1, tabla_fila2_sem2, tabla_fila3_sem1, tabla_fila3_sem2,
                                         estado_formulacion, estado_seguimiento, creado_por) 
                                        VALUES 
                                        (:formulario_id, :nombre, :facultad_id, :anio, :linea_estrategica, :objetivo,
                                         :estrategia, :motor_desarrollo, :proyecto, :meta_resultado,
                                         :ponderacion_proyectos, :actividad_proyecto, :ponderacion_actividades,
                                         :responsable_formulacion, :id_indicador, :gestionado_facultades,
                                         :nombre_indicador, :formula_medicion, :frecuencia_medicion,
                                         :unidad_medida, :tipo_medicion, :descripcion_indicador,
                                         :planes_institucionales,
                                         :linea_base_meta, :anio_base_meta, :meta_s1, :meta_s2,
                                         :indicador, :meta_programada, :meta_ejecutada,
                                         :porcentaje_avance, :fecha_seguimiento, :observaciones, :responsable_seguimiento,
                                         :gestion_sem1, :gestion_sem2, :vigencia, :descripcion_gestion,
                                         :tabla_fila1_sem1, :tabla_fila1_sem2, :tabla_fila2_sem1, :tabla_fila2_sem2, :tabla_fila3_sem1, :tabla_fila3_sem2,
                                         0, 0, :creado_por)");
            
            return $stmt->execute([
                ':formulario_id' => $original['formulario_id'],
                ':nombre' => $nuevo_nombre,
                ':facultad_id' => $original['facultad_id'],
                ':anio' => $original['anio'],
                ':linea_estrategica' => $original['linea_estrategica'],
                ':objetivo' => $original['objetivo'],
                ':estrategia' => $original['estrategia'],
                ':motor_desarrollo' => $original['motor_desarrollo'],
                ':proyecto' => $original['proyecto'],
                ':meta_resultado' => $original['meta_resultado'],
                ':ponderacion_proyectos' => $original['ponderacion_proyectos'],
                ':actividad_proyecto' => $original['actividad_proyecto'],
                ':ponderacion_actividades' => $original['ponderacion_actividades'],
                ':responsable_formulacion' => $original['responsable_formulacion'],
                ':id_indicador' => $original['id_indicador'],
                ':gestionado_facultades' => $original['gestionado_facultades'],
                ':nombre_indicador' => $original['nombre_indicador'],
                ':formula_medicion' => $original['formula_medicion'],
                ':frecuencia_medicion' => $original['frecuencia_medicion'],
                ':unidad_medida' => $original['unidad_medida'],
                ':tipo_medicion' => $original['tipo_medicion'],
                ':descripcion_indicador' => $original['descripcion_indicador'],
                ':planes_institucionales' => $original['planes_institucionales'],
                ':linea_base_meta' => $original['linea_base_meta'],
                ':anio_base_meta' => $original['anio_base_meta'],
                ':meta_s1' => $original['meta_s1'],
                ':meta_s2' => $original['meta_s2'],
                ':indicador' => $original['indicador'],
                ':meta_programada' => $original['meta_programada'],
                ':meta_ejecutada' => $original['meta_ejecutada'],
                ':porcentaje_avance' => $original['porcentaje_avance'],
                ':fecha_seguimiento' => $original['fecha_seguimiento'],
                ':observaciones' => $original['observaciones'],
                ':responsable_seguimiento' => $original['responsable_seguimiento'],
                ':gestion_sem1' => $original['gestion_sem1'],
                ':gestion_sem2' => $original['gestion_sem2'],
                ':vigencia' => $original['vigencia'],
                ':descripcion_gestion' => $original['descripcion_gestion'],
                ':tabla_fila1_sem1' => $original['tabla_fila1_sem1'],
                ':tabla_fila1_sem2' => $original['tabla_fila1_sem2'],
                ':tabla_fila2_sem1' => $original['tabla_fila2_sem1'],
                ':tabla_fila2_sem2' => $original['tabla_fila2_sem2'],
                ':tabla_fila3_sem1' => $original['tabla_fila3_sem1'],
                ':tabla_fila3_sem2' => $original['tabla_fila3_sem2'],
                ':creado_por' => $creado_por
            ]);
        } catch (PDOException $e) {
            error_log("Error duplicar [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerTodosLosFormularios() {
        try {
            $stmt = $this->db->prepare("SELECT id, titulo, descripcion, fecha_inicio, fecha_fin FROM formularios WHERE estado = 1 ORDER BY id DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obtenerTodosLosFormularios: " . $e->getMessage());
            return [];
        }
    }

    public function verificarTabla($modulo) {
        try {
            $tabla = $this->modulos[$modulo]['tabla'];
            $stmt = $this->db->prepare("SHOW TABLES LIKE '{$tabla}'");
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error verificarTabla [{$modulo}]: " . $e->getMessage());
            return false;
        }
    }
    
    public function actualizarGestionSemestral($id, $data) {
        try {
            $tabla = $this->modulos['formulacion']['tabla'];
            
            $sets = [];
            $params = [':id' => $id];
            
            $camposPermitidos = [
                'gestion_sem1', 'gestion_sem2', 'vigencia', 'descripcion_gestion',
                'tabla_fila1_sem1', 'tabla_fila1_sem2',
                'tabla_fila2_sem1', 'tabla_fila2_sem2',
                'tabla_fila3_sem1', 'tabla_fila3_sem2'
            ];
            
            foreach ($camposPermitidos as $campo) {
                if (isset($data[$campo])) {
                    $sets[] = "{$campo} = :{$campo}";
                    $params[":{$campo}"] = $data[$campo];
                }
            }
            
            if (empty($sets)) {
                return true;
            }
            
            $sets[] = "fecha_actualizacion = NOW()";
            $sql = "UPDATE {$tabla} SET " . implode(', ', $sets) . " WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error actualizarGestionSemestral: " . $e->getMessage());
            return false;
        }
    }

    public function getGestionFacultad($formulacion_id, $facultad_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM gestion_facultad_144 WHERE formulacion_id = :fid AND facultad_id = :facid LIMIT 1"
            );
            $stmt->execute([':fid' => $formulacion_id, ':facid' => $facultad_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error getGestionFacultad: " . $e->getMessage());
            return null;
        }
    }

    public function guardarGestionFacultad($formulacion_id, $facultad_id, $data) {
        try {
            $campos = ['sem1', 'sem2', 'vigencia', 'seguimiento_sem1', 'seguimiento_sem2', 'descripcion_gestion'];
            $params = [':fid' => $formulacion_id, ':facid' => $facultad_id];
            foreach ($campos as $campo) {
                $params[":{$campo}"] = $data[$campo] ?? null;
            }

            $sql = "INSERT INTO gestion_facultad_144 (formulacion_id, facultad_id, sem1, sem2, vigencia, seguimiento_sem1, seguimiento_sem2, descripcion_gestion)
                    VALUES (:fid, :facid, :sem1, :sem2, :vigencia, :seguimiento_sem1, :seguimiento_sem2, :descripcion_gestion)
                    ON DUPLICATE KEY UPDATE
                        sem1 = VALUES(sem1),
                        sem2 = VALUES(sem2),
                        vigencia = VALUES(vigencia),
                        seguimiento_sem1 = VALUES(seguimiento_sem1),
                        seguimiento_sem2 = VALUES(seguimiento_sem2),
                        descripcion_gestion = VALUES(descripcion_gestion),
                        fecha_actualizacion = NOW()";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error guardarGestionFacultad: " . $e->getMessage());
            return false;
        }
    }

    public function getFilterPreference($usuario_id, $formulario_id, $modulo) {
        try {
            $stmt = $this->db->prepare(
                "SELECT tipo_filtro, valor_filtro FROM user_filter_preferences
                 WHERE usuario_id = :uid AND formulario_id = :fid AND modulo = :mod LIMIT 1"
            );
            $stmt->execute([':uid' => $usuario_id, ':fid' => $formulario_id, ':mod' => $modulo]);
            $row = $stmt->fetch();
            return $row ?: ['tipo_filtro' => 'todos', 'valor_filtro' => null];
        } catch (PDOException $e) {
            error_log("Error getFilterPreference: " . $e->getMessage());
            return ['tipo_filtro' => 'todos', 'valor_filtro' => null];
        }
    }

    public function saveFilterPreference($usuario_id, $formulario_id, $modulo, $tipo_filtro, $valor_filtro) {
        try {
            // Si tipo_filtro es un ENUM antiguo, se amplía a VARCHAR para admitir filtros nuevos (p. ej. 'por_aprobar')
            $col = $this->db->query("SHOW COLUMNS FROM user_filter_preferences LIKE 'tipo_filtro'")->fetch(PDO::FETCH_ASSOC);
            if ($col && stripos($col['Type'], 'enum') === 0) {
                $this->db->exec("ALTER TABLE user_filter_preferences MODIFY tipo_filtro VARCHAR(30) NOT NULL DEFAULT 'todos'");
            }
            $stmt = $this->db->prepare(
                "INSERT INTO user_filter_preferences (usuario_id, formulario_id, modulo, tipo_filtro, valor_filtro)
                 VALUES (:uid, :fid, :mod, :tipo, :valor)
                 ON DUPLICATE KEY UPDATE tipo_filtro = VALUES(tipo_filtro), valor_filtro = VALUES(valor_filtro)"
            );
            return $stmt->execute([
                ':uid'   => $usuario_id,
                ':fid'   => $formulario_id,
                ':mod'   => $modulo,
                ':tipo'  => $tipo_filtro,
                ':valor' => $valor_filtro ?: null,
            ]);
        } catch (PDOException $e) {
            error_log("Error saveFilterPreference: " . $e->getMessage());
            return false;
        }
    }

    // ───────────────────────── Evidencias (archivos del seguimiento) ─────────────────────────
    // facultad_id = 0 → evidencias del indicador; > 0 → evidencias de esa facultad.
    private function asegurarTablaEvidencias() {
        static $listo = false;
        if ($listo) return;
        $this->db->exec("CREATE TABLE IF NOT EXISTS evidencias_144 (
            id INT AUTO_INCREMENT PRIMARY KEY,
            formulacion_id INT NOT NULL,
            facultad_id INT NOT NULL DEFAULT 0,
            nombre_original VARCHAR(255) NOT NULL,
            ruta VARCHAR(500) NOT NULL,
            tamano INT NOT NULL DEFAULT 0,
            usuario_id INT NULL,
            fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_evidencia_item (formulacion_id, facultad_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // Cada semestre tiene sus propias evidencias (las ya cargadas quedan en el semestre 1)
        if ($this->db->query("SHOW COLUMNS FROM evidencias_144 LIKE 'semestre'")->rowCount() === 0) {
            $this->db->exec("ALTER TABLE evidencias_144 ADD COLUMN semestre TINYINT NOT NULL DEFAULT 1 AFTER facultad_id");
        }
        // Las evidencias del indicador (facultad_id = 0) se llevan por trimestre (1 a 4; `semestre` sigue guardando el semestre al que
        // pertenece). Las que ya existían pasan al primer trimestre de su semestre: semestre 1 → T1, semestre 2 → T3. En las de facultad es 0.
        if ($this->db->query("SHOW COLUMNS FROM evidencias_144 LIKE 'trimestre'")->rowCount() === 0) {
            $this->db->exec("ALTER TABLE evidencias_144 ADD COLUMN trimestre TINYINT NOT NULL DEFAULT 0 AFTER semestre");
            $this->db->exec("UPDATE evidencias_144 SET trimestre = IF(semestre = 2, 3, 1) WHERE facultad_id = 0");
        }
        $listo = true;
    }

    // $trimestre > 0: solo ese trimestre (las de facultad sin trimestre cuentan en el primero de su semestre); 0: el semestre completo
    public function getEvidencias($formulacionId, $facultadId = 0, $semestre = 1, $trimestre = 0) {
        try {
            $this->asegurarTablaEvidencias();
            $stmt = $this->db->prepare("SELECT id, nombre_original, ruta, tamano, fecha_creacion, semestre, trimestre
                                        FROM evidencias_144 WHERE formulacion_id = :f AND facultad_id = :fac AND semestre = :sem"
                                        . ((int)$trimestre > 0 ? ((int)$facultadId !== 0 && (int)$trimestre % 2 === 1 ? " AND trimestre IN (:tri, 0)" : " AND trimestre = :tri") : "") . " ORDER BY id");
            $params = [':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':sem' => (int)$semestre];
            if ((int)$trimestre > 0) $params[':tri'] = (int)$trimestre;
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Error getEvidencias: ' . $e->getMessage());
            return [];
        }
    }

    // ['general' => [semestre => n], 'trimestres' => [trimestre => n], 'facultades' => [facultad_id => [semestre => n]]]
    public function getResumenEvidencias($formulacionId) {
        $res = ['general' => [1 => 0, 2 => 0], 'trimestres' => [1 => 0, 2 => 0, 3 => 0, 4 => 0], 'facultades' => [], 'facultades_tri' => []];
        try {
            $this->asegurarTablaEvidencias();
            $stmt = $this->db->prepare("SELECT facultad_id, semestre, trimestre, COUNT(*) AS n FROM evidencias_144 WHERE formulacion_id = :f GROUP BY facultad_id, semestre, trimestre");
            $stmt->execute([':f' => (int)$formulacionId]);
            foreach ($stmt->fetchAll() as $r) {
                $sem = (int)$r['semestre'] === 2 ? 2 : 1;
                if ((int)$r['facultad_id'] === 0) {
                    $res['general'][$sem] += (int)$r['n'];
                    $tri = (int)$r['trimestre'] >= 1 && (int)$r['trimestre'] <= 4 ? (int)$r['trimestre'] : ($sem === 2 ? 3 : 1);
                    $res['trimestres'][$tri] += (int)$r['n'];
                } else {
                    $fid = (int)$r['facultad_id'];
                    $tri = (int)$r['trimestre'] >= 1 && (int)$r['trimestre'] <= 4 ? (int)$r['trimestre'] : ($sem === 2 ? 3 : 1);
                    $res['facultades'][$fid][$sem] = ($res['facultades'][$fid][$sem] ?? 0) + (int)$r['n'];
                    $res['facultades_tri'][$fid][$tri] = ($res['facultades_tri'][$fid][$tri] ?? 0) + (int)$r['n'];
                }
            }
        } catch (PDOException $e) {
            error_log('Error getResumenEvidencias: ' . $e->getMessage());
        }
        return $res;
    }

    public function contarEvidencias($formulacionId, $facultadId = 0, $semestre = 1, $trimestre = 0) {
        return count($this->getEvidencias($formulacionId, $facultadId, $semestre, $trimestre));
    }

    public function guardarEvidencia($formulacionId, $facultadId, $nombreOriginal, $ruta, $tamano, $usuarioId, $semestre = 1, $trimestre = 0) {
        try {
            $this->asegurarTablaEvidencias();
            $stmt = $this->db->prepare("INSERT INTO evidencias_144 (formulacion_id, facultad_id, semestre, trimestre, nombre_original, ruta, tamano, usuario_id)
                                        VALUES (:f, :fac, :sem, :tri, :n, :r, :t, :u)");
            $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':sem' => (int)$semestre, ':tri' => (int)$trimestre, ':n' => $nombreOriginal,
                            ':r' => $ruta, ':t' => (int)$tamano, ':u' => $usuarioId ?: null]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log('Error guardarEvidencia: ' . $e->getMessage());
            return 0;
        }
    }

    public function getEvidencia($id) {
        try {
            $this->asegurarTablaEvidencias();
            $stmt = $this->db->prepare("SELECT * FROM evidencias_144 WHERE id = :id");
            $stmt->execute([':id' => (int)$id]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log('Error getEvidencia: ' . $e->getMessage());
            return null;
        }
    }

    public function eliminarEvidencia($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM evidencias_144 WHERE id = :id");
            return $stmt->execute([':id' => (int)$id]);
        } catch (PDOException $e) {
            error_log('Error eliminarEvidencia: ' . $e->getMessage());
            return false;
        }
    }

    public function getNombreFacultad($facultadId) {
        try {
            $stmt = $this->db->prepare("SELECT nombre FROM facultades WHERE id = :id");
            $stmt->execute([':id' => (int)$facultadId]);
            $n = $stmt->fetchColumn();
            return $n === false ? null : $n;
        } catch (PDOException $e) {
            return null;
        }
    }

    // Bloqueo de las casillas de seguimiento por trimestre (se configura en Editar formulario → Campos).
    // bloqueo_t1..t4: 1 = trimestre bloqueado. Las columnas se crean solas y heredan el bloqueo que tenía su semestre.
    public static function asegurarColumnasBloqueoTrimestres(PDO $db) {
        static $listo = false;
        if ($listo) return;
        try {
            $existe = function ($col) use ($db) { return $db->query("SHOW COLUMNS FROM formularios LIKE '" . $col . "'")->rowCount() > 0; };
            foreach ([1, 2, 3, 4] as $t) {
                $col = 'bloqueo_t' . $t;
                if ($existe($col)) continue;
                $db->exec("ALTER TABLE formularios ADD COLUMN " . $col . " TINYINT(1) NOT NULL DEFAULT 0");
                $anterior = $t <= 2 ? 'bloqueo_sem1' : 'bloqueo_sem2';
                if ($existe($anterior)) $db->exec("UPDATE formularios SET " . $col . " = " . $anterior);
            }
            if (!$existe('bloqueo_excepto_admin')) $db->exec("ALTER TABLE formularios ADD COLUMN bloqueo_excepto_admin TINYINT(1) NOT NULL DEFAULT 0");
            $listo = true;
        } catch (PDOException $e) {
            error_log('Error asegurarColumnasBloqueoTrimestres: ' . $e->getMessage());
        }
    }

    // t1..t4 = trimestre bloqueado. sem1 / sem2 = semestre cerrado (sus dos trimestres bloqueados): aplica a lo que se
    // registra por semestre (estado de proyectos, facultades y concertación)
    public static function leerBloqueos(PDO $db, $formularioId) {
        self::asegurarColumnasBloqueoTrimestres($db);
        $r = [];
        try {
            $stmt = $db->prepare("SELECT bloqueo_t1, bloqueo_t2, bloqueo_t3, bloqueo_t4, bloqueo_excepto_admin FROM formularios WHERE id = :id");
            $stmt->execute([':id' => (int)$formularioId]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('Error leerBloqueos: ' . $e->getMessage());
        }
        $b = [];
        foreach ([1, 2, 3, 4] as $t) $b['t' . $t] = (int)($r['bloqueo_t' . $t] ?? 0) === 1;
        $b['sem1'] = $b['t1'] && $b['t2'];
        $b['sem2'] = $b['t3'] && $b['t4'];
        $b['excepto_admin'] = (int)($r['bloqueo_excepto_admin'] ?? 0) === 1;
        return $b;
    }

    public function getBloqueos($formularioId) {
        return self::leerBloqueos($this->db, $formularioId);
    }

    // Descripción por semestre: del indicador (formulacion_144) y de cada facultad (distribución). Las columnas se crean solas.
    public function asegurarColumnasDescripcionSemestres() {
        static $listo = false;
        if ($listo) return;
        try {
            $cols = [
                ['formulacion_144', 'descripcion_sem1', 'TEXT NULL'],
                ['formulacion_144', 'descripcion_sem2', 'TEXT NULL'],
                // Estado de proyectos del semestre 2 (logros, limites, observacion_estado y acciones_fortalecimiento son los del semestre 1)
                ['formulacion_144', 'logros_sem2', 'TEXT NULL'],
                ['formulacion_144', 'limites_sem2', 'TEXT NULL'],
                ['formulacion_144', 'observacion_estado_sem2', 'TEXT NULL'],
                ['formulacion_144', 'acciones_fortalecimiento_sem2', 'TEXT NULL'],
                ['formulacion_distribucion_facultad_144', 'seguimiento_descripcion2', 'TEXT NULL'],
            ];
            foreach ($cols as [$tabla, $col, $def]) {
                if ($this->db->query("SHOW COLUMNS FROM {$tabla} LIKE '{$col}'")->rowCount() === 0) {
                    $this->db->exec("ALTER TABLE {$tabla} ADD COLUMN {$col} {$def}");
                }
            }
            // Cada semestre se divide en dos trimestres (T1 y T2 → semestre 1; T3 y T4 → semestre 2). El valor del semestre se
            // calcula con ellos; los valores que ya había quedan en el primer trimestre de su semestre (T1 y T3)
            if ($this->db->query("SHOW COLUMNS FROM formulacion_144 LIKE 'trimestre1_seguimiento'")->rowCount() === 0) {
                foreach ([1, 2, 3, 4] as $t) {
                    $this->db->exec("ALTER TABLE formulacion_144 ADD COLUMN trimestre{$t}_seguimiento DECIMAL(15,2) NULL");
                }
                $this->db->exec("UPDATE formulacion_144 SET trimestre1_seguimiento = semestre1_seguimiento, trimestre3_seguimiento = semestre2_seguimiento");
            }
            $this->asegurarTablaTrimestres();
            $listo = true;
        } catch (PDOException $e) {
            error_log('Error asegurarColumnasDescripcionSemestres: ' . $e->getMessage());
        }
    }

    // ───────── Concertaciones: lo que reporta cada facultad se concierta contra su meta propuesta ─────────
    // Una fila por indicador, facultad y trimestre (semestre = el del trimestre). concertado = 1 cuando la meta hecha quedó concertada.
    public function asegurarTablaConcertaciones() {
        static $listo = false;
        if ($listo) return;
        $this->db->exec("CREATE TABLE IF NOT EXISTS concertaciones_144 (
            id INT AUTO_INCREMENT PRIMARY KEY,
            formulacion_id INT NOT NULL,
            facultad_id INT NOT NULL,
            semestre TINYINT NOT NULL,
            concertado TINYINT(1) NOT NULL DEFAULT 0,
            valor_concertado DECIMAL(12,2) NULL,
            observacion TEXT NULL,
            usuario_id INT NULL,
            fecha_actualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_concertacion (formulacion_id, facultad_id, semestre)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        foreach ([
            'aprobado' => 'TINYINT(1) NOT NULL DEFAULT 0', 'aprobado_por' => 'INT NULL', 'fecha_aprobado' => 'DATETIME NULL',
            // Debate de la meta real: cada lado propone su valor; el superadministrador aprueba el valor final
            'valor_facultad' => 'DECIMAL(12,2) NULL', 'valor_vicerrectoria' => 'DECIMAL(12,2) NULL', 'valor_final' => 'DECIMAL(12,2) NULL',
            'usuario_facultad' => 'INT NULL', 'fecha_facultad' => 'DATETIME NULL', 'usuario_vice' => 'INT NULL', 'fecha_vice' => 'DATETIME NULL',
            // Cada declarante explica su valor
            'descripcion_facultad' => 'TEXT NULL', 'descripcion_vicerrectoria' => 'TEXT NULL',
            // Flujo: al concertar se envía al superadministrador, que aprueba (y el valor pasa al seguimiento) o rechaza
            'enviado' => 'TINYINT(1) NOT NULL DEFAULT 0', 'fecha_envio' => 'DATETIME NULL', 'usuario_envio' => 'INT NULL',
            'rechazado' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'valor_previo' => 'DECIMAL(12,2) NULL', 'previo_existia' => 'TINYINT(1) NOT NULL DEFAULT 0',
            // Descripción del valor concertado (es la que queda en el seguimiento por facultades) y la que había antes de aprobar
            'descripcion_concertada' => 'TEXT NULL', 'descripcion_previa' => 'TEXT NULL',
        ] as $col => $def) {
            if ($this->db->query("SHOW COLUMNS FROM concertaciones_144 LIKE '{$col}'")->rowCount() === 0) {
                $this->db->exec("ALTER TABLE concertaciones_144 ADD COLUMN {$col} {$def}");
            }
        }
        // Concertación por trimestre (como el seguimiento): lo que ya había por semestre queda en su primer trimestre (T1 y T3)
        if ($this->db->query("SHOW COLUMNS FROM concertaciones_144 LIKE 'trimestre'")->rowCount() === 0) {
            $this->db->exec("ALTER TABLE concertaciones_144 ADD COLUMN trimestre TINYINT NOT NULL DEFAULT 0 AFTER semestre");
        }
        if ($this->db->query("SHOW INDEX FROM concertaciones_144 WHERE Key_name = 'uq_concertacion'")->rowCount() > 0) {
            $this->db->exec("UPDATE concertaciones_144 SET trimestre = semestre * 2 - 1 WHERE trimestre = 0");
            $this->db->exec("ALTER TABLE concertaciones_144 DROP INDEX uq_concertacion, ADD UNIQUE KEY uq_concertacion_tri (formulacion_id, facultad_id, trimestre)");
        }
        $listo = true;
    }

    // [formulacion_id => ['facultades' => n, 's1' => concertadas, 's2' => concertadas]] de los indicadores con distribución
    public function getResumenConcertaciones($formularioId) {
        $res = [];
        try {
            $this->asegurarTablaConcertaciones();
            // Cuentan las facultades con meta y las que no la tienen pero reportaron algo
            try {
                $stmt = $this->db->prepare(
                    "SELECT d.formulacion_id, COUNT(*) AS n
                     FROM formulacion_distribucion_facultad_144 d JOIN formulacion_144 f ON f.id = d.formulacion_id
                     WHERE f.formulario_id = :fid AND (d.distribucion > 0 OR d.seguimiento_sem1 IS NOT NULL OR d.seguimiento_sem2 IS NOT NULL)
                     GROUP BY d.formulacion_id"
                );
                $stmt->execute([':fid' => (int)$formularioId]);
            } catch (PDOException $e) {
                $stmt = $this->db->prepare(
                    "SELECT d.formulacion_id, COUNT(*) AS n
                     FROM formulacion_distribucion_facultad_144 d JOIN formulacion_144 f ON f.id = d.formulacion_id
                     WHERE f.formulario_id = :fid AND d.distribucion > 0 GROUP BY d.formulacion_id"
                );
                $stmt->execute([':fid' => (int)$formularioId]);
            }
            foreach ($stmt->fetchAll() as $r) $res[(int)$r['formulacion_id']] = ['facultades' => (int)$r['n'], 's1' => 0, 's2' => 0];

            $q = $this->db->prepare(
                "SELECT c.formulacion_id, c.semestre, COUNT(*) AS n
                 FROM concertaciones_144 c JOIN formulacion_144 f ON f.id = c.formulacion_id
                 JOIN formulacion_distribucion_facultad_144 d ON d.formulacion_id = c.formulacion_id AND d.facultad_id = c.facultad_id
                 WHERE f.formulario_id = :fid AND c.concertado = 1 GROUP BY c.formulacion_id, c.semestre"
            );
            $q->execute([':fid' => (int)$formularioId]);
            foreach ($q->fetchAll() as $r) {
                $id = (int)$r['formulacion_id'];
                if (isset($res[$id])) $res[$id][(int)$r['semestre'] === 2 ? 's2' : 's1'] = (int)$r['n'];
            }
        } catch (PDOException $e) {
            error_log('Error getResumenConcertaciones: ' . $e->getMessage());
        }
        return $res;
    }

    // [facultad_id => [trimestre => fila]] con las propuestas de cada lado, quién las puso y la aprobación
    public function getConcertaciones($formulacionId) {
        $res = [];
        try {
            $this->asegurarTablaConcertaciones();
            $stmt = $this->db->prepare(
                "SELECT c.facultad_id, c.semestre, c.trimestre, c.valor_facultad, c.valor_vicerrectoria, c.valor_final, c.aprobado, c.fecha_aprobado, c.fecha_facultad, c.fecha_vice,
                        c.usuario_facultad AS uf_id, c.usuario_vice AS uv_id,
                        c.descripcion_facultad, c.descripcion_vicerrectoria, c.descripcion_concertada, c.enviado, c.rechazado, c.fecha_envio, ue.nombre AS usuario_envio_nombre,
                        uf.nombre AS usuario_facultad, uv.nombre AS usuario_vice, ua.nombre AS aprobador
                 FROM concertaciones_144 c
                 LEFT JOIN usuarios uf ON uf.id = c.usuario_facultad
                 LEFT JOIN usuarios uv ON uv.id = c.usuario_vice
                 LEFT JOIN usuarios ua ON ua.id = c.aprobado_por
                 LEFT JOIN usuarios ue ON ue.id = c.usuario_envio
                 WHERE c.formulacion_id = :f AND c.facultad_id > 0"
            );
            $stmt->execute([':f' => (int)$formulacionId]);
            foreach ($stmt->fetchAll() as $r) $res[(int)$r['facultad_id']][(int)$r['trimestre']] = $r;
        } catch (PDOException $e) {
            error_log('Error getConcertaciones: ' . $e->getMessage());
        }
        return $res;
    }

    // Todas las propuestas del formulario: [formulacion_id => [facultad_id => [trimestre => ['vf' =>, 'vv' =>, 'aprobado' =>]]]]
    public function getTodasConcertaciones($formularioId) {
        $res = [];
        try {
            $this->asegurarTablaConcertaciones();
            $stmt = $this->db->prepare(
                "SELECT c.formulacion_id, c.facultad_id, c.trimestre, c.valor_facultad, c.valor_vicerrectoria, c.aprobado, c.enviado
                 FROM concertaciones_144 c JOIN formulacion_144 f ON f.id = c.formulacion_id
                 WHERE f.formulario_id = :fid AND c.facultad_id > 0"
            );
            $stmt->execute([':fid' => (int)$formularioId]);
            foreach ($stmt->fetchAll() as $r) {
                $res[(int)$r['formulacion_id']][(int)$r['facultad_id']][(int)$r['trimestre']] = [
                    'vf' => $r['valor_facultad'] !== null ? (float)$r['valor_facultad'] : null,
                    'vv' => $r['valor_vicerrectoria'] !== null ? (float)$r['valor_vicerrectoria'] : null,
                    'aprobado' => (int)$r['aprobado'] === 1,
                    'enviado' => (int)$r['enviado'] === 1,
                ];
            }
        } catch (PDOException $e) {
            error_log('Error getTodasConcertaciones: ' . $e->getMessage());
        }
        return $res;
    }

    private static function semestreDe($trimestre) { return (int)$trimestre <= 2 ? 1 : 2; }

    // Propuesta de un lado ('facultad' o 'vicerrectoria') para un trimestre de una facultad. $valor null = borrar la propuesta
    public function guardarPropuesta($formulacionId, $facultadId, $trimestre, $lado, $valor, $usuarioId) {
        $col = $lado === 'facultad' ? 'valor_facultad' : 'valor_vicerrectoria';
        $ucol = $lado === 'facultad' ? 'usuario_facultad' : 'usuario_vice';
        $fcol = $lado === 'facultad' ? 'fecha_facultad' : 'fecha_vice';
        try {
            $this->asegurarTablaConcertaciones();
            if ($valor !== null) $valor = round((float)$valor, 2);
            // Si el valor cambia, lo enviado deja de valer: hay que volver a concertar. Si es el mismo, no se toca el
            // estado (enviado/rechazado van antes de la columna del valor para comparar contra el valor anterior).
            $stmt = $this->db->prepare(
                "INSERT INTO concertaciones_144 (formulacion_id, facultad_id, semestre, trimestre, concertado, {$col}, {$ucol}, {$fcol}, enviado, rechazado)
                 VALUES (:f, :fac, :s, :t, 0, :v, :u, NOW(), 0, 0)
                 ON DUPLICATE KEY UPDATE enviado = IF(aprobado = 1 OR {$col} <=> VALUES({$col}), enviado, 0),
                                         rechazado = IF(aprobado = 1 OR {$col} <=> VALUES({$col}), rechazado, 0),
                                         {$ucol} = IF(aprobado = 1 OR {$col} <=> VALUES({$col}), {$ucol}, VALUES({$ucol})),
                                         {$fcol} = IF(aprobado = 1 OR {$col} <=> VALUES({$col}), {$fcol}, VALUES({$fcol})),
                                         {$col} = IF(aprobado = 1, {$col}, VALUES({$col}))"
            );
            return $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':s' => self::semestreDe($trimestre), ':t' => (int)$trimestre, ':v' => $valor, ':u' => $usuarioId ?: null]);
        } catch (PDOException $e) {
            error_log('Error guardarPropuesta: ' . $e->getMessage());
            return false;
        }
    }

    // Descripción con la que un lado explica su valor ($texto vacío = borrarla)
    public function guardarDescripcion($formulacionId, $facultadId, $trimestre, $lado, $texto, $usuarioId) {
        $col = $lado === 'facultad' ? 'descripcion_facultad' : 'descripcion_vicerrectoria';
        $ucol = $lado === 'facultad' ? 'usuario_facultad' : 'usuario_vice';
        $fcol = $lado === 'facultad' ? 'fecha_facultad' : 'fecha_vice';
        try {
            $this->asegurarTablaConcertaciones();
            $stmt = $this->db->prepare(
                "INSERT INTO concertaciones_144 (formulacion_id, facultad_id, semestre, trimestre, concertado, {$col}, {$ucol}, {$fcol})
                 VALUES (:f, :fac, :s, :tri, 0, :t, :u, NOW())
                 ON DUPLICATE KEY UPDATE {$col} = VALUES({$col}), {$ucol} = VALUES({$ucol}), {$fcol} = VALUES({$fcol})"
            );
            return $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':s' => self::semestreDe($trimestre), ':tri' => (int)$trimestre, ':t' => $texto === '' ? null : $texto, ':u' => $usuarioId ?: null]);
        } catch (PDOException $e) {
            error_log('Error guardarDescripcion: ' . $e->getMessage());
            return false;
        }
    }

    // Aprobación de la meta real de una facultad en un semestre (solo superadministrador)
    // Valor del seguimiento de una facultad en un semestre (null si no hay)
    private function leerSeguimientoFacultad($formulacionId, $facultadId, $semestre) {
        $col = (int)$semestre === 2 ? 'seguimiento_sem2' : 'seguimiento_sem1';
        $stmt = $this->db->prepare("SELECT {$col} FROM formulacion_distribucion_facultad_144 WHERE formulacion_id = :f AND facultad_id = :fac");
        $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId]);
        $v = $stmt->fetchColumn();
        return ($v === false || $v === null || $v === '') ? null : (float)$v;
    }

    // Descripción del seguimiento de una facultad en un semestre (null si no hay)
    private function leerDescripcionFacultad($formulacionId, $facultadId, $semestre) {
        $this->asegurarColumnasDescripcionSemestres();
        $col = (int)$semestre === 2 ? 'seguimiento_descripcion2' : 'seguimiento_descripcion';
        $stmt = $this->db->prepare("SELECT {$col} FROM formulacion_distribucion_facultad_144 WHERE formulacion_id = :f AND facultad_id = :fac");
        $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId]);
        $v = $stmt->fetchColumn();
        return ($v === false || $v === null || trim((string)$v) === '') ? null : $v;
    }

    private function escribirDescripcionFacultad($formulacionId, $facultadId, $semestre, $texto) {
        $this->asegurarColumnasDescripcionSemestres();
        $col = (int)$semestre === 2 ? 'seguimiento_descripcion2' : 'seguimiento_descripcion';
        $stmt = $this->db->prepare(
            "INSERT INTO formulacion_distribucion_facultad_144 (formulacion_id, facultad_id, distribucion, {$col}) VALUES (:f, :fac, 0, :t)
             ON DUPLICATE KEY UPDATE {$col} = VALUES({$col})"
        );
        $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':t' => $texto]);
    }

    // Descripción del valor concertado: solo existe tras concertar y es la que queda en el seguimiento por facultades
    public function guardarDescripcionConcertada($formulacionId, $facultadId, $trimestre, $texto) {
        try {
            $this->asegurarTablaConcertaciones();
            $this->asegurarColumnasDescripcionSemestres();
            $this->db->beginTransaction();
            $clave = [':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':t' => (int)$trimestre];
            $q = $this->db->prepare("SELECT aprobado FROM concertaciones_144 WHERE formulacion_id = :f AND facultad_id = :fac AND trimestre = :t");
            $q->execute($clave);
            if ((int)$q->fetchColumn() !== 1) { $this->db->rollBack(); return false; }
            $u = $this->db->prepare("UPDATE concertaciones_144 SET descripcion_concertada = :d WHERE formulacion_id = :f AND facultad_id = :fac AND trimestre = :t");
            $u->execute($clave + [':d' => $texto === '' ? null : $texto]);
            $sem = self::semestreDe($trimestre);
            $this->escribirDescripcionFacultad($formulacionId, $facultadId, $sem, $this->descripcionAprobada($this->leerAprobadosSemestre($formulacionId, $facultadId, $sem)));
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('Error guardarDescripcionConcertada: ' . $e->getMessage());
            return false;
        }
    }

    // [trimestre => fila] de los trimestres ya aprobados de un semestre
    private function leerAprobadosSemestre($formulacionId, $facultadId, $semestre) {
        $stmt = $this->db->prepare("SELECT trimestre, valor_final, descripcion_concertada FROM concertaciones_144
                                    WHERE formulacion_id = :f AND facultad_id = :fac AND semestre = :s AND aprobado = 1 ORDER BY trimestre");
        $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':s' => (int)$semestre]);
        $res = [];
        foreach ($stmt->fetchAll() as $r) $res[(int)$r['trimestre']] = $r;
        return $res;
    }

    // Descripción del semestre a partir de sus trimestres concertados (null si ninguno tiene)
    private function descripcionAprobada(array $aprobados) {
        $textos = [];
        foreach ($aprobados as $t => $r) {
            if (trim((string)$r['descripcion_concertada']) !== '') $textos[$t] = $r['descripcion_concertada'];
        }
        if (!$textos) return null;
        if (count($textos) === 1) return reset($textos);
        $lineas = [];
        foreach ($textos as $t => $texto) $lineas[] = 'T' . $t . ': ' . $texto;
        return implode("\n", $lineas);
    }

    // Valor del semestre a partir de sus trimestres concertados, con la misma regla del seguimiento
    private function valorSemestreAprobado($formulacionId, array $aprobados, $semestre) {
        $stmt = $this->db->prepare("SELECT tipo_medicion FROM formulacion_144 WHERE id = :id");
        $stmt->execute([':id' => (int)$formulacionId]);
        $primero = (int)$semestre === 2 ? 3 : 1;
        $v = self::combinarTrimestres(self::numero($aprobados[$primero]['valor_final'] ?? null),
                                      self::numero($aprobados[$primero + 1]['valor_final'] ?? null), (string)$stmt->fetchColumn());
        return $v === null ? null : round($v, 2);
    }

    private function escribirSeguimientoFacultad($formulacionId, $facultadId, $semestre, $valor) {
        $col = (int)$semestre === 2 ? 'seguimiento_sem2' : 'seguimiento_sem1';
        $stmt = $this->db->prepare(
            "INSERT INTO formulacion_distribucion_facultad_144 (formulacion_id, facultad_id, distribucion, {$col}) VALUES (:f, :fac, 0, :v)
             ON DUPLICATE KEY UPDATE {$col} = VALUES({$col})"
        );
        $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':v' => $valor]);
    }

    // Aprueba (o retira la aprobación de) la meta real de una facultad en un trimestre. Solo superadministrador.
    // Al aprobar, el semestre del seguimiento por facultades se calcula con sus trimestres aprobados; al retirar la última
    // aprobación del semestre, se restaura lo que había (la copia «previa» se comparte entre los dos trimestres).
    public function guardarAprobacion($formulacionId, $facultadId, $trimestre, $aprobado, $valorFinal, $usuarioId) {
        try {
            $this->asegurarTablaConcertaciones();
            $this->asegurarColumnasDescripcionSemestres();
            $this->db->beginTransaction();
            $sem = self::semestreDe($trimestre);
            // Bloqueo de las filas del semestre: dos peticiones simultáneas no pueden aprobar (ni retirar) dos veces
            $q = $this->db->prepare("SELECT trimestre, aprobado, valor_previo, previo_existia, descripcion_previa FROM concertaciones_144
                                     WHERE formulacion_id = :f AND facultad_id = :fac AND semestre = :s FOR UPDATE");
            $q->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':s' => $sem]);
            $r = $otro = null;
            foreach ($q->fetchAll() as $x) {
                if ((int)$x['trimestre'] === (int)$trimestre) $r = $x;
                elseif ((int)$x['aprobado'] === 1) $otro = $x;
            }
            $yaAprobado = $r && (int)$r['aprobado'] === 1;

            if ($aprobado) {
                if ($yaAprobado) { $this->db->rollBack(); return false; }
                $valorFinal = round((float)$valorFinal, 2);
                if ($otro) {
                    $previo = (int)$otro['previo_existia'] === 1 ? $otro['valor_previo'] : null;
                    $descPrevia = $otro['descripcion_previa'];
                } else {
                    $previo = $this->leerSeguimientoFacultad($formulacionId, $facultadId, $sem);
                    $descPrevia = $this->leerDescripcionFacultad($formulacionId, $facultadId, $sem);
                }
                $stmt = $this->db->prepare(
                    "INSERT INTO concertaciones_144 (formulacion_id, facultad_id, semestre, trimestre, concertado, aprobado, valor_final, aprobado_por, fecha_aprobado, enviado, rechazado, valor_previo, previo_existia, descripcion_previa, descripcion_concertada)
                     VALUES (:f, :fac, :s, :t, 1, 1, :v, :u, NOW(), 0, 0, :pv, :pe, :dp, NULL)
                     ON DUPLICATE KEY UPDATE concertado = 1, aprobado = 1, valor_final = VALUES(valor_final), aprobado_por = VALUES(aprobado_por), fecha_aprobado = NOW(),
                                             enviado = 0, rechazado = 0, valor_previo = VALUES(valor_previo), previo_existia = VALUES(previo_existia),
                                             descripcion_previa = VALUES(descripcion_previa), descripcion_concertada = NULL"
                );
                $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':s' => $sem, ':t' => (int)$trimestre, ':v' => $valorFinal, ':u' => $usuarioId ?: null,
                                ':pv' => $previo, ':pe' => $previo === null ? 0 : 1, ':dp' => $descPrevia]);
                $this->escribirSeguimientoFacultad($formulacionId, $facultadId, $sem,
                    $this->valorSemestreAprobado($formulacionId, $this->leerAprobadosSemestre($formulacionId, $facultadId, $sem), $sem));
            } else {
                // Desconcertar solo tiene sentido sobre un valor aprobado: si no, se dejaría el seguimiento de la facultad en blanco
                if (!$yaAprobado) { $this->db->rollBack(); return false; }
                $stmt = $this->db->prepare(
                    "UPDATE concertaciones_144 SET concertado = 0, aprobado = 0, valor_final = NULL, aprobado_por = NULL, fecha_aprobado = NULL, enviado = 0, valor_previo = NULL, previo_existia = 0,
                            descripcion_concertada = NULL, descripcion_previa = NULL
                     WHERE formulacion_id = :f AND facultad_id = :fac AND trimestre = :t"
                );
                $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':t' => (int)$trimestre]);
                $quedan = $this->leerAprobadosSemestre($formulacionId, $facultadId, $sem);
                if ($quedan) {
                    $valor = $this->valorSemestreAprobado($formulacionId, $quedan, $sem);
                    $desc = $this->descripcionAprobada($quedan) ?? $r['descripcion_previa'];
                } else {
                    $valor = ((int)$r['previo_existia'] === 1 && $r['valor_previo'] !== null) ? (float)$r['valor_previo'] : null;
                    $desc = $r['descripcion_previa'];
                }
                $this->escribirDescripcionFacultad($formulacionId, $facultadId, $sem, $desc);
                $this->escribirSeguimientoFacultad($formulacionId, $facultadId, $sem, $valor);
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('Error guardarAprobacion: ' . $e->getMessage());
            return false;
        }
    }

    // Envía al superadministrador lo concertado entre la facultad y la vicerrectoría
    public function enviarConcertacion($formulacionId, $facultadId, $trimestre, $usuarioId) {
        try {
            $this->asegurarTablaConcertaciones();
            $stmt = $this->db->prepare(
                "UPDATE concertaciones_144 SET enviado = 1, rechazado = 0, fecha_envio = NOW(), usuario_envio = :u
                 WHERE formulacion_id = :f AND facultad_id = :fac AND trimestre = :t AND aprobado = 0"
            );
            $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':t' => (int)$trimestre, ':u' => $usuarioId ?: null]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Error enviarConcertacion: ' . $e->getMessage());
            return false;
        }
    }

    // El superadministrador rechaza: vuelve al debate y se debe seguir concertando
    public function rechazarConcertacion($formulacionId, $facultadId, $trimestre) {
        try {
            $this->asegurarTablaConcertaciones();
            $stmt = $this->db->prepare(
                "UPDATE concertaciones_144 SET enviado = 0, rechazado = 1 WHERE formulacion_id = :f AND facultad_id = :fac AND trimestre = :t AND aprobado = 0 AND enviado = 1"
            );
            $stmt->execute([':f' => (int)$formulacionId, ':fac' => (int)$facultadId, ':t' => (int)$trimestre]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Error rechazarConcertacion: ' . $e->getMessage());
            return false;
        }
    }

    // [formulacion_id => [facultad_id => fila]] con meta propuesta y seguimiento de cada facultad (matriz de Concertaciones)
    public function getMatrizConcertacion($formularioId) {
        $this->asegurarColumnasDescripcionSemestres();
        $variantes = [
            'd.facultad_id, d.distribucion, d.seguimiento_sem1, d.seguimiento_sem2, d.seguimiento_descripcion, d.seguimiento_descripcion2',
            'd.facultad_id, d.distribucion, d.seguimiento_sem1, d.seguimiento_sem2, d.seguimiento_descripcion',
            'd.facultad_id, d.distribucion',
        ];
        foreach ($variantes as $i => $cols) {
            try {
                $stmt = $this->db->prepare(
                    "SELECT d.formulacion_id, {$cols} FROM formulacion_distribucion_facultad_144 d
                     JOIN formulacion_144 f ON f.id = d.formulacion_id WHERE f.formulario_id = :fid"
                );
                $stmt->execute([':fid' => (int)$formularioId]);
                $res = [];
                foreach ($stmt->fetchAll() as $r) $res[(int)$r['formulacion_id']][(int)$r['facultad_id']] = $r;
                return $res;
            } catch (PDOException $e) {
                if ($i === count($variantes) - 1) error_log('Error getMatrizConcertacion: ' . $e->getMessage());
            }
        }
        return [];
    }
}
?>