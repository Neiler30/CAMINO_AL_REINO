<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='CLI';
require __DIR__.'/../php/includes/db.php';
$root=dirname(__DIR__);
$folder=realpath($argv[1]??'');
$web=realpath(dirname($root));
if(!$folder||!is_dir($folder)||!is_writable($folder)||str_starts_with(strtolower($folder.DIRECTORY_SEPARATOR),strtolower($web.DIRECTORY_SEPARATOR))){
    throw new RuntimeException('Usa un directorio privado existente fuera de la raíz web.');
}
if(!class_exists('ZipArchive'))throw new RuntimeException('Se necesita la extensión ZIP.');
$path=$folder.'/guias-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.zip';
$zip=new ZipArchive();
if($zip->open($path,ZipArchive::CREATE|ZipArchive::EXCL)!==true)throw new RuntimeException('No se pudo crear el respaldo.');
$tables=['campaign_cinematics','campaign_guide_editions','campaign_guide_log','story_settings','story_editions'];
if(in_array('--estados',$argv,true))array_push($tables,'campaign_guide_preferences','campaign_onboarding');
$conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT|MYSQLI_TRANS_START_READ_ONLY);
foreach($tables as $table){
    $schema=$conn->query("SHOW CREATE TABLE $table")->fetch_row()[1];
    $rows=$conn->query("SELECT * FROM $table")->fetch_all(MYSQLI_ASSOC);
    if(!$zip->addFromString("database/$table.json",json_encode(compact('schema','rows'),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)))throw new RuntimeException('Error de copia.');
}
$conn->commit();
$files=['data/character-voices.json','data/peregrino-guides.json','data/campaign-cinematics.json','data/story-settings.json','sonidos/dialogos/.htaccess'];
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/sonidos/dialogos',FilesystemIterator::SKIP_DOTS)) as $file){
    if(!$file->isLink()&&$file->isFile()&&strtolower($file->getExtension())==='mp3')$files[]=str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
}
foreach($files as $file)if(!$zip->addFile($root.'/'.$file,$file))throw new RuntimeException('Recurso no disponible.');
if(!$zip->close()||$zip->open($path,ZipArchive::CHECKCONS)!==true||$zip->numFiles!==count($files)+count($tables))throw new RuntimeException('Comprueba el ZIP. No lo uses para restaurar.');
$zip->close();echo $path.PHP_EOL.hash_file('sha256',$path).PHP_EOL;
