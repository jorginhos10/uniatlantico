<?php 
// controlador/FORDE144Controller.php - VERSIÓN PRODUCCIÓN
require_once 'modelo/FORDE144Model.php';

class FORDE144Controller {
    private $model;
    
    public function __construct() {
        $this->model = new FORDE144Model();
    }
    
    /**
     * Muestra la lista de formularios
     */
    public function index() {
        $vistaPath = 'vista/FOR-DE-144/index.php';
        if (!file_exists($vistaPath)) {
            die("Error: No se encuentra la vista en: $vistaPath");
        }

        $formularios = $this->model->getAll();
        $anios       = $this->model->getAnios();

        // Sub-permisos FOR-DE-144: los administradores (y el superadmin) tienen todo por defecto;
        // el resto usa lo que se asignó en detalle_subpermiso
        $currentUserId = (int)($_SESSION['usuario_id'] ?? 0);
        $perms_f144 = ['crear' => true, 'editar' => true, 'informe' => true, 'eliminar' => true, 'ver' => true, 'configurar' => true];
        if (!Roles::esAdmin()) {
            require_once 'modelo/permisoModel.php';
            $pm        = new PermisoModel();
            $subPerms  = $pm->getSubpermisosActivosUsuario($currentUserId);
            $perms_f144 = array_fill_keys(['crear', 'editar', 'informe', 'eliminar', 'ver', 'configurar'], false);
            foreach ($subPerms as $s) {
                if (array_key_exists($s['nombre'], $perms_f144)) {
                    $perms_f144[$s['nombre']] = true;
                }
            }
        }

        require_once $vistaPath;
    }
    
    /**
     * Verifica si el usuario actual tiene un sub-permiso específico de FOR-DE-144.
     * El superadmin (id=1) siempre puede; los demás consultan detalle_subpermiso.
     */
    private function puedeHacer(string $accion): bool {
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        if (Roles::esAdmin()) return true;
        require_once 'modelo/permisoModel.php';
        $pm = new PermisoModel();
        $subs = $pm->getSubpermisosActivosUsuario($uid);
        foreach ($subs as $s) {
            if ($s['nombre'] === $accion) return true;
        }
        return false;
    }

    /**
     * Procesa la creación de un nuevo formulario
     */
    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->puedeHacer('crear')) {
                echo json_encode(['success' => false, 'message' => 'No tienes permiso para crear formularios']);
                return;
            }
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $tipo_tiempo = $_POST['tipo_tiempo'] ?? 'libre';
            $fecha_inicio = $_POST['fecha_inicio'] ?? null;
            $fecha_fin = $_POST['fecha_fin'] ?? null;
            $anio = $_POST['anio'] ?? null;
            
            if (empty($titulo)) {
                echo json_encode(['success' => false, 'message' => 'El título es obligatorio']);
                return;
            }

            if (empty($anio) || !is_numeric($anio) || strlen($anio) !== 4) {
                echo json_encode(['success' => false, 'message' => 'El año es obligatorio y debe tener 4 dígitos']);
                return;
            }
            
            $data = [
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'tipo_tiempo' => $tipo_tiempo,
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'estado' => 1,
                'anio' => intval($anio)
            ];
            
            $resultado = $this->model->create($data);
            
            if ($resultado) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Formulario creado exitosamente'
                ]);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Error al guardar en la base de datos'
                ]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        }
    }
    
    /**
     * Obtiene un formulario específico por ID
     */
    public function getFormulario($id) {
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ID no válido']);
            return;
        }
        
        $formulario = $this->model->getById($id);
        
        if ($formulario) {
            echo json_encode(['success' => true, 'formulario' => $formulario]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Formulario no encontrado']);
        }
    }
    
    /**
     * Obtiene todos los formularios para AJAX
     */
    public function obtenerFormularios() {
        $formularios = $this->model->getAll();
        echo json_encode(['success' => true, 'formularios' => $formularios]);
    }
    
    /**
     * Elimina un formulario
     */
    public function eliminar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->puedeHacer('eliminar')) {
                echo json_encode(['success' => false, 'message' => 'No tienes permiso para eliminar formularios']);
                return;
            }

            $id = $_POST['id'] ?? 0;

            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'ID no válido']);
                return;
            }
            
            $resultado = $this->model->delete($id);
            
            if ($resultado) {
                echo json_encode(['success' => true, 'message' => 'Formulario eliminado exitosamente']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al eliminar el formulario']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        }
    }
    
    public function informePage($id) {
        if (!$this->puedeHacer('informe')) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        if (empty($id)) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        $formulario = $this->model->getById($id);
        if (!$formulario) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        $informe = $this->model->getInformeCompleto($id);
        require_once 'vista/FOR-DE-144/informe.php';
    }

    // Landing con el estado actual de los indicadores (menú "Reporte de seguimiento")
    public function reporteSeguimientoPage($id) {
        if (!$this->puedeHacer('informe')) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        $formulario = empty($id) ? null : $this->model->getById($id);
        if (!$formulario) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        $reporte = $this->model->getReporteSeguimiento($id);
        $trimestre = $this->trimestreDelReporte($formulario);
        // Concertación de cada facultad con la vicerrectoría (valor que declara cada lado por semestre): pestaña «Facultades»
        require_once 'modelo/Modulo144Model.php';
        $concertaciones = (new Modulo144Model())->getTodasConcertaciones((int)$id);
        require_once 'vista/FOR-DE-144/reporte_seguimiento.php';
    }

    // Plan de acción completo en el formato oficial FOR-DE-144 (todas sus hojas), con los datos del formulario
    public function descargarPlanCompleto($id) {
        if (!$this->puedeHacer('informe')) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        $formulario = empty($id) ? null : $this->model->getById($id);
        if (!$formulario) {
            http_response_code(404);
            echo 'Formulario no encontrado';
            return;
        }
        require_once 'modelo/Modulo144Model.php';
        require_once 'config/PlanAccionCompleto.php';
        @set_time_limit(180);
        @ini_set('memory_limit', '256M');
        try {
            $modelo = new Modulo144Model();
            $nombres = [];
            foreach ($modelo->getFacultades() as $f) $nombres[(int)$f['id']] = $f['nombre'];
            $registros = $modelo->getRegistrosParaPlantilla((int)$formulario['id']);
            foreach ($registros as &$r) $r['distribucion'] = $modelo->getDistribucionFacultades((int)$r['id']);
            unset($r);
            $archivo = PlanAccionCompleto::generar($registros, $nombres, $formulario['anio'] ?? date('Y'));
        } catch (Throwable $e) {
            error_log('descargarPlanCompleto: ' . $e->getMessage());
            http_response_code(500);
            echo 'No se pudo generar el plan de acción: ' . htmlspecialchars($e->getMessage());
            return;
        }
        $nombre = 'FOR-DE-144 ' . preg_replace('/[^\p{L}\p{N} ._-]+/u', ' ', (string)($formulario['titulo'] ?? 'Plan de accion')) . ' ' . date('Y-m-d') . '.xlsx';
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"FOR-DE-144.xlsx\"; filename*=UTF-8''" . rawurlencode($nombre));
        header('Content-Length: ' . filesize($archivo));
        header('Cache-Control: no-store');
        readfile($archivo);
        @unlink($archivo);
        exit;
    }

    // Trimestre al que se refiere un reporte: el de ?t=1..4 o, si no viene, el vigente del plan (T1 si aún no vence ninguno)
    private function trimestreDelReporte(array $formulario) {
        $t = (int)($_GET['t'] ?? 0);
        if ($t >= 1 && $t <= 4) return $t;
        return $this->model->getTrimestreVigente((int)$formulario['id'], $formulario['anio'] ?? date('Y')) ?: 1;
    }

    // Landing compacta: dependencias con indicadores reportados, completos y aprobados
    public function reporteCumplidosPage($id) {
        if (!$this->puedeHacer('informe')) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        $formulario = empty($id) ? null : $this->model->getById($id);
        if (!$formulario) {
            header('Location: ' . Config::getBasePath() . '/FOR-DE-144');
            exit;
        }
        $reporte = $this->model->getReporteSeguimiento($id);
        $trimestre = $this->trimestreDelReporte($formulario);
        require_once 'vista/FOR-DE-144/reporte_cumplidos.php';
    }

    public function informe($id) {
        if (!$this->puedeHacer('informe')) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para ver el informe']);
            return;
        }
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ID no válido']);
            return;
        }
        $formulario = $this->model->getById($id);
        if (!$formulario) {
            echo json_encode(['success' => false, 'message' => 'Formulario no encontrado']);
            return;
        }
        $data = $this->model->getInforme($id);
        if (!$data) {
            echo json_encode(['success' => false, 'message' => 'Error al generar el informe']);
            return;
        }
        echo json_encode(['success' => true, 'formulario' => $formulario, 'data' => $data]);
    }

    /**
     * Edita un formulario existente
     */
    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->puedeHacer('editar')) {
                echo json_encode(['success' => false, 'message' => 'No tienes permiso para editar formularios']);
                return;
            }

            $id = $_POST['id'] ?? 0;
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $tipo_tiempo = $_POST['tipo_tiempo'] ?? 'libre';
            $fecha_inicio = $_POST['fecha_inicio'] ?? null;
            $fecha_fin = $_POST['fecha_fin'] ?? null;
            $estado = $_POST['estado'] ?? 1;
            $anio = $_POST['anio'] ?? null;
            
            if (empty($id) || empty($titulo)) {
                echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
                return;
            }

            if (empty($anio) || !is_numeric($anio) || strlen((string)$anio) !== 4) {
                echo json_encode(['success' => false, 'message' => 'El año es obligatorio y debe tener 4 dígitos']);
                return;
            }
            
            $data = [
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'tipo_tiempo' => $tipo_tiempo,
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'estado' => $estado,
                'anio' => intval($anio)
            ];
            
            $resultado = $this->model->update($id, $data);

            if ($resultado) {
                echo json_encode(['success' => true, 'message' => 'Formulario actualizado exitosamente']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al actualizar el formulario']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        }
    }

    /**
     * Lista los administradores adicionales de un formulario (pestaña Avanzado)
     */
    public function getAdministradores() {
        header('Content-Type: application/json');
        if (!$this->puedeHacer('configurar')) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para ver esta información']);
            return;
        }
        $formulario_id = intval($_GET['formulario_id'] ?? 0);
        if ($formulario_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID no válido']);
            return;
        }
        $administradores = $this->model->getAdministradores($formulario_id);
        echo json_encode(['success' => true, 'administradores' => $administradores]);
    }

    /**
     * Agrega un usuario como administrador adicional de un formulario
     */
    public function agregarAdministrador() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        if (!$this->puedeHacer('configurar')) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para agregar administradores']);
            return;
        }
        $formulario_id = intval($_POST['formulario_id'] ?? 0);
        $usuario_id = intval($_POST['usuario_id'] ?? 0);
        if ($formulario_id <= 0 || $usuario_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }
        $resultado = $this->model->agregarAdministrador($formulario_id, $usuario_id);
        echo json_encode([
            'success' => $resultado,
            'message' => $resultado ? 'Administrador agregado' : 'Error al agregar administrador'
        ]);
    }

    /**
     * Quita un administrador adicional de un formulario
     */
    public function eliminarAdministrador() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        if (!$this->puedeHacer('configurar')) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para quitar administradores']);
            return;
        }
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID no válido']);
            return;
        }
        $resultado = $this->model->eliminarAdministrador($id);
        echo json_encode([
            'success' => $resultado,
            'message' => $resultado ? 'Administrador eliminado' : 'Error al eliminar administrador'
        ]);
    }

    /**
     * Busca usuarios por nombre/email/username para agregarlos como administradores
     */
    public function buscarUsuarios() {
        header('Content-Type: application/json');
        if (!$this->puedeHacer('configurar')) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $termino = trim($_GET['q'] ?? '');
        if ($termino === '') {
            echo json_encode(['success' => true, 'usuarios' => []]);
            return;
        }
        require_once 'modelo/usuarioModel.php';
        $usuarioModel = new UsuarioModel();
        $usuarios = $usuarioModel->buscarUsuarios($termino);
        echo json_encode(['success' => true, 'usuarios' => $usuarios]);
    }

    /**
     * Estado del bloqueo de las casillas de seguimiento por trimestre (pestaña Campos)
     */
    public function getBloqueos() {
        header('Content-Type: application/json');
        if (!$this->puedeHacer('configurar')) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para ver esta información']);
            return;
        }
        $formulario_id = intval($_GET['formulario_id'] ?? 0);
        if ($formulario_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID no válido']);
            return;
        }
        echo json_encode(['success' => true] + $this->model->getBloqueos($formulario_id));
    }

    /**
     * Bloquea o desbloquea las casillas de seguimiento de un trimestre
     */
    public function guardarBloqueo() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }
        if (!$this->puedeHacer('configurar')) {
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para cambiar esta configuración']);
            return;
        }
        $formulario_id = intval($_POST['formulario_id'] ?? 0);
        $trimestre = intval($_POST['trimestre'] ?? -1);
        $bloqueado = !empty($_POST['bloqueado']) && $_POST['bloqueado'] !== '0';
        if ($formulario_id <= 0 || !in_array($trimestre, [0, 1, 2, 3, 4], true)) {
            echo json_encode(['success' => false, 'message' => 'Datos no válidos']);
            return;
        }
        $ok = $this->model->setBloqueoTrimestre($formulario_id, $trimestre, $bloqueado);
        echo json_encode(['success' => $ok, 'message' => $ok ? 'Guardado' : 'No se pudo guardar']);
    }
}
?>