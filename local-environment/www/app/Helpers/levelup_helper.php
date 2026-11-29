<?php

/**
 * Small helpers shared by the views and controllers of Level Up Live.
 * Loaded for every controller from BaseController::$helpers.
 */

use App\Libraries\LiveStatus;
use App\Models\ChannelModel;

if (! function_exists('levelup_category_icon')) {
    function levelup_category_icon(?string $category): string
    {
        return config('LevelUp')->categories[$category ?? '']['icon'] ?? 'fa-star';
    }
}

if (! function_exists('levelup_sidebar_channels')) {
    /**
     * Channels for the global sidebar: the ones that are live first.
     */
    function levelup_sidebar_channels(): array
    {
        $channels = (new LiveStatus())->annotate((new ChannelModel())->orderBy('name', 'ASC')->findAll());

        usort($channels, static fn (array $a, array $b): int => (int) $b['live'] <=> (int) $a['live']);

        return $channels;
    }
}

if (! function_exists('levelup_live_slugs')) {
    /**
     * Slugs of the live channels in a list (sorted, to be compared easily).
     */
    function levelup_live_slugs(array $channels): array
    {
        $slugs = [];
        foreach ($channels as $channel) {
            if (! empty($channel['live'])) {
                $slugs[] = $channel['slug'];
            }
        }
        sort($slugs);

        return $slugs;
    }
}

if (! function_exists('levelup_initial')) {
    function levelup_initial(string $name): string
    {
        return mb_strtoupper(mb_substr(trim($name) !== '' ? trim($name) : '?', 0, 1));
    }
}

if (! function_exists('levelup_duration')) {
    /**
     * 3725 => "1:02:05", 185 => "3:05"
     */
    function levelup_duration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $h       = intdiv($seconds, 3600);
        $m       = intdiv($seconds % 3600, 60);
        $s       = $seconds % 60;

        return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
    }
}

if (! function_exists('levelup_uptime')) {
    /**
     * Milliseconds live => "12m", "1h 05m"
     */
    function levelup_uptime(int $milliseconds): string
    {
        $minutes = intdiv(max(0, $milliseconds), 60000);

        if ($minutes < 1) {
            return 'just started';
        }

        return $minutes < 60 ? $minutes . 'm' : intdiv($minutes, 60) . 'h ' . sprintf('%02d', $minutes % 60) . 'm';
    }
}

if (! function_exists('levelup_time_ago')) {
    function levelup_time_ago(?string $datetime): string
    {
        if (empty($datetime)) {
            return '';
        }

        $diff = time() - strtotime($datetime);

        if ($diff < 60) {
            return 'just now';
        }
        if ($diff < 3600) {
            $n = intdiv($diff, 60);

            return $n . ' minute' . ($n > 1 ? 's' : '') . ' ago';
        }
        if ($diff < 86400) {
            $n = intdiv($diff, 3600);

            return $n . ' hour' . ($n > 1 ? 's' : '') . ' ago';
        }
        if ($diff < 86400 * 30) {
            $n = intdiv($diff, 86400);

            return $n . ' day' . ($n > 1 ? 's' : '') . ' ago';
        }

        return date('j M Y', strtotime($datetime));
    }
}

if (! function_exists('levelup_vod_url')) {
    /**
     * Public url of a file of a VOD (playlist or thumbnail).
     */
    function levelup_vod_url(array $vod, ?string $file): ?string
    {
        return $file ? base_url('vods/' . rawurlencode($vod['folder']) . '/' . $file) : null;
    }
}
