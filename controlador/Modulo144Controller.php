<?php
// controlador/Modulo144Controller.php
require_once 'modelo/Modulo144Model.php';
require_once __DIR__ . '/../config/roles_helper.php';

class Modulo144Controller {
    private $model;

    public function __construct() {
        $this->model = new Modulo144Model();
    }

    public function index() {
        $id = $_GET['id'] ?? 0;
        
        if (empty($id) || !is_numeric($id) || $id <= 0) {
            $this->mostrarError('ID de formulario no válido', $id);
            return;
        }

        $formulario = $this->model->verificarFormulario($id);
        
        if (!$formulario) {
            $this->mostrarError('El formulario solicitado NO EXISTE', $id);
            return;
        }

        $estado_fechas = $this->model->verificarFechaHabil($formulario);
        
        $anos = $this->model->getAnos();
        $lineas_estrategicas = $this->model->getLineasEstrategicas();
        $cargos = $this->model->getCargos();
        $planes_institucionales = $this->model->getPlanesInstitucionales();
        $catalogo_proyectos = $this->model->getCatalogoProyectos();
        $id_indicadores = $this->model->getIdIndicadores();
        $viewer_cargo_nombre = $this->model->getCargoNombre($_SESSION['usuario_cargo_id'] ?? 0);
        // Todas las dependencias de las que el usuario es responsable (principal + "Responsable de")
        $viewer_dependencias = $this->model->getNombresDependenciasUsuario($_SESSION['usuario_id'] ?? 0, $_SESSION['usuario_cargo_id'] ?? 0);
        $usuarios_aprobadores = $this->model->getUsuariosAprobadores();
        // Vicerrectores que aprueban un indicador según el organigrama (null = organigrama sin configurar)
        $vicerrectores_de = function ($responsables, $creadorId) use ($usuarios_aprobadores) {
            return $this->model->idsVicerrectoresDelIndicador($usuarios_aprobadores, $responsables, $creadorId);
        };
        // Si la dependencia del usuario es una facultad, ve en Seguimiento los indicadores donde su facultad tiene distribución
        // Facultades del usuario (por su dependencia principal o por cualquiera de las asociadas en "Responsable de")
        $viewer_facultades = $this->model->getFacultadesDelUsuario($_SESSION['usuario_id'] ?? 0, $_SESSION['usuario_cargo_id'] ?? 0);
        $facultades_por_item = $this->model->getFacultadesConAcceso((int)$formulario['id']);
        $resumen_concertaciones = $this->model->getResumenConcertaciones((int)$formulario['id']);
        $matriz_concertacion = $this->model->getMatrizConcertacion((int)$formulario['id']);
        $concertaciones_todas = $this->model->getTodasConcertaciones((int)$formulario['id']);
        $facultades = $this->model->getFacultades();

        // Resumen del informe (cumplimiento ponderado por líneas, motores y proyectos) para "Evaluación líneas"
        require_once 'modelo/FORDE144Model.php';
        $informe_resumen = (new FORDE144Model())->getInformeCompleto((int)$formulario['id']);

        $modulos = $this->model->getModulos();
        $datos_modulos = [];
        
        foreach ($modulos as $key => $modulo) {
            $datos_modulos[$key] = [
                'config' => $modulo,
                'borradores' => $this->model->getBorradores($key, $id),
                'publicados' => $this->model->getPublicados($key, $id),
                'cancelados' => $this->model->getCancelados($key, $id)
            ];
        }

        // Seguimiento: el semáforo de la lista es el del trimestre vigente (el del Dashboard); cada trimestre tiene el suyo
        $trimVigenteSeg = $this->model->getTrimestreVigente((int)$formulario['id'], $formulario['anio'] ?? date('Y')) ?: 1;
        $flujoTrimSeg = $this->model->getFlujoTrimestresVarios(array_column($datos_modulos['seguimiento']['borradores'] ?? [], 'id'));
        $aprobadoresSeg = $this->model->getAprobadoresSeguimiento(array_column($datos_modulos['seguimiento']['borradores'] ?? [], 'id'));

        // Concertaciones: ven todo el superadministrador y la dependencia responsable del indicador (vicerrectoría);
        // los usuarios de facultad solo ven lo que su facultad tiene que concertar
        if ((int)($_SESSION['usuario_id'] ?? 0) !== 1) {
            $propias = array_flip(array_map('intval', $viewer_facultades));
            foreach ($datos_modulos['formulacion']['publicados'] ?? [] as $r) {
                $iid = (int)$r['id'];
                if (!isset($resumen_concertaciones[$iid]) || $this->esResponsableDelItem($r)) continue;
                $matriz_concertacion[$iid] = array_intersect_key($matriz_concertacion[$iid] ?? [], $propias);
                $concertaciones_todas[$iid] = array_intersect_key($concertaciones_todas[$iid] ?? [], $propias);
                if (!$matriz_concertacion[$iid]) unset($resumen_concertaciones[$iid], $matriz_concertacion[$iid], $concertaciones_todas[$iid]);
                else $resumen_concertaciones[$iid]['facultades'] = count($matriz_concertacion[$iid]);
            }
        }

        // Cargar preferencias de filtro del usuario actual
        $filter_preferences = [];
        $uid = $_SESSION['usuario_id'] ?? 0;
        if ($uid) {
            foreach ($modulos as $key => $modulo) {
                $filter_preferences[$key] = $this->model->getFilterPreference($uid, $id, $key);
            }
        }

        $esAdminFormulario = $uid ? $this->model->esAdministradorFormulario($uid, $id) : false;

        $vistaPath = 'vista/modulo144/index.php';
        if (!file_exists($vistaPath)) {
            die("Error crítico: No se encuentra la vista en: " . $vistaPath);
        }

        require_once $vistaPath;
    }

    public function getEstrategiasPorLinea() {
        header('Content-Type: application/json');
        
        $linea_id = isset($_GET['linea_id']) ? intval($_GET['linea_id']) : 0;
        
        if ($linea_id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'ID de línea no válido'
            ]);
            return;
        }
        
        $estrategias = $this->model->getEstrategiasPorLinea($linea_id);
        
        echo json_encode([
            'success' => true, 
            'estrategias' => $estrategias
        ]);
    }

    public function getMotoresPorLinea() {
        header('Content-Type: application/json');
        
        $linea_id = isset($_GET['linea_id']) ? intval($_GET['linea_id']) : 0;
        
        if ($linea_id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'ID de línea no válido'
            ]);
            return;
        }
        
        $motores = $this->model->getMotoresPorLinea($linea_id);
        
        echo json_encode([
            'success' => true, 
            'motores' => $motores
        ]);
    }

    public function getProyectosPorLineaYMotor() {
        header('Content-Type: application/json');
        
        $linea_id = isset($_GET['linea_id']) ? intval($_GET['linea_id']) : 0;
        $motor_id = isset($_GET['motor_id']) ? intval($_GET['motor_id']) : 0;
        
        if ($linea_id <= 0 || $motor_id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'ID de línea o motor no válido'
            ]);
            return;
        }
        
        $proyectos = $this->model->getProyectosPorLineaYMotor($linea_id, $motor_id);
        
        echo json_encode([
            'success' => true, 
            'proyectos' => $proyectos
        ]);
    }

    public function getPonderacionProyecto() {
        header('Content-Type: application/json');

        $proyecto_id = isset($_GET['proyecto_id']) ? intval($_GET['proyecto_id']) : 0;
        $anio        = isset($_GET['anio'])         ? intval($_GET['anio'])        : 0;

        if ($proyecto_id <= 0 || $anio <= 0) {
            echo json_encode(['success' => false, 'porcentaje' => null, 'message' => 'Parámetros inválidos']);
            return;
        }

        $porcentaje = $this->model->getPonderacionProyecto($proyecto_id, $anio);

        echo json_encode([
            'success'    => true,
            'porcentaje' => $porcentaje
        ]);
    }

    public function getBorradoresPorFacultad() {
        header('Content-Type: application/json');
        
        $facultad_id = isset($_GET['facultad_id']) ? intval($_GET['facultad_id']) : 0;
        $formulario_id = isset($_GET['formulario_id']) ? intval($_GET['formulario_id']) : 0;
        
        if ($facultad_id <= 0 || $formulario_id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'ID de facultad o formulario no válido',
                'borradores' => []
            ]);
            return;
        }
        
        $borradores = $this->model->getBorradoresPorFacultad($facultad_id, $formulario_id);
        
        echo json_encode([
            'success' => true, 
            'borradores' => $borradores
        ]);
    }

    private function mostrarError($mensaje, $id = null) {
        $formularios = $this->model->obtenerTodosLosFormularios();
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error - Sistema 144</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
            <style>
                :root { --color-primary: #2C3E50; --color-danger: #E74C3C; }
                body {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    font-family: 'Segoe UI', sans-serif;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                }
                .error-card {
                    background: white;
                    border-radius: 20px;
                    padding: 40px;
                    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
                    max-width: 800px;
                    width: 100%;
                    border-left: 5px solid var(--color-danger);
                }
                .btn-primary { background: var(--color-primary); border: none; }
                .formulario-list { max-height: 300px; overflow-y: auto; background: #f8f9fa; border-radius: 10px; padding: 15px; margin-top: 20px; }
                .formulario-item { padding: 10px; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; }
            </style>
        </head>
        <body>
            <div class="error-card">
                <div class="text-center mb-4">
                    <i class="fas fa-exclamation-triangle fa-4x" style="color: var(--color-danger);"></i>
                </div>
                <h2 class="text-center mb-3">Formulario No Encontrado</h2>
                <p class="lead text-center mb-4"><?php echo htmlspecialchars($mensaje); ?></p>
                <div class="alert alert-info">
                    <strong>ID solicitado:</strong> <?php echo $id ?? 'No proporcionado'; ?>
                </div>
                <?php if (count($formularios) > 0): ?>
                <div class="formulario-list">
                    <h6><i class="fas fa-list me-2"></i>Formularios disponibles:</h6>
                    <?php foreach ($formularios as $f): ?>
                    <div class="formulario-item">
                        <span><strong>ID <?php echo $f['id']; ?>:</strong> <?php echo htmlspecialchars($f['titulo']); ?></span>
                        <a href="?id=<?php echo $f['id']; ?>" class="btn btn-sm btn-success">
                            <i class="fas fa-arrow-right"></i> Usar
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="text-center mt-4">
                    <a href="<?php echo Config::getBasePath(); ?>/FOR-DE-144" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>Ver todos los formularios
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }

    public function crearBorrador() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $modulo = $_POST['modulo'] ?? '';
            $formulario_id = $_POST['formulario_id'] ?? 0;
            $nombre = trim($_POST['nombre_borrador'] ?? '');
            $facultad_id = isset($_POST['facultad_id']) ? intval($_POST['facultad_id']) : null;

            if (empty($modulo)) {
                echo json_encode(['success' => false, 'message' => 'Módulo no especificado']);
                return;
            }

            if (empty($formulario_id) || $formulario_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID de formulario no válido']);
                return;
            }

            if (empty($nombre)) {
                echo json_encode(['success' => false, 'message' => 'El nombre del borrador es obligatorio']);
                return;
            }

            $creado_por = $_SESSION['usuario_id'] ?? 1;
            $resultado = $this->model->crearBorrador($modulo, $formulario_id, $nombre, $creado_por, $facultad_id);

            if ($resultado) {
                echo json_encode(['success' => true, 'message' => 'Borrador creado exitosamente']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al crear borrador. Verifique que la tabla exista.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        }
    }

    public function getBorrador() {
        header('Content-Type: application/json');
        $modulo = $_GET['modulo'] ?? '';
        $id = $_GET['id'] ?? 0;
        
        if (empty($modulo) || empty($id) || $id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Faltan datos']);
            return;
        }
        
        $borrador = $this->model->getById($modulo, $id);
        echo json_encode($borrador ? ['success' => true, 'borrador' => $borrador] : ['success' => false, 'message' => 'No encontrado']);
    }

    public function guardar() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $modulo = $_POST['modulo'] ?? '';
            $id     = intval($_POST['id'] ?? 0);

            if (empty($modulo) || $id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Faltan datos']);
                return;
            }

            if ($this->bloquearSeguimientoNoPublicado($modulo, $id)) return;

            // Quien ve el indicador solo por la distribución de su facultad registra únicamente su casilla de
            // "Seguimiento por facultades" (guardarSeguimientoFacultad), no el indicador general
            $itemActual = $this->model->getById($modulo, $id);
            if ($itemActual && $this->facultadesRestringidas($itemActual)) {
                echo json_encode(['success' => false, 'message' => 'Tu facultad solo registra su seguimiento en la tabla "Seguimiento por facultades"']);
                return;
            }

            // Validación server-side: ponderación acumulada no puede superar 100%
            if ($modulo === 'formulacion' && isset($_POST['ponderacion_actividades']) && $_POST['ponderacion_actividades'] !== '') {
                $proyecto      = $_POST['proyecto']              ?? '';
                $formulario_id = intval($_POST['formulario_id']  ?? 0);
                $nueva         = (float)$_POST['ponderacion_actividades'];

                if ($formulario_id > 0 && $proyecto !== '') {
                    $acumulado = $this->model->getAcumuladoProyecto($formulario_id, $proyecto, $id);
                    if (($acumulado + $nueva) > 100.005) {
                        $disponible = max(0, 100 - $acumulado);
                        echo json_encode([
                            'success'   => false,
                            'message'   => "La ponderación supera el 100% para este proyecto. Disponible: {$disponible}%",
                            'acumulado' => $acumulado,
                            'disponible'=> $disponible
                        ]);
                        return;
                    }
                }
            }

            // Trimestres bloqueados desde Editar formulario → Campos: sus casillas de seguimiento no se modifican
            if ($modulo === 'seguimiento' && $itemActual) {
                // En "Límite" el semestre 1 no se registra: nunca se guarda un valor ahí
                if (($itemActual['tipo_medicion'] ?? '') === 'Límite') unset($_POST['semestre1_seguimiento'], $_POST['trimestre1_seguimiento'], $_POST['trimestre2_seguimiento']);
                $bl = $this->bloqueosSeguimiento($itemActual);
                foreach ([1, 2, 3, 4] as $tNum) {
                    // El valor del semestre se calcula con sus trimestres: si alguno está bloqueado tampoco se envía a mano
                    if ($bl['t' . $tNum]) unset($_POST['trimestre' . $tNum . '_seguimiento'], $_POST['semestre' . (int)ceil($tNum / 2) . '_seguimiento']);
                }
                // Lo que se registra por semestre se cierra cuando sus dos trimestres están bloqueados
                if ($bl['sem1']) unset($_POST['descripcion_sem1'], $_POST['logros'], $_POST['limites'], $_POST['observacion_estado'], $_POST['acciones_fortalecimiento']);
                // Los semestres, la meta ejecutada y el % de avance se DERIVAN de los trimestres (el modelo los recalcula al guardar un
                // trimestre): no se aceptan enviados a mano. Los trimestres sí los registra quien gestiona el indicador, con las reglas de
                // abajo (aprobado o en revisión no se tocan); el superadministrador puede editar cualquiera.
                if (!Roles::esAdmin()) {
                    unset($_POST['semestre1_seguimiento'], $_POST['semestre2_seguimiento'], $_POST['meta_ejecutada'], $_POST['porcentaje_avance']);
                }
                // Un trimestre aprobado no se modifica; uno en revisión solo lo edita quien debe decidir su etapa (el líder de metas
                // puede ajustarlo antes de aprobar) o un administrador
                $nivelCreadorG = Roles::nivel(($this->model->getEstadoFlujoTrimestre($id, 1)['creado_por_rol'] ?? ''));
                foreach ($this->model->getFlujoTrimestres($id) as $tNum => $tFlujo) {
                    if ($this->trimestreBloqueado($tFlujo, $nivelCreadorG)) unset($_POST['trimestre' . $tNum . '_seguimiento']);
                }
                if ($bl['sem2']) unset($_POST['descripcion_sem2'], $_POST['logros_sem2'], $_POST['limites_sem2'], $_POST['observacion_estado_sem2'], $_POST['acciones_fortalecimiento_sem2']);
            }

            $resultado = $this->model->actualizar($modulo, $id, $_POST);
            if ($resultado && $modulo === 'seguimiento' && $itemActual) {
                $this->model->registrarCambioSeguimiento($id, $itemActual, $this->model->getById($modulo, $id), Roles::usuarioId(), $_SESSION['usuario_nombre'] ?? '');
            }
            echo json_encode([
                'success' => $resultado,
                'message' => $resultado ? 'Guardado exitosamente' : 'Error al guardar'
            ]);
        }
    }

    // Devuelve id, proyecto, ponderacion_actividades de todas las formulaciones del formulario
    public function getPonderaciones() {
        header('Content-Type: application/json');
        $formulario_id = intval($_GET['formulario_id'] ?? 0);
        if ($formulario_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID inválido']);
            return;
        }
        $data = $this->model->getPonderacionesPorFormulario($formulario_id);
        echo json_encode(['success' => true, 'formulaciones' => $data]);
    }

    // Devuelve el conteo de registros del formulario (para polling de cambios en la lista)
    public function contarRegistros() {
        header('Content-Type: application/json');
        $formulario_id = intval($_GET['formulario_id'] ?? 0);
        if ($formulario_id <= 0) {
            echo json_encode(['success' => false]);
            return;
        }
        $total = $this->model->contarRegistros($formulario_id);
        echo json_encode(['success' => true, 'total' => $total]);
    }
    
    public function guardarGestionSemestral() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'] ?? 0;
            
            if (empty($id) || $id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID no válido']);
                return;
            }
            
            $data = [
                'gestion_sem1' => $_POST['gestion_sem1'] ?? '',
                'gestion_sem2' => $_POST['gestion_sem2'] ?? '',
                'vigencia' => $_POST['vigencia'] ?? '',
                'descripcion_gestion' => $_POST['descripcion_gestion'] ?? '',
                'tabla_fila1_sem1' => $_POST['tabla_fila1_sem1'] ?? '',
                'tabla_fila1_sem2' => $_POST['tabla_fila1_sem2'] ?? '',
                'tabla_fila2_sem1' => $_POST['tabla_fila2_sem1'] ?? '',
                'tabla_fila2_sem2' => $_POST['tabla_fila2_sem2'] ?? '',
                'tabla_fila3_sem1' => $_POST['tabla_fila3_sem1'] ?? '',
                'tabla_fila3_sem2' => $_POST['tabla_fila3_sem2'] ?? ''
            ];
            
            $resultado = $this->model->actualizarGestionSemestral($id, $data);
            
            echo json_encode([
                'success' => $resultado,
                'message' => $resultado ? 'Gestión semestral guardada exitosamente' : 'Error al guardar la gestión semestral'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        }
    }

    public function getGestionFacultad144() {
        header('Content-Type: application/json');
        $formulacion_id = intval($_GET['formulacion_id'] ?? 0);
        $facultad_id = intval($_GET['facultad_id'] ?? 0);

        if ($formulacion_id <= 0 || $facultad_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }

        $itemGestion = $this->model->getById('seguimiento', $formulacion_id);
        if (!$itemGestion || !$this->puedeVerIndicador($itemGestion)) {
            echo json_encode(['success' => false, 'message' => 'No tienes acceso a este indicador']);
            return;
        }

        $gestion = $this->model->getGestionFacultad($formulacion_id, $facultad_id);
        echo json_encode(['success' => true, 'gestion' => $gestion ?: null]);
    }

    public function guardarGestionFacultad144() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }

        $formulacion_id = intval($_POST['formulacion_id'] ?? 0);
        $facultad_id = intval($_POST['facultad_id'] ?? 0);

        if ($formulacion_id <= 0 || $facultad_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }
        // Antes cualquier usuario podía escribir la gestión de cualquier facultad
        $itemGestion = $this->model->getById('seguimiento', $formulacion_id);
        if (!$itemGestion || !$this->puedeRegistrarSeguimientoFacultad($itemGestion, $facultad_id)) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para registrar la gestión de esta facultad']);
            return;
        }

        $data = [
            'sem1' => $_POST['sem1'] ?? '',
            'sem2' => $_POST['sem2'] ?? '',
            'vigencia' => $_POST['vigencia'] ?? '',
            'seguimiento_sem1' => $_POST['seguimiento_sem1'] ?? '',
            'seguimiento_sem2' => $_POST['seguimiento_sem2'] ?? '',
            'descripcion_gestion' => $_POST['descripcion_gestion'] ?? ''
        ];

        $resultado = $this->model->guardarGestionFacultad($formulacion_id, $facultad_id, $data);

        echo json_encode([
            'success' => $resultado,
            'message' => $resultado ? 'Gestión de facultad guardada' : 'Error al guardar'
        ]);
    }

    public function cambiarEstado() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        $modulo = $_POST['modulo'] ?? '';
        $id = intval($_POST['id'] ?? 0);
        $estado = isset($_POST['estado']) ? (int)$_POST['estado'] : -1;

        if (!$this->moduloValido($modulo)) return;
        if ($id <= 0 || !in_array($estado, [0, 1, 2], true)) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }
        $item = $this->model->getById($modulo, $id);
        $flujo = $this->model->getEstadoFlujo($modulo, $id);
        if (!$item || !$flujo) {
            echo json_encode(['success' => false, 'message' => 'El registro no existe']);
            return;
        }
        $esSuper = Roles::esAdmin();

        if ($estado === 2) {
            if ($this->bloquearSeguimientoNoPublicado($modulo, $id)) return;
            // Publicar sin pasar por las 4 etapas del semáforo es exclusivo del superadministrador
            if (!$esSuper) {
                echo json_encode(['success' => false, 'message' => 'Solo un administrador puede publicar sin pasar por el semáforo']);
                return;
            }
        }

        // Devolver un publicado a borrador: solo el superadmin (id=1)
        if ($estado === 0 && !$esSuper) {
            echo json_encode(['success' => false, 'message' => 'Solo un administrador puede devolver a borrador']);
            return;
        }

        // Cancelar: solo un borrador, y quien lo creó, la dependencia responsable o un administrador
        if ($estado === 1) {
            if ((int)$flujo['estado'] !== 0) {
                echo json_encode(['success' => false, 'message' => 'Solo se puede cancelar un borrador']);
                return;
            }
            if (!$this->puedeGestionarIndicador($item)) {
                echo json_encode(['success' => false, 'message' => 'No tienes permiso para cancelar este indicador']);
                return;
            }
        }

        $resultado = $this->model->cambiarEstado($modulo, $id, $estado);
        $mensajes = [0 => 'Movido a Borrador', 1 => 'Cancelado', 2 => 'Publicado exitosamente'];
        echo json_encode([
            'success' => $resultado,
            'message' => $resultado ? $mensajes[$estado] : 'Error al cambiar estado'
        ]);
    }

    // Devuelve a borrador todos los publicados de un módulo (formulación o seguimiento) del formulario.
    // Igual que devolver uno solo: exclusivo del superadministrador (id=1).
    // Publica en bloque los borradores de formulación (cargados por plantilla): solo administradores.
    // Con "ids[]" publica solo esos; sin ellos, todos los borradores completos del formulario.
    public function publicarBorradores() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $rol = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        if ($uid !== 1 && !in_array($rol, ['admin', 'administrador'], true)) {
            echo json_encode(['success' => false, 'message' => 'Solo un administrador puede publicar los borradores']);
            return;
        }
        $formularioId = intval($_POST['formulario_id'] ?? 0);
        if ($formularioId <= 0 || !$this->model->verificarFormulario($formularioId)) {
            echo json_encode(['success' => false, 'message' => 'Formulario no válido']);
            return;
        }
        $ids = isset($_POST['ids']) ? (array)$_POST['ids'] : null;

        $resultado = $this->model->publicarBorradores($formularioId, $ids, $uid, $_SESSION['usuario_nombre'] ?? '—', $_SESSION['usuario_rol'] ?? null);
        if ($resultado === false) {
            echo json_encode(['success' => false, 'message' => 'Error al publicar los borradores']);
            return;
        }
        $n = count($resultado['publicados']);
        echo json_encode([
            'success'    => true,
            'message'    => $n === 0 ? 'No se publicó ningún borrador' : ($n === 1 ? '1 indicador publicado' : "$n indicadores publicados"),
            'publicados' => $resultado['publicados'],
            'omitidos'   => $resultado['omitidos'],
        ]);
    }

    // Publica el seguimiento de un indicador sin esperar las etapas del semáforo: solo el superadministrador
    public function publicarSeguimiento() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        if ($uid !== 1) {
            echo json_encode(['success' => false, 'message' => 'Solo un administrador puede publicar el seguimiento']);
            return;
        }
        $id = intval($_POST['id'] ?? 0);
        $item = $id > 0 ? $this->model->getById('seguimiento', $id) : null;
        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'Indicador no válido']);
            return;
        }
        if ((int)($item['estado_seguimiento'] ?? 0) === 2) {
            echo json_encode(['success' => false, 'message' => 'Este seguimiento ya está publicado']);
            return;
        }
        // Se publican los trimestres elegidos (el seguimiento se aprueba por trimestre)
        $trimestres = array_values(array_filter(array_map('intval', (array)($_POST['trimestres'] ?? [])), function ($t) { return $t >= 1 && $t <= 4; }));
        if (!$trimestres) {
            echo json_encode(['success' => false, 'message' => 'Elige al menos un trimestre para publicar']);
            return;
        }
        $publicados = $this->model->publicarTrimestres($id, $trimestres, $uid, $_SESSION['usuario_nombre'] ?? '—', $_SESSION['usuario_rol'] ?? null);
        if ($publicados === false) {
            echo json_encode(['success' => false, 'message' => 'No se pudo publicar (¿la formulación está publicada?)']);
            return;
        }
        if (!$publicados) {
            echo json_encode(['success' => false, 'message' => 'Los trimestres elegidos ya estaban aprobados']);
            return;
        }
        echo json_encode(['success' => true, 'message' => count($publicados) === 1 ? 'Trimestre ' . $publicados[0] . ' publicado' : 'Trimestres ' . implode(', ', $publicados) . ' publicados']);
    }

    // Publica los trimestres elegidos en todos los indicadores del formulario, sin esperar las etapas: solo el superadministrador
    public function publicarSeguimientoTodos() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $rol = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        if ($uid !== 1 && !in_array($rol, ['admin', 'administrador'], true)) {
            echo json_encode(['success' => false, 'message' => 'Solo un administrador puede publicar el seguimiento']);
            return;
        }
        $formularioId = intval($_POST['formulario_id'] ?? 0);
        if ($formularioId <= 0 || !$this->model->verificarFormulario($formularioId)) {
            echo json_encode(['success' => false, 'message' => 'Formulario no válido']);
            return;
        }
        $trimestres = array_values(array_filter(array_map('intval', (array)($_POST['trimestres'] ?? [])), function ($t) { return $t >= 1 && $t <= 4; }));
        if (!$trimestres) {
            echo json_encode(['success' => false, 'message' => 'Elige al menos un trimestre para publicar']);
            return;
        }
        $res = $this->model->publicarTrimestresFormulario($formularioId, $trimestres, $uid, $_SESSION['usuario_nombre'] ?? '—', $_SESSION['usuario_rol'] ?? null);
        if ($res === false) {
            echo json_encode(['success' => false, 'message' => 'Error al publicar el seguimiento']);
            return;
        }
        $msg = $res['trimestres'] === 0
            ? 'No había trimestres para publicar'
            : $res['trimestres'] . ' trimestre(s) publicados en ' . $res['indicadores'] . ' indicador(es)';
        echo json_encode(['success' => true, 'message' => $msg]);
    }

    // Trimestres que todavía se pueden publicar con «Publicar todos» (cuántos indicadores tienen cada uno sin aprobar)
    public function pendientesPublicarTodos() {
        header('Content-Type: application/json');
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        if (!Roles::esAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Solo un administrador puede publicar el seguimiento']);
            return;
        }
        $formularioId = intval($_GET['formulario_id'] ?? 0);
        if ($formularioId <= 0 || !$this->model->verificarFormulario($formularioId)) {
            echo json_encode(['success' => false, 'message' => 'Formulario no válido']);
            return;
        }
        echo json_encode(['success' => true, 'pendientes' => $this->model->getPendientesPublicarTrimestres($formularioId)]);
    }

    public function devolverTodosABorrador() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        if ((int)($_SESSION['usuario_id'] ?? 0) !== 1) {
            echo json_encode(['success' => false, 'message' => 'Solo un administrador puede devolver a borrador']);
            return;
        }
        $modulo = $_POST['modulo'] ?? '';
        $formularioId = intval($_POST['formulario_id'] ?? 0);
        if (!in_array($modulo, ['formulacion', 'seguimiento'], true) || $formularioId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }

        $movidos = $this->model->devolverTodosABorrador($modulo, $formularioId);
        if ($movidos === false) {
            echo json_encode(['success' => false, 'message' => 'Error al devolver a borrador']);
            return;
        }
        echo json_encode([
            'success' => true,
            'message' => $movidos === 0 ? 'No había publicados para devolver' : ($movidos === 1 ? '1 registro devuelto a borrador' : "$movidos registros devueltos a borrador")
        ]);
    }

    /**
     * Solicita aprobación de un borrador (1) o reinicia la solicitud (0). El rechazo (2) solo se hace desde
     * rechazarSemaforo, que exige motivo, etapa y rol.
     */
    public function cambiarSolicitudEstado() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        $modulo = $_POST['modulo'] ?? '';
        $id = intval($_POST['id'] ?? 0);
        $solicitud_estado = intval($_POST['solicitud_estado'] ?? 0);

        if (!$this->moduloValido($modulo)) return;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Faltan datos']);
            return;
        }
        if (!in_array($solicitud_estado, [0, 1], true)) {
            echo json_encode(['success' => false, 'message' => 'Valor no válido: los rechazos se hacen desde el semáforo']);
            return;
        }

        if ($solicitud_estado === 1 && $this->bloquearSeguimientoNoPublicado($modulo, $id)) return;

        // El seguimiento se aprueba por trimestre: cada uno tiene su propio flujo
        $trim = $this->trimestreDelFlujo($modulo, $_POST);
        if ($trim === null) return;

        $item = $this->model->getById($modulo, $id);
        $flujo = $trim ? $this->model->getEstadoFlujoTrimestre($id, $trim) : $this->model->getEstadoFlujo($modulo, $id);
        if (!$item || !$flujo) {
            echo json_encode(['success' => false, 'message' => 'El registro no existe']);
            return;
        }
        if ((int)$flujo['estado'] !== 0) {
            echo json_encode(['success' => false, 'message' => $trim ? 'Este trimestre ya está aprobado' : 'Solo se puede solicitar aprobación de un borrador']);
            return;
        }
        if (!$this->puedeGestionarIndicador($item)) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para solicitar la aprobación de este indicador']);
            return;
        }
        if ($trim && $solicitud_estado === 1 && !$this->trimestreTieneValor($item, $trim)) {
            echo json_encode(['success' => false, 'message' => 'El trimestre ' . $trim . ' no tiene ningún valor registrado']);
            return;
        }

        // Al solicitar aprobación (1), el nivel del creador "pasa" automáticamente su propia
        // etapa del semáforo (para que la cascada de visibilidad la vea el siguiente rol).
        $nivelCreador = null;
        if ($solicitud_estado === 1) {
            $rolActual = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
            $nivelCreador = $this->semaforoRolNivel[$rolActual] ?? 0;
            // Un creador de nivel líder o superior deja el indicador listo para la vicerrectoría: ya debe estar concertado
            if ($nivelCreador >= 2 && $this->bloquearSinConcertar($modulo, $id, $trim)) return;
        }

        $resultado = $trim
            ? $this->model->actualizarSolicitudTrimestre($id, $trim, $solicitud_estado, $nivelCreador)
            : $this->model->actualizarSolicitudEstado($modulo, $id, $solicitud_estado, $nivelCreador);
        $mensajes = [0 => 'Solicitud reiniciada', 1 => 'Solicitud de aprobación enviada'];
        if ($trim) $mensajes = [0 => 'Solicitud del trimestre ' . $trim . ' reiniciada', 1 => 'Trimestre ' . $trim . ' enviado a aprobación'];
        echo json_encode([
            'success' => $resultado,
            'message' => $resultado ? ($mensajes[$solicitud_estado] ?? 'Actualizado') : 'Error al actualizar'
        ]);
    }

    // Orden de aprobación secuencial del semáforo. La clave es la etapa (1-4).
    private $semaforoRoles = [
        1 => 'gestor de metas',
        2 => 'lider de meta',
        3 => 'responsable de linea',
        4 => 'sub administrador',
    ];

    private $semaforoRolNivel = [
        'gestor de metas' => 1,
        'gestor de metas de responsable de linea' => 1,
        'lider de meta' => 2,
        'gestor de metas de sub-admin' => 2,
        'responsable de linea' => 3,
        'sub administrador' => 4,
    ];

    // El seguimiento solo aplica a formulaciones publicadas (estado_formulacion = 2).
    // Devuelve true (y responde el error) si la acción debe bloquearse.
    private function bloquearSeguimientoNoPublicado($modulo, $id) {
        if ($modulo !== 'seguimiento') return false;
        $registro = $this->model->getById('formulacion', $id);
        if ($registro && (int)($registro['estado_formulacion'] ?? 0) === 2) return false;
        echo json_encode(['success' => false, 'message' => 'Solo se puede hacer seguimiento a formulaciones publicadas']);
        return true;
    }

    private function normalizarRol($s) {
        $s = mb_strtolower(trim((string)$s), 'UTF-8');
        return strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u']);
    }

    // Etapa V (vicerrectoría): según el organigrama solo aprueba el vicerrector al que responde la dependencia del indicador.
    // El superadministrador siempre puede; si el organigrama no está configurado, aprueba cualquiera con el rol.
    private function vicerrectorNoCorresponde($modulo, $id, $etapa) {
        if ($etapa !== 3 || Roles::esAdmin()) return false;
        $item = $this->model->getById($modulo, $id);
        if (!$item) return false;
        $ids = $this->model->idsVicerrectoresDelIndicador($this->model->getUsuariosAprobadores(), $item['responsable_formulacion'] ?? '', (int)($item['creado_por'] ?? 0));
        return $ids !== null && !in_array((int)($_SESSION['usuario_id'] ?? 0), $ids, true);
    }

    private function moduloValido($modulo) {
        if (in_array($modulo, ['formulacion', 'seguimiento'], true)) return true;
        echo json_encode(['success' => false, 'message' => 'Módulo no válido']);
        return false;
    }

    // Quien creó el indicador, un administrador o un usuario de la dependencia responsable
    private function puedeGestionarIndicador(array $item) {
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $rol = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        if ($uid === 1 || in_array($rol, ['admin', 'administrador', 'sub administrador'], true)) return true;
        if ($uid > 0 && $uid === (int)($item['creado_por'] ?? 0)) return true;
        return $this->esResponsableDelItem($item);
    }

    // Etapa del semáforo en la que está un registro, calculada en el servidor: la guardada o, si es mayor, el nivel
    // del rol de quien lo creó (esa etapa no le aplica). Devuelve [etapaVigente, nivelCreador].
    private function etapaVigente(array $flujo) {
        $nivel = $this->semaforoRolNivel[$this->normalizarRol($flujo['creado_por_rol'] ?? '')] ?? 0;
        return [max((int)$flujo['semaforo'], $nivel), $nivel];
    }

    // Comprobaciones comunes de aprobar y rechazar: el registro existe, es un borrador solicitado y la pantalla
    // que lo pide no está desactualizada. Devuelve [etapaVigente, nivelCreador] o null (ya respondió el error).
    // Trimestre (1 a 4) del que se pide el flujo: obligatorio en el seguimiento, que se aprueba por trimestre; 0 en formulación.
    // Devuelve null (y responde el error) si el seguimiento no trae un trimestre válido.
    private function trimestreDelFlujo($modulo, $origen) {
        if ($modulo !== 'seguimiento') return 0;
        $t = (int)($origen['trimestre'] ?? 0);
        if ($t < 1 || $t > 4) {
            echo json_encode(['success' => false, 'message' => 'Indica el trimestre: el seguimiento se aprueba por trimestre']);
            return null;
        }
        // En «Límite» el semestre 1 (T1 y T2) no se registra: no tiene nada que enviar ni aprobar
        $item = $this->model->getById('seguimiento', (int)($origen['id'] ?? 0));
        if ($item && ($item['tipo_medicion'] ?? '') === 'Límite' && $t <= 2) {
            echo json_encode(['success' => false, 'message' => 'En los indicadores de tipo Límite no se registra el trimestre ' . $t]);
            return null;
        }
        return $t;
    }

    // ¿El usuario NO puede modificar los valores de este trimestre? Aprobado: nadie. En revisión: solo quien puede decidir la etapa
    // que le toca (o un administrador).
    private function trimestreBloqueado(array $flujo, $nivelCreador) {
        if (Roles::esAdmin()) return false; // el superadministrador corrige cualquier trimestre
        if (($flujo['estado'] ?? 0) === 2) return true;
        if (($flujo['estado'] ?? 0) === 0 && ($flujo['solicitud'] ?? 0) === 1) {
            $siguiente = max((int)($flujo['semaforo'] ?? 0), (int)$nivelCreador) + 1;
            return !(Roles::esAdmin() || Roles::puedeAprobar($siguiente));
        }
        return false;
    }

    private function trimestreTieneValor(array $item, $t) {
        $v = $item['trimestre' . (int)$t . '_seguimiento'] ?? null;
        return $v !== null && trim((string)$v) !== '';
    }

    private function validarEtapaSemaforo($modulo, $id, $trim = 0) {
        $flujo = $trim ? $this->model->getEstadoFlujoTrimestre($id, $trim) : $this->model->getEstadoFlujo($modulo, $id);
        if (!$flujo) {
            echo json_encode(['success' => false, 'message' => 'El registro no existe']);
            return null;
        }
        if ((int)$flujo['estado'] !== 0) {
            echo json_encode(['success' => false, 'message' => $trim ? 'Este trimestre ya está aprobado' : 'El registro ya no es un borrador']);
            return null;
        }
        if ((int)$flujo['solicitud'] !== 1) {
            echo json_encode(['success' => false, 'message' => 'Primero se debe solicitar la aprobación']);
            return null;
        }
        [$etapa, $nivel] = $this->etapaVigente($flujo);
        if ($etapa >= 4) {
            echo json_encode(['success' => false, 'message' => 'El indicador ya completó todas las etapas']);
            return null;
        }
        // Si la pantalla mandó la etapa que mostraba y ya cambió, se pide recargar en vez de aprobar a ciegas
        if (isset($_POST['etapa_actual']) && intval($_POST['etapa_actual']) !== $etapa) {
            echo json_encode(['success' => false, 'message' => 'El indicador cambió de etapa: recarga la página']);
            return null;
        }
        return [$etapa, $nivel];
    }

    public function avanzarSemaforo() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }

        $modulo = $_POST['modulo'] ?? '';
        $id = intval($_POST['id'] ?? 0);

        if (!$this->moduloValido($modulo)) return;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }

        if ($this->bloquearSeguimientoNoPublicado($modulo, $id)) return;

        $trim = $this->trimestreDelFlujo($modulo, $_POST);
        if ($trim === null) return;

        $vigente = $this->validarEtapaSemaforo($modulo, $id, $trim);
        if ($vigente === null) return;
        [$etapaActual, $nivelCreador] = $vigente;

        $etapaNueva = $etapaActual + 1;
        $rolEsperado = $this->semaforoRoles[$etapaNueva] ?? null;
        $rolUsuario  = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        $esSuperAdmin = Roles::esAdmin();
        // Administrador / Sub Administrador solo pueden actuar sobre la etapa final (4)
        $esAdminEtapaFinal = $etapaNueva === 4 && in_array($rolUsuario, ['administrador', 'sub administrador'], true);

        if (!$esSuperAdmin && !$esAdminEtapaFinal && (!$rolEsperado || $this->normalizarRol($rolEsperado) !== $rolUsuario)) {
            echo json_encode(['success' => false, 'message' => 'Tu rol no puede aprobar esta etapa']);
            return;
        }

        // La etapa 2 (líder) entrega el indicador a la vicerrectoría: antes deben estar concertados los semestres reportados
        if ($etapaNueva === 2 && $this->bloquearSinConcertar($modulo, $id, $trim)) return;

        if ($this->vicerrectorNoCorresponde($modulo, $id, $etapaNueva)) {
            echo json_encode(['success' => false, 'message' => 'Este indicador lo aprueba el vicerrector al que responde su dependencia (según el organigrama)']);
            return;
        }

        // Aprueba bajo bloqueo de fila y, en la etapa 4, publica en el mismo UPDATE
        $res = $trim
            ? $this->model->transicionarSemaforoTrimestre($id, $trim, $etapaNueva, $nivelCreador)
            : $this->model->transicionarSemaforo($modulo, $id, $etapaNueva, $nivelCreador);

        if ($res['ok']) {
            $this->model->registrarHistorialSemaforo(
                $modulo, $id, $etapaNueva, 'aprobado',
                (int)($_SESSION['usuario_id'] ?? 0),
                $_SESSION['usuario_nombre'] ?? '—',
                $rolEsperado ?? ($_SESSION['usuario_rol'] ?? null),
                null, $trim
            );
        }

        echo json_encode([
            'success' => $res['ok'],
            'message' => $res['ok']
                ? ($trim ? ($etapaNueva === 4 ? 'Trimestre ' . $trim . ' aprobado por la Oficina de Planeación' : 'Etapa aprobada (trimestre ' . $trim . ')')
                         : ($etapaNueva === 4 ? 'Etapa aprobada: publicado exitosamente' : 'Etapa aprobada'))
                : ($res['motivo'] ?: 'No se pudo actualizar (puede que ya haya avanzado)')
        ]);
    }

    public function rechazarSemaforo() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }

        $modulo = $_POST['modulo'] ?? '';
        $id = intval($_POST['id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');

        if (!$this->moduloValido($modulo)) return;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }

        if ($motivo === '') {
            echo json_encode(['success' => false, 'message' => 'Debes ingresar el motivo del rechazo']);
            return;
        }

        if ($this->bloquearSeguimientoNoPublicado($modulo, $id)) return;

        $trim = $this->trimestreDelFlujo($modulo, $_POST);
        if ($trim === null) return;

        $vigente = $this->validarEtapaSemaforo($modulo, $id, $trim);
        if ($vigente === null) return;
        [$etapaActual] = $vigente;

        // Quien puede aprobar la siguiente etapa también puede rechazarla
        $etapaSiguiente = $etapaActual + 1;
        $rolEsperado = $this->semaforoRoles[$etapaSiguiente] ?? null;
        $rolUsuario  = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        $esSuperAdmin = Roles::esAdmin();
        // Administrador / Sub Administrador solo pueden actuar sobre la etapa final (4)
        $esAdminEtapaFinal = $etapaSiguiente === 4 && in_array($rolUsuario, ['administrador', 'sub administrador'], true);

        if (!$esSuperAdmin && !$esAdminEtapaFinal && (!$rolEsperado || $this->normalizarRol($rolEsperado) !== $rolUsuario)) {
            echo json_encode(['success' => false, 'message' => 'Tu rol no puede rechazar esta etapa']);
            return;
        }

        if ($this->vicerrectorNoCorresponde($modulo, $id, $etapaSiguiente)) {
            echo json_encode(['success' => false, 'message' => 'Este indicador lo decide el vicerrector al que responde su dependencia (según el organigrama)']);
            return;
        }

        $resultado = $trim
            ? $this->model->rechazarSemaforoTrimestre($id, $trim, $etapaSiguiente)
            : $this->model->rechazarSemaforo($modulo, $id, $etapaActual, $etapaSiguiente);

        if ($resultado) {
            $this->model->registrarHistorialSemaforo(
                $modulo, $id, $etapaSiguiente, 'rechazado',
                (int)($_SESSION['usuario_id'] ?? 0),
                $_SESSION['usuario_nombre'] ?? '—',
                $rolEsperado ?? ($_SESSION['usuario_rol'] ?? null),
                $motivo, $trim
            );
            $this->enviarMensajeRechazo($modulo, $id, $trim ? 'Trimestre ' . $trim . ': ' . $motivo : $motivo);
        }

        echo json_encode([
            'success' => $resultado,
            'message' => $resultado ? 'Rechazado: vuelve al creador para su corrección' : 'No se pudo actualizar (puede que ya haya avanzado)'
        ]);
    }

    public function getDistribucionFacultades() {
        header('Content-Type: application/json');
        $formulacionId = intval($_GET['formulacion_id'] ?? 0);
        if ($formulacionId <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID no válido']);
            return;
        }
        $distribucion = $this->model->getDistribucionFacultades($formulacionId);

        // Un usuario de facultad que no es administrador, ni creó el indicador, ni pertenece a la
        // dependencia responsable, solo recibe las filas de su(s) propia(s) facultad(es)
        $facultadesPropias = $this->facultadesRestringidas($this->model->getById('formulacion', $formulacionId) ?: []);
        if ($facultadesPropias) {
            $distribucion = array_values(array_filter($distribucion, function ($d) use ($facultadesPropias) {
                return in_array((int)$d['facultad_id'], $facultadesPropias, true);
            }));
        }
        // Meta de cada facultad cuando la formulación no le asignó distribución: lo concertado (valor final aprobado o, si no, el de vicerrectoría),
        // sumando los semestres; y la meta anual del indicador, para compararla con lo distribuido
        $metasConcertadas = [];
        $item = $this->model->getById('formulacion', $formulacionId) ?: [];
        foreach ($this->model->getConcertaciones($formulacionId) as $facId => $trims) {
            $vals = [];
            foreach ($trims as $t => $c) {
                $v = (int)($c['aprobado'] ?? 0) === 1 && $c['valor_final'] !== null ? $c['valor_final'] : $c['valor_vicerrectoria'];
                if ($v !== null && $v !== '') $vals[$t] = (float)$v;
            }
            $suma = null;
            foreach ([1, 3] as $t) {
                $v = Modulo144Model::combinarTrimestres($vals[$t] ?? null, $vals[$t + 1] ?? null, $item['tipo_medicion'] ?? '');
                if ($v !== null) $suma = ($suma ?? 0) + $v;
            }
            if ($suma !== null) $metasConcertadas[(int)$facId] = $suma;
        }
        $metaIndicador = trim((string)($item['anio_base_meta'] ?? '')) !== '' ? $item['anio_base_meta'] : ($item['meta_programada'] ?? '');
        echo json_encode(['success' => true, 'distribucion' => $distribucion, 'solo_facultades' => $facultadesPropias,
                          'concertadas' => (object)$metasConcertadas, 'meta_indicador' => $metaIndicador]);
    }

    // Ids de las facultades del usuario si solo debe ver/registrar su propia fila; [] si puede ver todas
    private function facultadesRestringidas(array $item) {
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $rol = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        if ($uid === 1 || in_array($rol, ['admin', 'administrador', 'sub administrador'], true)) return [];
        if ($uid > 0 && $uid === (int)($item['creado_por'] ?? 0)) return [];

        $propias = $this->model->getFacultadesDelUsuario($uid, $_SESSION['usuario_cargo_id'] ?? 0);
        if (!$propias) return [];

        if ($this->esResponsableDelItem($item)) return [];
        return $propias;
    }

    // ¿Alguna de las dependencias del usuario (principal o "Responsable de") es responsable del indicador?
    private function esResponsableDelItem(array $item) {
        $lista = ', ' . mb_strtolower(trim((string)($item['responsable_formulacion'] ?? '')), 'UTF-8') . ', ';
        foreach ($this->model->getNombresDependenciasUsuario($_SESSION['usuario_id'] ?? 0, $_SESSION['usuario_cargo_id'] ?? 0) as $dep) {
            if (mb_strpos($lista, ', ' . mb_strtolower(trim($dep), 'UTF-8') . ', ', 0, 'UTF-8') !== false) return true;
        }
        return false;
    }

    // ¿El usuario puede ver este indicador? Misma regla de la lista (m144_filtrarBorradoresVisibles): administradores, quien lo creó,
    // la dependencia responsable, una facultad con distribución en él y el vicerrector que según el organigrama lo aprueba.
    // Se usa para no entregar historial, flujo ni evidencias de indicadores ajenos con solo conocer su id.
    private function puedeVerIndicador(array $item) {
        if (Roles::puedeVerTodo144()) return true;
        $uid = Roles::usuarioId();
        if ($uid > 0 && $uid === (int)($item['creado_por'] ?? 0)) return true;
        if ($this->esResponsableDelItem($item)) return true;

        $propias = $this->model->getFacultadesDelUsuario($uid, $_SESSION['usuario_cargo_id'] ?? 0);
        if ($propias) {
            foreach ($this->model->getDistribucionFacultades((int)$item['id']) as $d) {
                if (in_array((int)$d['facultad_id'], array_map('intval', $propias), true)) return true;
            }
        }

        if (Roles::rolActual() === 'responsable de linea') {
            $solicitado = (int)($item['solicitud_estado_seguimiento'] ?? 0) >= 1 || (int)($item['estado_seguimiento'] ?? 0) !== 0
                || (int)($item['solicitud_estado_formulacion'] ?? 0) >= 1 || (int)($item['estado_formulacion'] ?? 0) !== 0;
            $ids = $this->model->idsVicerrectoresDelIndicador($this->model->getUsuariosAprobadores(), $item['responsable_formulacion'] ?? '', (int)($item['creado_por'] ?? 0));
            if ($solicitado && $ids !== null && in_array($uid, $ids, true)) return true;
        }
        return false;
    }

    public function guardarDistribucionFacultad() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        $formulacionId = intval($_POST['formulacion_id'] ?? 0);
        $facultadId = intval($_POST['facultad_id'] ?? 0);
        $observacion = trim($_POST['observacion'] ?? '');
        $distribucion = floatval($_POST['distribucion'] ?? 0);

        if ($formulacionId <= 0 || $facultadId <= 0 || !is_finite($distribucion) || $distribucion < 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }
        $item = $this->model->getById('formulacion', $formulacionId);
        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'El indicador no existe']);
            return;
        }
        // La meta propuesta por facultad la define quien creó el indicador, su dependencia responsable o un administrador
        if (!$this->puedeGestionarIndicador($item)) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para cambiar la distribución de este indicador']);
            return;
        }
        if (!in_array($facultadId, array_map(function ($f) { return (int)$f['id']; }, $this->model->getFacultades()), true)) {
            echo json_encode(['success' => false, 'message' => 'La facultad no existe']);
            return;
        }

        $ok = $this->model->guardarDistribucionFacultad($formulacionId, $facultadId, $observacion, $distribucion);
        echo json_encode(['success' => $ok]);
    }

    // Seguimiento S1/S2 de una facultad sobre su parte de la distribución.
    // Lo registran la propia facultad (usuarios cuya dependencia es esa facultad), quien creó el
    // indicador, los usuarios de la dependencia responsable y los administradores.
    public function guardarSeguimientoFacultad() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        $formulacionId = intval($_POST['formulacion_id'] ?? 0);
        $facultadId    = intval($_POST['facultad_id'] ?? 0);
        $num = function ($v) {
            $v = trim((string)$v);
            return $v === '' ? null : (float)str_replace(',', '.', $v);
        };
        $sem1 = $num($_POST['seguimiento_sem1'] ?? '');
        $sem2 = $num($_POST['seguimiento_sem2'] ?? '');
        $descripcion = trim((string)($_POST['seguimiento_descripcion'] ?? ''));
        $descripcion = $descripcion === '' ? null : $descripcion;
        $descripcion2 = trim((string)($_POST['seguimiento_descripcion2'] ?? ''));
        $descripcion2 = $descripcion2 === '' ? null : $descripcion2;

        $item = $formulacionId > 0 ? $this->model->getById('seguimiento', $formulacionId) : null;
        if (!$item || $facultadId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }
        if (!$this->puedeRegistrarSeguimientoFacultad($item, $facultadId)) {
            echo json_encode(['success' => false, 'message' => 'No puedes registrar el seguimiento de esta facultad']);
            return;
        }

        // El valor y la descripción de cada semestre son los concertados (pestaña Concertaciones): aquí nunca se cambian.
        // Antes se releía la fila y se reescribía igual, lo que podía pisar un valor recién aprobado; ya no se escribe nada.
        $ok = true;
        echo json_encode(['success' => $ok, 'message' => $ok ? 'Seguimiento guardado' : 'No se pudo guardar']);
    }

    private function puedeRegistrarSeguimientoFacultad(array $item, $facultadId) {
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $rol = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        if ($uid === 1 || in_array($rol, ['admin', 'administrador', 'sub administrador'], true)) return true;
        if ($uid > 0 && $uid === (int)($item['creado_por'] ?? 0)) return true;

        // La facultad es una de las del usuario (dependencia principal o asociada en "Responsable de")
        if (in_array((int)$facultadId, $this->model->getFacultadesDelUsuario($uid, $_SESSION['usuario_cargo_id'] ?? 0), true)) return true;

        // Dependencia responsable (principal o asociada en "Responsable de")
        return $this->esResponsableDelItem($item);
    }

    // Últimos tres cambios hechos al seguimiento de un indicador (quién, cuándo y qué valor): solo para administradores
    public function ultimosCambios() {
        header('Content-Type: application/json');
        $id = intval($_GET['id'] ?? 0);
        if (!Roles::esAdmin() || $id <= 0) {
            echo json_encode(['success' => false, 'cambios' => []]);
            return;
        }
        echo json_encode(['success' => true, 'cambios' => $this->model->getUltimosCambiosSeguimiento($id, 3)]);
    }

    public function getHistorialSemaforo() {
        header('Content-Type: application/json');
        $modulo = $_GET['modulo'] ?? '';
        $id = intval($_GET['id'] ?? 0);

        if (!$this->moduloValido($modulo)) return;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }

        $item = $this->model->getById('seguimiento', $id); // misma tabla para formulación y seguimiento
        if (!$item || !$this->puedeVerIndicador($item)) {
            echo json_encode(['success' => false, 'message' => 'No tienes acceso a este indicador']);
            return;
        }

        $historial = $this->model->getHistorialSemaforo($modulo, $id);
        echo json_encode(['success' => true, 'historial' => $historial]);
    }

    // Estado y permisos de aprobación de cada trimestre del seguimiento de un indicador (ventana «Aprobación por trimestre»).
    // Los permisos siguen las mismas reglas de avanzarSemaforo, rechazarSemaforo y cambiarSolicitudEstado, que vuelven a comprobarlos.
    public function getFlujoTrimestres() {
        header('Content-Type: application/json');
        $id = intval($_GET['id'] ?? 0);
        $item = $id > 0 ? $this->model->getById('seguimiento', $id) : null;
        if (!$item) { echo json_encode(['success' => false, 'message' => 'Indicador no válido']); return; }
        if (!$this->puedeVerIndicador($item)) { echo json_encode(['success' => false, 'message' => 'No tienes acceso a este indicador']); return; }

        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $rolUsuario = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        $esSuper = Roles::esAdmin();
        $creador = $this->model->getEstadoFlujoTrimestre($id, 1);
        $nivelCreador = $this->semaforoRolNivel[$this->normalizarRol($creador['creado_por_rol'] ?? '')] ?? 0;
        $esLimite = ($item['tipo_medicion'] ?? '') === 'Límite';
        $puedeGestionar = $this->puedeGestionarIndicador($item) && !$this->facultadesRestringidas($item);
        $nombres = [1 => 'Gestor de Metas', 2 => 'Líder de Metas', 3 => 'Vicerrectoría', 4 => 'Oficina de Planeación'];

        $trimestres = [];
        foreach ($this->model->getFlujoTrimestres($id) as $t => $f) {
            $aplica = !($esLimite && $t <= 2); // en «Límite» el semestre 1 (T1 y T2) no se registra
            $etapa = max((int)$f['semaforo'], $nivelCreador);
            $enRevision = $f['estado'] === 0 && $f['solicitud'] === 1;
            $siguiente = $etapa + 1;
            $puedeDecidir = false;
            if ($aplica && $enRevision && $siguiente <= 4) {
                $rolEsperado = $this->semaforoRoles[$siguiente] ?? null;
                $esAdminFinal = $siguiente === 4 && in_array($rolUsuario, ['administrador', 'sub administrador'], true);
                $puedeDecidir = $esSuper || $esAdminFinal || ($rolEsperado && $this->normalizarRol($rolEsperado) === $rolUsuario);
                if ($puedeDecidir && $this->vicerrectorNoCorresponde('seguimiento', $id, $siguiente)) $puedeDecidir = false;
            }
            $trimestres[] = [
                'trimestre'      => $t,
                'aplica'         => $aplica,
                'tiene_valor'    => $this->trimestreTieneValor($item, $t),
                'estado'         => $f['estado'],
                'solicitud'      => $f['solicitud'],
                'etapa'          => $f['estado'] === 2 ? 4 : $etapa,
                'rechazo'        => $f['rechazo'],
                'espera_a'       => $enRevision && $siguiente <= 4 ? $nombres[$siguiente] : '',
                'puede_solicitar' => $aplica && $puedeGestionar && $f['estado'] === 0 && $f['solicitud'] !== 1 && $this->trimestreTieneValor($item, $t),
                'puede_decidir'  => $puedeDecidir,
                'bloqueado'      => $this->trimestreBloqueado($f, $nivelCreador),
                'siguiente'      => $siguiente,
                'es_final'       => $siguiente === 4,
            ];
        }
        echo json_encode(['success' => true, 'trimestres' => $trimestres, 'etapas' => $nombres]);
    }

    /**
     * Envía un mensaje directo al creador del borrador explicando el motivo del rechazo,
     * incluyendo línea, motor, proyecto, indicador y fórmula del indicador.
     */
    private function enviarMensajeRechazo($modulo, $id, $motivo) {
        try {
            $borrador = $this->model->getById($modulo, $id);
            if (!$borrador || empty($borrador['creado_por'])) return;

            $remitenteId = (int)($_SESSION['usuario_id'] ?? 0);
            $destinatarioId = (int)$borrador['creado_por'];
            if ($remitenteId <= 0 || $destinatarioId <= 0) return;

            $nombreBorrador = $borrador['nombre_borrador'] ?? 'Sin nombre';
            $asunto = 'Rechazo de: ' . $nombreBorrador;

            $cuerpo = "Se rechazó el ítem \"{$nombreBorrador}\".\n\n"
                    . "Línea: " . ($borrador['linea_estrategica'] ?? '—') . "\n"
                    . "Motor de Desarrollo: " . ($borrador['motor_desarrollo'] ?? '—') . "\n"
                    . "Proyecto: " . ($borrador['proyecto'] ?? '—') . "\n"
                    . "Nombre del Indicador: " . ($borrador['nombre_indicador'] ?? '—') . "\n"
                    . "Fórmula del Indicador: " . ($borrador['formula_medicion'] ?? '—') . "\n\n"
                    . "Motivo del rechazo:\n" . $motivo;

            require_once 'modelo/MensajesModel.php';
            $mensajesModel = new MensajesModel();
            $mensajesModel->crear($asunto, $cuerpo, $remitenteId, 'usuario', (string)$destinatarioId);
        } catch (Exception $e) {
            error_log("Error enviarMensajeRechazo: " . $e->getMessage());
        }
    }

    public function eliminar() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $modulo = $_POST['modulo'] ?? '';
            $id = (int)($_POST['id'] ?? 0);

            if (empty($modulo) || $id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Faltan datos']);
                return;
            }
            if (!$this->moduloValido($modulo)) return;

            // Solo quien puede gestionar el indicador (creador, dependencia responsable o administrador) lo elimina
            $item = $this->model->getById($modulo, $id);
            if (!$item) {
                echo json_encode(['success' => false, 'message' => 'El registro no existe']);
                return;
            }
            if (!$this->puedeGestionarIndicador($item)) {
                echo json_encode(['success' => false, 'message' => 'No tienes permiso para eliminar este registro']);
                return;
            }

            $resultado = $this->model->eliminar($modulo, $id);
            echo json_encode([
                'success' => $resultado,
                'message' => $resultado ? 'Eliminado exitosamente' : 'Error al eliminar'
            ]);
        }
    }

    public function duplicar() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $modulo = $_POST['modulo'] ?? '';
            $id = $_POST['id'] ?? 0;
            $nombre = $_POST['nombre_duplicado'] ?? 'Copia de ' . date('d/m/Y H:i');
            $creado_por = $_SESSION['usuario_id'] ?? 1;

            if (empty($modulo) || empty($id) || $id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Faltan datos']);
                return;
            }
            if (!$this->moduloValido($modulo)) return;
            $original = $this->model->getById($modulo, (int)$id);
            if (!$original || !$this->puedeVerIndicador($original)) {
                echo json_encode(['success' => false, 'message' => 'No tienes acceso a este registro']);
                return;
            }

            $resultado = $this->model->duplicar($modulo, $id, $nombre, $creado_por);
            echo json_encode([
                'success' => $resultado,
                'message' => $resultado ? 'Duplicado exitosamente' : 'Error al duplicar'
            ]);
        }
    }

    public function getFilterPreference() {
        header('Content-Type: application/json');
        $uid = $_SESSION['usuario_id'] ?? 0;
        $formulario_id = intval($_GET['formulario_id'] ?? 0);
        $modulo = $_GET['modulo'] ?? '';
        if (!$uid || !$formulario_id || !$modulo) {
            echo json_encode(['success' => false, 'tipo_filtro' => 'todos', 'valor_filtro' => null]);
            return;
        }
        $pref = $this->model->getFilterPreference($uid, $formulario_id, $modulo);
        echo json_encode(['success' => true] + $pref);
    }

    public function saveFilterPreference() {
        header('Content-Type: application/json');
        $uid = $_SESSION['usuario_id'] ?? 0;
        if (!$uid) { echo json_encode(['success' => false]); return; }
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $result = $this->model->saveFilterPreference(
            $uid,
            intval($input['formulario_id'] ?? 0),
            $input['modulo'] ?? '',
            $input['tipo_filtro'] ?? 'todos',
            $input['valor_filtro'] ?? null
        );
        echo json_encode(['success' => $result]);
    }

    // ───────────────────────── Evidencias (archivos del seguimiento) ─────────────────────────
    // Se guardan en evidencias/AÑO/ID_INDICADOR[/FACULTAD]/ en la raíz del proyecto. La carpeta no es pública
    // (.htaccess); los archivos se consultan por verEvidencia, que comprueba permisos.
    const EVIDENCIAS_MAX = 5;
    const EVIDENCIAS_MAX_BYTES = 10485760; // 10 MB
    private static $evidenciasTipos = [
        'pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif', 'webp' => 'image/webp', 'txt' => 'text/plain', 'csv' => 'text/csv',
        'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    private function esAdminSeguimiento() {
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $rol = $this->normalizarRol($_SESSION['usuario_rol'] ?? '');
        return $uid === 1 || in_array($rol, ['admin', 'administrador', 'sub administrador'], true);
    }

    // Quién puede cargar/quitar: evidencias del indicador → administradores, creador y dependencia responsable;
    // evidencias de una facultad → quien puede registrar el seguimiento de esa facultad.
    private function puedeEditarEvidencias(array $item, $facultadId, $semestre = 1, $trimestre = 0) {
        // Un trimestre bloqueado (Editar formulario → Campos) tampoco admite cambios en sus evidencias;
        // las de facultad sin trimestre (seguimiento por facultades) se cierran con sus dos trimestres bloqueados
        $bl = $this->bloqueosSeguimiento($item);
        $porTrimestre = (int)$trimestre >= 1 && (int)$trimestre <= 4;
        if (!empty($bl[$porTrimestre ? 't' . (int)$trimestre : ((int)$semestre === 2 ? 'sem2' : 'sem1')])) return false;
        // Las evidencias de un trimestre aprobado (o en revisión, salvo para quien decide) tampoco se tocan
        if ((int)$facultadId === 0 && (int)$trimestre >= 1 && (int)$trimestre <= 4) {
            $flujoT = $this->model->getFlujoTrimestres((int)$item['id'])[(int)$trimestre] ?? null;
            $nivelC = Roles::nivel($this->model->getEstadoFlujoTrimestre((int)$item['id'], 1)['creado_por_rol'] ?? '');
            if ($flujoT && $this->trimestreBloqueado($flujoT, $nivelC)) return false;
        }
        // facultad_id negativo: evidencias del lado de la vicerrectoría en la concertación de esa facultad
        if ($facultadId < 0) return $this->puedeConcertarDependencia($item);
        if ($facultadId > 0) return $this->puedeRegistrarSeguimientoFacultad($item, $facultadId);
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        return $this->esAdminSeguimiento() || ($uid > 0 && $uid === (int)($item['creado_por'] ?? 0)) || $this->esResponsableDelItem($item);
    }

    // Quién puede consultar: cualquiera con acceso al indicador; las evidencias de otra facultad solo su facultad
    private function puedeVerEvidencias(array $item, $facultadId) {
        if (!$this->puedeVerIndicador($item)) return false; // antes bastaba con conocer el id del indicador
        if ($facultadId == 0) return true;
        $propias = $this->facultadesRestringidas($item);
        return !$propias || in_array(abs((int)$facultadId), $propias, true);
    }

    private function slugEvidencia($texto) {
        $texto = strtr((string)$texto, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N','ü'=>'u','Ü'=>'U']);
        $texto = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $texto), '-'));
        return $texto !== '' ? substr($texto, 0, 60) : 'SIN-NOMBRE';
    }

    // Carpeta relativa a la raíz: evidencias/AÑO/ID[/FACULTAD]/semestre-N
    private function carpetaEvidencias(array $item, $facultadId, $semestre = 1, $trimestre = 0) {
        $anio = preg_replace('/\D/', '', (string)($item['anio'] ?? ''));
        $ruta = 'evidencias/' . ($anio !== '' ? $anio : 'sin-anio') . '/' . (int)$item['id'];
        if ($facultadId != 0) {
            $fid = abs((int)$facultadId);
            $ruta .= '/' . ($facultadId < 0 ? 'VICERRECTORIA-' : '') . $this->slugEvidencia($this->model->getNombreFacultad($fid) ?: ('facultad-' . $fid));
        }
        $ruta .= '/semestre-' . ((int)$semestre === 2 ? 2 : 1);
        return (int)$trimestre > 0 ? $ruta . '/trimestre-' . (int)$trimestre : $ruta;
    }

    // Las evidencias del indicador y las de concertación se piden por trimestre (1 a 4): el semestre sale de ahí (T1-T2 → 1, T3-T4 → 2)
    private function trimestreEvidencias($origen) {
        $t = (int)($origen['trimestre'] ?? 0);
        return ($t >= 1 && $t <= 4) ? $t : 0;
    }

    private function semestreEvidencias($origen) {
        $t = $this->trimestreEvidencias($origen);
        if ($t > 0) return $t <= 2 ? 1 : 2;
        return (int)($origen['semestre'] ?? 1) === 2 ? 2 : 1;
    }

    private function cargarItemEvidencias(&$formulacionId, &$facultadId, $origen) {
        $formulacionId = (int)($origen['formulacion_id'] ?? 0);
        $facultadId = (int)($origen['facultad_id'] ?? 0);
        return $formulacionId > 0 ? $this->model->getById('seguimiento', $formulacionId) : null;
    }

    public function resumenEvidencias() {
        header('Content-Type: application/json');
        $fid = $fac = 0;
        $item = $this->cargarItemEvidencias($fid, $fac, $_GET);
        if (!$item) { echo json_encode(['success' => false, 'message' => 'Indicador no válido']); return; }
        $res = $this->model->getResumenEvidencias($fid);
        $propias = $this->facultadesRestringidas($item);
        if ($propias) {
            $res['facultades'] = array_intersect_key($res['facultades'], array_flip($propias));
        }
        echo json_encode(['success' => true, 'general' => $res['general'], 'trimestres' => $res['trimestres'], 'facultades' => (object)$res['facultades']]);
    }

    public function listarEvidencias() {
        header('Content-Type: application/json');
        $fid = $fac = 0;
        $item = $this->cargarItemEvidencias($fid, $fac, $_GET);
        if (!$item) { echo json_encode(['success' => false, 'message' => 'Indicador no válido']); return; }
        if (!$this->puedeVerEvidencias($item, $fac)) { echo json_encode(['success' => false, 'message' => 'No tienes acceso a estas evidencias']); return; }
        $sem = $this->semestreEvidencias($_GET);
        $tri = $this->trimestreEvidencias($_GET);
        $archivos = array_map(function ($e) {
            return ['id' => (int)$e['id'], 'nombre' => $e['nombre_original'], 'tamano' => (int)$e['tamano'], 'fecha' => $e['fecha_creacion']];
        }, $this->model->getEvidencias($fid, $fac, $sem, $tri));
        echo json_encode([
            'success' => true,
            'archivos' => $archivos,
            'maximo' => self::EVIDENCIAS_MAX,
            'semestre' => $sem,
            'trimestre' => $tri,
            'puede_editar' => $this->puedeEditarEvidencias($item, $fac, $sem, $tri),
            'carpeta' => $this->carpetaEvidencias($item, $fac, $sem, $tri) . '/',
        ]);
    }

    public function subirEvidencia() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success' => false, 'message' => 'Método no permitido']); return; }
        $fid = $fac = 0;
        $item = $this->cargarItemEvidencias($fid, $fac, $_POST);
        if (!$item) { echo json_encode(['success' => false, 'message' => 'Indicador no válido']); return; }
        $sem = $this->semestreEvidencias($_POST);
        $tri = $this->trimestreEvidencias($_POST);
        // Las evidencias del indicador (facultad 0) son por trimestre: sin un trimestre válido no se sabría a cuál pertenecen
        if ((int)$fac === 0 && $tri < 1) { echo json_encode(['success' => false, 'message' => 'Indica el trimestre de la evidencia']); return; }
        if (!$this->puedeEditarEvidencias($item, $fac, $sem, $tri)) { echo json_encode(['success' => false, 'message' => 'No puedes cargar evidencias aquí (¿el trimestre está aprobado o el semestre bloqueado?)']); return; }

        $f = $_FILES['archivo'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            $msg = ($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
                ? 'El archivo supera el tamaño permitido' : 'No se pudo recibir el archivo';
            echo json_encode(['success' => false, 'message' => $msg]);
            return;
        }
        if ($f['size'] > self::EVIDENCIAS_MAX_BYTES) { echo json_encode(['success' => false, 'message' => 'Cada archivo puede pesar máximo 10 MB']); return; }
        $nombre = trim(basename(str_replace('\\', '/', (string)$f['name'])));
        $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if (!isset(self::$evidenciasTipos[$ext])) {
            echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido (PDF, imágenes, Word, Excel, PowerPoint, TXT o CSV)']);
            return;
        }
        if ($this->model->contarEvidencias($fid, $fac, $sem, $tri) >= self::EVIDENCIAS_MAX) {
            echo json_encode(['success' => false, 'message' => 'Solo puedes cargar ' . self::EVIDENCIAS_MAX . ' evidencias. Quita una para agregar otra']);
            return;
        }

        $raiz = dirname(__DIR__);
        $carpeta = $this->carpetaEvidencias($item, $fac, $sem, $tri);
        $dir = $raiz . '/' . $carpeta;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) { echo json_encode(['success' => false, 'message' => 'No se pudo crear la carpeta de evidencias']); return; }
        // La carpeta no se sirve directamente: todo pasa por verEvidencia
        $ht = $raiz . '/evidencias/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }

        $guardado = bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $guardado)) { echo json_encode(['success' => false, 'message' => 'No se pudo guardar el archivo']); return; }
        $id = $this->model->guardarEvidencia($fid, $fac, mb_substr($nombre, 0, 255, 'UTF-8'), $carpeta . '/' . $guardado, $f['size'], $_SESSION['usuario_id'] ?? 0, $sem, $tri);
        if ($id <= 0) { @unlink($dir . '/' . $guardado); echo json_encode(['success' => false, 'message' => 'No se pudo registrar el archivo']); return; }
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function eliminarEvidencia() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success' => false, 'message' => 'Método no permitido']); return; }
        $ev = $this->model->getEvidencia((int)($_POST['id'] ?? 0));
        $item = $ev ? $this->model->getById('seguimiento', (int)$ev['formulacion_id']) : null;
        if (!$ev || !$item) { echo json_encode(['success' => false, 'message' => 'Evidencia no encontrada']); return; }
        if (!$this->puedeEditarEvidencias($item, (int)$ev['facultad_id'], (int)($ev['semestre'] ?? 1), (int)($ev['trimestre'] ?? 0))) { echo json_encode(['success' => false, 'message' => 'No puedes quitar esta evidencia (¿el trimestre está aprobado o el semestre bloqueado?)']); return; }
        $ok = $this->model->eliminarEvidencia((int)$ev['id']);
        if ($ok) @unlink(dirname(__DIR__) . '/' . $ev['ruta']);
        echo json_encode(['success' => $ok]);
    }

    // Entrega el archivo (enlace de la ventana de evidencias) tras comprobar el acceso
    public function verEvidencia() {
        $ev = $this->model->getEvidencia((int)($_GET['id'] ?? 0));
        $item = $ev ? $this->model->getById('seguimiento', (int)$ev['formulacion_id']) : null;
        $ruta = $ev ? dirname(__DIR__) . '/' . $ev['ruta'] : '';
        if (!$ev || !$item || !$this->puedeVerEvidencias($item, (int)$ev['facultad_id']) || !is_file($ruta)) {
            http_response_code(404);
            echo 'Archivo no disponible';
            return;
        }
        $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        $mime = self::$evidenciasTipos[$ext] ?? 'application/octet-stream';
        $enLinea = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt'], true);
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($ruta));
        header('Content-Disposition: ' . ($enLinea ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($ev['nombre_original']));
        readfile($ruta);
    }

    // Trimestres (t1..t4) y semestres cerrados (sem1, sem2) del seguimiento; se configuran en Editar formulario → Campos
    private function bloqueosSeguimiento(array $item) {
        $b = $this->model->getBloqueos((int)($item['formulario_id'] ?? 0));
        if ($b['excepto_admin'] && $this->esAdminSeguimiento()) return array_fill_keys(array_keys($b), false);
        return $b;
    }

    // Concertaciones sigue el cierre del trimestre del Plan de acción (Editar formulario → Campos): con el trimestre cerrado
    // no se colocan valores ni descripciones, no se concierta, no se aprueba y no se retira una aprobación.
    // Responde el error y devuelve true si está cerrado.
    private function concertacionCerrada($item, $trim) {
        if (!$item || !in_array((int)$trim, [1, 2, 3, 4], true)) return false;
        $bl = $this->bloqueosSeguimiento($item);
        if (empty($bl['t' . (int)$trim])) return false;
        echo json_encode(['success' => false, 'cerrado' => true, 'message' => 'El trimestre ' . (int)$trim . ' está cerrado en el Plan de acción: la concertación también está cerrada']);
        return true;
    }

    // ───────── Concertaciones por facultad ─────────
    // Quién concierta cada valor: la dependencia responsable concierta el suyo y cada facultad el suyo.
    // Todos ven todos los valores; solo el superadministrador aprueba. El superadministrador también puede concertar por cualquiera.
    private function esSuperadminConcertacion() {
        return Roles::esAdmin();
    }

    private function puedeConcertarDependencia(array $item) {
        return $this->esSuperadminConcertacion() || $this->esResponsableDelItem($item);
    }

    private function puedeConcertarFacultad($facultadId, $propias = null) {
        if ($this->esSuperadminConcertacion()) return true;
        if ($propias === null) $propias = $this->model->getFacultadesDelUsuario($_SESSION['usuario_id'] ?? 0, $_SESSION['usuario_cargo_id'] ?? 0);
        return in_array((int)$facultadId, $propias, true);
    }

    // Los valores se comparan en centésimas: abs($a - $b) < 0.01 con decimales binarios da falsos "iguales" (10.01 vs 10.00)
    private function valoresIguales($a, $b) {
        return round((float)$a * 100) === round((float)$b * 100);
    }

    // La fila a concertar debe existir en la distribución del indicador y el trimestre debe aplicar (T1 y T2 no aplican en "Límite").
    // Responde el error y devuelve false si no es válida.
    private function filaConcertacionValida($item, $fac, $trim) {
        if ($trim <= 2 && ($item['tipo_medicion'] ?? '') === 'Límite') {
            echo json_encode(['success' => false, 'message' => 'En este indicador el semestre 1 no aplica']);
            return false;
        }
        foreach ($this->model->getDistribucionFacultades((int)$item['id']) as $d) {
            if ((int)$d['facultad_id'] === (int)$fac) return true;
        }
        echo json_encode(['success' => false, 'message' => 'La facultad no pertenece a la distribución de este indicador']);
        return false;
    }

    // Lo que la facultad ya tenía reportado en el semestre vale como su valor del primer trimestre (T1 o T3) mientras
    // ninguno de los dos trimestres esté aprobado (después, ese dato ya es el calculado con la concertación)
    private function reportadoFacultad(array $d, $trim, array $conc) {
        if ($trim % 2 === 0) return null;
        foreach ([$trim, $trim + 1] as $t) {
            if ((int)($conc[$t]['aprobado'] ?? 0) === 1) return null;
        }
        $v = $d['seguimiento_sem' . (($trim + 1) / 2)] ?? null;
        return ($v === null || $v === '') ? null : (float)$v;
    }

    // Trimestres con valores reportados que todavía no están concertados (aprobados): bloquean el envío a la vicerrectoría.
    // Devuelve la lista de textos "T1 · Facultad X", vacía si todo lo reportado está concertado.
    private function trimestresSinConcertar($id, array $item, array $trimestres = [1, 2, 3, 4]) {
        $esLimite = ($item['tipo_medicion'] ?? '') === 'Límite';
        $conc = $this->model->getConcertaciones($id);
        $nombres = [];
        foreach ($this->model->getFacultades() as $f) $nombres[(int)$f['id']] = $f['nombre'];
        $faltan = [];
        foreach ($this->model->getDistribucionFacultades($id) as $d) {
            $fid = (int)$d['facultad_id'];
            foreach ($trimestres as $t) {
                if ($t <= 2 && $esLimite) continue;
                $c = $conc[$fid][$t] ?? null;
                $reportado = $this->reportadoFacultad($d, $t, $conc[$fid] ?? []) !== null
                    || ($c && ($c['valor_facultad'] !== null || $c['valor_vicerrectoria'] !== null));
                if ($reportado && !($c && (int)$c['aprobado'] === 1)) $faltan[] = 'T' . $t . ' · ' . ($nombres[$fid] ?? ('Facultad ' . $fid));
            }
        }
        return $faltan;
    }

    // Un seguimiento no se envía a la vicerrectoría mientras sus trimestres reportados no estén concertados.
    // Responde el error y devuelve true si debe bloquearse.
    // $trim (1 a 4): el seguimiento se aprueba por trimestre, así que solo cuenta ese trimestre; T2 y T4 cierran el semestre
    // y exigen además el anterior.
    private function bloquearSinConcertar($modulo, $id, $trim = 0) {
        if ($modulo !== 'seguimiento') return false;
        $item = $this->model->getById('seguimiento', $id);
        if (!$item) return false;
        if ($trim) {
            $faltan = $this->trimestresSinConcertar($id, $item, $trim % 2 ? [(int)$trim] : [$trim - 1, (int)$trim]);
        } else {
            $faltan = $this->trimestresSinConcertar($id, $item);
        }
        if (!$faltan) return false;
        $lista = implode('; ', array_slice($faltan, 0, 4)) . (count($faltan) > 4 ? '…' : '');
        echo json_encode(['success' => false, 'message' => 'No se puede enviar a la vicerrectoría: faltan concertar los trimestres reportados (' . $lista . ')']);
        return true;
    }

    // Debate de la meta real: por cada trimestre, la facultad y la vicerrectoría (dependencia responsable) colocan su valor.
    // Todos ven todos los valores; solo el superadministrador aprueba el valor final.
    public function getConcertacion() {
        header('Content-Type: application/json');
        $id = intval($_GET['formulacion_id'] ?? 0);
        $item = $id > 0 ? $this->model->getById('seguimiento', $id) : null;
        if (!$item) { echo json_encode(['success' => false, 'message' => 'Indicador no válido']); return; }

        $nombres = [];
        foreach ($this->model->getFacultades() as $f) $nombres[(int)$f['id']] = $f['nombre'];
        $conc = $this->model->getConcertaciones($id);
        $esLimite = ($item['tipo_medicion'] ?? '') === 'Límite';
        $num = function ($v) { return ($v === null || $v === '') ? null : (float)$v; };
        $puedeV = $this->puedeConcertarDependencia($item);
        // Solo un administrador y la dependencia responsable ven todas las facultades; las demás, únicamente la suya
        $verTodas = $this->esSuperadminConcertacion() || $this->esResponsableDelItem($item);

        $evid = $this->model->getResumenEvidencias($id)['facultades_tri'];
        $blq = $this->bloqueosSeguimiento($item); // trimestres cerrados en el Plan de acción
        $propiasUsuario = $this->esSuperadminConcertacion() ? [] : $this->model->getFacultadesDelUsuario($_SESSION['usuario_id'] ?? 0, $_SESSION['usuario_cargo_id'] ?? 0);

        $filas = [];
        foreach ($this->model->getDistribucionFacultades($id) as $d) {
            $fid = (int)$d['facultad_id'];
            if (!$verTodas && !$this->puedeConcertarFacultad($fid, $propiasUsuario)) continue;
            $tri = [];
            $hay = (float)$d['distribucion'] > 0;
            foreach ([1, 2, 3, 4] as $t) {
                $s = $t <= 2 ? 1 : 2;
                $hecha = ($s === 1 && $esLimite) ? null : $this->reportadoFacultad($d, $t, $conc[$fid] ?? []);
                $c = $conc[$fid][$t] ?? null;
                $vf = $c && $c['valor_facultad'] !== null ? (float)$c['valor_facultad'] : null;
                $vv = $c && $c['valor_vicerrectoria'] !== null ? (float)$c['valor_vicerrectoria'] : null;
                if ($hecha !== null || $vf !== null || $vv !== null) $hay = true;
                $tri[$t] = [
                    'aplica' => !($s === 1 && $esLimite),
                    'cerrado' => !empty($blq['t' . $t]),
                    'hecha' => $hecha,
                    'vf' => $vf !== null ? $vf : $hecha,   // mientras la facultad no cambie su valor, vale lo que reportó
                    'vf_propio' => $vf !== null,
                    'vv' => $vv,
                    'final' => $c && $c['valor_final'] !== null ? (float)$c['valor_final'] : null,
                    'aprobado' => $c ? (int)$c['aprobado'] === 1 : false,
                    'apr_usuario' => $c['aprobador'] ?? '', 'apr_fecha' => $c['fecha_aprobado'] ?? '',
                    'uf' => $c['usuario_facultad'] ?? '', 'ff' => $c['fecha_facultad'] ?? '',
                    'uv' => $c['usuario_vice'] ?? '', 'fv' => $c['fecha_vice'] ?? '',
                    // Descripción de cada declarante; la de la facultad parte de la que escribió en su seguimiento
                    'df' => ($c && $c['descripcion_facultad'] !== null) ? $c['descripcion_facultad'] : ($hecha === null ? '' : ($s === 1 ? ($d['seguimiento_descripcion'] ?? '') : ($d['seguimiento_descripcion2'] ?? ''))),
                    'df_propia' => $c && $c['descripcion_facultad'] !== null,
                    'dv' => $c['descripcion_vicerrectoria'] ?? '',
                    'dc' => $c['descripcion_concertada'] ?? '',
                    'enviado' => $c ? (int)$c['enviado'] === 1 : false,
                    'rechazado' => $c ? (int)$c['rechazado'] === 1 : false,
                    'uenvio' => $c['usuario_envio_nombre'] ?? '', 'fenvio' => $c['fecha_envio'] ?? '',
                ];
            }
            if (!$hay) continue; // sin meta, sin reporte y sin propuestas: nada que debatir
            $filas[] = [
                'facultad_id' => $fid,
                'nombre' => $nombres[$fid] ?? ('Facultad ' . $fid),
                'propuesta' => (float)$d['distribucion'],
                'puede_f' => $this->puedeConcertarFacultad($fid, $propiasUsuario),
                'puede_v' => $puedeV,
                'puede_enviar' => $puedeV || $this->puedeConcertarFacultad($fid, $propiasUsuario), // cualquiera de los dos declarantes envía lo concertado
                'ev_f' => [1 => (int)($evid[$fid][1] ?? 0), 2 => (int)($evid[$fid][2] ?? 0), 3 => (int)($evid[$fid][3] ?? 0), 4 => (int)($evid[$fid][4] ?? 0)],
                'ev_v' => [1 => (int)($evid[-$fid][1] ?? 0), 2 => (int)($evid[-$fid][2] ?? 0), 3 => (int)($evid[-$fid][3] ?? 0), 4 => (int)($evid[-$fid][4] ?? 0)],
                'tri' => $tri,
            ];
        }
        echo json_encode([
            'success' => true,
            'indicador' => [
                'id' => $id,
                'nombre' => trim((string)($item['nombre_indicador'] ?? '')) !== '' ? $item['nombre_indicador'] : ($item['formula_medicion'] ?: $item['nombre_borrador']),
                'unidad' => $item['unidad_medida'] ?? '', 'tipo' => $item['tipo_medicion'] ?? '',
                'lmp' => implode(' · ', array_filter([$item['linea_codigo'] ?? '', $item['motor_codigo'] ?? '', $item['proyecto_codigo'] ?? ''])),
                'meta' => $item['anio_base_meta'] ?? null,
            ],
            'es_superadmin' => $this->esSuperadminConcertacion(),
            'ver_todas' => $verTodas,
            'puede_concertar' => $puedeV || count(array_filter($filas, function ($f) { return $f['puede_f']; })) > 0,
            'dependencia' => [
                'nombre' => (string)($item['responsable_formulacion'] ?? ''),
                't' => [1 => $esLimite ? null : $num($item['trimestre1_seguimiento'] ?? null), 2 => $esLimite ? null : $num($item['trimestre2_seguimiento'] ?? null),
                        3 => $num($item['trimestre3_seguimiento'] ?? null), 4 => $num($item['trimestre4_seguimiento'] ?? null)],
            ],
            'facultades' => $filas,
        ]);
    }

    // Guarda la propuesta de un lado: la facultad pone el valor de su facultad y la vicerrectoría el suyo
    public function guardarConcertacion() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success' => false, 'message' => 'Método no permitido']); return; }
        $id = intval($_POST['formulacion_id'] ?? 0);
        $fac = intval($_POST['facultad_id'] ?? 0);
        $trim = intval($_POST['trimestre'] ?? 0);
        $esConcertado = ($_POST['lado'] ?? '') === 'concertado';
        $lado = ($_POST['lado'] ?? '') === 'vicerrectoria' ? 'vicerrectoria' : (($_POST['lado'] ?? '') === 'facultad' ? 'facultad' : '');
        $item = $id > 0 ? $this->model->getById('seguimiento', $id) : null;
        if ($this->concertacionCerrada($item, $trim)) return;
        // Descripción del valor concertado: la escribe quien concierta (facultad o vicerrectoría) una vez aprobado el valor
        if ($esConcertado && $item && $fac > 0 && in_array($trim, [1, 2, 3, 4], true)) {
            if (!($this->puedeConcertarFacultad($fac) || $this->puedeConcertarDependencia($item))) { echo json_encode(['success' => false, 'message' => 'Solo la facultad o la vicerrectoría pueden describir el valor concertado']); return; }
            $texto = mb_substr(trim((string)($_POST['descripcion'] ?? '')), 0, 2000, 'UTF-8');
            $ok = $this->model->guardarDescripcionConcertada($id, $fac, $trim, $texto);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Guardado en el seguimiento por facultades' : 'Primero debe concertarse el valor']);
            return;
        }
        if (!$item || $fac <= 0 || $lado === '' || !in_array($trim, [1, 2, 3, 4], true)) { echo json_encode(['success' => false, 'message' => 'Datos no válidos']); return; }
        if (!$this->filaConcertacionValida($item, $fac, $trim)) return;

        if ($lado === 'facultad' && !$this->puedeConcertarFacultad($fac)) { echo json_encode(['success' => false, 'message' => 'Solo la propia facultad coloca el valor de la facultad']); return; }
        if ($lado === 'vicerrectoria' && !$this->puedeConcertarDependencia($item)) { echo json_encode(['success' => false, 'message' => 'Solo la dependencia responsable coloca el valor de la vicerrectoría']); return; }

        $conc = $this->model->getConcertaciones($id);
        if (!empty($conc[$fac][$trim]) && (int)$conc[$fac][$trim]['aprobado'] === 1) {
            echo json_encode(['success' => false, 'message' => 'Este valor ya fue aprobado por el superadministrador. Debe quitar la aprobación para cambiarlo']);
            return;
        }
        // Descripción del declarante (no cambia el valor)
        if (array_key_exists('descripcion', $_POST)) {
            $texto = mb_substr(trim((string)$_POST['descripcion']), 0, 2000, 'UTF-8');
            $ok = $this->model->guardarDescripcion($id, $fac, $trim, $lado, $texto, $_SESSION['usuario_id'] ?? 0);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Guardado' : 'No se pudo guardar']);
            return;
        }
        $v = trim((string)($_POST['valor'] ?? ''));
        $valor = $v === '' ? null : (float)str_replace(',', '.', $v);
        if ($valor !== null && !is_finite($valor)) { echo json_encode(['success' => false, 'message' => 'Valor no válido']); return; }
        if ($valor !== null) $valor = round($valor, 2);
        $ok = $this->model->guardarPropuesta($id, $fac, $trim, $lado, $valor, $_SESSION['usuario_id'] ?? 0);
        echo json_encode(['success' => $ok, 'message' => $ok ? 'Guardado' : 'No se pudo guardar']);
    }

    // Cuando los dos declarantes ya colocaron su valor, cualquiera de ellos pulsa Concertar y la fila pasa al superadministrador
    public function enviarConcertacion() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success' => false, 'message' => 'Método no permitido']); return; }
        $id = intval($_POST['formulacion_id'] ?? 0);
        $fac = intval($_POST['facultad_id'] ?? 0);
        $trim = intval($_POST['trimestre'] ?? 0);
        $item = $id > 0 ? $this->model->getById('seguimiento', $id) : null;
        if (!$item || $fac <= 0 || !in_array($trim, [1, 2, 3, 4], true)) { echo json_encode(['success' => false, 'message' => 'Datos no válidos']); return; }
        if ($this->concertacionCerrada($item, $trim)) return;
        if (!$this->filaConcertacionValida($item, $fac, $trim)) return;
        if (!($this->puedeConcertarFacultad($fac) || $this->puedeConcertarDependencia($item))) {
            echo json_encode(['success' => false, 'message' => 'Solo la facultad o la vicerrectoría pueden concertar']); return;
        }
        $conc = $this->model->getConcertaciones($id);
        $c = $conc[$fac][$trim] ?? null;
        if ($c && (int)$c['aprobado'] === 1) { echo json_encode(['success' => false, 'message' => 'Este valor ya fue aprobado']); return; }
        $vf = $c && $c['valor_facultad'] !== null ? round((float)$c['valor_facultad'], 2) : null;
        if ($vf === null) {
            foreach ($this->model->getDistribucionFacultades($id) as $d) {
                if ((int)$d['facultad_id'] === $fac) { $h = $this->reportadoFacultad($d, $trim, $conc[$fac] ?? []); $vf = $h === null ? null : round($h, 2); break; }
            }
        }
        $vv = $c && $c['valor_vicerrectoria'] !== null ? round((float)$c['valor_vicerrectoria'], 2) : null;
        if ($vf === null || $vv === null) { echo json_encode(['success' => false, 'message' => 'Faltan valores: la facultad y la vicerrectoría deben colocar el suyo']); return; }
        // Si el valor de la facultad viene del seguimiento y nunca se guardó, se fija ahora para que lo enviado no cambie
        if ($c === null || $c['valor_facultad'] === null) $this->model->guardarPropuesta($id, $fac, $trim, 'facultad', $vf, $_SESSION['usuario_id'] ?? 0);
        // Valores iguales: queda concertado y pasa directo al seguimiento por facultades; distintos: decide el superadministrador
        // Si una sola persona puso los dos lados no hay verdadera concertación: no se auto-aprueba (salvo el superadministrador)
        $mismaPersona = $c && !empty($c['uf_id']) && !empty($c['uv_id']) && (int)$c['uf_id'] === (int)$c['uv_id'];
        if ($this->valoresIguales($vf, $vv) && (!$mismaPersona || $this->esSuperadminConcertacion())) {
            $ok = $this->model->guardarAprobacion($id, $fac, $trim, true, $vf, $_SESSION['usuario_id'] ?? 0);
            echo json_encode(['success' => $ok, 'auto' => true, 'message' => $ok ? 'Concertado: el valor pasó al seguimiento por facultades' : 'No se pudo concertar']);
            return;
        }
        $ok = $this->model->enviarConcertacion($id, $fac, $trim, $_SESSION['usuario_id'] ?? 0);
        echo json_encode(['success' => $ok, 'message' => $ok
            ? ($this->valoresIguales($vf, $vv) ? 'Los dos valores los puso la misma persona: enviado al superadministrador para que lo apruebe' : 'Los valores difieren: enviado al superadministrador para que decida')
            : 'No se pudo enviar']);
    }

    // Solo el superadministrador decide lo enviado: aprueba (el valor pasa al seguimiento por facultades), rechaza (se sigue concertando)
    // o quita una aprobación. Si los dos valores difieren, al aprobar elige uno de los dos.
    public function aprobarConcertacion() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success' => false, 'message' => 'Método no permitido']); return; }
        if (!$this->esSuperadminConcertacion()) { echo json_encode(['success' => false, 'message' => 'Solo un administrador puede aprobar o rechazar']); return; }
        $id = intval($_POST['formulacion_id'] ?? 0);
        $fac = intval($_POST['facultad_id'] ?? 0);
        $trim = intval($_POST['trimestre'] ?? 0);
        $aprobar = !empty($_POST['aprobado']) && $_POST['aprobado'] !== '0';
        $rechazar = !empty($_POST['rechazar']) && $_POST['rechazar'] !== '0';
        $item = $id > 0 ? $this->model->getById('seguimiento', $id) : null;
        if (!$item || $fac <= 0 || !in_array($trim, [1, 2, 3, 4], true)) { echo json_encode(['success' => false, 'message' => 'Datos no válidos']); return; }
        if ($this->concertacionCerrada($item, $trim)) return;
        if (!$this->filaConcertacionValida($item, $fac, $trim)) return;

        if ($rechazar) {
            $ok = $this->model->rechazarConcertacion($id, $fac, $trim);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Rechazado: se debe seguir concertando' : 'No hay nada enviado para rechazar']);
            return;
        }

        $final = null;
        if ($aprobar) {
            $conc = $this->model->getConcertaciones($id);
            $c = $conc[$fac][$trim] ?? null;
            if (!$c || (int)$c['enviado'] !== 1) { echo json_encode(['success' => false, 'message' => 'Primero la facultad o la vicerrectoría deben concertar y enviarlo']); return; }
            $vf = $c['valor_facultad'] !== null ? round((float)$c['valor_facultad'], 2) : null;
            $vv = $c['valor_vicerrectoria'] !== null ? round((float)$c['valor_vicerrectoria'], 2) : null;
            if ($vf === null || $vv === null) { echo json_encode(['success' => false, 'message' => 'Faltan valores']); return; }
            if ($this->valoresIguales($vf, $vv)) $final = $vf;
            else {
                $eleccion = $_POST['elige'] ?? '';
                if ($eleccion === 'facultad') $final = $vf;
                elseif ($eleccion === 'vicerrectoria') $final = $vv;
                else { echo json_encode(['success' => false, 'message' => 'Los valores difieren: elige cuál se aprueba']); return; }
            }
            // El valor que el superadministrador vio en el botón debe seguir siendo el que se aprueba
            // (la facultad pudo cambiarlo y reenviarlo mientras tanto)
            if (isset($_POST['esperado']) && $_POST['esperado'] !== '' && !$this->valoresIguales((float)str_replace(',', '.', $_POST['esperado']), $final)) {
                echo json_encode(['success' => false, 'message' => 'El valor cambió mientras lo revisabas: recarga y vuelve a decidir']);
                return;
            }
        }
        $ok = $this->model->guardarAprobacion($id, $fac, $trim, $aprobar, $final, $_SESSION['usuario_id'] ?? 0);
        echo json_encode(['success' => $ok, 'message' => $ok
            ? ($aprobar ? 'Aprobado: el valor pasó al seguimiento por facultades' : 'Desconcertado: se debe concertar de nuevo')
            : ($aprobar ? 'No se pudo aprobar (¿ya estaba aprobado?)' : 'Solo se puede desconcertar un valor que esté aprobado')]);
    }
}
?>