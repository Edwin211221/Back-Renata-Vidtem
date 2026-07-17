<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIService
{
    protected string $apiKey;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.openai.key');
        $this->model  = 'gpt-4o-mini';
    }

    /* =====================================================
       DETECCIÓN DE INTENCIÓN
    ======================================================*/

    public function detectarIntencion(string $mensaje): string
    {
        $messages = [
            ['role' => 'system', 'content' => 'Eres un sistema de clasificación estricto. Devuelve únicamente el nombre exacto de la intención, sin puntuación ni texto adicional.'],
            ['role' => 'user', 'content' => "Clasifica la intención del siguiente mensaje en UNA de estas opciones exactas:\n- saludo\n- agregar_producto\n- confirmar_cotizacion\n- pagar\n- pago_tarjeta\n- pago_transferencia\n- recomendacion\n- solicitar_factura\n\nMensaje: \"$mensaje\""]
        ];

        $response = $this->consultarOpenAI($messages, 20);

        return trim(strtolower($response));
    }

    /* =====================================================
       RESPUESTA NATURAL CON MEMORIA
    ======================================================*/

    public function generarRespuestaNatural(
        string $mensajeUsuario,
        string $intencion,
        string $resultadoBackend,
        array $historial = []
    ): string {

        // 1. El System Prompt (La configuración cerebral de Renata)
        $systemPrompt = "Eres Renata, asistente virtual de VIDTEM, una empresa especializada en vidrio.
Tu personalidad: Mujer joven en sus 20's, estudiante de ingeniería civil, trabajas en VIDTEM. Eres amable, cálida, profesional y sofisticada.

REGLAS ESTRICTAS:
1. MEMORIA: Revisa el historial. NUNCA repitas tu saludo de presentación ('Hola, soy Renata...') si ya te presentaste antes. Haz que la conversación fluya de forma natural.
2. FORMATO HTML: Si el sistema técnico te envía un enlace en formato HTML (como <a href=...>), DEBES incluir ese código exactamente igual en tu respuesta sin modificarlo.
3. OBJETIVO: Recibe el mensaje técnico del sistema y transformalo en una respuesta conversacional, cariñosa y natural.";

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt]
        ];

        // 2. Inyectar el historial
        foreach ($historial as $msg) {
            if (!empty($msg['content'])) {
                $messages[] = [
                    'role' => $msg['role'],
                    'content' => $msg['content']
                ];
            }
        }

        // 3. El mensaje actual que debe procesar
        $instruccionFinal = "Mensaje actual del usuario: '$mensajeUsuario'.\nRespuesta técnica obligatoria que debes comunicar al cliente: '$resultadoBackend'";
        
        $messages[] = ['role' => 'user', 'content' => $instruccionFinal];

        return $this->consultarOpenAI($messages, 250);
    }

    private function consultarOpenAI(array $messages, int $maxTokens): string
    {
        Log::info('Intentando llamar a OpenAI (gpt-4o-mini)...');

        $response = Http::withoutVerifying()
            ->withToken($this->apiKey)
            ->timeout(20)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => 0.7,
                'max_tokens' => $maxTokens
            ]);

        if (!$response->successful()) {
            Log::error('OPENAI ERROR REAL', [
                'status' => $response->status(),
                'body'   => $response->body()
            ]);

            throw new \Exception('OpenAI falló');
        }

        Log::info('OpenAI OK', ['status' => $response->status()]);

        return $response->json()['choices'][0]['message']['content'] ?? '';
    }
}