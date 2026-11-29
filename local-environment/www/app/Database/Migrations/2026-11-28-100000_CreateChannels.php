<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChannels extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 60],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 60],   // public name, used in URLs and HLS
            'stream_key'   => ['type' => 'VARCHAR', 'constraint' => 64],   // SECRET, only for OBS
            'title'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'category'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Just Chatting'],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'color'        => ['type' => 'VARCHAR', 'constraint' => 9, 'default' => '#6246ea'],
            'restream_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('name');
        $this->forge->addUniqueKey('slug');
        $this->forge->addUniqueKey('stream_key');
        $this->forge->createTable('channels', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('channels', true);
    }
}
