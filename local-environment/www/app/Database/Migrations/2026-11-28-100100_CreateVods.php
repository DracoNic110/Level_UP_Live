<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateVods extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'channel_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'category'    => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Just Chatting'],
            'description' => ['type' => 'TEXT', 'null' => true],
            'source'      => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'upload'],     // live | upload
            'source_file' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],            // relative to writable/
            'folder'      => ['type' => 'VARCHAR', 'constraint' => 120],                            // public/vods/<folder>/
            'playlist'    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],             // index.m3u8 | master.m3u8
            'thumbnail'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'duration'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'views'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'processing'],  // processing | ready | failed
            'error'       => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('channel_id');
        $this->forge->addKey('status');
        $this->forge->addUniqueKey('folder');
        $this->forge->addForeignKey('channel_id', 'channels', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('vods', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('vods', true);
    }
}
