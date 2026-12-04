<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Campañas de correo (clonado de psyrisksite). Agrega el tipo "articulo_blog" para
 * compartir un artículo del blog de EnterpriseSST (blog_post_id).
 */
class EmailCampaignModel extends Model
{
    protected $table         = 'email_campaigns';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'name',
        'blog_post_id',
        'topic',
        'objectives',
        'value_proposition',
        'piece_type',
        'subject',
        'copy_text',
        'html_body',
        'layout_seed',
        'status',
        'ai_model_used',
        'generated_copy_at',
        'generated_html_at',
        'sent_at',
        'sent_count',
        'failed_count',
        'is_welcome',
        'created_by',
    ];

    /** Devuelve la única campaña marcada como bienvenida con HTML listo (o null). */
    public function findActiveWelcome(): ?array
    {
        $row = $this->where('is_welcome', 1)
            ->whereIn('status', ['ready', 'sent', 'sending', 'html_generated'])
            ->where('html_body IS NOT NULL', null, false)
            ->first();

        return $row ?: null;
    }

    /** Marca una campaña como bienvenida activa y desmarca las demás. */
    public function setAsWelcome(int $campaignId): void
    {
        $this->set('is_welcome', 0)->where('id !=', $campaignId)->update();
        $this->update($campaignId, ['is_welcome' => 1]);
    }

    public function clearWelcome(int $campaignId): void
    {
        $this->update($campaignId, ['is_welcome' => 0]);
    }

    /** Estilo decorativo del HTML según el tipo de pieza (siempre una columna). */
    public const PIECE_TYPE_LAYOUTS = [
        'articulo_blog'            => 'card_articulo_destacado',
        'educativo'                => 'numbered_steps_inline',
        'provocativo_frio'         => 'banner_destacado_full_width',
        'comercial_directo'        => 'cta_grande_centrado',
        'recordatorio_operacional' => 'callout_dorado_suave',
        'evento_webinar'           => 'card_evento_destacado',
    ];

    public function pickLayoutSeed(?string $pieceType = null): string
    {
        return self::PIECE_TYPE_LAYOUTS[$pieceType ?? ''] ?? 'minimalista_centrado';
    }

    /**
     * Tipos de pieza. La IA adapta tono, estructura, botones y estilo a cada uno.
     *
     * key => [label visible, descripción de ayuda]
     */
    public const PIECE_TYPES = [
        'articulo_blog' => [
            'label' => 'Compartir artículo del blog',
            'desc'  => 'Invita a leer un artículo del blog de EnterpriseSST. El botón principal lleva al artículo; el secundario, a pedir una demo.',
        ],
        'educativo' => [
            'label' => 'Pieza educativa',
            'desc'  => 'Contenido de valor sobre el SG-SST (ej. "3 errores comunes en la matriz IPEVR"). Tono de autoridad, sin venta.',
        ],
        'provocativo_frio' => [
            'label' => 'Provocativo (contacto frío)',
            'desc'  => 'Engancha con un dolor reconocible del consultor SST (ej. "otra noche redactando documentos"). Botón al sitio.',
        ],
        'comercial_directo' => [
            'label' => 'Comercial directo',
            'desc'  => 'Propuesta + diferencial + botón fuerte para pedir una demo. Vende explícitamente el arriendo de la plataforma.',
        ],
        'recordatorio_operacional' => [
            'label' => 'Recordatorio a clientes',
            'desc'  => 'Para quienes ya arriendan EnterpriseSST (ej. novedades o tareas pendientes). Tono cálido, sin pitch comercial.',
        ],
        'evento_webinar' => [
            'label' => 'Evento o webinar',
            'desc'  => 'Invitación con fecha y hora destacadas y botón de inscripción.',
        ],
    ];

    public static function pieceTypeLabel(string $key): string
    {
        return self::PIECE_TYPES[$key]['label'] ?? $key;
    }

    public static function pieceTypeIsValid(string $key): bool
    {
        return array_key_exists($key, self::PIECE_TYPES);
    }
}
