<?php

namespace App\Libraries;

/**
 * Cliente mínimo de OpenAI Chat Completions en modo JSON (clonado de psyrisksite).
 *
 * Los textos de las campañas están adaptados a EnterpriseSST: consultores y firmas SST
 * en Colombia, reglas de mensaje de docs/VENTA_ARRIENDO_ENTERPRISESST.md.
 *
 * .env: openai.apiKey = sk-...   openai.model = gpt-4o
 */
class OpenAIService
{
    protected string $apiKey;
    protected string $model;
    protected string $endpoint = 'https://api.openai.com/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = (string) (env('openai.apiKey') ?: '');
        $this->model  = (string) (env('openai.model') ?: 'gpt-4o');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && str_starts_with($this->apiKey, 'sk-');
    }

    public function getModelUsed(): string
    {
        return $this->model;
    }

    /** Llama a chat/completions en modo JSON y devuelve el JSON del primer resultado. */
    public function chatJson(array $messages, float $temperature = 0.8, int $maxTokens = 4000): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('OpenAI no está configurado. Define openai.apiKey en .env (debe empezar con sk-).');
        }

        $body = json_encode([
            'model'           => $this->model,
            'messages'        => $messages,
            'temperature'     => $temperature,
            'max_tokens'      => $maxTokens,
            'response_format' => ['type' => 'json_object'],
        ], JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            throw new \RuntimeException('json_encode falló: ' . json_last_error_msg());
        }

        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . $this->apiKey],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => 90,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        unset($ch);

        if ($response === false) {
            throw new \RuntimeException('OpenAI cURL error: ' . $curlErr);
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException("OpenAI HTTP {$httpCode}: {$response}");
        }

        $decoded = json_decode($response, true);
        if (! is_array($decoded)) {
            throw new \RuntimeException('OpenAI: respuesta no es JSON — ' . substr($response, 0, 300));
        }
        $refusal = $decoded['choices'][0]['message']['refusal'] ?? null;
        if (is_string($refusal) && $refusal !== '') {
            throw new \RuntimeException('OpenAI rechazó la generación (suele ser ocasional, intenta de nuevo): "' . $refusal . '"');
        }
        $content = $decoded['choices'][0]['message']['content'] ?? null;
        if (! is_string($content) || $content === '') {
            throw new \RuntimeException('OpenAI: respuesta sin contenido — ' . substr($response, 0, 300));
        }
        $parsed = json_decode($content, true);
        if (! is_array($parsed)) {
            throw new \RuntimeException('OpenAI devolvió contenido que no es JSON: ' . substr($content, 0, 500));
        }

        return $parsed;
    }

    /**
     * Extrae pares (empresa, email) de un texto pegado: anuncio, firma de correo, publicación.
     *
     * @return array{contacts?: list<array{company: string, email: string}>}
     */
    public function extractContactsFromAd(string $adText): array
    {
        $system = <<<'SYS'
            Eres un extractor experto de contactos en textos publicados en LinkedIn, Facebook,
            Computrabajo, Elempleo, directorios y firmas de correo en Colombia.
            Extraes pares (empresa, email) que aparezcan literalmente en el texto.
            NO inventes datos. NO infieras emails que no estén escritos. Si no hay email, lista vacía.
            SYS;

        $user = <<<USR
            Analiza el siguiente texto y extrae los contactos.

            REGLAS ESTRICTAS:
            1. Solo extrae emails que aparezcan TEXTUALMENTE en el texto.
            2. La empresa se infiere del contexto (encabezado, firma, dominio del email si claramente coincide).
            3. Si hay varios emails distintos, extrae todos.
            4. Si no encuentras ningún email, devuelve "contacts": [].
            5. La empresa va en MAYÚSCULA SOSTENIDA, sin " S.A.S." ni " SAS" al final salvo que el texto la nombre así.
            6. NO incluyas emails personales (@gmail.com, @hotmail.com, @yahoo.com, @outlook.com) SALVO que claramente sean el contacto oficial.

            TEXTO:
            ---
            {$adText}
            ---

            DEVUELVE SOLO un JSON con esta estructura exacta:
            {"contacts": [{"company": "EMPRESA EJEMPLO", "email": "sst@empresa.com"}]}
            USR;

        return $this->chatJson([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 0.2, 1500);
    }

    /**
     * Perfiles de redacción por tipo de pieza. Siempre dos botones: el de contenido
     * ({{cta_landing}}: el artículo o el blog) y el comercial ({{cta_contacto}}: pedir demo).
     * En las piezas de contenido manda el artículo; en las comerciales, la demo.
     */
    private const PIECE_PROFILES = [
        'articulo_blog' => [
            'audiencia' => 'Consultores SST independientes, firmas consultoras y responsables de SST en empresas colombianas. Pueden conocer o no EnterpriseSST.',
            'objetivo'  => 'Que abran y lean el artículo del blog. Aportar valor primero; la plataforma aparece solo como cierre suave.',
            'apertura'  => 'Una pregunta o situación concreta del día a día del consultor SST que el artículo resuelve. Nada de "te compartimos nuestro nuevo artículo" como primera línea.',
            'cuerpo'    => 'Adelanta 2 o 3 ideas reales del artículo (sin copiarlo entero) para despertar interés: qué va a aprender y por qué le sirve en su trabajo.',
            'solucion'  => 'Invita a leer el artículo completo. Una sola línea opcional que conecte con EnterpriseSST si el artículo lo menciona; sin pitch.',
            'cta_primary_text'   => 'Leer el artículo',
            'cta_primary_url'    => '{{cta_landing}}',
            'cta_secondary_text' => 'Pedir una demo de EnterpriseSST',
            'cta_secondary_url'  => '{{cta_contacto}}',
        ],
        'educativo' => [
            'audiencia' => 'Consultores y profesionales SST en Colombia interesados en hacer mejor su trabajo. Pueden ser clientes o no.',
            'objetivo'  => 'Aportar valor técnico sobre el SG-SST. Posicionar a EnterpriseSST como referente. NO vender directamente.',
            'apertura'  => 'Pregunta abierta o dato técnico que conecte con el tema. Ej: "¿Tu matriz IPEVR resiste una auditoría?"',
            'cuerpo'    => 'Aporta 2 a 4 puntos con sustancia técnica real. Cita normas solo si el brief las nombra (Decreto 1072 de 2015, Resolución 0312 de 2019, GTC 45); no inventes artículos ni fechas.',
            'solucion'  => 'Cierre suave: "En nuestro blog lo explicamos con más detalle." Sin precios ni pitch.',
            'cta_primary_text'   => 'Leer más en el blog',
            'cta_primary_url'    => '{{cta_landing}}',
            'cta_secondary_text' => 'Pedir una demo',
            'cta_secondary_url'  => '{{cta_contacto}}',
        ],
        'provocativo_frio' => [
            'audiencia' => 'Contactos fríos (extraídos de publicaciones o CSV) que NO conocen EnterpriseSST: consultores SST y firmas consultoras.',
            'objetivo'  => 'Despertar interés con un dolor reconocible (documentos repetitivos, muchos clientes, auditorías) y llevarlos al sitio.',
            'apertura'  => 'Pregunta con un dolor concreto del consultor SST. Si el brief usa una imagen fuerte, PRESÉRVALA literal.',
            'cuerpo'    => 'Conecta el dolor con su realidad sin vender. El lector debe pensar "sí, esto me pasa".',
            'solucion'  => 'EnterpriseSST como respuesta, con UN beneficio por línea: documentos del SG-SST con IA y el logo de cada cliente, que el consultor revisa y aprueba; inspecciones desde el celular; los clientes consultan su avance; pagas solo por los clientes activos.',
            'cta_primary_text'   => 'Conoce cómo funciona',
            'cta_primary_url'    => '{{cta_landing}}',
            'cta_secondary_text' => 'Pedir una demo',
            'cta_secondary_url'  => '{{cta_contacto}}',
        ],
        'comercial_directo' => [
            'audiencia' => 'Consultores y firmas SST que ya consideraron arrendar la plataforma o que la conocieron en una demo.',
            'objetivo'  => 'Propuesta + diferencial + invitación clara a pedir una demo. Vender explícitamente el arriendo.',
            'apertura'  => 'Beneficio concreto en la primera línea. Ej: "Atiende más clientes sin redactar cada documento desde cero."',
            'cuerpo'    => 'Diferenciales concretos en 3 líneas (documentos con IA que el consultor aprueba, panel por cliente, firma electrónica, inspecciones desde el celular).',
            'solucion'  => 'Invitación clara a pedir una demo para ver la plataforma con sus propios casos.',
            'cta_primary_text'   => 'Pedir una demo',
            'cta_primary_url'    => '{{cta_contacto}}',
            'cta_secondary_text' => 'Leer más en el blog',
            'cta_secondary_url'  => '{{cta_landing}}',
        ],
        'recordatorio_operacional' => [
            'audiencia' => 'Profesionales SST que YA arriendan EnterpriseSST. No son contactos fríos: ya nos conocen.',
            'objetivo'  => 'Recordarles con tono cálido una novedad o una tarea pendiente. NO vender: ya usan la plataforma.',
            'apertura'  => 'Pregunta empática sobre su trabajo. Ej: "¿Ya cerraste las inspecciones del mes?"',
            'cuerpo'    => 'Por qué importa (2-3 líneas). Sin vender la plataforma.',
            'solucion'  => 'Recuerda el acompañamiento disponible: "Estamos para ayudarte".',
            'cta_primary_text'   => 'Escríbenos',
            'cta_primary_url'    => '{{cta_contacto}}',
            'cta_secondary_text' => 'Leer más en el blog',
            'cta_secondary_url'  => '{{cta_landing}}',
        ],
        'evento_webinar' => [
            'audiencia' => 'Cualquier contacto. Invitación a un evento (webinar, capacitación, encuentro).',
            'objetivo'  => 'Que se inscriba al evento.',
            'apertura'  => 'Anuncia el evento con UN beneficio claro de asistir.',
            'cuerpo'    => 'Detalles del evento tal como vienen en el brief (fecha, hora, modalidad, agenda corta). No inventes datos.',
            'solucion'  => 'Por qué le conviene asistir: un beneficio claro.',
            'cta_primary_text'   => 'Reserva tu lugar',
            'cta_primary_url'    => '{{cta_contacto}}',
            'cta_secondary_text' => 'Leer más en el blog',
            'cta_secondary_url'  => '{{cta_landing}}',
        ],
    ];

    /**
     * Genera asunto y cuerpo (texto plano) a partir del brief.
     *
     * @param array{titulo: string, extracto: string, texto: string}|null $articulo artículo a compartir (tipo articulo_blog)
     */
    public function generateCampaignCopy(
        string $topic,
        string $objectives,
        string $valueProposition,
        string $pieceType = 'articulo_blog',
        ?array $articulo = null
    ): array {
        $profile = self::PIECE_PROFILES[$pieceType] ?? self::PIECE_PROFILES['articulo_blog'];

        $bloqueArticulo = '';
        if ($articulo !== null) {
            $texto          = mb_substr($articulo['texto'], 0, 6000);
            $bloqueArticulo = <<<ART

                ═══════════════════════════════════════════════════════════════════
                ARTÍCULO QUE SE COMPARTE (fuente de verdad: no afirmes nada que no esté aquí)
                ═══════════════════════════════════════════════════════════════════
                TÍTULO: {$articulo['titulo']}
                EXTRACTO: {$articulo['extracto']}
                TEXTO:
                {$texto}
                ART;
        }

        $system = <<<'SYS'
            Eres un redactor senior B2B especializado en seguridad y salud en el trabajo (SST) en Colombia.
            Escribes correos que un consultor SST colombiano lee completos y le hacen tomar acción.
            Estilo: español de Colombia, tuteo, conversacional, profesional y humano. Masculino genérico ("consultores").
            Sin anglicismos: di "panel" (no dashboard), "arriendo" (no SaaS), "correo" (no email) en el texto.
            PROHIBIDO: jerga de spam ("oportunidad única", "garantizado", "100% efectivo", "soluciones integrales",
            "tecnología de punta"), frases autorreferenciales ("en EnterpriseSST creemos"), repetir el mismo término.
            SYS;

        $user = <<<USR
            Genera el contenido de un correo para EnterpriseSST, la plataforma de Cycloid Talent con la que
            consultores y firmas SST gestionan el SG-SST de sus clientes en Colombia (documentos con IA que el
            consultor revisa y aprueba, inspecciones, firma electrónica, panel para cada cliente; se arrienda).

            ═══════════════════════════════════════════════════════════════════
            TIPO DE PIEZA: {$pieceType}
            AUDIENCIA: {$profile['audiencia']}
            OBJETIVO DE ESTA PIEZA: {$profile['objetivo']}
            ═══════════════════════════════════════════════════════════════════

            BRIEF DEL ENVÍO:

            TEMA PRINCIPAL:
            {$topic}

            OBJETIVOS A ALCANZAR:
            {$objectives}

            CÓMO APORTA VALOR:
            {$valueProposition}
            {$bloqueArticulo}

            ═══════════════════════════════════════════════════════════════════
            REGLA DE FIDELIDAD — la más importante
            ═══════════════════════════════════════════════════════════════════
            El correo responde a las palabras concretas del brief (y del artículo, si lo hay), no a una
            plantilla genérica. Identifica 3 o 4 palabras clave y asegúrate de que aparezcan reflejadas.

            ESTRUCTURA OBLIGATORIA (4 bloques + firma):
            [BLOQUE 1] Saludo en una línea: "{{name_or_hola}}," — exactamente así.
            [BLOQUE 2] APERTURA — 1 a 3 líneas. {$profile['apertura']}
            [BLOQUE 3] CUERPO — 2 a 4 líneas. {$profile['cuerpo']}
            [BLOQUE 4] CIERRE — 2 a 4 líneas. {$profile['solucion']}
            [FIRMA] 1 línea exacta: "Equipo EnterpriseSST · Cycloid Talent"

            REGLAS DE REDACCIÓN:
            - 70% del texto habla del lector y su realidad; 30% de EnterpriseSST.
            - Párrafos de 1 a 3 líneas, con línea en blanco entre párrafos. Total: 120 a 220 palabras.
            - NO inventes cifras, estadísticas, clientes, testimonios ni precios.
            - NO cites artículos de normas, números ni fechas que no estén en el brief o en el artículo.
            - Prueba social permitida solo en esta forma: "profesionales SST que ya arriendan la plataforma", sin nombres.
            - La IA de la plataforma redacta borradores; el consultor revisa, ajusta y aprueba. Nunca digas que la IA "hace el SG-SST sola".
            - Asunto: máximo 70 caracteres, conectado con la apertura. Sin clickbait.

            MARCADORES:
            - {{name_or_hola}} solo en el saludo. NUNCA uses {{name}}, {{company}} ni "Estimado/a". No menciones la empresa del destinatario.
            - NO escribas líneas de botón tipo "Lee el artículo → {{cta_landing}}": los botones los agrega la fase de HTML.

            Devuelve SOLO un JSON: {"subject": "...", "copy_text": "..."}
            USR;

        return $this->chatJson([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 0.8, 1500);
    }

    /** Genera el HTML del correo a partir del texto aprobado, con los colores de EnterpriseSST. */
    public function generateCampaignHtml(
        string $subject,
        string $copyText,
        string $layoutSeed,
        string $pieceType = 'articulo_blog'
    ): array {
        $profile  = self::PIECE_PROFILES[$pieceType] ?? self::PIECE_PROFILES['articulo_blog'];
        $ctaText  = $profile['cta_primary_text'];
        $ctaUrl   = $profile['cta_primary_url'];
        $cta2Text = $profile['cta_secondary_text'];
        $cta2Url  = $profile['cta_secondary_url'];

        $system = <<<'SYS'
            Eres un diseñador HTML especializado en correos comerciales B2B.
            Generas HTML compatible con Gmail, Outlook 2007+ y Apple Mail:
            - Estilos siempre en línea (sin bloques <style>).
            - Estructura con <table>, sin flex ni grid.
            - HTML válido y accesible.
            SYS;

        $user = <<<USR
            Diseña el HTML del cuerpo de un correo a partir del texto ya aprobado.

            ASUNTO: {$subject}

            TEXTO (debe quedar bien presentado, sin cambiar su contenido):
            {$copyText}

            MARCA Y COLORES (EnterpriseSST):
            - Azul noche #1c2437 (encabezado, títulos), dorado #bd9751 (acentos y botón principal),
              dorado oscuro #8a6a2f (enlaces), crema #F7F4EE (fondos suaves), blanco #FFFFFF (superficies).
            - Tipografía: Inter, Arial, sans-serif.
            - Encabezado con fondo azul noche (#1c2437, bgcolor="#1c2437") y el nombre "ENTERPRISESST" como texto
              en blanco con letras espaciadas (letter-spacing:4px), y debajo "Sistemas que evolucionan" en dorado pequeño.

            ESTRUCTURA (primero para celular):
            - Una <table role="presentation" width="100%"> raíz centrada, ancho máximo 600px, una sola columna.
            - Sin <img> externas ni ilustraciones pesadas. Padding de 24px en el <td> de contenido.

            VARIACIÓN DECORATIVA — usa este estilo de forma sutil: {$layoutSeed}

            REGLAS PARA QUE NO SE ROMPA EN OUTLOOK:
            1. Todo fondo de color lleva también el atributo bgcolor.
            2. Cada <h1> y <h2> con font-size y line-height explícitos (h1 26px/1.25; h2 20px/1.3).
            3. Sin <html>, <head>, <body> ni <!DOCTYPE>: solo la <table> raíz hacia abajo.
            4. Sin <style> ni @media.

            BOTONES (EXACTAMENTE DOS, en este orden, apilados, cada uno en su propia fila centrada, 12px entre ellos):
            1. PRINCIPAL — texto "{$ctaText}", href {$ctaUrl}:
               <a href="{$ctaUrl}" style="display:inline-block; background:#bd9751; color:#1c2437; text-decoration:none; padding:16px 32px; border-radius:8px; font-weight:700; font-size:16px;">{$ctaText}</a>
               (el <td> que lo contiene con bgcolor="#bd9751" y border-radius 8px)
            2. SECUNDARIO — texto "{$cta2Text}", href {$cta2Url}:
               <a href="{$cta2Url}" style="display:inline-block; background:#FFFFFF; color:#1c2437; text-decoration:none; padding:14px 28px; border:2px solid #1c2437; border-radius:8px; font-weight:600; font-size:15px;">{$cta2Text}</a>
            - Los href son marcadores literales: escríbelos tal cual. Mi código los resuelve al enviar.
            - Van después del último párrafo y antes de la firma "Equipo EnterpriseSST · Cycloid Talent".
            - Si el texto trae por error una línea de botón, omítela.

            MARCADORES (déjalos literales):
            - {{name_or_hola}} tal cual aparece en el texto.
            - {{footer}} en una <td> propia al final; mi código lo reemplaza por el pie de baja obligatorio.
            - No uses {{name}}, {{company}} ni "Estimado/a".

            Devuelve solo un JSON: { "html_body": "<table ...>...</table>" } con el HTML completo, sin abreviar.
            USR;

        return $this->chatJson([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 0.9, 4000);
    }
}
