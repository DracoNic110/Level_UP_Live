#!/bin/sh
# ---------------------------------------------------------------------------
# restream.sh - forward a live channel to an external RTMP server
#               (YouTube Live, Twitch, Facebook...)
#
# Called by nginx-rtmp (exec_push) every time a channel starts broadcasting:
#     restream.sh <channel-slug> <local-rtmp-port>
#
# The target URL (server + key, e.g. rtmp://a.rtmp.youtube.com/live2/XXXX)
# is read from /opt/data/restream/<channel-slug>.url, a file written by the
# web app when the creator saves it in the Creator Studio.
# If the file does not exist nothing is forwarded.
#
# IMPORTANT: this file must keep Unix (LF) line endings.
# ---------------------------------------------------------------------------
PATH=/usr/local/bin:/usr/local/sbin:/usr/sbin:/usr/bin:/sbin:/bin
export PATH

NAME="$1"
PORT="${2:-1935}"
CONF="/opt/data/restream/${NAME}.url"

# Only plain channel names are accepted (no paths, no spaces)
case "$NAME" in
    ""|*[!A-Za-z0-9_-]*) exec sleep 2147483 ;;
esac

if [ -s "$CONF" ]; then
    URL=$(head -n 1 "$CONF" | tr -d '\r\n')
    if [ -n "$URL" ]; then
        # give nginx a moment to register the stream before we read it back
        sleep 3
        echo "restream: ${NAME} -> external server"
        exec ffmpeg -hide_banner -loglevel warning \
            -i "rtmp://127.0.0.1:${PORT}/live/${NAME}" \
            -c copy -f flv "$URL"
    fi
fi

# Nothing to forward: stay idle until nginx stops this process (end of broadcast)
exec sleep 2147483
