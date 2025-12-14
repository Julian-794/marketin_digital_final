<?php
/**
 * Controlador de Entregables
 * 
 * Maneja la creación y almacenamiento de entregables (PDFs e imágenes)
 * para las campañas de marketing.
 * 
 * ENDPOINT: controlador/entregable_controller.php
 * MÉTODO: POST
 * Content-Type: application/json
 */

session_start();
require_once 'Conexion.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Composer autoload para TCPDF

class EntregableController {
    private $pdo;
    private $baseDir;

    public function __construct() {
        $this->pdo = Conexion::conectar();
        $this->baseDir = dirname(__DIR__) . '/Recursos/Entregables/';
        
        // Crear directorio base si no existe
        if (!file_exists($this->baseDir)) {
            mkdir($this->baseDir, 0755, true);
        }
    }

    /**
     * Procesa la solicitud entrante
     */
    public function procesarSolicitud($requestData) {
        $action = $requestData['action'] ?? '';

        switch ($action) {
            case 'crear_entregables':
                return $this->crearEntregables($requestData);
            case 'listar':
                return $this->listarEntregables($requestData);
            case 'obtener':
                return $this->obtenerEntregable($requestData);
            case 'obtener_entregables':
                return $this->obtenerEntregablesPorCampania($requestData);
            default:
                return json_encode([
                    'status' => 'error',
                    'message' => 'Acción no válida'
                ]);
        }
    }

    /**
     * Crea todos los entregables para una campaña
     */
    private function crearEntregables($data) {
        try {
            // Validar datos requeridos
            if (!isset($data['id_campania']) || !isset($data['nombre_campania']) || !isset($data['contenido_informe'])) {
                throw new Exception('Faltan datos requeridos');
            }

            $idCampania = $data['id_campania'];
            $nombreCampania = $this->sanitizarNombre($data['nombre_campania']);
            $contenidoInforme = $data['contenido_informe'];
            $imagePrompts = $data['image_prompts'] ?? [];
            $imageSeeds = $data['image_seeds'] ?? []; // Seeds de las imágenes mostradas

            // Crear directorio para la campaña
            $dirCampania = $this->baseDir . $idCampania . '/';
            if (!file_exists($dirCampania)) {
                mkdir($dirCampania, 0755, true);
            }

            $entregablesCreados = [];

            // 1. Crear PDF del informe
            $pdfResult = $this->crearPDF($idCampania, $nombreCampania, $contenidoInforme, $dirCampania);
            if ($pdfResult) {
                $entregablesCreados[] = $pdfResult;
            }

            // 2. Generar y descargar imágenes
            if (!empty($imagePrompts)) {
                foreach ($imagePrompts as $index => $prompt) {
                    $seed = isset($imageSeeds[$index]) ? $imageSeeds[$index] : null;
                    $imgResult = $this->generarImagen($idCampania, $nombreCampania, $prompt, $index + 1, $dirCampania, $seed);
                    if ($imgResult) {
                        $entregablesCreados[] = $imgResult;
                    }
                }
            }

            // 3. Crear archivo ZIP con todos los entregables
            $zipResult = $this->crearZIP($idCampania, $nombreCampania, $dirCampania, $entregablesCreados);

            return json_encode([
                'status' => 'success',
                'message' => 'Entregables creados exitosamente',
                'data' => [
                    'entregables' => $entregablesCreados,
                    'directorio' => $dirCampania,
                    'zip' => $zipResult
                ]
            ]);

        } catch (Exception $e) {
            error_log("Error al crear entregables: " . $e->getMessage());
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Crea un PDF del informe usando TCPDF
     */
    private function crearPDF($idCampania, $nombreCampania, $contenido, $dirCampania) {
        try {
            $fecha = date('Y-m-d');
            $nombreArchivo = "{$nombreCampania}-Informe-{$fecha}.pdf";
            $rutaCompleta = $dirCampania . $nombreArchivo;
            $rutaRelativa = "Recursos/Entregables/{$idCampania}/{$nombreArchivo}";

            // Crear PDF con TCPDF
            $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
            
            // Configuración del documento
            $pdf->SetCreator('Marketing IA');
            $pdf->SetAuthor('Sistema de Marketing Automatizado');
            $pdf->SetTitle('Informe Estratégico - ' . $nombreCampania);
            $pdf->SetSubject('Estrategia de Marketing Digital');
            
            // Remover header y footer por defecto
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            
            // Configuración de página
            $pdf->SetMargins(15, 15, 15);
            $pdf->SetAutoPageBreak(TRUE, 15);
            $pdf->AddPage();
            
            // Encabezado personalizado
            $pdf->SetFont('helvetica', 'B', 20);
            $pdf->SetTextColor(0, 102, 204);
            $pdf->Cell(0, 10, 'INFORME ESTRATÉGICO', 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 12);
            $pdf->SetTextColor(80, 80, 80);
            $pdf->Cell(0, 6, 'Marketing Digital Automatizado', 0, 1, 'C');
            $pdf->Ln(5);
            
            // Información de la campaña
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(40, 6, 'Campaña:', 0, 0);
            $pdf->SetFont('helvetica', '', 11);
            $pdf->Cell(0, 6, $nombreCampania, 0, 1);
            
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->Cell(40, 6, 'Fecha:', 0, 0);
            $pdf->SetFont('helvetica', '', 11);
            $pdf->Cell(0, 6, date('d/m/Y H:i:s'), 0, 1);
            
            // Línea separadora
            $pdf->Ln(3);
            $pdf->SetDrawColor(0, 102, 204);
            $pdf->SetLineWidth(0.5);
            $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
            $pdf->Ln(8);
            
            // Contenido del informe
            $pdf->SetFont('helvetica', '', 10);
            $pdf->SetTextColor(40, 40, 40);
            
            // Convertir markdown a HTML
            $htmlContent = $this->convertirMarkdownAHTML($contenido);
            
            // Escribir contenido
            $pdf->writeHTML($htmlContent, true, false, true, false, '');
            
            // Pie de página personalizado
            $pdf->SetY(-20);
            $pdf->SetFont('helvetica', 'I', 8);
            $pdf->SetTextColor(120, 120, 120);
            $pdf->Cell(0, 10, 'Generado por Sistema de Marketing IA - ' . date('d/m/Y'), 0, 0, 'C');
            
            // Guardar PDF
            $pdf->Output($rutaCompleta, 'F');

            // Registrar en base de datos
            return $this->registrarEntregable($idCampania, $nombreArchivo, 'pdf', $rutaRelativa);

        } catch (Exception $e) {
            error_log("Error al crear PDF: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Genera y descarga una imagen usando Pollinations.ai con reintentos
     */
    private function generarImagen($idCampania, $nombreCampania, $prompt, $numero, $dirCampania, $seed = null) {
        $maxReintentos = 3;
        $intentoActual = 0;
        
        while ($intentoActual < $maxReintentos) {
            try {
                $intentoActual++;
                
                // Validar que el prompt no esté vacío
                if (empty(trim($prompt))) {
                    error_log("Prompt vacío para imagen {$numero}, usando prompt por defecto");
                    $prompt = "Professional marketing campaign visual, modern design, high quality";
                }
                
                $fecha = date('Y-m-d');
                $nombreArchivo = "{$nombreCampania}-Imagen{$numero}-{$fecha}.jpg";
                $rutaCompleta = $dirCampania . $nombreArchivo;
                $rutaRelativa = "Recursos/Entregables/{$idCampania}/{$nombreArchivo}";

                // Generar URL de Pollinations.ai
                $encodedPrompt = urlencode($prompt);
                // Usar el seed proporcionado o generar uno aleatorio
                $usedSeed = $seed !== null ? $seed : rand(1000, 9999);
                $imageUrl = "https://image.pollinations.ai/prompt/{$encodedPrompt}?width=1200&height=800&nologo=true&seed={$usedSeed}";

                error_log("Intento {$intentoActual}/{$maxReintentos} - Descargando imagen {$numero}");

                // Configurar contexto con timeout más largo
                $context = stream_context_create([
                    'http' => [
                        'timeout' => 30,
                        'ignore_errors' => false,
                        'user_agent' => 'Mozilla/5.0'
                    ]
                ]);

                // Descargar imagen
                $imageData = @file_get_contents($imageUrl, false, $context);
                
                if ($imageData === false || strlen($imageData) < 1000) {
                    throw new Exception("Imagen inválida o muy pequeña");
                }

                // Verificar que sea una imagen válida
                $imageInfo = @getimagesizefromstring($imageData);
                if ($imageInfo === false) {
                    throw new Exception("Datos descargados no son imagen válida");
                }

                // Guardar imagen
                file_put_contents($rutaCompleta, $imageData);
                
                error_log("✅ Imagen {$numero} descargada: {$nombreArchivo}");

                // Registrar en base de datos
                return $this->registrarEntregable($idCampania, $nombreArchivo, 'imagen', $rutaRelativa);

            } catch (Exception $e) {
                error_log("❌ Error imagen {$numero} (intento {$intentoActual}): " . $e->getMessage());
                
                if ($intentoActual >= $maxReintentos) {
                    error_log("⚠️ Reintentos agotados para imagen {$numero}");
                    return null;
                }
                
                sleep(1);
            }
        }
        
        return null;
    }

    /**
     * Registra un entregable en la base de datos
     */
    private function registrarEntregable($idCampania, $titulo, $tipo, $rutaArchivo) {
        try {
            $sql = "INSERT INTO entregables (id_campania, titulo, tipo, ruta_archivo) 
                    VALUES (:id_campania, :titulo, :tipo, :ruta_archivo)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id_campania' => $idCampania,
                ':titulo' => $titulo,
                ':tipo' => $tipo,
                ':ruta_archivo' => $rutaArchivo
            ]);

            return [
                'id_entregable' => $this->pdo->lastInsertId(),
                'titulo' => $titulo,
                'tipo' => $tipo,
                'ruta_archivo' => $rutaArchivo
            ];

        } catch (Exception $e) {
            error_log("Error al registrar entregable: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Crea un archivo ZIP con todos los entregables
     */
    private function crearZIP($idCampania, $nombreCampania, $dirCampania, $entregables) {
        try {
            $fecha = date('Y-m-d');
            $nombreZip = "{$nombreCampania}-Entregables-{$fecha}.zip";
            $rutaZip = $dirCampania . $nombreZip;
            $rutaRelativa = "Recursos/Entregables/{$idCampania}/{$nombreZip}";

            // Crear archivo ZIP
            $zip = new \ZipArchive();
            
            if ($zip->open($rutaZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
                throw new Exception("No se pudo crear el archivo ZIP");
            }

            // Agregar cada entregable al ZIP
            foreach ($entregables as $entregable) {
                $rutaArchivo = dirname(__DIR__) . '/' . $entregable['ruta_archivo'];
                if (file_exists($rutaArchivo)) {
                    $zip->addFile($rutaArchivo, $entregable['titulo']);
                }
            }

            $zip->close();

            // Registrar ZIP en base de datos
            return $this->registrarEntregable($idCampania, $nombreZip, 'zip', $rutaRelativa);

        } catch (Exception $e) {
            error_log("Error al crear ZIP: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Convierte markdown básico a HTML para el PDF
     */
    private function convertirMarkdownAHTML($markdown) {
        // Convertir títulos
        $html = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $markdown);
        $html = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $html);
        $html = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $html);
        
        // Convertir negritas
        $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
        
        // Convertir listas
        $html = preg_replace('/^- (.+)$/m', '<li>$1</li>', $html);
        $html = preg_replace('/(<li>.*<\/li>)/s', '<ul>$1</ul>', $html);
        
        // Convertir saltos de línea
        $html = nl2br($html);
        
        return $html;
    }

    /**
     * Sanitiza el nombre para usarlo en archivos
     */
    private function sanitizarNombre($nombre) {
        // Remover caracteres especiales
        $nombre = preg_replace('/[^a-zA-Z0-9\s-]/', '', $nombre);
        // Reemplazar espacios con guiones
        $nombre = str_replace(' ', '-', $nombre);
        // Limitar longitud
        $nombre = substr($nombre, 0, 50);
        return $nombre;
    }

    /**
     * Lista todos los entregables de una campaña
     */
    private function listarEntregables($data) {
        try {
            if (!isset($data['id_campania'])) {
                throw new Exception('Se requiere id_campania');
            }

            $sql = "SELECT * FROM entregables WHERE id_campania = :id_campania ORDER BY creado_en DESC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id_campania' => $data['id_campania']]);

            $entregables = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return json_encode([
                'status' => 'success',
                'data' => $entregables
            ]);

        } catch (Exception $e) {
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene un entregable específico
     */
    private function obtenerEntregable($data) {
        try {
            if (!isset($data['id_entregable'])) {
                throw new Exception('Se requiere id_entregable');
            }

            $sql = "SELECT * FROM entregables WHERE id_entregable = :id_entregable";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id_entregable' => $data['id_entregable']]);

            $entregable = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$entregable) {
                throw new Exception('Entregable no encontrado');
            }

            return json_encode([
                'status' => 'success',
                'data' => $entregable
            ]);

        } catch (Exception $e) {
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Obtiene todos los entregables de una campaña
     */
    private function obtenerEntregablesPorCampania($data) {
        try {
            $idCampania = $data['id_campania'] ?? null;
            
            if (!$idCampania) {
                throw new Exception('ID de campaña requerido');
            }
            
            $stmt = $this->pdo->prepare("
                SELECT * FROM entregables 
                WHERE id_campania = :id_campania 
                ORDER BY fecha_creacion DESC
            ");
            
            $stmt->execute(['id_campania' => $idCampania]);
            $entregables = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return json_encode([
                'status' => 'success',
                'data' => $entregables
            ]);
            
        } catch (Exception $e) {
            error_log("Error al obtener entregables: " . $e->getMessage());
            return json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }
}


// --- PUNTO DE ENTRADA HTTP ---
$controller = new EntregableController();
header('Content-Type: application/json');

if (isset($_SERVER['REQUEST_METHOD'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        echo $controller->procesarSolicitud($data);
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo $controller->procesarSolicitud($_GET);
    }
}
?>
