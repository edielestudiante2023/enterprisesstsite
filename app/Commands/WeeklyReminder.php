<?php

namespace App\Commands;

use App\Libraries\EmailService;
use App\Models\BlogPostModel;
use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Recordatorio interno (clonado de psyrisksite): avisa a los administradores activos que
 * esta semana toca enviar la campaña; propone compartir el último artículo del blog.
 *
 * Cron (martes 9:00):
 *   0 9 * * 2 cd /www/wwwroot/enterprisesst && php spark email:weekly-reminder >> writable/logs/cron-weekly-reminder.log 2>&1
 */
class WeeklyReminder extends BaseCommand
{
    protected $group       = 'Email';
    protected $name        = 'email:weekly-reminder';
    protected $description = 'Envía el recordatorio semanal de campaña a los administradores.';
    protected $usage       = 'email:weekly-reminder';

    public function run(array $params)
    {
        $admins = (new UserModel())->where('status', 'active')->findAll();
        if ($admins === []) {
            CLI::error('No hay administradores activos.');

            return;
        }

        $service = new EmailService();
        if (! $service->isConfigured()) {
            CLI::error('SendGrid no configurado.');

            return;
        }

        $ultimoPost = (new BlogPostModel())->where('publicado', 1)->orderBy('created_at', 'DESC')->first();
        $crearUrl   = base_url('admin/campanas/nueva' . ($ultimoPost ? '?post=' . (int) $ultimoPost['id'] : ''));
        $html       = view('emails/weekly_reminder', ['crearUrl' => $crearUrl, 'ultimoPost' => $ultimoPost]);

        foreach ($admins as $u) {
            $res = $service->sendCampaignEmail((string) $u['email'], 'Recordatorio · Campaña de EnterpriseSST de esta semana', $html, [
                'name' => (string) $u['name'],
            ]);
            CLI::write(($res['ok'] ? '  ✓ ' : '  ✗ ') . $u['email'] . ($res['ok'] ? '' : ' — ' . ($res['error'] ?? '')), $res['ok'] ? 'green' : 'red');
        }

        CLI::write('Recordatorio semanal procesado.', 'cyan');
    }
}
