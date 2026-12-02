<?php

namespace App\Controllers;

use App\Libraries\VodProcessor;
use App\Models\ChannelModel;
use App\Models\VodModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Endpoints called by nginx-rtmp itself (see docker-compose/streaming/nginx.conf).
 * They are not meant for browsers: every URL ends with a shared secret.
 *
 * on_publish     OBS starts a broadcast -> validate the channel and private key
 * on_record_done the broadcast ended    -> register the recording as a VOD
 */
class StreamingHookController extends BaseController
{
    /** Plain-text answer (nginx-rtmp only looks at the status code). */
    private function plain(int $status, string $body): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setContentType('text/plain')
            ->setBody($body);
    }

    private function tokenIsValid(string $token): bool
    {
        return hash_equals(config('LevelUp')->callbackToken, $token);
    }

    /**
     * Validate the public channel slug and the private key sent as an RTMP
     * publishing argument.
     *
     * OBS configuration:
     *   Server:    rtmp://<host>/live
     *   Stream key: <channel-slug>?key=<private-stream-key>
     *
     * nginx-rtmp sends the stream name in "name" and the query parameters
     * in "args". Returning 2xx accepts the stream without renaming it.
     */
    public function onPublish(string $token): ResponseInterface
    {
        if (! $this->tokenIsValid($token)) {
            return $this->plain(403, 'invalid callback token');
        }

        $slug = (string) $this->request->getPost('name');
        $key  = (string) $this->request->getPost('key');

        $channel = $slug !== ''
            ? (new ChannelModel())->findBySlug($slug)
            : null;

        if (
            $channel === null ||
            $key === '' ||
            ! hash_equals((string) $channel['stream_key'], $key)
        ) {
            log_message('warning', 'Rejected a broadcast with an invalid channel or stream key.');
            return $this->response->setStatusCode(403);
        }

        return $this->plain(200, 'publish accepted');
    }

    /**
     * The recording of a broadcast is closed: create the VOD and convert it.
     * "name" is the channel slug and "path" the .flv file (inside the
     * streaming container, hence only its file name is used).
     */
    public function onRecordDone(string $token): ResponseInterface
    {
        if (! $this->tokenIsValid($token)) {
            return $this->plain(403, 'invalid callback token');
        }

        $slug = (string) $this->request->getPost('name');
        $file = basename((string) $this->request->getPost('path'));

        // "<slug>-<unix time>.flv"
        if (! preg_match('/^([A-Za-z0-9_-]+)-(\d+)\.flv$/', $file, $m)) {
            return $this->plain(400, 'bad file name');
        }

        $channel = (new ChannelModel())->findBySlug($slug);
        $source  = 'recordings/' . $file;

        if ($channel === null || ! is_file(WRITEPATH . $source)) {
            return $this->plain(200, 'ignored');
        }

        $vods = new VodModel();

        // nginx could repeat a notification: never register the same file twice
        if ($vods->where('source_file', $source)->countAllResults() > 0) {
            return $this->plain(200, 'duplicate');
        }

        $config = config('LevelUp');
        $title  = $channel['title'] !== null && $channel['title'] !== ''
            ? $channel['title']
            : $channel['name'] . ' live';

        $vods->insert([
            'channel_id'   => $channel['id'],
            'title'        => $title,
            'category'     => $channel['category'] ?: $config->defaultCategory,
            'description'  => $channel['description'],
            'source'       => 'live',
            'source_file'  => $source,
            'folder'       => 'live-' . $slug . '-' . $m[2],
            'status'       => 'processing',
        ]);

        VodProcessor::spawnBackground((int) $vods->getInsertID());

        return $this->plain(200, 'ok');
    }
}
