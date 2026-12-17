<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$dir = realpath($argv[1] ?? '');
if (!$dir || !isset($argv[1]) || str_starts_with(strtolower($dir.DIRECTORY_SEPARATOR), strtolower($root.DIRECTORY_SEPARATOR))) {
    exit("Indica una carpeta de salida existente fuera del proyecto.\n");
}
$destination = $dir.'/camino-al-reino-'.date('Ymd-His').'.zip';
$zip = new ZipArchive();
if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('No se pudo crear el ZIP');
$files = ['.htaccess','index.php','service-worker.js','manifest.webmanifest','offline.html',
    'docs/.htaccess','docs/GAME_UI_KIT.md','docs/VOICE_KIT.md','docs/HISTORIAS_VIVIENTES.md',
    'docs/CHARACTER_COLLECTION_V2.md','docs/ACHIEVEMENTS_CATALOG_V2.csv','docs/ACHIEVEMENTS_CATALOG_V2.md'];
foreach (['admin','app','css','data','imgs','includes','js','php/includes','php/api','sonidos'] as $tree) {
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$tree, FilesystemIterator::SKIP_DOTS));
    foreach ($entries as $entry) {
        if (!$entry->isFile() || $entry->isLink()) continue;
        $file = str_replace('\\','/',substr($entry->getPathname(),strlen($root)+1));
        if (preg_match('~(?:^|/)(?:db\.local\.php|\.env.*|.*\.(?:tmp|log|bak|zip))$~i', $file)) continue;
        if (!preg_match('~\.(?:htaccess|php|css|js|json|webp|png|jpe?g|svg|gif|avif|mp3|mp4|wav|ogg|webm|woff2?|ttf|sql)$~i',$file)) continue;
        // Keep full-resolution originals in the workshop. The game uses their WebP exports.
        if (str_starts_with($file,'imgs/mobile/') && str_ends_with($file,'.png') &&
            ($file==='imgs/mobile/icons/home-logo-original.png' || is_file($root.'/'.substr($file,0,-4).'.webp'))) continue;
        $files[]=$file;
    }
}
// Keep the publication marker behind its code, campaign data and artwork.
$files = array_diff($files, ['data/releases.json']);
$files[] = 'data/releases.json';
foreach ($files as $file) {
    if (!$zip->addFile($root.'/'.$file,$file)) throw new RuntimeException("Falta $file");
    if (preg_match('~\.(?:webp|png|jpe?g|mp3|mp4|ogg|webm)$~i',$file)) $zip->setCompressionName($file,ZipArchive::CM_STORE);
}
if (!$zip->close()) throw new RuntimeException('Error de escritura');
echo $destination.PHP_EOL.count($files)." archivos · ".round(filesize($destination)/1048576,2)." MiB\n";
