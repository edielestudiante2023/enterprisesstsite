<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Los contactos pasan a la lista compartida de psyrisksite (psyrisksite.email_contacts,
 * grupo de conexión 'contactos'). Se quita la tabla propia, que nunca tuvo datos, y la FK de
 * email_sends.contact_id hacia ella: contact_id ahora apunta a un id de la otra base.
 */
class UsarContactosCompartidos extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('email_contacts')) {
            return;
        }

        $filas = (int) $this->db->table('email_contacts')->countAllResults();
        if ($filas > 0) {
            throw new RuntimeException("email_contacts de EnterpriseSST tiene {$filas} filas: pásalas a psyrisksite antes de borrar la tabla.");
        }

        $this->forge->dropForeignKey('email_sends', 'email_sends_contact_id_foreign');
        $this->forge->dropTable('email_contacts', true);
    }

    public function down()
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'email'             => ['type' => 'VARCHAR', 'constraint' => 190],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'company'           => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'notes'             => ['type' => 'TEXT', 'null' => true],
            'source'            => ['type' => 'ENUM', 'constraint' => ['csv', 'ad-extraction', 'manual'], 'default' => 'csv'],
            'subscribed'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'bounced_at'        => ['type' => 'DATETIME', 'null' => true],
            'bounce_reason'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'unsubscribe_token' => ['type' => 'VARCHAR', 'constraint' => 64],
            'imported_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'imported_at'       => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('email');
        $this->forge->addUniqueKey('unsubscribe_token');
        $this->forge->addKey('subscribed');
        $this->forge->addKey('source');
        $this->forge->addKey('bounced_at');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('imported_by', 'usuarios', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('email_contacts', true, ['ENGINE' => 'InnoDB']);
        $this->forge->addForeignKey('contact_id', 'email_contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->processIndexes('email_sends');
    }
}
