<?php

namespace App\Commands;

use App\Libraries\VodProcessor;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark vod:process <id>
 *
 * Converts the source video of a VOD into HLS (see App\Libraries\VodProcessor).
 * The web app launches it in the background after an upload or when a
 * broadcast ends; it can also be run by hand to retry a failed VOD:
 *
 *     docker compose exec app php spark vod:process 12
 */
class VodProcess extends BaseCommand
{
    protected $group       = 'LevelUp';
    protected $name        = 'vod:process';
    protected $description = 'Converts the source file of a VOD into HLS and publishes it.';
    protected $usage       = 'vod:process <vod id>';
    protected $arguments   = ['vod id' => 'Id of the row in the "vods" table'];

    public function run(array $params)
    {
        $id = (int) ($params[0] ?? 0);
        if ($id <= 0) {
            CLI::error('Usage: php spark vod:process <vod id>');

            return EXIT_USER_INPUT;
        }

        CLI::write("Processing VOD #{$id}...");

        if ((new VodProcessor())->process($id)) {
            CLI::write('Done.', 'green');

            return EXIT_SUCCESS;
        }

        CLI::error('The VOD could not be processed (see its error in the database or in writable/logs).');

        return EXIT_ERROR;
    }
}
