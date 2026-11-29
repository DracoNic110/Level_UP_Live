<?php

namespace App\Controllers;

use App\Libraries\LiveStatus;
use App\Models\ChannelModel;
use App\Models\ChatMessageModel;
use App\Models\VodModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Small JSON API. The pages use it to refresh themselves (who is live, VOD
 * processing state, chat) and OBS overlays can use it to show dynamic graphics.
 *
 * The secret stream key is NEVER part of any response.
 */
class ApiController extends BaseController
{
    /**
     * GET /api/live  ->  channels broadcasting right now
     */
    public function live(): ResponseInterface
    {
        $channels = (new LiveStatus())->annotate((new ChannelModel())->orderBy('name', 'ASC')->findAll());

        $live = [];
        foreach ($channels as $c) {
            if ($c['live']) {
                $live[] = $this->channelPayload($c);
            }
        }

        return $this->noCache()->setJSON(['live' => $live, 'time' => time()]);
    }

    /**
     * GET /api/vods?category=&limit=  ->  published VODs
     */
    public function vods(): ResponseInterface
    {
        $limit = max(1, min(50, (int) ($this->request->getGet('limit') ?: 20)));
        $rows  = (new VodModel())->ready($this->request->getGet('category'))->findAll($limit);

        $items = array_map(static fn (array $v): array => [
            'id'        => (int) $v['id'],
            'title'     => $v['title'],
            'category'  => $v['category'],
            'channel'   => $v['channel_name'],
            'duration'  => (int) $v['duration'],
            'views'     => (int) $v['views'],
            'created'   => $v['created_at'],
            'url'       => base_url('vod/' . $v['id']),
            'playlist'  => levelup_vod_url($v, $v['playlist']),
            'thumbnail' => levelup_vod_url($v, $v['thumbnail']),
        ], $rows);

        return $this->noCache()->setJSON(['vods' => $items]);
    }

    /**
     * GET /api/vods/{id}/status  ->  used by the Creator Studio while a video is converting
     */
    public function vodStatus($id): ResponseInterface
    {
        $vod = ctype_digit((string) $id) ? (new VodModel())->find((int) $id) : null;
        if ($vod === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }

        return $this->noCache()->setJSON(['id' => (int) $vod['id'], 'status' => $vod['status']]);
    }

    /**
     * GET /api/channels/{slug}  ->  data for the OBS overlay (title, category, live...)
     */
    public function channel($slug): ResponseInterface
    {
        $channel = (new ChannelModel())->findBySlug((string) $slug);
        if ($channel === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }

        $channel = (new LiveStatus())->annotate([$channel])[0];

        return $this->noCache()->setJSON($this->channelPayload($channel));
    }

    /**
     * GET /api/chat/{channelId}?after={lastMessageId}
     */
    public function chatList($channelId): ResponseInterface
    {
        if (! ctype_digit((string) $channelId)) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }

        $after    = max(0, (int) $this->request->getGet('after'));
        $messages = (new ChatMessageModel())->since((int) $channelId, $after);

        return $this->noCache()->setJSON(['messages' => $this->chatPayload($messages)]);
    }

    /**
     * POST /api/chat/{channelId}   {"nickname": "...", "message": "..."}
     */
    public function chatPost($channelId): ResponseInterface
    {
        if (! ctype_digit((string) $channelId) || (new ChannelModel())->find((int) $channelId) === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }

        $body     = $this->request->getJSON(true) ?: $this->request->getPost();
        $nickname = trim(strip_tags((string) ($body['nickname'] ?? '')));
        $message  = trim(strip_tags((string) ($body['message'] ?? '')));

        $nickname = mb_substr($nickname !== '' ? $nickname : 'Guest', 0, 30);
        $message  = mb_substr($message, 0, 300);

        if ($message === '') {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Empty message']);
        }

        $model = new ChatMessageModel();
        $model->insert([
            'channel_id' => (int) $channelId,
            'nickname'   => $nickname,
            'message'    => $message,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $saved = $model->find((int) $model->getInsertID());

        return $this->setJSONStatus(201, ['message' => $this->chatPayload([$saved])[0]]);
    }

    // -------------------------------------------------------------- helpers

    private function channelPayload(array $c): array
    {
        $title = $c['title'] !== null && $c['title'] !== '' ? $c['title'] : $c['name'] . ' live';

        return [
            'id'        => (int) $c['id'],
            'slug'      => $c['slug'],
            'name'      => $c['name'],
            'title'     => $title,
            'category'  => $c['category'],
            'color'     => $c['color'],
            'live'      => (bool) $c['live'],
            'uptime_ms' => (int) $c['uptime_ms'],
            'url'       => base_url('streams/' . $c['id']),
            'hls'       => base_url('hls/' . $c['slug'] . '.m3u8'),
        ];
    }

    private function chatPayload(array $rows): array
    {
        return array_map(static fn (array $m): array => [
            'id'       => (int) $m['id'],
            'nickname' => $m['nickname'],
            'message'  => $m['message'],
            'time'     => $m['created_at'],
        ], $rows);
    }

    private function noCache(): ResponseInterface
    {
        return $this->response->setHeader('Cache-Control', 'no-store');
    }

    private function setJSONStatus(int $status, array $data): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }
}
