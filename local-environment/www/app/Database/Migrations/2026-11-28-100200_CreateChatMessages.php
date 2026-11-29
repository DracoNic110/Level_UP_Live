<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChatMessages extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'channel_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nickname'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'message'    => ['type' => 'VARCHAR', 'constraint' => 300],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['channel_id', 'id']);
        $this->forge->addForeignKey('channel_id', 'channels', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('chat_messages', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('chat_messages', true);
    }
}
