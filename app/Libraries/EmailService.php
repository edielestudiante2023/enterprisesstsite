<?php

namespace App\Libraries;

use App\Models\BlogPostModel;

/**
 * Envío de correos por SendGrid (patrón de psyrisksite).
 *
 * Recuperación de contraseña del panel y campañas a contactos (compartir artículos del blog).
 * Variables en .env: email.fromEmail, email.fromName, email.SMTPPass (API key de SendGrid, "SG.").
 */
class EmailService
{
    protected string $fromEmail;
    protected string $fromName;
    protected string $apiKey;

    public function __construct()
    {
        $this->fromEmail = (string) (env('email.fromEmail') ?: 'no-reply@cycloidtalent.com');
        $this->fromName  = (string) (env('email.fromName') ?: 'EnterpriseSST');
        $this->apiKey    = (string) env('email.SMTPPass');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && str_starts_with($this->apiKey, 'SG.');
    }

    public function sendPasswordReset(string $toEmail, string $toName, string $resetLink, int $ttlMinutes = 60): bool
    {
        $html = view('emails/password_reset', [
            'toName'     => $toName !== '' ? $toName : 'Hola',
            'resetLink'  => $resetLink,
            'ttlMinutes' => $ttlMinutes,
        ]);

        return $this->send($toEmail, 'Restablece tu contraseña — EnterpriseSST', $html);
    }

    // ------------------------------------------------------------------
    // Campañas
    // ------------------------------------------------------------------

    /**
     * Marcadores de una campaña para un contacto. Sin contacto (vista previa o prueba)
     * simula uno sin nombre ni empresa, el caso más común.
     *
     * @return array<string, string>
     */
    public function campaignMerge(array $campaign, ?array $contact = null): array
    {
        $unsubscribeUrl = base_url('unsubscribe/' . ($contact['unsubscribe_token'] ?? 'SAMPLE-TOKEN'));

        return [
            'name'            => (string) ($contact['name'] ?? ''),
            'company'         => (string) ($contact['company'] ?? ''),
            'unsubscribe_url' => $unsubscribeUrl,
            'footer'          => $this->renderUnsubscribeFooter($unsubscribeUrl),
            'cta_landing'     => $this->landingUrl($campaign),
            'cta_contacto'    => $this->contactoUrl($campaign),
        ];
    }

    /** Botón de contenido: el artículo compartido o, si no hay, el blog. Con utm de correo. */
    public function landingUrl(array $campaign): string
    {
        $url  = base_url('blog');
        $post = empty($campaign['blog_post_id']) ? null : (new BlogPostModel())->find((int) $campaign['blog_post_id']);
        if ($post && (int) $post['publicado'] === 1) {
            $url = base_url('blog/' . $post['slug']);
        }

        return $url . '?' . http_build_query([
            'utm_source'   => 'correo',
            'utm_medium'   => 'email',
            'utm_campaign' => 'campana-' . (int) ($campaign['id'] ?? 0),
        ]);
    }

    /** Botón comercial: el formulario central de Cycloid con el servicio EnterpriseSST. */
    public function contactoUrl(array $campaign): string
    {
        $sitio = config('Sitio');

        return $sitio->contactoUrl . '?' . http_build_query([
            'servicio'     => $sitio->contactoServicio,
            'utm_source'   => 'enterprisesst',
            'utm_medium'   => 'email',
            'utm_campaign' => 'campana-' . (int) ($campaign['id'] ?? 0),
        ]);
    }

    /**
     * Correo de bienvenida (la campaña marcada con is_welcome=1) a un contacto recién agregado.
     *
     * @return array{ok: bool, messageId: ?string, error: ?string}
     */
    public function sendWelcomeToContact(array $contact, array $welcomeCampaign): array
    {
        return $this->sendCampaignEmail(
            (string) $contact['email'],
            (string) $welcomeCampaign['subject'],
            (string) $welcomeCampaign['html_body'],
            $this->campaignMerge($welcomeCampaign, $contact)
        );
    }

    /**
     * Envuelve el cuerpo en un documento completo (DOCTYPE, viewport, texto de vista previa).
     * Público para que la vista previa del panel muestre lo mismo que recibe el contacto.
     */
    public function wrapEmailHtml(string $body, string $subject): string
    {
        if (stripos(ltrim($body), '<!doctype') === 0) {
            return $body;
        }

        $plain     = trim((string) preg_replace('/\s+/', ' ', strip_tags($body)));
        $preheader = mb_substr($plain, 0, 110) . (mb_strlen($plain) > 110 ? '…' : '');
        if ($preheader === '') {
            $preheader = $subject;
        }

        $subjectEsc   = esc($subject);
        $preheaderEsc = esc($preheader);

        return <<<HTML
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <meta http-equiv="X-UA-Compatible" content="IE=edge">
                <meta name="x-apple-disable-message-reformatting">
                <title>{$subjectEsc}</title>
                <style>
                    @media only screen and (max-width: 620px) {
                        table[role="presentation"] { width: 100% !important; }
                        .email-px { padding-left: 16px !important; padding-right: 16px !important; }
                    }
                </style>
            </head>
            <body style="margin:0; padding:0; background:#F7F4EE; font-family:Inter, Arial, sans-serif; color:#1c2437; -webkit-text-size-adjust:100%;">
                <div style="display:none; max-height:0px; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#F7F4EE;">{$preheaderEsc}</div>
                <div style="display:none; max-height:0px; overflow:hidden;">&zwnj; &nbsp; &zwnj; &nbsp; &zwnj; &nbsp; &zwnj; &nbsp; &zwnj; &nbsp; &zwnj; &nbsp; &zwnj; &nbsp; &zwnj; &nbsp;</div>
                {$body}
            </body>
            </html>
            HTML;
    }

    /** Pie obligatorio con el enlace de baja. */
    public function renderUnsubscribeFooter(string $url): string
    {
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:32px; padding-top:16px; border-top:1px solid #E5E1D8;"><tr><td style="font-size:.78rem; color:#6B7280; line-height:1.5; text-align:center;">'
            . 'Recibes este correo porque EnterpriseSST, de Cycloid Talent, identificó tu perfil como profesional o empresa interesada en la gestión del SG-SST. Si no es así, '
            . '<a href="' . esc($url) . '" style="color:#8a6a2f; text-decoration:underline;">date de baja</a> con un clic y no te volveremos a escribir.'
            . '</td></tr></table>';
    }

    /**
     * Envía un correo de campaña a un destinatario: aplica marcadores, agrega versión en texto
     * y encabezados de baja en un clic. Sin seguimiento de clics (conserva los enlaces).
     *
     * @return array{ok: bool, messageId: ?string, error: ?string}
     */
    public function sendCampaignEmail(string $toEmail, string $subject, string $htmlBody, array $mergeTags = []): array
    {
        $resolvedSubject = $this->applyMergeTags($subject, $mergeTags);
        $resolvedHtml    = $this->wrapEmailHtml($this->applyMergeTags($htmlBody, $mergeTags), $resolvedSubject);

        if (! $this->isConfigured()) {
            log_message('warning', "EmailService.campaign: API key no configurada. No se envió a {$toEmail}");

            return ['ok' => false, 'messageId' => null, 'error' => 'SendGrid no configurado'];
        }

        try {
            $email = new \SendGrid\Mail\Mail();
            $email->setFrom($this->fromEmail, $this->fromName);
            $email->setSubject($resolvedSubject);
            $email->addTo($toEmail);
            $email->addContent('text/plain', $this->htmlToPlainText($resolvedHtml));
            $email->addContent('text/html', $resolvedHtml);

            $unsubscribeUrl = (string) ($mergeTags['unsubscribe_url'] ?? '');
            if ($unsubscribeUrl !== '') {
                $email->addHeader('List-Unsubscribe', '<' . $unsubscribeUrl . '>');
                $email->addHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            }

            $tracking = new \SendGrid\Mail\TrackingSettings();
            $click    = new \SendGrid\Mail\ClickTracking();
            $click->setEnable(false);
            $click->setEnableText(false);
            $tracking->setClickTracking($click);
            $open = new \SendGrid\Mail\OpenTracking();
            $open->setEnable(true);
            $tracking->setOpenTracking($open);
            $email->setTrackingSettings($tracking);

            $response  = (new \SendGrid($this->apiKey))->send($email);
            $status    = $response->statusCode();
            $messageId = null;
            foreach ($response->headers() as $h) {
                if (stripos($h, 'X-Message-Id:') === 0) {
                    $messageId = trim(substr($h, strlen('X-Message-Id:')));
                    break;
                }
            }

            if ($status >= 200 && $status < 300) {
                return ['ok' => true, 'messageId' => $messageId, 'error' => null];
            }

            return ['ok' => false, 'messageId' => null, 'error' => "HTTP {$status}: " . $response->body()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'messageId' => null, 'error' => $e->getMessage()];
        }
    }

    private function htmlToPlainText(string $html): string
    {
        $text = preg_replace('/<(br|hr)\s*\/?>/i', "\n", $html);
        $text = preg_replace('/<\/(p|div|tr|li|h[1-6])>/i', "\n\n", (string) $text);
        $text = (string) preg_replace_callback(
            '/<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is',
            static function (array $m): string {
                $url   = trim($m[1]);
                $label = trim((string) preg_replace('/\s+/', ' ', strip_tags($m[2])));

                return ($label === '' || $label === $url) ? $url : $label . ' (' . $url . ')';
            },
            (string) $text
        );
        $text = preg_replace('#<(style|title)\b[^>]*>.*?</\1>#is', '', $text);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', (string) $text);
        $text = preg_replace("/\n{3,}/", "\n\n", (string) $text);

        return trim((string) $text);
    }

    /**
     * Marcadores: {{name}}, {{name_or_hola}}, {{company}}, {{unsubscribe_url}}, {{footer}},
     * {{cta_landing}} (artículo o blog) y {{cta_contacto}} (pedir demo).
     */
    private function applyMergeTags(string $content, array $tags): string
    {
        $name = trim((string) ($tags['name'] ?? ''));

        return strtr($content, [
            '{{name}}'            => $name,
            '{{name_or_hola}}'    => $name !== '' ? $name : 'Hola',
            '{{company}}'         => trim((string) ($tags['company'] ?? '')),
            '{{unsubscribe_url}}' => (string) ($tags['unsubscribe_url'] ?? ''),
            '{{cta_landing}}'     => (string) ($tags['cta_landing'] ?? base_url('blog')),
            '{{cta_contacto}}'    => (string) ($tags['cta_contacto'] ?? config('Sitio')->contactoUrl),
            '{{footer}}'          => (string) ($tags['footer'] ?? ''),
        ]);
    }

    protected function send(string $toEmail, string $subject, string $htmlContent): bool
    {
        if (! $this->isConfigured()) {
            log_message('warning', "EmailService: API key no configurada. No se envió a {$toEmail}");

            return false;
        }

        try {
            $email = new \SendGrid\Mail\Mail();
            $email->setFrom($this->fromEmail, $this->fromName);
            $email->setSubject($subject);
            $email->addTo($toEmail);
            $email->addContent('text/html', $htmlContent);

            // Sin seguimiento de clics: conserva los enlaces originales.
            $tracking = new \SendGrid\Mail\TrackingSettings();
            $click    = new \SendGrid\Mail\ClickTracking();
            $click->setEnable(false);
            $click->setEnableText(false);
            $tracking->setClickTracking($click);
            $email->setTrackingSettings($tracking);

            $response = (new \SendGrid($this->apiKey))->send($email);
            $status   = $response->statusCode();
            if ($status >= 200 && $status < 300) {
                return true;
            }

            log_message('error', "Correo a {$toEmail} falló (HTTP {$status}): " . $response->body());

            return false;
        } catch (\Throwable $e) {
            log_message('error', "Excepción enviando correo a {$toEmail}: " . $e->getMessage());

            return false;
        }
    }
}
