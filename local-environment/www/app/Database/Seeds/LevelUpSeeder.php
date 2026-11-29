<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Demo data:  php spark db:seed LevelUpSeeder
 *
 * - 5 demo channels (the ones the mock-up had). Their stream keys are
 *   deliberately simple so you can test with OBS right away:
 *       Ninja -> test, Shroud -> shroud, Ibai -> ibai, Pokimane -> pokimane, Rubius -> rubius
 *   Never keep such keys on a server that is reachable from the internet.
 * - 1 demo VOD (a generated test pattern) so the VOD pages are not empty.
 *
 * It can be run several times: it only adds what is missing.
 */
class LevelUpSeeder extends Seeder
{
    public function run(): void
    {
        $channels = [
            ['Ninja',    'ninja',    'test',     'Ranked matches',       'Fortnite',         'Partidas competitivas y ranked',  '#6246ea'],
            ['Shroud',   'shroud',   'shroud',   'Road to Global',       'Counter-Strike 2', 'Competición y partidas tácticas', '#d97706'],
            ['Ibai',     'ibai',     'ibai',     'Just Chatting',        'Just Chatting',    'Charlando con la comunidad',      '#0891b2'],
            ['Pokimane', 'pokimane', 'pokimane', 'Competitive gameplay', 'Valorant',         'Gameplay competitivo',            '#be185d'],
            ['Rubius',   'rubius',   'rubius',   'Survival adventure',   'Minecraft',        'Aventura y supervivencia',        '#15803d'],
        ];

        $now = date('Y-m-d H:i:s');

        foreach ($channels as [$name, $slug, $key, $title, $category, $description, $color]) {
            if ($this->db->table('channels')->where('slug', $slug)->countAllResults() > 0) {
                continue;
            }

            $this->db->table('channels')->insert([
                'name'        => $name,
                'slug'        => $slug,
                'stream_key'  => $key,
                'title'       => $title,
                'category'    => $category,
                'description' => $description,
                'color'       => $color,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        // Demo VOD (files are shipped in public/vods/demo-test-pattern)
        $folder = 'demo-test-pattern';
        $ninja  = $this->db->table('channels')->where('slug', 'ninja')->get()->getRowArray();

        if ($ninja !== null
            && is_file(FCPATH . 'vods/' . $folder . '/index.m3u8')
            && $this->db->table('vods')->where('folder', $folder)->countAllResults() === 0
        ) {
            $this->db->table('vods')->insert([
                'channel_id'  => $ninja['id'],
                'title'       => 'Demo VOD (test pattern)',
                'category'    => 'Fortnite',
                'description' => 'A short generated video that shows how Video on Demand looks. You can delete it from the Creator Studio.',
                'source'      => 'upload',
                'folder'      => $folder,
                'playlist'    => 'index.m3u8',
                'thumbnail'   => 'thumb.jpg',
                'duration'    => 20,
                'views'       => 0,
                'status'      => 'ready',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }
}
