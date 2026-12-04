<?php

namespace App\Controllers;

use App\Models\EmailContactModel;

class Unsubscribe extends BaseController
{
    /**
     * GET /unsubscribe/{token} — marca subscribed=false (idempotente).
     */
    public function show($token = null)
    {
        $token = trim((string) $token);
        $model = new EmailContactModel();
        $contact = $token !== '' ? $model->findByToken($token) : null;

        $status = 'unknown';
        if ($contact) {
            $alreadyUnsubscribed = (int) $contact['subscribed'] === 0;
            $model->unsubscribeByToken($token);
            $status = $alreadyUnsubscribed ? 'already' : 'success';
        }

        return view('pages/unsubscribe', [
            'title'       => 'Darse de baja · EnterpriseSST',
            'description' => 'Confirmación de baja del listado de comunicaciones de EnterpriseSST.',
            'status'      => $status,
            'email'       => $contact['email'] ?? null,
            'activeNav'   => '',
        ]);
    }
}
