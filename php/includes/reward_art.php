<?php
// Only replace stock placeholders. An administrator's custom artwork wins.
function reward_display_art(array $definition, array $rewards): string {
    $asset = (string)($definition['asset_path'] ?? '');
    if ($asset && !str_starts_with($asset, 'imgs/mobile/icons/')) return $asset;
    $folder = 'imgs/mobile/achievements/';
    $keys = [];
    foreach ($rewards as $r) {
        if ($r['type'] === 'medallion') $keys[] = 'books/'.$r['value'];
        if ($r['type'] === 'character' && preg_match('/^[a-z0-9_-]+$/i', $r['value'])) {
            $portrait = 'imgs/mobile/characters/'.$r['value'].'-portrait-v1.webp';
            if (is_file(__DIR__.'/../../'.$portrait)) return $portrait;
        }
    }
    $keys[] = $definition['category_id'] ?? '';
    foreach ($keys as $key) {
        if (!preg_match('~^(books/)?[a-z0-9_-]+$~i', $key)) continue;
        $path = $folder.$key.'-v1.webp';
        if (is_file(__DIR__.'/../../'.$path)) return $path;
    }
    return $asset ?: $folder.'trophy-v1.webp';
}
