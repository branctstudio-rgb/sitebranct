<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
function reply(int $status,bool $duplicate=false):never{
    http_response_code($status);
    echo jsonText(['success'=>$status===200,'preview'=>PREVIEW,'duplicate'=>$duplicate]);exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: POST');reply(405);}
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')reply(415);
if(($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin')reply(403);
$input=file_get_contents('php://input',false,null,0,16385);
if(strlen($input)>16384)reply(413);
$raw=json_decode($input,true,12);
if($path==='/api/edi')ediChat(is_array($raw)?$raw:[]);
if(!is_array($raw)||($raw['consent']??null)!==true||!empty($raw['website_url']))reply(422);
function field(array $input,string $name,int $limit,int $min=0):string{
    $value=$input[$name]??'';
    if(!is_string($value)||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value))reply(422);
    $value=trim($value);
    $len=preg_match_all('/./us',$value);
    if($len===false||$len>$limit||$len<$min)reply(422);
    return $value;
}
$event=field($raw,'event_id',36);
$service=field($raw,'service',20);
$intent=field($raw,'intent',20);
if(!in_array($intent,['','contact'],true))reply(422);
$contact=$intent==='contact';
$lang=field($raw,'locale',2);
$name=field($raw,'name',100,2);
$email=field($raw,'email',254,3);
$company=field($raw,'company',100);
$task=$service==='automacao'&&!$contact?field($raw,'process',2):'';
$message=field($raw,'message',1800,($contact||($service==='automacao'&&$task===''))?5:0);
if($service==='websites'){
    $type=field($raw,'project_type',20);
    $types=['site'=>'Website','shop'=>'Loja online','landing'=>'Landing page',''=>'Websites Premium'];
    if(!isset($types[$type]))reply(422);
    $message=$types[$type].($message!==''?"\n".$message:'');
}
if(!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D',$event)
   ||!isset(LANGS[$lang])||!in_array($service,SERVICES,true)||!filter_var($email,FILTER_VALIDATE_EMAIL)
   ||preg_match('/[\r\n]/',$name.$company.$email))reply(422);
if($task!==''){
    $flows=data($lang)['automation']['flows'];
    if(!preg_match('/^[0-9]+$/D',$task)||!isset($flows[$task]))reply(422);
    $message=$flows[$task][0].($message!==''?"\n".$message:'');
}
$attr=[];
if(($raw['tracking']??false)===true&&is_array($raw['source']??null)){
    foreach(['utm_source','utm_medium','utm_campaign','utm_content','utm_term','utm_id','gclid','fbclid','ref'] as $key){
        $value=field($raw['source'],$key,200);
        if($value!=='')$attr[$key]=$value;
    }
}
$payload=$attr+['nome'=>$name,'email'=>$email,'empresa'=>$company,'interesse'=>$service,
 'source'=>'branct-'.$service,'mensagem'=>$message,'event_id'=>$event,'locale'=>TAGS[$lang],
 'consent'=>true,'marketing_consent'=>($raw['tracking']??false)===true];
if(PREVIEW&&(!defined('BRANCT_EDI_PREVIEW')||!$contact))reply(200);
if($service==='crm'&&!$contact)reply(200);
$token=PREVIEW?false:getenv('BRANCT_SITE_LEAD_TOKEN');
$folder=defined('BRANCT_VAR')?BRANCT_VAR:ROOT.'/var';
if(!is_dir($folder)||!is_writable($folder))reply(503);
if(!$token){
    $saltPath=$folder.'/contact.key';
    $handle=@fopen($saltPath,'c+');
    if(!$handle||!flock($handle,LOCK_EX))reply(503);
    $salt=stream_get_contents($handle);
    if($salt===''){
        $salt=bin2hex(random_bytes(32));
        if(fwrite($handle,$salt)!==64||!fflush($handle))reply(503);
    }
    fclose($handle);
    if(strlen($salt)!==64)reply(503);
}
$secret=$token?:$salt;
$peer=hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'',$secret);
$fp=@fopen($folder.'/'.substr($peer,0,3).'.json','c+');
if(!$fp||!flock($fp,LOCK_EX))reply(503);
$now=time();
$records=array_filter(json_decode(stream_get_contents($fp),true)?:[],fn($r)=>$r['at']>$now-600);
$key=hash_hmac('sha256',jsonText([$service,$name,$email,$company,$message]),$secret);
if(!empty($records[$key]['ok']))reply(200,true);
$count=0;
foreach($records as $record)if($record['peer']===$peer)$count+=$record['attempts'];
if($count>=10){header('Retry-After: 600');reply(429);}
$records[$key]=['peer'=>$peer,'at'=>$now,'attempts'=>($records[$key]['attempts']??0)+1,'ok'=>false];
function saveAttempts($fp,$records){
    rewind($fp);
    $encoded=jsonText($records);
    if(!ftruncate($fp,0)||fwrite($fp,$encoded)!==strlen($encoded)||!fflush($fp))reply(503);
}
saveAttempts($fp,$records);
if(PREVIEW){
    // The preview exercises the existing payload and lock. No external delivery.
    $records[$key]['contact']=ediMockContact($payload);
    $records[$key]['ok']=true;
    saveAttempts($fp,$records);
    reply(200);
}
if(!$token){
    $subject='BRANCT | '.$service.' | '.TAGS[$lang];
    $text=implode("\n",[$name,$email,$company,$message,'',$event,jsonText($attr)]);
    $headers=['From'=>'BRANCT <contacto@branct.com>','Reply-To'=>$email,
              'Content-Type'=>'text/plain; charset=UTF-8','Content-Transfer-Encoding'=>'base64'];
    if(!function_exists('mail')||!@mail('contacto@branct.com',$subject,chunk_split(base64_encode($text)),$headers))reply(503);
    $records[$key]['ok']=true;
    saveAttempts($fp,$records);
    reply(200);
}
if(!function_exists('curl_init'))reply(503);
$request=curl_init('https://n8n.branct.com/webhook/site-lead');
curl_setopt_array($request,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>jsonText($payload+['token'=>$token]),
 CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_TIMEOUT=>12,CURLOPT_CONNECTTIMEOUT=>4,
 CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false]);
$result=curl_exec($request);
$code=curl_getinfo($request,CURLINFO_RESPONSE_CODE);
if(!is_string($result)||$code<200||$code>=300||(json_decode($result,true)['success']??null)!==true)reply(502);
$records[$key]['ok']=true;
saveAttempts($fp,$records);
reply(200);

// Public deployment is off. Only the isolated preview router provides a Chat IA transport.
function ediResult(int $code,array $value):never{
    http_response_code($code);
    echo jsonText($value);
    exit;
}
function ediChat(array $body):never{
    $reject=static fn(int $code)=>ediResult($code,['ok'=>false,'accepted'=>false]);
    if(!PREVIEW||!defined('BRANCT_EDI_PREVIEW')||!function_exists('ediExchange')||
       ($_SERVER['HTTP_ORIGIN']??'')!==BRANCT_EDI_PREVIEW||($_SERVER['HTTP_X_BRANCT_CHAT']??'')!=='1')$reject(403);
    $op=$body['acao_widget']??'';
    $lang=$body['lang']??'';
    $page=$body['page']??'';
    $id=$body['message_id']??'';
    $uuid='/^[\da-f]{8}-(?:[\da-f]{4}-){3}[\da-f]{12}$/D';
    if(array_diff(array_keys($body),['acao_widget','lang','page','message_id','consent','message','revision'])||
       !in_array($op,['abrir','autorizar','apagar','mensagem','ler_resposta_ia'],true)||
       !is_string($lang)||!isset(LANGS[$lang])||!is_string($page)||
       !preg_match('~^(?:home|websites|crm|automacao|privacy|(?:portfolio|blog)(?:/[\w-]{1,140})?)$~D',$page))$reject(422);
    if(in_array($op,['mensagem','ler_resposta_ia'],true)&&(!is_string($id)||!preg_match($uuid,$id)))$reject(422);
    $text=$body['message']??'';
    if($op==='mensagem'&&(($body['consent']??null)!==true||!is_string($text)||trim($text)===''||
       preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$text)||preg_match_all('/./us',$text)>600))$reject(422);
    $empty=['ok'=>true,'history'=>[],'revision'=>'','ttl'=>0];
    session_name('branct_edi_preview_'.$_SERVER['SERVER_PORT']);
    if($op==='autorizar'&&($body['consent']??null)!==true)$reject(422);
    if(!isset($_COOKIE[session_name()])&&$op!=='autorizar'){
        if($op==='mensagem')$reject(409);
        ediResult(200,$empty);
    }
    if(!session_start(['use_only_cookies'=>1,'use_strict_mode'=>1,'cookie_httponly'=>1,
        'cookie_samesite'=>'Strict','cookie_path'=>'/api/edi','gc_maxlifetime'=>1800]))$reject(503);
    $now=time();
    if($op==='apagar'&&$_SESSION&&($body['revision']??null)!==$_SESSION['revision'])$reject(409);
    if($op==='apagar'||($_SESSION&&($_SESSION['expires']??0)<=$now)){
        $_SESSION=[];
        session_destroy();
        setcookie(session_name(),'', ['expires'=>1,'path'=>'/api/edi','httponly'=>true,'samesite'=>'Strict']);
        if($op==='mensagem')$reject(409);
        ediResult(200,$empty);
    }
    if(!$_SESSION){
        if($op==='mensagem')$reject(409);
        if($op!=='autorizar')ediResult(200,$empty);
        if(($body['revision']??null)!=='')$reject(409);
        session_regenerate_id(true);
        $_SESSION=['expires'=>$now+1800,'turns'=>[],'revision'=>bin2hex(random_bytes(16)),'attempts'=>[],
                   'grant'=>ediGrant(),'context'=>[]];
    }
    $session=&$_SESSION;
    $session['attempts']=array_values(array_filter($session['attempts'],fn($t)=>$t>$now-60));
    if(count($session['attempts'])>=40){header('Retry-After: 60');$reject(429);}
    $session['attempts'][]=$now;
    $result=[];
    $prior=is_string($id)?($session['turns'][$id]??null):null;
    if($op==='mensagem'||$op==='ler_resposta_ia'){
        $write=$op==='mensagem';
        if($prior&&$write&&$prior['message']!==$text)$reject(409);
        if(!$prior){
            $pending=$session['pending']??null;
            if($write){
                if($pending||$session['revision']!==($body['revision']??null))$reject(409);
                if(count($session['turns'])>=60)$reject(429);
                $pending=$session['pending']=['message_id'=>$id,'message'=>$text];
            }
            if(!$pending||$pending['message_id']!==$id)ediResult(200,['ok'=>false,'estado'=>'pendente']);
            $before=$session['context'];
            // Browser input never selects an upstream, a tenant, a grant or a commercial action.
            $request=$session['grant']+['acao_widget'=>$op,'message_id'=>$id];
            if($write)$request['message']=$text;
            $ack=ediExchange($request,$lang,$page,$session['context']);
            if(($write?($ack['ok']??false)!==true:($ack['estado']??'')!=='recebida')||
               ($ack['message_id']??null)!==$id||!is_string($ack['receipt']??null)||!preg_match($uuid,$ack['receipt'])||
               !is_string($ack['reply']??null)||!trim($ack['reply'])||preg_match_all('/./us',$ack['reply'])>1600)
               ediResult(503,['ok'=>false,'estado'=>'pendente']);
            $prior=$session['turns'][$id]=$pending+['receipt'=>$ack['receipt'],'reply'=>$ack['reply'],
                'lang'=>$session['context']['lang']??$lang,
                'new_interest'=>($before['service']??'')!==($session['context']['service']??''),
                'qualified_now'=>empty($before['qualified'])&&!empty($session['context']['qualified'])];
            $session['revision']=$ack['receipt'];
            $session['expires']=$now+1800;
            unset($session['pending']);
        }
        $result=['message_id'=>$id,'estado'=>'recebida','receipt'=>$prior['receipt'],
                 'new_interest'=>$prior['new_interest'],'qualified_now'=>$prior['qualified_now']];
    }
    $context=$session['context'];
    ediResult(200,$result+['ok'=>true,'history'=>array_values($session['turns']),
        'revision'=>$session['revision'],'service'=>$context['service']??'',
        'pending'=>$session['pending']['message_id']??null,
        'summary'=>$context['summary']??'','ttl'=>max(0,$session['expires']-$now)]);
}
