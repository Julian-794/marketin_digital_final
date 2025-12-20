<?php
/**
 * Controlador de Análisis de Resultados
 * 
 * Proporciona estadísticas y métricas básicas de campañas usando datos existentes.
 * 
 * ENDPOINT: controlador/analisis_controller.php
 * MÉTODO: POST
 * Content-Type: application/json
 * 
 * ACCIONES DISPONIBLES:
 * - "obtener_estadisticas": Retorna estadísticas generales de todas las campañas
 * - "obtener_por_campania": Retorna detalles de una campaña específica
 */

session_start();
require_once 'Conexion.php';

class AnalisisController {
    private $pdo;

    public function __construct() {
        $this->pdo = Conexion::conectar();
    }

    /**
     * Procesa la solicitud entrante
     */
    public function procesarSolicitud($requestData) {
        $action = $requestData['action'] ?? '';

        switch ($action) {
            case 'obtener_estadisticas':
                return $this->obtenerEstadisticasGenerales($requestData);
            case 'obtener_por_campania':
                return $this->obtenerEstadisticasCampania($requestData);
            default:
                return json_encode([
                    'status' => 'error',
                    'message' => 'Acción no válida'
                ]);
        }
    }

    /**
     * Obtiene estadísticas generales de todas las campañas
     */
    private function obtenerEstadisticasGenerales($data) {
        try {
            $idUsuario = $_SESSION['usuario_id'] ?? null;

            // Estadísticas de campañas
            $sqlCampanias = "SELECT 
                COUNT(*) as total_campanias,
                SUM(CASE WHEN estado = 'activa' THEN 1 ELSE 0 END) as campanias_activas,
                SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as campanias_completadas,
                SUM(CASE WHEN estado = 'borrador' THEN 1 ELSE 0 END) as campanias_borrador
            FROM campanias";
            
            if ($idUsuario) {
                $sqlCampanias .= " WHERE id_usuario = :id_usuario";
            }

            $stmtCampanias = $this->pdo->prepare($sqlCampanias);
            if ($idUsuario) {
                $stmtCampanias->execute([':id_usuario' => $idUsuario]);
            } else {
                $stmtCampanias->execute();
            }
            $estadisticasCampanias = $stmtCampanias->fetch(PDO::FETCH_ASSOC);

            // Estadísticas de ejecuciones de agentes
            $sqlEjecuciones = "SELECT 
                COUNT(*) as total_ejecuciones,
                SUM(CASE WHEN estado = 'completado' THEN 1 ELSE 0 END) as ejecuciones_exitosas,
                SUM(CASE WHEN estado = 'error' THEN 1 ELSE 0 END) as ejecuciones_fallidas,
                SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as ejecuciones_pendientes
            FROM ejecuciones_agente";

            $stmtEjecuciones = $this->pdo->prepare($sqlEjecuciones);
            $stmtEjecuciones->execute();
            $estadisticasEjecuciones = $stmtEjecuciones->fetch(PDO::FETCH_ASSOC);

            // Estadísticas de entregables
            $sqlEntregables = "SELECT 
                COUNT(*) as total_entregables,
                COUNT(DISTINCT tipo) as tipos_diferentes
            FROM entregables e";
            
            if ($idUsuario) {
                $sqlEntregables .= " INNER JOIN campanias c ON e.id_campania = c.id_campania
                                    WHERE c.id_usuario = :id_usuario";
            }

            $stmtEntregables = $this->pdo->prepare($sqlEntregables);
            if ($idUsuario) {
                $stmtEntregables->execute([':id_usuario' => $idUsuario]);
            } else {
                $stmtEntregables->execute();
            }
            $estadisticasEntregables = $stmtEntregables->fetch(PDO::FETCH_ASSOC);

            // Campañas recientes
            $sqlRecientes = "SELECT 
                id_campania,
                nombre,
                objetivo_principal,
                estado,
                DATE_FORMAT(creado_en, '%d/%m/%Y') as fecha_creacion
            FROM campanias";
            
            if ($idUsuario) {
                $sqlRecientes .= " WHERE id_usuario = :id_usuario";
            }
            
            $sqlRecientes .= " ORDER BY creado_en DESC LIMIT 5";

            $stmtRecientes = $this->pdo->prepare($sqlRecientes);
            if ($idUsuario) {
                $stmtRecientes->execute([':id_usuario' => $idUsuario]);
            } else {
                $stmtRecientes->execute();
            }
            $campaniasRecientes = $stmtRecientes->fetchAll(PDO::FETCH_ASSOC);

            // Calcular tasa de éxito
            $totalEjecuciones = $estadisticasEjecuciones['total_ejecuciones'] ?? 0;
            $exitosas = $estadisticasEjecuciones['ejecuciones_exitosas'] ?? 0;
            $tasaExito = $totalEjecuciones > 0 ? round(($exitosas / $totalEjecuciones) * 100, 1) : 0;

            return json_encode([
                'status' => 'success',
                'data' => [
                    'campanias' => $estadisticasCampanias,
                    'ejecuciones' => $estadisticasEjecuciones,
                    'entregables' => $estadisticasEntregables,
                    'campanias_recientes' => $campaniasRecientes,
                    'tasa_exito' => $tasaExito
                ]
            ]);

        } catch (Exception $e) {
            error_log("Error al obtener estadísticas: " . $e->getMessage());
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene estadísticas de una campaña específica
     */
    private function obtenerEstadisticasCampania($data) {
        try {
            if (!isset($data['id_campania'])) {
                throw new Exception('Se requiere id_campania');
            }

            $idCampania = $data['id_campania'];

            // Información básica de la campaña
            $sqlCampania = "SELECT * FROM campanias WHERE id_campania = :id_campania";
            $stmtCampania = $this->pdo->prepare($sqlCampania);
            $stmtCampania->execute([':id_campania' => $idCampania]);
            $campania = $stmtCampania->fetch(PDO::FETCH_ASSOC);

            if (!$campania) {
                throw new Exception('Campaña no encontrada');
            }

            // Entregables de la campaña
            $sqlEntregables = "SELECT COUNT(*) as total, tipo 
                              FROM entregables 
                              WHERE id_campania = :id_campania 
                              GROUP BY tipo";
            $stmtEntregables = $this->pdo->prepare($sqlEntregables);
            $stmtEntregables->execute([':id_campania' => $idCampania]);
            $entregables = $stmtEntregables->fetchAll(PDO::FETCH_ASSOC);

            return json_encode([
                'status' => 'success',
                'data' => [
                    'campania' => $campania,
                    'entregables' => $entregables
                ]
            ]);

        } catch (Exception $e) {
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }
}

// --- PUNTO DE ENTRADA HTTP ---
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    $controller = new AnalisisController();
    
    header('Content-Type: application/json');
    echo $controller->procesarSolicitud($data);
}
?>
