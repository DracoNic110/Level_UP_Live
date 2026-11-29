<?php

namespace App\Controllers;

use App\Libraries\LiveStatus;
use App\Models\ChannelModel;
use App\Models\ChatMessageModel;
use App\Models\VodModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class StreamController extends BaseController
{
    /**
     * List of channels. The ones broadcasting right now (detected through the
     * nginx-rtmp status page) are marked as LIVE and shown first.
     */
    public function index()
    {
        $config   = config('LevelUp');
        $channels = (new LiveStatus())->annotate(
            (new ChannelModel())->orderBy('name', 'ASC')->findAll()
        );

        $totalStreams = count($channels);

        // What the cards need (and nothing secret: never send the stream key to a view)
        $streams = array_map(static fn (array $c): array => [
            'id'          => (string) $c['id'],
            'title'       => $c['title'] !== null && $c['title'] !== '' ? $c['title'] : $c['name'] . ' live',
            'creator'     => $c['name'],
            'slug'        => $c['slug'],
            'category'    => $c['category'],
            'description' => $c['description'],
            'color'       => $c['color'],
            'icon'        => levelup_category_icon($c['category']),
            'live'        => $c['live'],
            'uptime_ms'   => $c['uptime_ms'],
        ], $channels);

        $selectedCategory = $this->request->getGet('category');

        if ($selectedCategory !== null && $selectedCategory !== '') {
            $streams = array_filter(
                $streams,
                static fn (array $stream): bool => strcasecmp($stream['category'], $selectedCategory) === 0
            );
        }

        // Live first, then by name
        $streams = array_values($streams);
        usort($streams, static fn (array $a, array $b): int => [(int) $b['live'], $a['creator']] <=> [(int) $a['live'], $b['creator']]);

        return view('streams/index', [
            'pageTitle'        => 'Live Streams | Level Up Live',
            'streams'          => $streams,
            'categories'       => array_keys($config->categories),
            'selectedCategory' => $selectedCategory,
            'totalStreams'     => $totalStreams,
            'liveCount'        => count(array_filter($streams, static fn (array $s): bool => $s['live'])),
            'liveSlugs'        => levelup_live_slugs($streams),
        ]);
    }

    /**
     * Player page of one channel: plays the HLS live stream when the channel
     * is on air, and shows an "offline" screen otherwise.
     */
    public function watch($id)
    {
        $channel = ctype_digit((string) $id) ? (new ChannelModel())->find((int) $id) : null;
        if ($channel === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $live = new LiveStatus();

        $latestVod = (new VodModel())->ready()->where('vods.channel_id', $channel['id'])->first();

        $messages = (new ChatMessageModel())->since((int) $channel['id'], 0, 30);

        $title = $channel['title'] !== null && $channel['title'] !== '' ? $channel['title'] : $channel['name'] . ' live';

        return view('streams/player', [
            'pageTitle' => $channel['name'] . ' | Level Up Live',
            'channel'   => [
                'id'          => (int) $channel['id'],
                'name'        => $channel['name'],
                'slug'        => $channel['slug'],
                'title'       => $title,
                'category'    => $channel['category'],
                'description' => $channel['description'],
                'color'       => $channel['color'],
            ],
            'isLive'    => $live->isLive($channel['slug']),
            'uptimeMs'  => $live->uptimeMs($channel['slug']),
            'latestVod' => $latestVod,
            'messages'  => $messages,
            'lastChatId' => $messages === [] ? 0 : (int) end($messages)['id'],
        ]);
    }
}
