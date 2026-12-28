<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
ini_set('display_errors','stderr');
require_once __DIR__.'/../php/includes/studio_operations.php';
ob_start(static fn()=>'');
require __DIR__.'/../php/includes/db.php';
ob_end_clean();
session_write_close();

function rpc_write(array $message):void {
    fwrite(STDOUT,json_encode(['jsonrpc'=>'2.0']+$message,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n");
}
$ready=$initialized=false;
while (($line=fgets(STDIN))!==false) {
    $id=null;
    try {
        $request=json_decode($line,true,12,JSON_THROW_ON_ERROR);
        if (!is_array($request)||($request['jsonrpc']??'')!=='2.0'||!is_string($request['method']??null)) throw new RuntimeException('Invalid Request',-32600);
        $method=$request['method'];
        if (!array_key_exists('id',$request)) {
            if ($initialized && $method==='notifications/initialized') $ready=true;
            continue;
        }
        if (!is_string($request['id'])&&!is_int($request['id'])) throw new RuntimeException('Invalid id',-32600);
        $id=$request['id'];
        $params=$request['params']??[];
        if ($method==='initialize') {
            $initialized=true;
            $ready=false;
            $out=['protocolVersion'=>'2025-06-18','serverInfo'=>['name'=>'deklan-campaign','version'=>'1.0.0'],
                'capabilities'=>['tools'=>['listChanged'=>false]]];
        } elseif ($method==='ping') $out=(object)[];
        elseif (!$ready) throw new RuntimeException('Initialize first',-32002);
        elseif ($method==='tools/list') {
            $out=['tools'=>[]];
            foreach (STUDIO_TOOLS as $key=>$title) {
                $out['tools'][]=['name'=>$key,'description'=>$title.' del JSON local. Solo devuelve cifras. Registra la ejecución.',
                    'inputSchema'=>['type'=>'object','properties'=>['book'=>['type'=>'integer','minimum'=>1,'maximum'=>66,'description'=>'Orden canónico, de Génesis a Apocalipsis']],
                    'required'=>['book'],'additionalProperties'=>false]];
            }
        } elseif ($method==='tools/call') {
            $args=$params['arguments']??null;
            $tool=$params['name']??null;
            if (!is_string($tool)||!isset(STUDIO_TOOLS[$tool])||!is_array($args)||count($args)!==1||!is_int($args['book']??null)
                ||$args['book']<1||$args['book']>66) throw new RuntimeException('Invalid params',-32602);
            $run=studio_run($conn,$tool,$args['book'],'stdio');
            $out=['content'=>[['type'=>'text','text'=>json_encode($run,JSON_UNESCAPED_UNICODE)]],'isError'=>$run['status']==='error'];
        } else throw new RuntimeException('Method not found',-32601);
        rpc_write(['id'=>$id,'result'=>$out]);
    } catch (Throwable $e) {
        $code=$e instanceof JsonException?-32700:$e->getCode();
        $message=match($code){-32700=>'Parse error',-32600,-32601,-32602,-32002=>$e->getMessage(),default=>'Internal error'};
        rpc_write(['id'=>$id,'error'=>['code'=>$message==='Internal error'?-32603:$code,'message'=>$message]]);
    }
}
