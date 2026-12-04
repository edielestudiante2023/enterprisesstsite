<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Contactos y campañas de correo (clonado de psyrisksite, en una sola migración).
 *
 * Diferencia con psyrisksite: email_campaigns.blog_post_id enlaza la campaña con un
 * artículo del blog para compartirlo (el botón del correo lleva a ese artículo).
 * Idempotente: no falla si una tabla ya existe.
 */
class CreateEmailMarketingTables extends Migration
{
    public function up(): void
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

        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'blog_post_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'topic'             => ['type' => 'VARCHAR', 'constraint' => 255],
            'objectives'        => ['type' => 'TEXT'],
            'value_proposition' => ['type' => 'TEXT'],
            'piece_type'        => [
                'type'       => 'ENUM',
                'constraint' => ['articulo_blog', 'educativo', 'provocativo_frio', 'comercial_directo', 'recordatorio_operacional', 'evento_webinar'],
                'default'    => 'articulo_blog',
            ],
            'subject'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'copy_text'         => ['type' => 'TEXT', 'null' => true],
            'html_body'         => ['type' => 'MEDIUMTEXT', 'null' => true],
            'layout_seed'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'status'            => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'copy_generated', 'html_generated', 'ready', 'sending', 'sent', 'failed'],
                'default'    => 'draft',
            ],
            'ai_model_used'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'generated_copy_at' => ['type' => 'DATETIME', 'null' => true],
            'generated_html_at' => ['type' => 'DATETIME', 'null' => true],
            'sent_at'           => ['type' => 'DATETIME', 'null' => true],
            'sent_count'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'failed_count'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_welcome'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_by'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('status');
        $this->forge->addKey('is_welcome');
        $this->forge->addKey('blog_post_id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('created_by', 'usuarios', 'id', 'SET NULL', 'SET NULL');
        $this->forge->addForeignKey('blog_post_id', 'blog_posts', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('email_campaigns', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'campaign_id'         => ['type' => 'INT', 'unsigned' => true],
            'contact_id'          => ['type' => 'INT', 'unsigned' => true],
            'status'              => ['type' => 'ENUM', 'constraint' => ['pending', 'sent', 'failed', 'bounced'], 'default' => 'pending'],
            'sendgrid_message_id' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'error_message'       => ['type' => 'TEXT', 'null' => true],
            'sent_at'             => ['type' => 'DATETIME', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('contact_id');
        $this->forge->addKey(['campaign_id', 'status']);
        $this->forge->addForeignKey('campaign_id', 'email_campaigns', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('contact_id', 'email_contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('email_sends', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('email_sends', true);
        $this->forge->dropTable('email_campaigns', true);
        $this->forge->dropTable('email_contacts', true);
    }
}
