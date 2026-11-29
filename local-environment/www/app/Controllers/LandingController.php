<?php

namespace App\Controllers;

use App\Libraries\LiveStatus;
use App\Models\ChannelModel;
use App\Models\VodModel;

class LandingController extends BaseController
{
    public function index()
    {
        $channels = (new LiveStatus())->annotate(
            (new ChannelModel())->orderBy('name', 'ASC')->findAll()
        );

        // Channels that are broadcasting right now (longest running first)
        $liveStreams = array_values(array_filter($channels, static fn (array $c): bool => $c['live']));
        usort($liveStreams, static fn (array $a, array $b): int => $b['uptime_ms'] <=> $a['uptime_ms']);

        $vods = new VodModel();

        // "Popular Games VODs": the most watched ones that are not just chats
        $gameVods = $vods->withChannel()
            ->where('vods.status', 'ready')
            ->where('vods.category !=', 'Just Chatting')
            ->orderBy('vods.views', 'DESC')
            ->orderBy('vods.created_at', 'DESC')
            ->findAll(3);

        // "Popular Creators VODs": the latest VOD of each creator
        $creatorVods = [];
        foreach ($channels as $channel) {
            $latest = (new VodModel())->ready()->where('vods.channel_id', $channel['id'])->first();
            if ($latest !== null) {
                $creatorVods[] = $latest;
            }
        }
        usort($creatorVods, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
        $creatorVods = array_slice($creatorVods, 0, 3);

        return view('landing/index', [
            'pageTitle'   => 'Discover | Level Up Live',
            'liveStreams' => $liveStreams,
            'liveSlugs'   => levelup_live_slugs($liveStreams),
            'gameVods'    => $gameVods,
            'creatorVods' => $creatorVods,
        ]);
    }
}
