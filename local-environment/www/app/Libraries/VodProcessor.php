<?php

namespace App\Libraries;

use App\Models\VodModel;
use Config\LevelUp;
use RuntimeException;
use Throwable;

/**
 * Turns a raw video file into a VOD that the web player can stream (HLS).
 *
 *  - Broadcasts recorded by nginx-rtmp (.flv, already H.264 + AAC from OBS)
 *    are only re-packaged ("-c copy"): it takes seconds and keeps the quality.
 *  - Uploaded files are transcoded to H.264/AAC with a small quality ladder
 *    (720p + 480p) and a master playlist, so the player can adapt to the
 *    viewer's connection (adaptive bitrate).
 *
 * Output goes to public/vods/<folder>/ :
 *    index.m3u8 | master.m3u8 (+ v0/, v1/ ...), segments and thumb.jpg
 *
 * It is executed in the background (see spawnBackground) through the spark
 * command "vod:process <id>", so web requests never wait for ffmpeg.
 */
class VodProcessor
{
    private VodModel $vods;
    private LevelUp $cfg;

    public function __construct()
    {
        $this->vods = new VodModel();
        $this->cfg  = config('LevelUp');
    }

    // ------------------------------------------------------------------ API

    /**
     * Starts "php spark vod:process <id>" in the background and returns at once.
     */
    public static function spawnBackground(int $vodId): void
    {
        $php = PHP_BINDIR . '/php';
        if (! is_executable($php)) {
            $php = 'php';
        }

        $command = sprintf(
            'cd %s && nohup %s spark vod:process %d > /dev/null 2>&1 &',
            escapeshellarg(rtrim(ROOTPATH, '/\\')),
            escapeshellarg($php),
            $vodId
        );

        exec($command);
    }

    /**
     * Processes one VOD. Never throws: on error the VOD is marked as failed.
     */
    public function process(int $vodId): bool
    {
        $vod = $this->vods->find($vodId);
        if ($vod === null) {
            return false;
        }

        try {
            $this->run($vod);

            return true;
        } catch (Throwable $e) {
            log_message('error', 'VOD #{id} failed: {msg}', ['id' => $vodId, 'msg' => $e->getMessage()]);

            $this->vods->update($vodId, [
                'status' => 'failed',
                'error'  => mb_substr($e->getMessage(), 0, 500),
            ]);

            return false;
        }
    }

    /**
     * Removes every file that belongs to a VOD (HLS output + leftover source).
     */
    public function deleteFiles(array $vod): void
    {
        if (! empty($vod['folder'])) {
            $this->removeDir($this->outputDir($vod['folder']));
        }

        if (! empty($vod['source_file'])) {
            $source = WRITEPATH . ltrim($vod['source_file'], '/\\');
            if (is_file($source)) {
                @unlink($source);
            }
        }
    }

    // ------------------------------------------------------------- pipeline

    private function run(array $vod): void
    {
        $source = $this->resolveSource($vod);
        $outDir = $this->outputDir($vod['folder']);

        $this->removeDir($outDir);
        if (! mkdir($outDir, 0775, true) && ! is_dir($outDir)) {
            throw new RuntimeException('Could not create the output folder.');
        }

        $info = $this->probe($source);
        if (! $info['hasVideo']) {
            throw new RuntimeException('The file does not contain a video stream.');
        }

        // Live recordings from OBS are H.264 + AAC: no need to re-encode them.
        $copy = $vod['source'] === 'live'
            && $info['vcodec'] === 'h264'
            && (! $info['hasAudio'] || $info['acodec'] === 'aac');

        if ($copy) {
            $this->packageWithoutReencoding($source, $outDir);
            $playlist      = 'index.m3u8';
            $mediaPlaylist = 'index.m3u8';
        } else {
            $this->transcodeLadder($source, $outDir, $info);
            $playlist      = 'master.m3u8';
            $mediaPlaylist = 'v0/index.m3u8';
        }

        $duration = $this->playlistDuration($outDir . '/' . $mediaPlaylist);

        // A few seconds of a test connection are not worth a VOD.
        if ($vod['source'] === 'live' && $duration < $this->cfg->minLiveVodSeconds) {
            $this->deleteFiles($vod);
            $this->vods->delete($vod['id']);

            return;
        }

        $thumbnail = $this->makeThumbnail($source, $outDir, $duration);

        $this->vods->update($vod['id'], [
            'status'    => 'ready',
            'playlist'  => $playlist,
            'thumbnail' => $thumbnail,
            'duration'  => (int) round($duration),
            'error'     => null,
        ]);

        if ($this->cfg->deleteSourceAfterProcessing) {
            @unlink($source);
        }
    }

    private function packageWithoutReencoding(string $source, string $outDir): void
    {
        $this->ffmpeg([
            '-i', $source,
            '-map', '0:v:0', '-map', '0:a:0?',
            '-c', 'copy',
            '-f', 'hls',
            '-hls_time', (string) $this->cfg->hlsSegmentSeconds,
            '-hls_playlist_type', 'vod',
            '-hls_flags', 'independent_segments',
            '-hls_segment_filename', $outDir . '/seg_%05d.ts',
            $outDir . '/index.m3u8',
        ]);
    }

    private function transcodeLadder(string $source, string $outDir, array $info): void
    {
        $height = $info['height'] > 0 ? $info['height'] : 720;

        // Rungs of the ladder that are not bigger than the source
        $rungs = array_values(array_filter(
            $this->cfg->ladder,
            static fn (array $r): bool => $r['height'] <= $height
        ));

        if ($rungs === []) {
            // Small source: a single rendition at its own size
            $rungs = [['height' => $height - ($height % 2), 'vbitrate' => 1200]];
        }

        $n     = count($rungs);
        $audio = $info['hasAudio'];
        $seg   = (string) $this->cfg->hlsSegmentSeconds;

        // Video filter graph: one scaled copy of the picture per rung
        if ($n === 1) {
            $graph = sprintf('[0:v:0]scale=-2:%d[v0]', $rungs[0]['height']);
        } else {
            $splitOut = '';
            $scales   = [];
            foreach ($rungs as $i => $rung) {
                $splitOut .= "[s{$i}]";
                $scales[]  = sprintf('[s%d]scale=-2:%d[v%d]', $i, $rung['height'], $i);
            }
            $graph = "[0:v:0]split={$n}{$splitOut};" . implode(';', $scales);
        }

        $args = ['-i', $source, '-filter_complex', $graph];

        $streamMap = [];
        foreach ($rungs as $i => $rung) {
            $args[] = '-map';
            $args[] = "[v{$i}]";
            if ($audio) {
                $args[] = '-map';
                $args[] = '0:a:0';
            }
            $streamMap[] = $audio ? "v:{$i},a:{$i}" : "v:{$i}";

            if (! mkdir($outDir . "/v{$i}", 0775, true) && ! is_dir($outDir . "/v{$i}")) {
                throw new RuntimeException('Could not create the output folder.');
            }
        }

        array_push(
            $args,
            '-c:v', 'libx264', '-preset', 'veryfast', '-profile:v', 'main', '-pix_fmt', 'yuv420p',
            '-sc_threshold', '0',
            // a key frame at the start of every segment, whatever the frame rate is
            '-force_key_frames', "expr:gte(t,n_forced*{$seg})"
        );

        foreach ($rungs as $i => $rung) {
            $rate = (int) $rung['vbitrate'];
            array_push(
                $args,
                "-b:v:{$i}", "{$rate}k",
                "-maxrate:v:{$i}", (int) round($rate * 1.07) . 'k',
                "-bufsize:v:{$i}", ($rate * 2) . 'k'
            );
        }

        if ($audio) {
            array_push($args, '-c:a', 'aac', '-b:a', $this->cfg->audioBitrate . 'k', '-ac', '2');
        }

        array_push(
            $args,
            '-f', 'hls',
            '-hls_time', $seg,
            '-hls_playlist_type', 'vod',
            '-hls_flags', 'independent_segments',
            '-master_pl_name', 'master.m3u8',
            '-var_stream_map', implode(' ', $streamMap),
            '-hls_segment_filename', $outDir . '/v%v/seg_%05d.ts',
            $outDir . '/v%v/index.m3u8'
        );

        $this->ffmpeg($args);
    }

    private function makeThumbnail(string $source, string $outDir, float $duration): ?string
    {
        // A frame a bit after the start (never past the end)
        $at = $duration > 8 ? min(30.0, $duration * 0.2) : 0.0;

        try {
            $this->ffmpeg([
                '-ss', (string) round($at, 2),
                '-i', $source,
                '-frames:v', '1',
                '-vf', 'scale=640:-2',
                '-q:v', '4',
                '-update', '1',
                $outDir . '/thumb.jpg',
            ]);
        } catch (Throwable $e) {
            return null;
        }

        return is_file($outDir . '/thumb.jpg') ? 'thumb.jpg' : null;
    }

    // -------------------------------------------------------------- helpers

    /**
     * Reads codec, size and audio presence from the text "ffmpeg -i" prints.
     */
    private function probe(string $file): array
    {
        $out = $this->exec([$this->cfg->ffmpeg, '-hide_banner', '-nostdin', '-i', $file]);

        $info = [
            'hasVideo' => false,
            'hasAudio' => false,
            'vcodec'   => '',
            'acodec'   => '',
            'width'    => 0,
            'height'   => 0,
        ];

        if (preg_match('/Video:\s*([^\s,(]+).*?\b(\d{2,5})x(\d{2,5})\b/', $out, $m)) {
            $info['hasVideo'] = true;
            $info['vcodec']   = strtolower($m[1]);
            $info['width']    = (int) $m[2];
            $info['height']   = (int) $m[3];
        }

        if (preg_match('/Audio:\s*([^\s,(]+)/', $out, $m)) {
            $info['hasAudio'] = true;
            $info['acodec']   = strtolower($m[1]);
        }

        return $info;
    }

    /**
     * Length of a VOD = sum of the segment durations of its media playlist.
     * (More reliable than the header of a freshly recorded FLV.)
     */
    private function playlistDuration(string $playlist): float
    {
        $text = is_file($playlist) ? (string) file_get_contents($playlist) : '';
        preg_match_all('/#EXTINF:([\d.]+)/', $text, $matches);

        return array_sum(array_map('floatval', $matches[1] ?? []));
    }

    private function resolveSource(array $vod): string
    {
        $base = realpath(WRITEPATH);
        $path = empty($vod['source_file']) ? false : realpath(WRITEPATH . ltrim($vod['source_file'], '/\\'));

        if ($base === false || $path === false || ! is_file($path) || strpos($path, $base) !== 0) {
            throw new RuntimeException('The source video was not found.');
        }

        return $path;
    }

    private function outputDir(string $folder): string
    {
        // folder names are generated by the app, but never trust the database blindly
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $folder)) {
            throw new RuntimeException('Invalid VOD folder name.');
        }

        return rtrim(FCPATH, '/\\') . '/vods/' . $folder;
    }

    /**
     * Runs ffmpeg and throws with its last error lines if it fails.
     */
    private function ffmpeg(array $args): void
    {
        $cmd = array_merge(
            [$this->cfg->ffmpeg, '-hide_banner', '-nostdin', '-y', '-loglevel', 'error'],
            $args
        );

        $code = 0;
        $out  = $this->exec($cmd, $code);

        if ($code !== 0) {
            $lines = array_slice(array_filter(array_map('trim', explode("\n", $out))), -3);

            throw new RuntimeException('ffmpeg failed: ' . implode(' | ', $lines));
        }
    }

    /**
     * Runs a command (no shell involved) and returns stdout + stderr.
     */
    private function exec(array $command, int &$exitCode = 0): string
    {
        $process = @proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Could not start ' . $command[0] . '. Is it installed in the PHP container?');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        // Read both pipes until the process ends so neither of them can fill up and block it
        $output = '';
        $stderr = '';
        while (true) {
            $output .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            $status  = proc_get_status($process);
            if (! $status['running']) {
                break;
            }
            usleep(50000);
        }
        $output .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $code     = proc_close($process);
        // proc_close returns -1 when proc_get_status already collected the exit code
        $exitCode = $status['exitcode'] !== -1 ? $status['exitcode'] : $code;

        return $output . $stderr;
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($dir);
    }
}
