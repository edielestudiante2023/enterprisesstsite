<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\CsvContactImporter;
use App\Libraries\EmailService;
use App\Libraries\OpenAIService;
use App\Models\EmailCampaignModel;
use App\Models\EmailContactModel;

class Contactos extends BaseController
{
    private const MAX_BYTES   = 5 * 1024 * 1024; // 5 MB
    private const ALLOWED_EXT = ['csv', 'txt'];

    public function index()
    {
        $model = new EmailContactModel();

        $q          = trim((string) $this->request->getGet('q'));
        $subscribed = (string) $this->request->getGet('subscribed'); // '', '1', '0'
        $source     = (string) $this->request->getGet('source');

        // Los rebotados (lista negra) no se muestran ni se exportan.
        $builder = $model->where('bounced_at', null)->orderBy('created_at', 'DESC');

        if ($q !== '') {
            $builder = $builder->groupStart()
                ->like('email', $q)
                ->orLike('company', $q)
                ->orLike('name', $q)
                ->groupEnd();
        }
        if ($subscribed === '1' || $subscribed === '0') {
            $builder = $builder->where('subscribed', (int) $subscribed);
        }
        if (in_array($source, ['csv', 'ad-extraction', 'manual'], true)) {
            $builder = $builder->where('source', $source);
        }

        // Sin paginación de servidor: DataTables pagina, busca, ordena y exporta
        // en el navegador con el listado completo ya filtrado.
        $contactos = $builder->findAll();

        return view('pages/admin/contactos/index', [
            'title'       => 'Contactos · Admin · EnterpriseSST',
            'description' => 'Gestión de contactos de email marketing.',
            'contactos'   => $contactos,
            'filters'     => ['q' => $q, 'subscribed' => $subscribed, 'source' => $source],
            'stats'       => [
                'total'        => $model->where('bounced_at', null)->countAllResults(),
                'subscribed'   => $model->where('bounced_at', null)->where('subscribed', 1)->countAllResults(),
                'unsubscribed' => $model->where('bounced_at', null)->where('subscribed', 0)->countAllResults(),
                'bounced'      => $model->where('bounced_at IS NOT NULL')->countAllResults(),
            ],
            'activeNav'   => '',
        ]);
    }

    /**
     * GET /admin/contactos/timeline — crecimiento de contactos por semana.
     *
     * Filtros (GET):
     *  - year: año a graficar (default: año actual, calculado dinámicamente).
     *  - from / to: rango de fechas YYYY-MM-DD; si ambos son válidos, mandan
     *    sobre el filtro de año.
     *
     * Agrupa por semana ISO (lunes como inicio) usando created_at.
     */
    public function timeline()
    {
        $db = db_connect('contactos');

        // Años disponibles (dinámico). Siempre incluye el año actual.
        $currentYear = (int) date('Y');
        $yearsRows   = $db->query(
            'SELECT DISTINCT YEAR(created_at) AS y FROM email_contacts WHERE created_at IS NOT NULL ORDER BY y DESC'
        )->getResultArray();
        $years = array_map(static fn ($r) => (int) $r['y'], $yearsRows);
        if (! in_array($currentYear, $years, true)) {
            $years[] = $currentYear;
        }
        $years = array_values(array_unique($years));
        rsort($years);

        // Filtros entrantes.
        $year = (int) ($this->request->getGet('year') ?: $currentYear);
        if (! in_array($year, $years, true)) {
            $year = $currentYear;
        }
        $from = trim((string) $this->request->getGet('from'));
        $to   = trim((string) $this->request->getGet('to'));

        $isDate = static fn ($d) => $d !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1 && strtotime($d) !== false;

        if ($isDate($from) && $isDate($to)) {
            // Rango explícito: si vienen invertidos, los ordenamos.
            if (strtotime($from) > strtotime($to)) {
                [$from, $to] = [$to, $from];
            }
            $startDate = $from;
            $endDate   = $to;
            $mode      = 'range';
        } else {
            $startDate = sprintf('%04d-01-01', $year);
            $endDate   = sprintf('%04d-12-31', $year);
            $mode      = 'year';
            $from      = '';
            $to        = '';
        }

        // Rango medio-abierto [start 00:00, (end+1) 00:00) para incluir el día 'to' completo.
        $startDt = $startDate . ' 00:00:00';
        $endDt   = date('Y-m-d', strtotime($endDate . ' +1 day')) . ' 00:00:00';

        // Agregación semanal: WEEKDAY() devuelve 0=lunes..6=domingo,
        // así week_start siempre cae en el lunes de la semana.
        $rows = $db->query(
            'SELECT DATE_SUB(DATE(created_at), INTERVAL WEEKDAY(created_at) DAY) AS week_start, COUNT(*) AS total
             FROM email_contacts
             WHERE created_at >= ? AND created_at < ?
             GROUP BY week_start
             ORDER BY week_start ASC',
            [$startDt, $endDt]
        )->getResultArray();

        // Baseline: contactos que ya existían ANTES del periodo. Así la curva de
        // crecimiento refleja el tamaño REAL de la base y no reinicia en 0 en
        // cada periodo seleccionado.
        $baseRow  = $db->query('SELECT COUNT(*) AS c FROM email_contacts WHERE created_at < ?', [$startDt])->getResultArray();
        $baseline = (int) ($baseRow[0]['c'] ?? 0);

        $weeks     = [];
        $acc       = 0;
        $maxWeekly = 0;
        foreach ($rows as $r) {
            $count = (int) $r['total'];
            $acc  += $count;
            $weeks[] = [
                'start'           => $r['week_start'],
                'end'             => date('Y-m-d', strtotime($r['week_start'] . ' +6 day')),
                'count'           => $count,
                'cumulative'      => $acc,              // acumulado dentro del periodo
                'cumulativeTotal' => $baseline + $acc,  // tamaño real de la base en esa semana
            ];
            if ($count > $maxWeekly) {
                $maxWeekly = $count;
            }
        }

        $weeksWithSignups = count($weeks);

        return view('pages/admin/contactos/timeline', [
            'title'       => 'Crecimiento de contactos · Admin · EnterpriseSST',
            'description' => 'Crecimiento de la base de contactos por semana.',
            'activeNav'   => '',
            'years'       => $years,
            'filters'     => ['year' => $year, 'from' => $from, 'to' => $to, 'mode' => $mode],
            'weeks'       => $weeks,
            'maxWeekly'   => $maxWeekly,
            'baseline'    => $baseline,
            'summary'     => [
                'totalPeriod'      => $acc,
                'weeksWithSignups' => $weeksWithSignups,
                'avgPerWeek'       => $weeksWithSignups > 0 ? round($acc / $weeksWithSignups, 1) : 0,
                'startDate'        => $startDate,
                'endDate'          => $endDate,
                'baseStart'        => $baseline,            // tamaño de la base al inicio del periodo
                'baseEnd'          => $baseline + $acc,     // tamaño de la base al final del periodo
            ],
        ]);
    }

    public function importForm()
    {
        return view('pages/admin/contactos/importar', [
            'title'       => 'Importar contactos · Admin · EnterpriseSST',
            'description' => 'Subir un CSV de contactos.',
            'result'      => session()->getFlashdata('importResult'),
            'activeNav'   => '',
        ]);
    }

    public function importStore()
    {
        $file = $this->request->getFile('csv');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Selecciona un archivo CSV válido.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            return redirect()->back()->with('error', 'El archivo excede el tamaño máximo de 5 MB.');
        }
        $ext = strtolower($file->getExtension() ?: $file->guessExtension() ?: '');
        if (! in_array($ext, self::ALLOWED_EXT, true)) {
            return redirect()->back()->with('error', 'Formato no permitido. Usa un archivo .csv');
        }

        // Mover a writable/uploads para procesar
        $destDir = WRITEPATH . 'uploads';
        if (! is_dir($destDir)) {
            @mkdir($destDir, 0775, true);
        }
        $tmpName = 'contacts-import-' . time() . '-' . bin2hex(random_bytes(4)) . '.csv';

        try {
            $file->move($destDir, $tmpName, true);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'No se pudo guardar temporalmente el archivo.');
        }

        $absPath = $destDir . DIRECTORY_SEPARATOR . $tmpName;

        try {
            $importer = new CsvContactImporter();
            $result = $importer->import($absPath, EmailContactModel::ORIGEN_ESS);
        } catch (\Throwable $e) {
            @unlink($absPath);
            return redirect()->back()->with('error', 'Error al procesar el CSV: ' . $e->getMessage());
        }

        @unlink($absPath); // Limpieza inmediata, no almacenamos PII en disco más allá del proceso.

        return redirect()->to(base_url('admin/contactos/importar'))
            ->with('importResult', $result)
            ->with('success', "Importación completa: {$result['imported']} importados, {$result['duplicates']} duplicados, " . count($result['invalid']) . ' inválidos.');
    }

    public function destroy($id)
    {
        $id = (int) $id;
        $model = new EmailContactModel();
        $contact = $model->find($id);
        if (! $contact) {
            return redirect()->to(base_url('admin/contactos'))->with('error', 'Contacto no encontrado.');
        }
        $model->delete($id);
        return redirect()->to(base_url('admin/contactos'))->with('success', 'Contacto eliminado.');
    }

    public function toggleSubscription($id)
    {
        $id = (int) $id;
        $model = new EmailContactModel();
        $contact = $model->find($id);
        if (! $contact) {
            return redirect()->to(base_url('admin/contactos'))->with('error', 'Contacto no encontrado.');
        }
        $newState = (int) $contact['subscribed'] === 1 ? 0 : 1;
        $model->update($id, ['subscribed' => $newState]);
        return redirect()->to(base_url('admin/contactos'))
            ->with('success', $newState === 1 ? 'Contacto resuscrito.' : 'Contacto dado de baja.');
    }

    /**
     * GET /admin/contactos/plantilla — descarga CSV de ejemplo con BOM UTF-8.
     * Para que Excel lo abra correctamente con tildes y eñes.
     */
    public function downloadTemplate()
    {
        $bom = "\xEF\xBB\xBF";
        $rows = [
            ['email', 'nombre', 'empresa', 'notas'],
            ['sst@consultoraejemplo.com.co', 'Ana Pérez', 'Consultora Ejemplo S.A.S.', 'Evento SST noviembre 2026'],
            ['gerencia@asesoriasst.co', 'Juan Gómez', 'Asesoría SST Bogotá', 'LinkedIn'],
            ['contacto@firmasst.com.co', '', 'Firma SST Andina', ''],
        ];

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $bom);
        foreach ($rows as $row) {
            fputcsv($fh, $row, ';'); // ; es el separador que Excel español espera por default
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="plantilla-contactos-enterprisesst.csv"')
            ->setHeader('Cache-Control', 'no-cache')
            ->setBody($csv);
    }

    /** GET /admin/contactos/extraer — formulario para pegar texto de anuncio. */
    public function extractForm()
    {
        $welcome = (new EmailCampaignModel())->findActiveWelcome();

        return view('pages/admin/contactos/extraer', [
            'title'         => 'Extraer contactos con IA · Admin · EnterpriseSST',
            'description'   => 'Extrae empresa y correo desde un texto pegado.',
            'welcome'       => $welcome,
            'oldText'       => session()->getFlashdata('extractText'),
            'extractedRows' => session()->getFlashdata('extractedRows'),
            'activeNav'     => '',
        ]);
    }

    /** POST /admin/contactos/extraer/preview — IA extrae y muestra resultados. */
    public function extractPreview()
    {
        $text = trim((string) $this->request->getPost('ad_text'));
        // Normalizar a UTF-8 limpio (puede llegar Windows-1252 desde portapapeles).
        if (! mb_check_encoding($text, 'UTF-8')) {
            $detected = mb_detect_encoding($text, ['UTF-8', 'Windows-1252', 'ISO-8859-1', 'ASCII'], true);
            if ($detected) {
                $text = mb_convert_encoding($text, 'UTF-8', $detected);
            } else {
                $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
            }
        }
        // Eliminar bytes inválidos restantes
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        // Mínimo: longitud de un email corto. Sirve igual para texto largo
        // de anuncio o solo un email pegado tipo "rrhh@empresa.com".
        if (mb_strlen($text) < 5) {
            return redirect()->back()->with('error', 'Pega al menos un email o el texto del anuncio.');
        }

        $ai = new OpenAIService();
        if (! $ai->isConfigured()) {
            return redirect()->back()->with('error', 'OpenAI no está configurado.');
        }

        try {
            $result = $ai->extractContactsFromAd($text);
        } catch (\Throwable $e) {
            log_message('error', '[Contactos.extractPreview] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error de OpenAI: ' . $e->getMessage());
        }

        $contacts = $result['contacts'] ?? [];
        $contacts = is_array($contacts) ? $contacts : [];

        // Filtrado server-side: validar email + descartar dominios personales.
        $personalDomains = ['gmail.com', 'hotmail.com', 'yahoo.com', 'outlook.com', 'icloud.com', 'live.com'];
        $contactsModel = new EmailContactModel();
        $clean = [];
        foreach ($contacts as $c) {
            $email = strtolower(trim((string) ($c['email'] ?? '')));
            $company = trim((string) ($c['company'] ?? ''));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
            $domain = substr(strrchr($email, '@'), 1);
            $isPersonal = in_array(strtolower($domain), $personalDomains, true);
            $exists = (bool) $contactsModel->findByEmail($email);
            $clean[] = [
                'email'      => $email,
                'company'    => function_exists('mb_strtoupper') ? mb_strtoupper($company, 'UTF-8') : strtoupper($company),
                'isPersonal' => $isPersonal,
                'exists'     => $exists,
            ];
        }

        return redirect()->to(base_url('admin/contactos/extraer'))
            ->with('extractText', $text)
            ->with('extractedRows', $clean)
            ->with('success', count($clean) > 0
                ? 'IA extrajo ' . count($clean) . ' contacto(s). Revísalos antes de guardar.'
                : 'IA no encontró emails en el texto. Revisa el anuncio.');
    }

    /**
     * POST /admin/contactos/extraer/guardar — guarda los seleccionados y dispara
     * email de bienvenida si hay welcome campaign activa.
     */
    public function extractStore()
    {
        $rows = $this->request->getPost('rows');
        if (! is_array($rows) || $rows === []) {
            return redirect()->to(base_url('admin/contactos/extraer'))
                ->with('error', 'No seleccionaste ningún contacto.');
        }

        $contactsModel = new EmailContactModel();
        $welcomeCampaign = (new EmailCampaignModel())->findActiveWelcome();
        $emailService = new EmailService();

        $saved = 0;
        $duplicates = 0;
        $welcomeSent = 0;
        $welcomeFailed = 0;

        foreach ($rows as $r) {
            $email = strtolower(trim((string) ($r['email'] ?? '')));
            $company = trim((string) ($r['company'] ?? ''));

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) continue;

            if ($contactsModel->findByEmail($email)) {
                $duplicates++;
                continue;
            }

            $insertedId = $contactsModel->insert([
                'email'       => $email,
                'company'     => $company !== '' ? $company : null,
                'source'      => 'ad-extraction',
                'subscribed'  => 1,
                'notes'       => EmailContactModel::ORIGEN_ESS,
                'imported_at' => date('Y-m-d H:i:s'),
            ], true);
            $saved++;

            // Disparar bienvenida automática si hay welcome activa
            if ($welcomeCampaign && $insertedId) {
                $newContact = $contactsModel->find($insertedId);
                if ($newContact) {
                    $res = $emailService->sendWelcomeToContact($newContact, $welcomeCampaign);
                    if ($res['ok']) $welcomeSent++; else $welcomeFailed++;
                }
            }
        }

        $msg = "{$saved} guardado(s), {$duplicates} duplicado(s).";
        if ($welcomeCampaign) {
            $msg .= " Bienvenida: {$welcomeSent} enviado(s), {$welcomeFailed} fallido(s).";
        } else {
            $msg .= ' (No hay campaña de bienvenida activa — los contactos se guardaron pero no recibieron email automático.)';
        }

        return redirect()->to(base_url('admin/contactos'))->with('success', $msg);
    }

    /** GET /admin/contactos/agregar — vista del form de agregar email directo */
    public function addManualForm()
    {
        return view('pages/admin/contactos/agregar', [
            'title'       => 'Agregar contacto directo · Admin · EnterpriseSST',
            'description' => 'Agregar un contacto sin pasar por IA.',
            'welcome'     => (new EmailCampaignModel())->findActiveWelcome(),
            'activeNav'   => '',
        ]);
    }

    /**
     * Agregar UN contacto directamente sin pasar por IA.
     * Útil cuando ya conocés el email (incluyendo gmail/hotmail que la IA
     * descarta) y solo querés guardarlo. Dispara la welcome igual que
     * extractStore si hay campaña de bienvenida activa.
     */
    public function addManual()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $company = trim((string) $this->request->getPost('company'));
        $name = trim((string) $this->request->getPost('name'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Email inválido.');
        }
        if (mb_strlen($email) > 190) {
            return redirect()->back()->with('error', 'Email excede 190 caracteres.');
        }

        $contactsModel = new EmailContactModel();
        if ($contactsModel->findByEmail($email)) {
            return redirect()->back()->with('error', "Ya existe un contacto con el email {$email}.");
        }

        // Normalizar empresa a mayúsculas (consistente con CSV/extracción).
        if ($company !== '') {
            $company = function_exists('mb_strtoupper')
                ? mb_strtoupper($company, 'UTF-8')
                : strtoupper($company);
        }

        $insertedId = $contactsModel->insert([
            'email'       => $email,
            'name'        => $name !== '' ? $name : null,
            'company'     => $company !== '' ? $company : null,
            'source'      => 'manual',
            'subscribed'  => 1,
            'notes'       => EmailContactModel::ORIGEN_ESS,
            'imported_at' => date('Y-m-d H:i:s'),
        ], true);

        $msg = "Contacto {$email} agregado.";

        // Disparar bienvenida automática si hay welcome activa
        $welcomeCampaign = (new EmailCampaignModel())->findActiveWelcome();
        if ($welcomeCampaign && $insertedId) {
            $newContact = $contactsModel->find($insertedId);
            if ($newContact) {
                $res = (new EmailService())->sendWelcomeToContact($newContact, $welcomeCampaign);
                $msg .= $res['ok']
                    ? ' Email de bienvenida enviado.'
                    : ' (Aviso: no se pudo enviar la bienvenida — ' . ($res['error'] ?? 'error desconocido') . ')';
            }
        } else {
            $msg .= ' (No hay campaña de bienvenida activa — el contacto se guardó pero no recibió email automático.)';
        }

        return redirect()->to(base_url('admin/contactos'))->with('success', $msg);
    }
}
