<?php
require_once __DIR__ . '/../controlador/Conexion.php';

class AgenteModel {
    private $pdo;

    public function __construct() {
        $this->pdo = Conexion::conectar();
    }

    /**
     * Busca un agente por su código, si no existe lo crea.
     */
    public function obtenerOInsertarAgente($codigo, $nombre, $categoria = 'General') {
        // 1. Buscar si existe
        $sql = "SELECT id_agente FROM agentes WHERE codigo = :codigo LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':codigo' => $codigo]);
        $agente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($agente) {
            return $agente['id_agente'];
        }

        // 2. Si no existe, insertar
        $sqlInsert = "INSERT INTO agentes (codigo, nombre, categoria) VALUES (:codigo, :nombre, :categoria)";
        $stmtInsert = $this->pdo->prepare($sqlInsert);
        $stmtInsert->execute([
            ':codigo' => $codigo,
            ':nombre' => $nombre,
            ':categoria' => $categoria
        ]);

        return $this->pdo->lastInsertId();
    }

    /**
     * Asocia una campaña con un agente si no están ya asociados.
     * Retorna el id_campania_agente.
     */
    public function obtenerOCrearRelacion($idCampania, $idAgente) {
        // 1. Buscar si existe relación
        $sql = "SELECT id_campania_agente FROM campania_agente 
                WHERE id_campania = :id_campania AND id_agente = :id_agente LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_campania' => $idCampania,
            ':id_agente' => $idAgente
        ]);
        $relacion = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($relacion) {
            return $relacion['id_campania_agente'];
        }

        // 2. Insertar relación
        $sqlInsert = "INSERT INTO campania_agente (id_campania, id_agente) VALUES (:id_campania, :id_agente)";
        $stmtInsert = $this->pdo->prepare($sqlInsert);
        $stmtInsert->execute([
            ':id_campania' => $idCampania,
            ':id_agente' => $idAgente
        ]);

        return $this->pdo->lastInsertId();
    }

    /**
     * Registra el inicio de una ejecución.
     * Retorna id_ejecucion.
     */
    public function iniciarEjecucion($idCampaniaAgente, $entrada) {
        $sql = "INSERT INTO ejecuciones_agente (id_campania_agente, estado, entrada, iniciado_en) 
                VALUES (:id_campania_agente, 'pendiente', :entrada, NOW())";
        $stmt = $this->pdo->prepare($sql);
        
        // Serializar entrada si es array
        $entradaStr = is_string($entrada) ? $entrada : json_encode($entrada, JSON_UNESCAPED_UNICODE);
        
        $stmt->execute([
            ':id_campania_agente' => $idCampaniaAgente,
            ':entrada' => $entradaStr
        ]);

        return $this->pdo->lastInsertId();
    }

    /**
     * Actualiza la ejecución al finalizar (éxito o error).
     */
    public function finalizarEjecucion($idEjecucion, $salida, $estado = 'completado', $error = null) {
        $sql = "UPDATE ejecuciones_agente 
                SET finalizado_en = NOW(), 
                    estado = :estado, 
                    salida = :salida, 
                    mensaje_error = :error 
                WHERE id_ejecucion = :id_ejecucion";
        
        $stmt = $this->pdo->prepare($sql);
        
        // Serializar salida si es array
        $salidaStr = is_string($salida) ? $salida : json_encode($salida, JSON_UNESCAPED_UNICODE);

        $stmt->execute([
            ':id_ejecucion' => $idEjecucion,
            ':estado' => $estado,
            ':salida' => $salidaStr,
            ':error' => $error
        ]);
    }
    
    /**
     * Guarda un entregable generado
     */
    public function guardarEntregable($idCampania, $tipo, $contenido) {
        // Usar tipo como título por defecto
        $titulo = $tipo; 
        
        $sql = "INSERT INTO entregables (id_campania, tipo, titulo, contenido, creado_en) 
                VALUES (:id_campania, :tipo, :titulo, :contenido, NOW())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_campania' => $idCampania,
            ':tipo' => $tipo,
            ':titulo' => $titulo,
            ':contenido' => $contenido
        ]);
    }
}
