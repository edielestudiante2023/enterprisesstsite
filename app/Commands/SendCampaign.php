<?php

namespace App\Commands;

use App\Libraries\EmailService;
use App\Models\EmailCampaignModel;
use App\Models\EmailContactModel;
use App\Models\EmailSendModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Procesa el envío en cola de una campaña (email_sends pending → sent/failed). Clonado de psyrisksite.
 *
 * Uso: php spark email:send-campaign {campaignId}
 */
class SendCampaign extends BaseCommand
{
    protected $group       = 'Email';
    protected $name        = 'email:send-campaign';
    protected $description = 'Procesa el envío en cola de una campaña.';
    protected $usage       = 'email:send-campaign {campaignId}';
    protected $arguments   = ['campaignId' => 'ID de la campaña'];

    public function run(array $params)
    {
        $campaignId = isset($params[0]) ? (int) $params[0] : 0;
        if ($campaignId === 0) {
            CLI::error('Falta campaignId.');

            return;
        }

        $campaignModel = new EmailCampaignModel();
        $sendsModel    = new EmailSendModel();
        $contactsModel = new EmailContactModel();
        $emailService  = new EmailService();

        $campaign = $campaignModel->find($campaignId);
        if (! $campaign) {
            CLI::error("Campaña {$campaignId} no encontrada.");

            return;
        }
        if (! $emailService->isConfigured()) {
            CLI::error('SendGrid no configurado (email.SMTPPass).');

            return;
        }

        CLI::write("Procesando campaña #{$campaignId}: " . mb_substr((string) $campaign['subject'], 0, 60), 'yellow');

        $sentCount   = (int) $campaign['sent_count'];
        $failedCount = (int) $campaign['failed_count'];

        while (true) {
            $batch = $sendsModel->where('campaign_id', $campaignId)->where('status', 'pending')->limit(50)->findAll();
            if ($batch === []) {
                break;
            }

            foreach ($batch as $send) {
                $contact = $contactsModel->find((int) $send['contact_id']);
                if (! $contact || (int) $contact['subscribed'] === 0 || ! empty($contact['bounced_at'])) {
                    $sendsModel->update($send['id'], [
                        'status'        => 'failed',
                        'error_message' => 'Contacto no encontrado, dado de baja o rebotado antes del envío.',
                        'sent_at'       => date('Y-m-d H:i:s'),
                    ]);
                    $failedCount++;

                    continue;
                }

                $res = $emailService->sendCampaignEmail(
                    (string) $contact['email'],
                    (string) $campaign['subject'],
                    (string) $campaign['html_body'],
                    $emailService->campaignMerge($campaign, $contact)
                );

                if ($res['ok']) {
                    $sendsModel->update($send['id'], [
                        'status'              => 'sent',
                        'sendgrid_message_id' => $res['messageId'],
                        'sent_at'             => date('Y-m-d H:i:s'),
                    ]);
                    $sentCount++;
                    CLI::write("  ✓ {$contact['email']}", 'green');
                } else {
                    $sendsModel->update($send['id'], [
                        'status'        => 'failed',
                        'error_message' => $res['error'] ?? 'desconocido',
                        'sent_at'       => date('Y-m-d H:i:s'),
                    ]);
                    $failedCount++;
                    CLI::write("  ✗ {$contact['email']} — " . ($res['error'] ?? ''), 'red');
                }

                if (($sentCount + $failedCount) % 10 === 0) {
                    $campaignModel->update($campaignId, ['sent_count' => $sentCount, 'failed_count' => $failedCount]);
                }

                usleep(200_000); // 200 ms entre envíos para no saturar SendGrid
            }
        }

        $finalStatus = $failedCount > 0 && $sentCount === 0 ? 'failed' : 'sent';
        $campaignModel->update($campaignId, [
            'sent_count'   => $sentCount,
            'failed_count' => $failedCount,
            'status'       => $finalStatus,
            'sent_at'      => date('Y-m-d H:i:s'),
        ]);

        CLI::newLine();
        CLI::write("Total: {$sentCount} enviados, {$failedCount} fallos. Estado final: {$finalStatus}.", 'cyan');
    }
}
