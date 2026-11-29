<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Level Up Live - project specific settings.
 */
class LevelUp extends BaseConfig
{
    /**
     * nginx-rtmp status page (XML). It is how the web knows who is live.
     */
    public string $statUrl = 'http://streaming:8080/stat';

    /**
     * Name of the RTMP "application" OBS publishes to (see streaming/nginx.conf).
     * OBS server URL = rtmp://<host>/<rtmpApp>
     */
    public string $rtmpApp = 'live';

    /**
     * Shared secret that nginx-rtmp sends when it calls the web app.
     * Comes from STREAM_CALLBACK_TOKEN (docker-compose.yaml / .env).
     */
    public string $callbackToken = 'levelup-local-callback';

    /**
     * Categories shown in the filters and in the forms.
     * 'icon' is a Font Awesome 4.7 icon.
     *
     * @var array<string, array{icon: string}>
     */
    public array $categories = [
        'Fortnite'         => ['icon' => 'fa-gamepad'],
        'Valorant'         => ['icon' => 'fa-crosshairs'],
        'Counter-Strike 2' => ['icon' => 'fa-crosshairs'],
        'Just Chatting'    => ['icon' => 'fa-comments'],
        'Minecraft'        => ['icon' => 'fa-cube'],
        'Sports'           => ['icon' => 'fa-futbol-o'],
        'Movies & TV'      => ['icon' => 'fa-film'],
        'Other'            => ['icon' => 'fa-star'],
    ];

    public string $defaultCategory = 'Just Chatting';

    // ---------------------------------------------------------------- VODs

    /** ffmpeg binary (installed in the PHP container, see Dockerfile). */
    public string $ffmpeg = 'ffmpeg';

    /** Length of every HLS segment of a VOD, in seconds. */
    public int $hlsSegmentSeconds = 4;

    /**
     * Quality ladder used when a VOD has to be transcoded (uploads).
     * Only the rungs that are not bigger than the source are generated.
     * Broadcasts recorded from OBS (already H.264/AAC) are just re-packaged
     * without re-encoding, so they keep the original quality.
     *
     * @var list<array{height: int, vbitrate: int}>  vbitrate in kbit/s
     */
    public array $ladder = [
        ['height' => 720, 'vbitrate' => 2800],
        ['height' => 480, 'vbitrate' => 1200],
    ];

    public int $audioBitrate = 128; // kbit/s

    /** Broadcasts shorter than this (seconds) are discarded instead of becoming a VOD. */
    public int $minLiveVodSeconds = 3;

    /** Remove the raw .flv / original upload once the VOD is ready. */
    public bool $deleteSourceAfterProcessing = true;

    /** Allowed extensions for uploaded videos. */
    public string $uploadExtensions = 'mp4,mov,mkv,webm,avi,flv,m4v,ts';

    /** Maximum size of an uploaded video, in MB (keep in sync with docker-compose/PHP/uploads.ini). */
    public int $maxUploadMb = 256;

    public function __construct()
    {
        parent::__construct();

        $token = env('STREAM_CALLBACK_TOKEN');
        if (is_string($token) && $token !== '') {
            $this->callbackToken = $token;
        }

        $stat = env('LEVELUP_STAT_URL');
        if (is_string($stat) && $stat !== '') {
            $this->statUrl = $stat;
        }
    }
}
