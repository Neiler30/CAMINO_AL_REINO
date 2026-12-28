<?php
declare(strict_types=1);

// Only reviewed operations enter the contract. Never discover or invoke a URL supplied by the client.
function studio_contract(bool $internal): array {
    $string=['type'=>'string'];
    $int=['type'=>'integer'];
    $bool=['type'=>'boolean'];
    $obj=['type'=>'object'];
    $list=['type'=>'array','items'=>$obj];
    $map=['type'=>['object','array']];
    $schemas=['Verse'=>['type'=>'object','required'=>['reference','text','index'],'properties'=>[
        'reference'=>$string,'text'=>$string,'index'=>$int+['minimum'=>0]]]];
    $paths=[];
    $add=function(string $path,string $method,string $title,string $note,string $model,array $example,
        string $access='public',array $errors=[],array $fields=[],array $sample=[],bool $run=false,bool $form=false)
        use (&$paths) {
        $security=match($access){
            'session'=>[['session'=>[]]],'csrf'=>[['session'=>[],'csrf'=>[]]],default=>[]
        };
        $ok=['description'=>'Respuesta de la operación','content'=>['application/json'=>[
            'schema'=>['$ref'=>'#/components/schemas/'.$model],'example'=>$example]]];
        $responses=['200'=>$ok];
        foreach ($errors as $code=>$reason) {
            $responses[$code]=['description'=>$reason];
            if (!($code===403 && $path==='get_level_questions')) {
                $responses[$code]['content']=['application/json'=>['schema'=>['$ref'=>'#/components/schemas/Error']]];
            }
        }
        $op=['operationId'=>$path.'_'.$method,'summary'=>$title,'description'=>$note,'security'=>$security,
            'x-executable'=>$run,'responses'=>$responses];
        if ($fields) {
            $schema=['type'=>'object','properties'=>$fields];
            if (!$form) $schema['required']=array_keys($fields);
            $mime=$form?'application/x-www-form-urlencoded':'application/json';
            $op['requestBody']=['required'=>!$form,'content'=>[$mime=>['schema'=>$schema,'example'=>$sample]]];
        }
        $paths['/'.$path][$method]=$op;
    };
    $add('daily_verse','get','Versículo del día','Devuelve la lectura del calendario del servidor. El índice comienza en cero y vuelve al inicio al agotar la lista. No acepta parámetros.','Verse',
        ['reference'=>'Salmo 119:105','text'=>'Lámpara es a mis pies tu palabra, y lumbrera a mi camino.','index'=>0],
        run:true);
    $components=[];
    if ($internal) {
        require_once __DIR__.'/../php/includes/room_studio.php';
        require_once __DIR__.'/../php/includes/wisdom.php';
        $components['securitySchemes']=[
            'session'=>['type'=>'apiKey','in'=>'cookie','name'=>session_name(),'description'=>'Sesión del jugador, enviada por el navegador.'],
            'csrf'=>['type'=>'apiKey','in'=>'header','name'=>'X-CSRF-Token','description'=>'Protección de la sesión de mismo origen para esta operación.']
        ];
        $schemas['Error']=['type'=>'object','properties'=>['error'=>$string,'message'=>$string,'success'=>$bool]];
        $models=[
            'Progress'=>['progress'=>$map,'max_level'=>['type'=>['integer','string']]],
            'Journey'=>['currentLevel'=>$int,'avatar'=>$string,'loggedIn'=>$bool,'progress'=>$map],
            'Inventory'=>['wallet'=>$obj,'bag'=>$map,'items'=>$map,'pass'=>$obj,'products'=>$map,'revision'=>$int],
            'Achievement'=>['summary'=>$obj,'items'=>$list,'categories'=>$list,'inventory'=>$list,'books'=>$map],
            'Daily'=>['success'=>$bool,'server_date'=>$string,'can_claim_today'=>$bool,'can_claim_bonus'=>$bool,'wallet'=>$obj],
            'Ranking'=>['success'=>$bool,'players'=>$list,'clans'=>$list],
            'Profile'=>['success'=>$bool,'message'=>$string,'data'=>$map],
            'Room'=>['success'=>$bool,'room_code'=>$string,'message'=>$string],
            'Level'=>['questions'=>['type'=>'array','items'=>['type'=>'object','properties'=>[
                'pregunta'=>$string,'opciones'=>['type'=>'array','items'=>$string],
                'difficulty'=>['type'=>'string','enum'=>WISDOM_DIFFICULTIES],'is_wisdom_challenge'=>$bool]]],
                'index'=>$int,'lives'=>$int,'emptyHearts'=>$obj,'block'=>$obj],
            'RoomState'=>['room'=>$obj,'status'=>$string,'message'=>$string],
            'Reward'=>['success'=>$bool,'already_claimed'=>$bool,'points_earned'=>$int,'state'=>$obj,'message'=>$string]
        ];
        foreach ($models as $name=>$props) $schemas[$name]=['type'=>'object','properties'=>$props];
        $session=[401=>'Se requiere una sesión activa'];
        $denied=[403=>'Sesión, origen o protección CSRF no válidos'];
        $unavailable=[503=>'Servicio temporalmente no disponible'];
        $add('get_adventure_progress','get','Progreso de aventura','Niveles completados por la cuenta actual. El mapa contiene estrellas, puntuación y finalización por nivel. Puede estar vacío.','Progress',
            ['progress'=>['1'=>['stars'=>3,'score'=>80,'completed'=>true]],'max_level'=>2],'session',$session,run:true);
        $add('get_journey_progress','get','Mapa del Camino','Sin sesión devuelve el estado inicial. Con sesión incluye el avance y personaje propios. Ejecución reservada al juego.','Journey',
            ['loggedIn'=>false,'currentLevel'=>1,'progress'=>[],'avatar'=>'peregrino'],'public',[500=>'Error de lectura']);
        $add('progression','post','Inventario y Pase','Vista del saldo, ayudas y Pase de la sesión. Solo se documenta la acción view. Las compras y reclamaciones se excluyen del explorador.','Inventory',
            ['wallet'=>['points'=>0,'xp'=>0,'sabiduria'=>0],'bag'=>['hint'=>1],'pass'=>['xp'=>0]],'csrf',$denied+[409=>'Estado no disponible o cuerpo no válido'],
            ['action'=>$string+['enum'=>['view'],'description'=>'Consultar el inventario propio. Cuerpo inferior a 3.000 bytes.']],['action'=>'view'],true);
        $add('achievements','get','Logros y categorías','Evalúa logros del jugador al abrir el salón. Incluye categorías, inventario y libros. Esta lectura registra la visita.','Achievement',
            ['summary'=>['available'=>10,'obtained'=>0],'items'=>[],'categories'=>[],'inventory'=>[]],'session',$session+[422=>'No fue posible evaluar',500=>'Error al abrir el salón']);
        $add('check_daily_reward','get','Recompensas diarias','Estado propio del calendario semanal y próximo reinicio según la hora de Bogotá.','Daily',
            ['success'=>true,'can_claim_today'=>true,'can_claim_bonus'=>false],'session',$session+$unavailable);
        $add('claim_daily_reward','post','Recoger regalo','Entrega real de la cuenta actual. Revisar success incluso en HTTP 200. No usa cuerpo.','Reward',
            ['success'=>true,'already_claimed'=>false,'points_earned'=>5],'session',$session+[405=>'Se requiere POST']+$unavailable);
        $add('get_level_questions','post','Preguntas de campaña','Abre o retoma un intento real. El libro se determina por bloques de 30 niveles. Puede devolver una lista vacía, bloqueo o falta de vidas. Niveles sujetos al progreso de la cuenta.','Level',
            ['questions'=>[]],'csrf',$denied+[409=>'Intento inválido o nivel no disponible'],
            ['mode'=>$string+['enum'=>['aventura'],'description'=>'Modo de campaña'],'level'=>$int+['minimum'=>1,'maximum'=>1980,'description'=>'Nivel global desbloqueado']],['mode'=>'aventura','level'=>1]);
        $choice=fn($keys,$note)=>['type'=>'string','enum'=>$keys,'description'=>$note];
        $add('create_room','post','Crear partida de Sala','Crea una sesión de juego. El servidor valida disponibilidad, cupo y pertenencia al clan cuando corresponde. Puede devolver success falso con HTTP 200. Se documentan los filtros principales del formulario.','Room',
            ['success'=>true,'room_code'=>'ABC123'],'session',[],[
                'modo'=>$choice(array_keys(ROOM_MODES),'Modalidad'),
                'tematica'=>$choice(['completa',...array_keys(ROOM_BOOKS)],'Testamento'),
                'tipo_preguntas'=>$choice(['mixto',...array_keys(ROOM_CATEGORIES)],'Categoría'),
                'dificultad'=>$choice(array_keys(ROOM_GRADES),'Dificultad de Sala'),
                'num_preguntas'=>$int+['description'=>'Cantidad sujeta a las reglas vigentes y al banco disponible'],
                'max_jugadores'=>$int+['minimum'=>2,'maximum'=>10,'description'=>'Cupo sujeto a la modalidad']
            ],['modo'=>'duelo','tematica'=>'nuevo','tipo_preguntas'=>'historia','dificultad'=>'media','num_preguntas'=>10,'max_jugadores'=>2],false,true);
        $add('get_room_status','get','Estado de la partida','Usa la sala de la sesión. Sin sala activa puede responder con status error en HTTP 200. Incluye participantes y queda fuera del explorador.','RoomState',
            ['status'=>'error','message'=>'Usuario no autenticado o no está en una sala.'],'session');
        $add('get_ranking','get','Clasificación','Hasta diez jugadores y diez clanes. La ruta existente no exige sesión. Su respuesta contiene datos de terceros, por eso se excluye del explorador y del catálogo público.','Ranking',
            ['success'=>true,'players'=>[],'clans'=>[]]);
        $add('update_player_name','post','Nombre de jugador','Actualiza el nombre de la cuenta autenticada. El límite de esta operación es de 10 cambios por hora.','Profile',
            ['success'=>true,'message'=>'Tu nombre se ha actualizado.'],'csrf',$session+$denied+[400=>'Nombre inválido',405=>'Se requiere POST',429=>'Límite de cambios alcanzado'],
            ['name'=>$string+['minLength'=>2,'maxLength'=>50,'description'=>'Nombre visible del perfil']],['name'=>'Ejemplo']);
    }
    $components['schemas']=$schemas;
    return ['openapi'=>'3.1.0','info'=>['title'=>'CAMINO AL REINO API','version'=>'1.0.0',
        'description'=>'Contrato de rutas existentes. Versión documental independiente del juego. Los ejemplos son ilustrativos y los esquemas describen los campos principales.',
        'x-history'=>[['version'=>'1.0.0','change'=>'Primer contrato de operaciones seleccionadas.']],
        'x-limits'=>'No se declara una cuota general. Consulta las restricciones de cada operación y evita las consultas en bucle.'],
        'servers'=>[['url'=>$internal?'../api':'./api']],'paths'=>$paths,'components'=>$components];
}
