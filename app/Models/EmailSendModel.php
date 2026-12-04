<?php

namespace App\Models;

use CodeIgniter\Model;

class EmailSendModel extends Model
{
    protected $table         = 'email_sends';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'campaign_id',
        'contact_id',
        'status',
        'sendgrid_message_id',
        'error_message',
        'sent_at',
    ];
}
