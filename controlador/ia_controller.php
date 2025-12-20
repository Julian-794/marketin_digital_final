<?php
/**
 * Controlador Principal de Inteligencia Artificial
 * 
 * Este controlador actúa como un orquestador central para todas las interacciones con LLMs (Modelos de Lenguaje).
 * Su diseño permite cambiar de proveedor (Gemini, ChatGPT, Claude, etc.) sin afectar al frontend.
 * 
 * USO PARA FRONTEND:
 * Endpoint: controlador/ia_controller.php
 * Método: POST
 * Content-Type: application/json
 * 
 * Estructura del JSON esperado:
 * {
 *    "agent": "Rol del agente (ej: 'Experto en SEO')",
 *    "agent_id": "ID del agente a cargar (ej: 'branding', 'buyer_persona', 'estrategia'). Si se usa, ignora 'template'.",
 *    "template": "Contenido del XML template (opcional, usado si no se envía agent_id)",
 *    "chatbot_data": {
 *        "pregunta1": "Respuesta...",
 *        "pregunta2": "Respuesta...",
 *        ...
 *    }
 * }
 * 
 * EJEMPLO DE CONSUMO (JavaScript):
 * 
 * const response = await fetch('controlador/ia_controller.php', {
 *     method: 'POST',
 *     headers: { 'Content-Type': 'application/json' },
 *     body: JSON.stringify(payload)
 * });
 * const data = await response.json();
 * 
 * if (data.status === 'success') {
 *     const informeTexto = data.data; // Aquí está el texto generado por el LLM
 *     console.log(informeTexto); // Mostrar en consola o insertar en el DOM
 *     
 *     // Ejemplo para descargar como archivo .txt:
 *     const blob = new Blob([informeTexto], {type: 'text/plain'});
 *     const link = document.createElement('a');
 *     link.href = URL.createObjectURL(blob);
 *     link.download = 'informe_marketing.txt';
 *     link.click();
 * }
 */

// --- CONFIGURACIÓN GENERAL ---
// Selecciona aquí qué cerebro usará la aplicación.
define('IA_PROVIDER', 'GEMINI'); // Opciones disponibles: 'GEMINI', 'CHATGPT', 'CLAUDE', 'META'

// --- API KEYS ---
// Las API keys se cargan desde variables de entorno (.env)
// Para configurarlas, edita el archivo .env en la raíz del proyecto

// Cargar variables de entorno desde .env si existe
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

define('GEMINI_API_KEY', $_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?? '');
define('OPENAI_API_KEY', $_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY') ?? '');
define('CLAUDE_API_KEY', $_ENV['CLAUDE_API_KEY'] ?? getenv('CLAUDE_API_KEY') ?? '');
define('META_API_KEY', $_ENV['META_API_KEY'] ?? getenv('META_API_KEY') ?? '');

// Importación de proveedores
require_once 'AI/GeminiProvider.php';
require_once 'AI/ChatGPTProvider.php';
require_once 'AI/ClaudeProvider.php';
require_once 'AI/MetaProvider.php';
require_once __DIR__ . '/../modelo/AgenteModel.php';

class IAController {
    private $provider;
    private $agenteModel;


    
    /**
     * Configuración de Preguntas del Chatbot
     * 
     * Este array mapea las claves internas (pregunta1, pregunta2...) a etiquetas legibles para la IA.
     * SI EL FRONTEND CAMBIA LAS PREGUNTAS, ACTUALIZAR ESTE ARRAY.
     */
    private $configPreguntas = [
        'pregunta1' => 'Nombre de la campaña',
        'pregunta2' => 'Objetivo principal',
        'pregunta3' => 'Producto o servicio',
        'pregunta4' => 'Público geográfico',
        'pregunta5' => 'Público demográfico',
        'pregunta6' => 'Presupuesto',
        'pregunta7' => 'Canales de difusión',
        'pregunta8' => 'Problemas que resuelve',
        'pregunta9' => 'Mensaje central clave'
    ];

    /**
     * Mapa de Agentes disponibles y sus archivos XML correspondientes.
     */
    private $agentsMap = [
        'levantamiento' => '1. Agente de Levantamiento de Requerimientos de Marketing Automatizado. Agente de Levantamiento de Requerimientos de Marketing Automatizado.xml',
        'buyer_persona' => '3. Agente Buyer Persona.xml',
        'estrategia' => '4. Agente de campaña de estrategia automatizada de marketing.xml',
        'plan_medios' => '7.Agente_plan_de_medios.xml',
        'publicidad' => '8.-Agente de Publicidad Segmentada Automatizada para Marketing.xml',
        'visual' => '9.-Agente de Visual Concept Briefing.xml',
        'branding' => '12_Agente Naming y Branding v1.xml',
        'afcm' => '13_Agente_de_AFCM_v1.xml',
        'feedback' => '15.Agente de Feedback y Mejora Continua Automatizado para Marketing.xml',
        'calendarizacion' => 'Agente de Calendarización de Contenido Automatizado para Marketing.xml',
        'orchestrator' => 'Campaign Strategy Orchestrator.xml'
    ];

    public function __construct() {
        // Validar que la API key esté configurada
        $apiKey = '';
        switch (IA_PROVIDER) {
            case 'CHATGPT':
                $apiKey = OPENAI_API_KEY;
                if (empty($apiKey)) {
                    throw new Exception('API Key de OpenAI no configurada. Por favor configura OPENAI_API_KEY en el archivo .env');
                }
                $this->provider = new ChatGPTProvider($apiKey);
                break;
            case 'CLAUDE':
                $apiKey = CLAUDE_API_KEY;
                if (empty($apiKey)) {
                    throw new Exception('API Key de Claude no configurada. Por favor configura CLAUDE_API_KEY en el archivo .env');
                }
                $this->provider = new ClaudeProvider($apiKey);
                break;
            case 'META':
                $apiKey = META_API_KEY;
                if (empty($apiKey)) {
                    throw new Exception('API Key de Meta no configurada. Por favor configura META_API_KEY en el archivo .env');
                }
                $this->provider = new MetaProvider($apiKey);
                break;
            case 'GEMINI':
            default:
                $apiKey = GEMINI_API_KEY;
                if (empty($apiKey)) {
                    throw new Exception('API Key de Gemini no configurada. Por favor configura GEMINI_API_KEY en el archivo .env');
                }
                $this->provider = new GeminiProvider($apiKey);
                break;
        }

        // Inicializar Model
        $this->agenteModel = new AgenteModel();

    }

    /**
     * Procesa la solicitud entrante desde el frontend.
     * 
     * @param array $requestData Datos decodificados del JSON enviado por el frontend.
     * @return string JSON con la respuesta ('status' => 'success'|'error', 'data' => '...')
     */
    public function procesarSolicitud($requestData) {
        // Validar que se recibieron datos
        if (empty($requestData)) {
            return json_encode([
                'status' => 'error',
                'message' => 'No se recibieron datos en la solicitud'
            ]);
        }

        // Caso 1: Prompt directo (Legacy / Pruebas rápidas)
        if (isset($requestData['prompt']) && !isset($requestData['chatbot_data'])) {
            // Validar que el prompt no esté vacío
            $prompt = trim($requestData['prompt']);
            if (empty($prompt)) {
                return json_encode([
                    'status' => 'error',
                    'message' => 'El prompt no puede estar vacío'
                ]);
            }
            return $this->ejecutarGeneracion($prompt);
        }

        // Caso 2: Generación de Informe Estratégico (Flujo principal)
        if (isset($requestData['chatbot_data'])) {
            $chatbotData = $requestData['chatbot_data'];
            
            // Validar que chatbot_data no esté vacío
            if (empty($chatbotData) || !is_array($chatbotData)) {
                return json_encode([
                    'status' => 'error',
                    'message' => 'Los datos del chatbot están vacíos o son inválidos'
                ]);
            }

            // Validar que haya al menos algunos datos relevantes
            $datosRelevantes = array_filter($chatbotData, function($valor) {
                if (is_array($valor)) {
                    return !empty($valor);
                }
                return !empty(trim($valor));
            });

            if (count($datosRelevantes) < 3) {
                return json_encode([
                    'status' => 'error',
                    'message' => 'Se requieren al menos 3 respuestas del chatbot para generar un informe'
                ]);
            }

            $agentName = $requestData['agent'] ?? 'Consultor de Marketing Senior';
            
            // NUEVO: Modo de generación de visuales (Imágenes y Colores)
            if (isset($requestData['mode']) && $requestData['mode'] === 'visuals') {
                $prompt = $this->construirPromptCreativo($chatbotData);
                return $this->ejecutarGeneracion($prompt); // Usar método helper
            }

            // Carga dinámica del template del agente basado en el ID o Contexto
            $template = '';
            if (isset($requestData['agent_id']) && isset($this->agentsMap[$requestData['agent_id']])) {
                $filename = $this->agentsMap[$requestData['agent_id']];
                $path = dirname(__DIR__) . '/Recursos/Agentes/' . $filename;
                
                if (file_exists($path)) {
                    $template = file_get_contents($path);
                } else {
                    error_log("Advertencia: No se encontró el archivo del agente: $path");
                }
            } else {
                // Fallback: usar el template enviado en el JSON si existe
                $template = $requestData['template'] ?? ''; 
            }
            
            // Construye el prompt complejo combinando rol, datos y template
            $creativeContext = $requestData['creative_context'] ?? null;
            $prompt = $this->construirPromptInforme($agentName, $chatbotData, $template, $creativeContext);
            
            // --- LÓGICA DE REGISTRO EN BD ---
            $idCampania = $requestData['id_campania'] ?? null;
            $idEjecucion = null;

            if ($idCampania) {
                try {
                    // 1. Obtener/Crear Agente
                    // Usamos un código interno seguro basado en el nombre del agente o un default
                    $codigoAgente = $requestData['agent_id'] ?? 'STRATEGY_DIRECTOR'; 
                    $agentIdBD = $this->agenteModel->obtenerOInsertarAgente($codigoAgente, $agentName, 'Estrategia');
                    
                    // 2. Asociar a Campaña
                    $relacionId = $this->agenteModel->obtenerOCrearRelacion($idCampania, $agentIdBD);
                    
                    // 3. Registrar Inicio Ejecución
                    $idEjecucion = $this->agenteModel->iniciarEjecucion($relacionId, $chatbotData); 
                    // Nota: Guardamos los datos del chatbot como entrada para ser más legible, no el prompt gigante
                    
                } catch (Exception $e) {
                    error_log("Error al registrar inicio de ejecución: " . $e->getMessage());
                    // No detenemos el flujo si falla el registro, solo logueamos
                }
            }

            // Ejecutar Generación
            try {
                // Llamamos a generarTextoDirecto (método privado nuevo)
                $respuestaTexto = $this->generarTextoDirecto($prompt);

                // Si hay ID ejecución, actualizamos como exitoso
                if ($idEjecucion) {
                    $this->agenteModel->finalizarEjecucion($idEjecucion, $respuestaTexto, 'completado');
                    // Guardar entregable también
                    $this->agenteModel->guardarEntregable($idCampania, 'Estrategia de Marketing', $respuestaTexto);
                }

                return json_encode(['status' => 'success', 'data' => $respuestaTexto]);

            } catch (Exception $e) {
                // Si hay ID ejecución, actualizamos como error
                if ($idEjecucion) {
                    $this->agenteModel->finalizarEjecucion($idEjecucion, null, 'error', $e->getMessage());
                }

                error_log("IA Controller Error: " . $e->getMessage());
                return json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
        }

        return json_encode([
            'status' => 'error',
            'message' => 'Solicitud inválida. Se requieren datos "chatbot_data" o "prompt".'
        ]);
    }

    /**
     * Wrapper simple para compatibilidad con llamadas antiguas o modo visuals
     */
    private function ejecutarGeneracion($prompt) {
        try {
            $texto = $this->generarTextoDirecto($prompt);
            return json_encode(['status' => 'success', 'data' => $texto]);
        } catch (Exception $e) {
            return json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Método central de generación que devuelve TEXTO PURO (o lanza excepción)
     * Reemplaza al antiguo generarRespuesta que devolvía JSON
     */
    private function generarTextoDirecto($prompt) {
        // Silenciar errores de PHP para evitar romper el JSON
        ini_set('display_errors', 0);
        error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

        // Validación final: prompt no vacío
        $prompt = trim($prompt);
        if (empty($prompt)) {
            throw new Exception('El prompt está vacío. No se puede generar respuesta.');
        }

        // Validación de longitud mínima
        if (strlen($prompt) < 10) {
            throw new Exception('El prompt es demasiado corto.');
        }

        // Validación de longitud máxima
        if (strlen($prompt) > 30000) {
            throw new Exception('El prompt es demasiado largo. Máximo 30,000 caracteres.');
        }

        error_log("IA Controller: Iniciando generación con " . IA_PROVIDER);
        
        $respuesta = $this->provider->generarTexto($prompt);
        
        // Verificación errores texto
        if (strpos($respuesta, 'Error') === 0) {
            throw new Exception($respuesta);
        }

        if (empty(trim($respuesta))) {
            throw new Exception('La API devolvió una respuesta vacía');
        }

        // LIMPIEZA DE MARKDOWN
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $respuesta, $matches)) {
            $respuesta = trim($matches[1]);
        }

        error_log("IA Controller: Generación exitosa.");

        return $respuesta;
    }
    
    // Método antiguo renombrado/deprecado para referencia (no se llama)
    private function generarRespuesta_DEPRECATED($prompt) {
        return $this->ejecutarGeneracion($prompt);
    }

    /**
     * Construye el prompt maestro para la generación del informe.
     * 
     * @param string $agent El rol que debe adoptar la IA.
     * @param array $data Las respuestas del usuario capturadas por el chatbot.
     * @param string $template El contenido del archivo XML que define la estructura del informe.
     * @param array|null $creativeContext Datos creativos ya generados (slogan, copy, etc.) para mantener consistencia.
     */
    private function construirPromptInforme($agent, $data, $template, $creativeContext = null) {
        $contenido = "";
        
        // Convierte el array de respuestas en una lista legible: "- Nombre: Valor"
        foreach ($this->configPreguntas as $key => $label) {
            if (isset($data[$key])) {
                $valor = is_array($data[$key]) ? implode(", ", $data[$key]) : $data[$key];
                $contenido .= "- **$label**: $valor\n";
            }
        }

        // Prompt de Ingeniería (Prompt Engineering)
        $prompt = "Rol: $agent\n\n" .
                  "Tarea: Redactar una PROPUESTA INTEGRAL DE MARKETING DIGITAL basada en los siguientes datos del cliente:\n\n" .
                  "$contenido\n\n";

        // Inyectar contexto creativo si existe
        if ($creativeContext) {
            $prompt .= "IMPORTANTE: Ya se han definido los siguientes activos creativos. DEBES usarlos y ser consistente con ellos en el informe:\n";
            if (isset($creativeContext['slogan'])) $prompt .= "- Eslogan: " . $creativeContext['slogan'] . "\n";
            if (isset($creativeContext['ad_copy'])) $prompt .= "- Copy Publicitario: " . $creativeContext['ad_copy'] . "\n";
            if (isset($creativeContext['cta'])) $prompt .= "- Call to Action (CTA): " . $creativeContext['cta'] . "\n";
            if (isset($creativeContext['hashtags']) && is_array($creativeContext['hashtags'])) $prompt .= "- Hashtags: " . implode(", ", $creativeContext['hashtags']) . "\n";
            if (isset($creativeContext['colors']) && is_array($creativeContext['colors'])) $prompt .= "- Paleta de Colores (HEX): " . implode(", ", $creativeContext['colors']) . "\n";
            $prompt .= "\n";
        }

        $prompt .= "Instrucciones de Formato:\n" .
                  "1. El resultado debe ser un documento de texto profesional, bien estructurado y redactado.\n" .
                  "2. NO uses formato JSON ni XML en la respuesta, solo texto plano con formato Markdown (títulos, viñetas, negritas).\n" .
                  "3. El tono debe ser persuasivo, estratégico y ejecutivo.\n" .
                  "4. Estructura el informe en secciones claras (Introducción, Análisis, Estrategia, Canales, Presupuesto, Conclusión).\n" .
                  "5. IMPORTANTE: NO incluyas saludos, introducciones conversacionales ('Aquí tienes...', 'Claro...') ni despedidas. Comienza DIRECTAMENTE con el título del documento.\n";

        if (!empty($template)) {
            $prompt .= "\nGuía de Contenido (usa esta estructura XML como referencia para los temas a tratar, pero NO generes XML):\n$template\n";
        }

        $prompt .= "\nObjetivo final: Entregar un documento listo para ser descargado y presentado al cliente.";

        return $prompt;
    }

    /**
     * Construye el prompt para generar sugerencias creativas (visuales, copy y hashtags).
     */
    private function construirPromptCreativo($data) {
        $contenido = "";
        foreach ($this->configPreguntas as $key => $label) {
            if (isset($data[$key])) {
                $valor = is_array($data[$key]) ? implode(", ", $data[$key]) : $data[$key];
                $contenido .= "- $label: $valor\n";
            }
        }

        return "Rol: Director Creativo y de Branding\n\n" .
               "Tarea: Basado en la siguiente información de campaña, genera activos creativos:\n\n" .
               "$contenido\n\n" .
               "Requerimientos:\n" .
               "1. Genera 3 prompts detallados en INGLÉS para generar imágenes de alta calidad (estilo fotorealista, 3d render, o ilustración).\n" .
               "2. Genera una paleta de 4 colores en formato HEX.\n" .
               "3. Escribe un Eslogan corto y pegadizo.\n" .
               "4. Escribe un Copy publicitario breve (max 2 frases) persuasivo.\n" .
               "5. Escribe un Call to Action (CTA) potente.\n" .
               "6. Sugiere 5 hashtags relevantes.\n\n" .
               "Formato de Salida (SOLO JSON VÁLIDO, sin markdown):\n" .
               "{\n" .
               "  \"image_prompts\": [\"prompt 1...\", \"prompt 2...\", \"prompt 3...\"],\n" .
               "  \"colors\": [\"#HEX1\", \"#HEX2\", \"#HEX3\", \"#HEX4\"],\n" .
               "  \"slogan\": \"Texto del eslogan\",\n" .
               "  \"ad_copy\": \"Texto del copy...\",\n" .
               "  \"cta\": \"Texto del CTA\",\n" .
               "  \"hashtags\": [\"#tag1\", \"#tag2\", \"#tag3\", \"#tag4\", \"#tag5\"]\n" .
               "}";
    }
}

// --- PUNTO DE ENTRADA HTTP ---
// Solo procesa peticiones POST
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Leer input JSON
    $input = file_get_contents('php://input');
    
    // DEBUG: Guardar el input recibido para inspección
    file_put_contents(__DIR__ . '/../debug_payload.txt', $input);
    
    // Intentar decodificar
    $data = json_decode($input, true);
    
    // Verificar errores de JSON
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'JSON de entrada inválido: ' . json_last_error_msg()
        ]);
        exit;
    }
    
    $controller = new IAController();
    
    // Devolver siempre JSON
    header('Content-Type: application/json');
    echo $controller->procesarSolicitud($data);
}
