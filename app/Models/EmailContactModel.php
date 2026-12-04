<?php

namespace App\Models;

use CodeIgniter\Model;

class EmailContactModel extends Model
{
    protected $table         = 'email_contacts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'email',
        'name',
        'company',
        'notes',
        'source',
        'subscribed',
        'bounced_at',
        'bounce_reason',
        'unsubscribe_token',
        'imported_by',
        'imported_at',
    ];

    protected $beforeInsert = ['ensureToken'];

    /**
     * Genera unsubscribe_token automáticamente si no viene definido.
     */
    protected function ensureToken(array $data): array
    {
        if (empty($data['data']['unsubscribe_token'])) {
            $data['data']['unsubscribe_token'] = bin2hex(random_bytes(32));
        }
        return $data;
    }

    public function findByEmail(string $email): ?array
    {
        $row = $this->where('email', strtolower(trim($email)))->first();
        return $row ?: null;
    }

    public function findByToken(string $token): ?array
    {
        $row = $this->where('unsubscribe_token', $token)->first();
        return $row ?: null;
    }

    public function unsubscribeByToken(string $token): bool
    {
        $contact = $this->findByToken($token);
        if (! $contact) {
            return false;
        }
        if ((int) $contact['subscribed'] === 0) {
            return true; // ya estaba dado de baja, idempotente
        }
        $this->update($contact['id'], ['subscribed' => 0]);
        return true;
    }
}
