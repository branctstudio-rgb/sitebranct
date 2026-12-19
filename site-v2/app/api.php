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
if(PREVIEW)reply(200);
if($service==='crm'&&!$contact)reply(200);
$token=getenv('BRANCT_SITE_LEAD_TOKEN');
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
