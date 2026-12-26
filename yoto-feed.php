<?php
// Serves the Story Pirates feed with the ad-tracker redirects removed from
// each episode URL, limited to the newest episodes.
// Host at a public HTTPS URL, then add that URL as a podcast on the Yoto site.

const SOURCE = 'https://feeds.megaphone.fm/LEME2692268862';
const MAX_EPISODES = 50;
const CACHE_SECONDS = 3600;

$cache = sys_get_temp_dir() . '/yoto-feed-' . md5(SOURCE . MAX_EPISODES) . '.xml';

if (!is_file($cache) || filemtime($cache) < time() - CACHE_SECONDS) {
    $raw = @file_get_contents(SOURCE, false, stream_context_create(['http' => ['timeout' => 20]]));
    $doc = new DOMDocument();

    if ($raw !== false && @$doc->loadXML($raw)) {
        foreach (iterator_to_array($doc->getElementsByTagName('item')) as $i => $item) {
            if ($i >= MAX_EPISODES) {
                $item->parentNode->removeChild($item);
                continue;
            }
            foreach ($item->getElementsByTagName('enclosure') as $enclosure) {
                // Keep only the real host: traffic.megaphone.fm/XXXX.mp3
                if (preg_match('~traffic\.megaphone\.fm/[A-Z0-9]+\.mp3~', $enclosure->getAttribute('url'), $m)) {
                    $enclosure->setAttribute('url', 'https://' . $m[0]);
                }
            }
        }
        file_put_contents($cache, $doc->saveXML(), LOCK_EX);
    }
}

if (!is_file($cache)) {
    http_response_code(502);
    exit('Could not load the source feed');
}

header('Content-Type: application/rss+xml; charset=utf-8');
readfile($cache);
