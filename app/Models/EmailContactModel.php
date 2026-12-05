<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Lista de contactos COMPARTIDA con psyrisksite: la tabla vive en la base psyrisksite
 * (grupo de conexión 'contactos', ver Config\Database). Un contacto dado de baja desde
 * cualquiera de los dos sitios queda de baja para ambos.
 *
 * imported_by no se escribe desde aquí: en psyrisksite es una FK a sus propios usuarios.
 * El origen queda en notes (ORIGEN_ESS).
 */
class EmailContactModel extends Model
{
    public const ORIGEN_ESS = 'Agregado desde el panel de EnterpriseSST';

    protected $DBGroup       = 'contactos';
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

    /**
     * Une las notas del contacto con la marca de origen ("notas · origen"), o null si no hay nada.
     */
    public static function notaConOrigen(?string $notas, ?string $origen): ?string
    {
        $partes = array_filter([trim((string) $notas), trim((string) $origen)], static fn ($p) => $p !== '');

        return $partes === [] ? null : implode(' · ', $partes);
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
