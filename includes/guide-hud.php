<?php
require_once __DIR__.'/../php/includes/campaign.php';
$guideScreen=match($pageFile??''){
    'home'=>'inicio','profile'=>'perfil','rewards'=>'premios','social'=>'comunidad',
    'game'=>($modo??'')==='sala'?'sala':'nivel',
    'camino','clanes','eventos','ranking'=>$pageFile,default=>'global'
};
try{
    $guideData=tour_payload($conn,(int)$_SESSION['user_id'],$guideScreen,$isOwnProfile??true,!empty($gameHudIsAdmin));
    if($guideData&&$guideScreen==='nivel'){
        $storyCfg=st_settings($conn);
        $guideData['items']=$storyCfg['aids']?$storyCfg['items']:[];
    }
}catch(Throwable $e){error_log('Guías HUD: '.$e->getMessage());$guideData=null;}
if(!empty($guideData)): ?>
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/guide.css?v=2">
<script type="application/json" id="tour-config"><?= json_encode($guideData,JSON_HEX_TAG|JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?></script>
<script defer src="<?= $gameHudPrefix ?>js/guide.js?v=5"></script>
<?php endif; ?>
