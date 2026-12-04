<?php

namespace App\Commands;

use App\Models\EmailCampaignModel;
use App\Models\EmailSendModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Recorre las campañas con status='sending' y delega a SendCampaign
 * el procesamiento de sus email_sends pendientes.
 *
 * Pensado para cron de cada minuto en producción — elimina la dependencia
 * de shell_exec/popen/nohup para el dispatch en background.
 *
 * Lock simple por archivo evita ejecuciones solapadas si un envío grande
 * tarda más de un minuto.
 *
 * Uso:
 *   php spark email:process-pending
 *
 * Cron sugerido (DigitalOcean):
 *   * * * * * cd /www/wwwroot/enterprisesst && php spark email:process-pending >> writable/logs/cron-campaigns.log 2>&1
 */
class ProcessPendingCampaigns extends BaseCommand
{
    protected $group       = 'Email';
    protected $name        = 'email:process-pending';
    protected $description = 'Procesa campañas en estado sending con sends pendientes.';
    protected $usage       = 'email:process-pending';

    public function run(array $params)
    {
        $lockFile = WRITEPATH . 'cache/process-pending-campaigns.lock';

        // Lock por archivo. Si existe y es de hace menos de 30 min, salir.
        if (is_file($lockFile)) {
            $age = time() - (int) filemtime($lockFile);
            if ($age < 1800) {
                CLI::write("Otro proceso está corriendo (lock {$age}s). Saliendo.", 'yellow');
                return;
            }
            CLI::write("Lock viejo (>30 min), removiendo y continuando.", 'yellow');
            @unlink($lockFile);
        }

        if (! is_dir(dirname($lockFile))) {
            @mkdir(dirname($lockFile), 0775, true);
        }
        @file_put_contents($lockFile, (string) time());

        try {
            $campaignModel = new EmailCampaignModel();
            $sendsModel    = new EmailSendModel();

            $sending = $campaignModel
                ->where('status', 'sending')
                ->orderBy('updated_at', 'ASC')
                ->findAll(5);

            if ($sending === []) {
                return; // Silencioso cuando no hay nada — cron corre cada minuto.
            }

            CLI::write('Campañas en sending: ' . count($sending), 'cyan');

            foreach ($sending as $c) {
                $pending = $sendsModel
                    ->where('campaign_id', (int) $c['id'])
                    ->where('status', 'pending')
                    ->countAllResults();

                if ($pending === 0) {
                    // Sin pendientes: cerrar el ciclo si todos terminaron.
                    $sentCount   = $sendsModel->where('campaign_id', $c['id'])->where('status', 'sent')->countAllResults();
                    $failedCount = $sendsModel->where('campaign_id', $c['id'])->where('status', 'failed')->countAllResults();
                    $finalStatus = $failedCount > 0 && $sentCount === 0 ? 'failed' : 'sent';
                    $campaignModel->update($c['id'], [
                        'sent_count'   => $sentCount,
                        'failed_count' => $failedCount,
                        'status'       => $finalStatus,
                        'sent_at'      => date('Y-m-d H:i:s'),
                    ]);
                    CLI::write("  Campaña #{$c['id']} cerrada como {$finalStatus} ({$sentCount} ok, {$failedCount} fail).", 'green');
                    continue;
                }

                CLI::write("  Procesando campaña #{$c['id']} ({$pending} pendientes)...", 'yellow');
                // Delega al command de envío real con la API explícita de CI4.
                \Config\Services::commands()->run('email:send-campaign', [(string) $c['id']]);
            }
        } finally {
            @unlink($lockFile);
        }
    }
}
