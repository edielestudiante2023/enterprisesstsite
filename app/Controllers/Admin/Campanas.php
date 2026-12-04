<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\EmailService;
use App\Libraries\OpenAIService;
use App\Models\BlogPostModel;
use App\Models\EmailCampaignModel;
use App\Models\EmailContactModel;
use App\Models\EmailSendModel;

/**
 * Campañas de correo (clonado de psyrisksite). Novedad: compartir un artículo del blog
 * (piece_type articulo_blog + blog_post_id): la IA escribe a partir del artículo y el
 * botón principal del correo lleva a él.
 */
class Campanas extends BaseController
{
    public function index()
    {
        $model    = new EmailCampaignModel();
        $campanas = $model->orderBy('created_at', 'DESC')->paginate(30);

        return view('pages/admin/campanas/index', [
            'title'       => 'Campañas · Admin · EnterpriseSST',
            'description' => 'Campañas de correo a los contactos.',
            'campanas'    => $campanas,
            'pager'       => $model->pager,
            'posts'       => $this->postsPorId(array_column($campanas, 'blog_post_id')),
            'activeNav'   => '',
        ]);
    }

    /** Formulario de creación. Con ?post=ID llega listo para compartir ese artículo. */
    public function create()
    {
        $posts  = (new BlogPostModel())->select('id, titulo, slug, extracto')->where('publicado', 1)->orderBy('created_at', 'DESC')->findAll();
        $postId = (int) $this->request->getGet('post');

        return view('pages/admin/campanas/crear', [
            'title'       => 'Nueva campaña · Admin · EnterpriseSST',
            'description' => 'Crear una nueva campaña.',
            'pieceTypes'  => EmailCampaignModel::PIECE_TYPES,
            'posts'       => $posts,
            'postId'      => $postId,
            'activeNav'   => '',
        ]);
    }

    /** Guarda el brief como borrador y pasa al editor. */
    public function store()
    {
        $pieceType = (string) $this->request->getPost('piece_type');
        if (! EmailCampaignModel::pieceTypeIsValid($pieceType)) {
            $pieceType = 'articulo_blog';
        }

        $post = null;
        $postId = (int) $this->request->getPost('blog_post_id');
        if ($postId > 0) {
            $post = (new BlogPostModel())->where('publicado', 1)->find($postId);
        }
        if ($pieceType === 'articulo_blog' && ! $post) {
            return redirect()->back()->withInput()->with('error', 'Para compartir un artículo, elige uno publicado.');
        }

        $topic            = trim((string) $this->request->getPost('topic'));
        $objectives       = trim((string) $this->request->getPost('objectives'));
        $valueProposition = trim((string) $this->request->getPost('value_proposition'));
        $name             = trim((string) $this->request->getPost('name'));

        // Al compartir un artículo, lo que falte del brief sale del propio artículo.
        if ($post) {
            $topic            = $topic !== '' ? $topic : (string) $post['titulo'];
            $objectives       = $objectives !== '' ? $objectives : 'Que el lector abra y lea el artículo completo en el blog de EnterpriseSST.';
            $valueProposition = $valueProposition !== '' ? $valueProposition : (string) ($post['extracto'] ?: $post['titulo']);
            $name             = $name !== '' ? $name : 'Artículo: ' . mb_substr((string) $post['titulo'], 0, 180);
        }

        $errors = [];
        if (mb_strlen($topic) < 20) {
            $errors[] = 'El "Tema principal" debe tener al menos 20 caracteres.';
        }
        if (mb_strlen($objectives) < 20) {
            $errors[] = 'Los "Objetivos" deben tener al menos 20 caracteres.';
        }
        if (mb_strlen($valueProposition) < 20) {
            $errors[] = 'El "Aporte de valor" debe tener al menos 20 caracteres.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('error', implode(' · ', $errors));
        }

        $id = (new EmailCampaignModel())->insert([
            'name'              => $name !== '' ? $name : null,
            'blog_post_id'      => $post ? (int) $post['id'] : null,
            'topic'             => mb_substr($topic, 0, 255),
            'objectives'        => $objectives,
            'value_proposition' => $valueProposition,
            'piece_type'        => $pieceType,
            'status'            => 'draft',
            'created_by'        => session()->get('user_id'),
        ], true);

        return redirect()->to(base_url('admin/campanas/editar/' . $id));
    }

    /** Editor por pasos, según el estado. */
    public function edit($id)
    {
        $campaign = (new EmailCampaignModel())->find((int) $id);
        if (! $campaign) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }

        return view('pages/admin/campanas/editar', [
            'title'         => 'Editar campaña · Admin · EnterpriseSST',
            'description'   => 'Editor de campaña de correo.',
            'campaign'      => $campaign,
            'post'          => empty($campaign['blog_post_id']) ? null : (new BlogPostModel())->find((int) $campaign['blog_post_id']),
            'landingUrl'    => (new EmailService())->landingUrl($campaign),
            'audienceCount' => $this->audienceCount(),
            'activeNav'     => '',
        ]);
    }

    /** La IA redacta asunto y cuerpo. */
    public function generateCopy($id)
    {
        $id       = (int) $id;
        $model    = new EmailCampaignModel();
        $campaign = $model->find($id);
        if (! $campaign) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }

        $ai = new OpenAIService();
        if (! $ai->isConfigured()) {
            return redirect()->back()->with('error', 'OpenAI no está configurado. Define openai.apiKey en .env');
        }

        try {
            $result = $ai->generateCampaignCopy(
                (string) $campaign['topic'],
                (string) $campaign['objectives'],
                (string) $campaign['value_proposition'],
                (string) ($campaign['piece_type'] ?? 'articulo_blog'),
                $this->articuloParaIa($campaign)
            );
        } catch (\Throwable $e) {
            log_message('error', '[Campanas.generateCopy] ' . $e->getMessage());

            return redirect()->back()->with('error', 'Error de OpenAI: ' . $e->getMessage());
        }

        $subject  = trim((string) ($result['subject'] ?? ''));
        $copyText = trim((string) ($result['copy_text'] ?? ''));
        if ($subject === '' || $copyText === '') {
            return redirect()->back()->with('error', 'La IA devolvió un resultado incompleto. Intenta de nuevo.');
        }

        $model->update($id, [
            'subject'           => $subject,
            'copy_text'         => $copyText,
            'status'            => 'copy_generated',
            'ai_model_used'     => $ai->getModelUsed(),
            'generated_copy_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('admin/campanas/editar/' . $id))
            ->with('success', 'Texto generado por IA. Revísalo y edita lo que necesites.');
    }

    /** Guarda la edición manual del asunto y el cuerpo. */
    public function saveCopy($id)
    {
        $id    = (int) $id;
        $model = new EmailCampaignModel();
        if (! $model->find($id)) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }

        $subject  = trim((string) $this->request->getPost('subject'));
        $copyText = trim((string) $this->request->getPost('copy_text'));
        if ($subject === '' || $copyText === '') {
            return redirect()->back()->with('error', 'El asunto y el cuerpo no pueden quedar vacíos.');
        }

        $update = ['subject' => $subject, 'copy_text' => $copyText];
        if ($this->request->getPost('approve') === '1') {
            $update['status'] = 'copy_generated';
        }
        $model->update($id, $update);

        return redirect()->to(base_url('admin/campanas/editar/' . $id))->with('success', 'Texto guardado.');
    }

    /** La IA arma el HTML del correo. */
    public function generateHtml($id)
    {
        $id       = (int) $id;
        $model    = new EmailCampaignModel();
        $campaign = $model->find($id);
        if (! $campaign) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }
        if (empty($campaign['subject']) || empty($campaign['copy_text'])) {
            return redirect()->back()->with('error', 'Primero aprueba el texto antes de generar el HTML.');
        }

        $ai = new OpenAIService();
        if (! $ai->isConfigured()) {
            return redirect()->back()->with('error', 'OpenAI no está configurado.');
        }

        $pieceType  = (string) ($campaign['piece_type'] ?? 'articulo_blog');
        $layoutSeed = $model->pickLayoutSeed($pieceType);

        try {
            $result = $ai->generateCampaignHtml((string) $campaign['subject'], (string) $campaign['copy_text'], $layoutSeed, $pieceType);
        } catch (\Throwable $e) {
            log_message('error', '[Campanas.generateHtml] ' . $e->getMessage());

            return redirect()->back()->with('error', 'Error de OpenAI: ' . $e->getMessage());
        }

        $html = (string) ($result['html_body'] ?? '');
        if ($html === '') {
            return redirect()->back()->with('error', 'La IA devolvió un HTML vacío. Intenta de nuevo.');
        }

        $model->update($id, [
            'html_body'         => $html,
            'layout_seed'       => $layoutSeed,
            'status'            => 'html_generated',
            'generated_html_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('admin/campanas/editar/' . $id))->with('success', 'HTML generado por IA con el estilo: ' . $layoutSeed);
    }

    /** Guarda la edición manual del HTML. */
    public function saveHtml($id)
    {
        $id    = (int) $id;
        $model = new EmailCampaignModel();
        if (! $model->find($id)) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }
        $html = (string) $this->request->getPost('html_body');
        if (trim($html) === '') {
            return redirect()->back()->with('error', 'El HTML no puede quedar vacío.');
        }

        $update = ['html_body' => $html];
        if ($this->request->getPost('approve') === '1') {
            $update['status'] = 'ready';
        }
        $model->update($id, $update);

        return redirect()->to(base_url('admin/campanas/editar/' . $id))->with('success', 'HTML guardado.');
    }

    /** Vista previa del correo completo, con un contacto de muestra sin nombre ni empresa. */
    public function preview($id)
    {
        $id       = (int) $id;
        $campaign = (new EmailCampaignModel())->find($id);
        if (! $campaign || empty($campaign['html_body'])) {
            return $this->response->setStatusCode(404)->setBody('Sin HTML aún.');
        }

        $service = new EmailService();
        $merge   = $service->campaignMerge($campaign);
        $html    = strtr((string) $campaign['html_body'], [
            '{{name}}'            => '',
            '{{name_or_hola}}'    => 'Hola',
            '{{company}}'         => '',
            '{{cta_contacto}}'    => $merge['cta_contacto'],
            '{{cta_landing}}'     => $merge['cta_landing'],
            '{{unsubscribe_url}}' => $merge['unsubscribe_url'],
            '{{footer}}'          => $merge['footer'],
        ]);
        $html = $service->wrapEmailHtml($html, (string) $campaign['subject']);

        $bar = '<div style="background:#1c2437;color:#fff;padding:10px 20px;font:14px/1.4 Arial,sans-serif;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">'
            . '<span style="opacity:.85;">Vista previa del correo</span>'
            . '<a href="' . esc(base_url('admin/campanas/editar/' . $id)) . '" target="_top" style="background:#bd9751;color:#1c2437;text-decoration:none;padding:6px 14px;border-radius:6px;font-weight:700;">← Volver a la campaña</a>'
            . '</div>';
        $html = (string) preg_replace('/(<body[^>]*>)/i', '$1' . $bar, $html, 1);

        return $this->response->setBody($html);
    }

    /** Envía una prueba a una dirección, simulando un contacto sin nombre ni empresa. */
    public function testSend($id)
    {
        $campaign = (new EmailCampaignModel())->find((int) $id);
        if (! $campaign || empty($campaign['html_body']) || empty($campaign['subject'])) {
            return redirect()->back()->with('error', 'La campaña aún no tiene asunto y HTML.');
        }

        $toEmail = strtolower(trim((string) $this->request->getPost('test_email')));
        if (! filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Correo de prueba inválido.');
        }

        $service = new EmailService();
        $res     = $service->sendCampaignEmail($toEmail, '[PRUEBA] ' . $campaign['subject'], $campaign['html_body'], $service->campaignMerge($campaign));

        return $res['ok']
            ? redirect()->back()->with('success', "Correo de prueba enviado a {$toEmail}.")
            : redirect()->back()->with('error', 'No se pudo enviar la prueba: ' . ($res['error'] ?? 'desconocido'));
    }

    /** GET de campanas/(:num)/enviar (botón atrás o marcador): vuelve a la campaña en vez de un 404. */
    public function sendRedirect($id)
    {
        return redirect()->to(base_url('admin/campanas/editar/' . (int) $id))
            ->with('error', 'El envío se dispara con el botón "Enviar" de la campaña, no abriendo la dirección directamente.');
    }

    /** Encola un envío por contacto suscrito y lo dispara en segundo plano (el cron lo respalda). */
    public function send($id)
    {
        $id       = (int) $id;
        $model    = new EmailCampaignModel();
        $campaign = $model->find($id);
        if (! $campaign) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }
        if (empty($campaign['html_body']) || empty($campaign['subject'])) {
            return redirect()->back()->with('error', 'La campaña no tiene asunto y HTML.');
        }
        if (! in_array($campaign['status'], ['ready', 'html_generated', 'failed'], true)) {
            return redirect()->back()->with('error', 'Estado inválido para el envío.');
        }
        if (! empty($campaign['blog_post_id'])) {
            $post = (new BlogPostModel())->find((int) $campaign['blog_post_id']);
            if (! $post || (int) $post['publicado'] !== 1) {
                return redirect()->back()->with('error', 'El artículo de esta campaña no está publicado: publícalo antes de enviar.');
            }
        }

        $contacts = (new EmailContactModel())->where('subscribed', 1)->where('bounced_at', null)->select('id')->findAll();
        if ($contacts === []) {
            return redirect()->back()->with('error', 'No hay contactos suscritos para enviar.');
        }

        $now   = date('Y-m-d H:i:s');
        $batch = array_map(static fn (array $c): array => [
            'campaign_id' => $id,
            'contact_id'  => (int) $c['id'],
            'status'      => 'pending',
            'created_at'  => $now,
            'updated_at'  => $now,
        ], $contacts);
        (new EmailSendModel())->insertBatch($batch);

        $model->update($id, ['status' => 'sending']);
        $this->dispatchSendInBackground($id);

        return redirect()->to(base_url('admin/campanas/editar/' . $id))
            ->with('success', 'Envío en marcha: ' . count($contacts) . ' contactos en segundo plano. Recarga para ver el avance.');
    }

    public function destroy($id)
    {
        $model = new EmailCampaignModel();
        if (! $model->find((int) $id)) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }
        $model->delete((int) $id);

        return redirect()->to(base_url('admin/campanas'))->with('success', 'Campaña eliminada.');
    }

    /** Marca esta campaña como bienvenida automática para contactos nuevos (desmarca las demás). */
    public function markWelcome($id)
    {
        $model    = new EmailCampaignModel();
        $campaign = $model->find((int) $id);
        if (! $campaign) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }
        if (empty($campaign['html_body'])) {
            return redirect()->back()->with('error', 'No puedes marcar como bienvenida una campaña sin HTML aprobado.');
        }
        $model->setAsWelcome((int) $id);

        return redirect()->to(base_url('admin/campanas'))
            ->with('success', 'Esta campaña es ahora la bienvenida automática para los contactos nuevos.');
    }

    public function unmarkWelcome($id)
    {
        $model = new EmailCampaignModel();
        if (! $model->find((int) $id)) {
            return redirect()->to(base_url('admin/campanas'))->with('error', 'Campaña no encontrada.');
        }
        $model->clearWelcome((int) $id);

        return redirect()->to(base_url('admin/campanas'))->with('success', 'La campaña ya no es la bienvenida automática.');
    }

    private function audienceCount(): int
    {
        return (new EmailContactModel())->where('subscribed', 1)->where('bounced_at', null)->countAllResults();
    }

    /** @return array{titulo: string, extracto: string, texto: string}|null */
    private function articuloParaIa(array $campaign): ?array
    {
        if (empty($campaign['blog_post_id'])) {
            return null;
        }
        $post = (new BlogPostModel())->find((int) $campaign['blog_post_id']);
        if (! $post) {
            return null;
        }
        $texto = html_entity_decode(strip_tags(str_replace('<', ' <', (string) $post['contenido'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return [
            'titulo'   => (string) $post['titulo'],
            'extracto' => (string) ($post['extracto'] ?? ''),
            'texto'    => trim((string) preg_replace('/\s+/u', ' ', $texto)),
        ];
    }

    /** @return array<int, array> artículos por id, para mostrar su título en el listado */
    private function postsPorId(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }
        $rows = (new BlogPostModel())->select('id, titulo, slug')->whereIn('id', $ids)->findAll();

        return array_column($rows, null, 'id');
    }

    /**
     * Dispara el envío en segundo plano. Si popen está deshabilitado, el cron
     * email:process-pending recoge la campaña al minuto siguiente.
     */
    private function dispatchSendInBackground(int $campaignId): void
    {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(ROOTPATH . 'spark') . ' email:send-campaign ' . $campaignId;

        try {
            if (! function_exists('popen')) {
                return;
            }
            if (stripos(PHP_OS, 'WIN') === 0) {
                pclose(popen('start /B "" ' . $cmd . ' > NUL 2>&1', 'r'));
            } else {
                $proc = popen('nohup ' . $cmd . ' > /dev/null 2>&1 &', 'r');
                if ($proc !== false) {
                    pclose($proc);
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[Campanas.dispatch] Falló el envío inmediato (' . $e->getMessage() . '). El cron procesará la campaña #' . $campaignId);
        }
    }
}
