<?php
/**
 * Controlador de Campañas
 * 
 * Maneja las operaciones CRUD de campañas en la base de datos.
 * 
 * ENDPOINT: controlador/campania_controller.php
 * MÉTODO: POST
 * Content-Type: application/json
 * 
 * ESTRUCTURA JSON ESPERADA:
 * {
 *    "action": "crear",
 *    "nombre": "Nombre de la campaña",
 *    "descripcion": "Descripción de la campaña",
 *    "objetivo_principal": "Objetivo de la campaña",
 *    "estado": "borrador"
 * }
 * 
 * Nota: El id_usuario se obtiene automáticamente de la sesión
 */

session_start();
require_once 'Conexion.php';

class CampaniaController {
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
            case 'crear':
                return $this->crearCampania($requestData);
            case 'actualizar':
                return $this->actualizarCampania($requestData);
            case 'obtener':
                return $this->obtenerCampania($requestData);
            case 'listar':
                return $this->listarCampanias($requestData);
            case 'eliminar':
                return $this->eliminarCampania($requestData);
            default:
                return json_encode([
                    'status' => 'error',
                    'message' => 'Acción no válida'
                ]);
        }
    }

    /**
     * Crea una nueva campaña en la base de datos
     */
    private function crearCampania($data) {
        try {
            // Obtener id_usuario de la sesión
            if (!isset($_SESSION['usuario_id'])) {
                throw new Exception('Usuario no autenticado. Por favor inicie sesión.');
            }

            $idUsuario = $_SESSION['usuario_id'];

            // Validar datos requeridos
            if (!isset($data['nombre'])) {
                throw new Exception('Falta dato requerido: nombre es obligatorio');
            }

            $sql = "INSERT INTO campanias (
                id_usuario,
                nombre,
                descripcion,
                objetivo_principal,
                estado,
                fecha_inicio,
                fecha_fin
            ) VALUES (
                :id_usuario,
                :nombre,
                :descripcion,
                :objetivo_principal,
                :estado,
                :fecha_inicio,
                :fecha_fin
            )";

            $stmt = $this->pdo->prepare($sql);

            $params = [
                ':id_usuario' => $idUsuario,
                ':nombre' => $data['nombre'],
                ':descripcion' => $data['descripcion'] ?? null,
                ':objetivo_principal' => $data['objetivo_principal'] ?? null,
                ':estado' => $data['estado'] ?? 'borrador',
                ':fecha_inicio' => $data['fecha_inicio'] ?? null,
                ':fecha_fin' => $data['fecha_fin'] ?? null
            ];

            $stmt->execute($params);

            $idCampania = $this->pdo->lastInsertId();

            return json_encode([
                'status' => 'success',
                'message' => 'Campaña creada exitosamente',
                'data' => [
                    'id_campania' => $idCampania,
                    'id_usuario' => $idUsuario
                ]
            ]);

        } catch (Exception $e) {
            error_log("Error al crear campaña: " . $e->getMessage());
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Actualiza una campaña existente
     */
    private function actualizarCampania($data) {
        try {
            if (!isset($data['id_campania'])) {
                throw new Exception('Se requiere id_campania para actualizar');
            }

            $campos = [];
            $params = [':id_campania' => $data['id_campania']];

            // Construir dinámicamente los campos a actualizar
            $camposPermitidos = [
                'nombre', 'descripcion', 'objetivo_principal', 
                'estado', 'fecha_inicio', 'fecha_fin'
            ];

            foreach ($camposPermitidos as $campo) {
                if (isset($data[$campo])) {
                    $campos[] = "$campo = :$campo";
                    $params[":$campo"] = $data[$campo];
                }
            }

            if (empty($campos)) {
                throw new Exception('No hay campos para actualizar');
            }

            $sql = "UPDATE campanias SET " . implode(', ', $campos) . 
                   " WHERE id_campania = :id_campania";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return json_encode([
                'status' => 'success',
                'message' => 'Campaña actualizada exitosamente'
            ]);

        } catch (Exception $e) {
            error_log("Error al actualizar campaña: " . $e->getMessage());
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene una campaña específica
     */
    private function obtenerCampania($data) {
        try {
            if (!isset($data['id_campania'])) {
                throw new Exception('Se requiere id_campania');
            }

            $sql = "SELECT * FROM campanias WHERE id_campania = :id_campania";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id_campania' => $data['id_campania']]);

            $campania = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$campania) {
                throw new Exception('Campaña no encontrada');
            }

            return json_encode([
                'status' => 'success',
                'data' => $campania
            ]);

        } catch (Exception $e) {
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Lista todas las campañas de un usuario
     */
    private function listarCampanias($data) {
        try {
            $sql = "SELECT * FROM campanias";
            $params = [];

            // Filtrar por usuario si se proporciona
            if (isset($data['id_usuario'])) {
                $sql .= " WHERE id_usuario = :id_usuario";
                $params[':id_usuario'] = $data['id_usuario'];
            }

            $sql .= " ORDER BY creado_en DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $campanias = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return json_encode([
                'status' => 'success',
                'data' => $campanias
            ]);

        } catch (Exception $e) {
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Elimina una campaña
     */
    private function eliminarCampania($data) {
        try {
            if (!isset($data['id_campania'])) {
                throw new Exception('Se requiere id_campania');
            }

            $sql = "DELETE FROM campanias WHERE id_campania = :id_campania";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id_campania' => $data['id_campania']]);

            return json_encode([
                'status' => 'success',
                'message' => 'Campaña eliminada exitosamente'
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
    
    $controller = new CampaniaController();
    
    header('Content-Type: application/json');
    echo $controller->procesarSolicitud($data);
}
?>
