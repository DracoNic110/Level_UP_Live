<?php

namespace App\Libraries;

/**
 * Knows which channels are broadcasting right now.
 *
 * It reads the status page of nginx-rtmp (XML) and keeps the result in
 * the cache for a few seconds, so pages that ask for it several times
 * (layout sidebar + page content + API) do not hammer the streaming server,
 * and so a down streaming server only costs one short timeout.
 */
class LiveStatus
{
    private const CACHE_KEY = 'levelup_live_status';
    private const CACHE_TTL = 3;

    /** Per-request memo */
    private static ?array $memo = null;

    /**
     * @return array<string, array{uptime_ms: int}> channel slug => info
     */
    public function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $cache  = cache();
        $cached = $cache->get(self::CACHE_KEY);

        if (is_array($cached)) {
            return self::$memo = $cached;
        }

        $streams = $this->fetch();
        $cache->save(self::CACHE_KEY, $streams, self::CACHE_TTL);

        return self::$memo = $streams;
    }

    public function isLive(string $slug): bool
    {
        return isset($this->all()[$slug]);
    }

    /**
     * How long the channel has been live, in milliseconds (0 if offline).
     */
    public function uptimeMs(string $slug): int
    {
        return $this->all()[$slug]['uptime_ms'] ?? 0;
    }

    /**
     * Adds 'live' (bool) and 'uptime_ms' to every channel row.
     *
     * @param list<array<string,mixed>> $channels
     * @return list<array<string,mixed>>
     */
    public function annotate(array $channels): array
    {
        $live = $this->all();

        foreach ($channels as &$channel) {
            $info                = $live[$channel['slug']] ?? null;
            $channel['live']      = $info !== null;
            $channel['uptime_ms'] = $info['uptime_ms'] ?? 0;
        }
        unset($channel);

        return $channels;
    }

    /**
     * Reads http://streaming:8080/stat.
     *
     * nginx-rtmp also lists streams that only have viewers waiting for a
     * broadcast that has not started, so a stream counts as live only when it
     * has a publisher (a <publishing/> flag) or already sent metadata.
     */
    private function fetch(): array
    {
        $context  = stream_context_create(['http' => ['timeout' => 1.5]]);
        $response = @file_get_contents(config('LevelUp')->statUrl, false, $context);

        if ($response === false || $response === '') {
            return [];
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response);
        libxml_clear_errors();

        if ($xml === false) {
            return [];
        }

        $live = [];

        foreach ($xml->xpath('//application/live/stream') ?: [] as $stream) {
            $name = trim((string) $stream->name);

            if ($name === '') {
                continue;
            }

            $publishing = $stream->xpath('publishing | client/publishing | meta');
            $isPublishing = $publishing !== false && count($publishing) > 0;
            if (! $isPublishing) {
                continue;
            }

            $live[$name] = ['uptime_ms' => (int) $stream->time];
        }

        return $live;
    }
}