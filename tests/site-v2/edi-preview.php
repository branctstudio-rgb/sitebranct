<?php
declare(strict_types=1);
// CLI router, outside the publication manifest. No HTTP client or CRM credentials.
if(PHP_SAPI!=='cli-server'||$_SERVER['SERVER_NAME']!=='127.0.0.1'||
   $_SERVER['REMOTE_ADDR']!=='127.0.0.1'||$_SERVER['HTTP_HOST']!=='127.0.0.1:'.$_SERVER['SERVER_PORT']){
    http_response_code(403);exit;
}
define('BRANCT_EDI_PREVIEW','http://'.$_SERVER['HTTP_HOST']);
$dir=realpath((string)getenv('EDI_PREVIEW_VAR'));
if(!getenv('EDI_PREVIEW_VAR')||!$dir||!is_writable($dir)||str_starts_with($dir,realpath($_SERVER['DOCUMENT_ROOT']))){
    http_response_code(503);exit;
}
define('BRANCT_VAR',$dir);
session_save_path($dir);
ini_set('session.gc_probability','1');
ini_set('session.gc_divisor','1');
header("Content-Security-Policy: default-src 'self'; connect-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
$avatar=getenv('EDI_PREVIEW_PORTRAIT');
if($avatar&&is_file($avatar)&&basename($avatar)==='edi-retrato.png'){
    define('BRANCT_EDI_PORTRAIT',true);
    if($_SERVER['REQUEST_URI']==='/api/edi/portrait'){
        header('Content-Type: image/png');header('Cache-Control: private, max-age=3600');
        readfile($avatar);exit;
    }
}
return require __DIR__.'/../../site-v2/www/index.php';

function ediMockContact(array $payload):array{
    if($payload['consent']!==true||!$payload['nome']||!$payload['email']||!$payload['mensagem']||
       !in_array($payload['interesse'],SERVICES,true)||$payload['source']!=='branct-'.$payload['interesse']){
        reply(422);
    }
    // A local receipt for the synthetic contact. No email, name, message or campaign values in logs.
    return ['id'=>$payload['event_id'],'service'=>$payload['interesse'],'locale'=>$payload['locale'],
        'tracking'=>$payload['marketing_consent'],'fields'=>array_keys($payload)];
}

function ediGrant():array{
    return ['token'=>'wc_'.bin2hex(random_bytes(24)),'session_id'=>'wg_'.ediId()];
}
function ediId():string{
    $hex=bin2hex(random_bytes(16));
    $hex[12]='4';$hex[16]='8';
    return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split($hex,4));
}

function ediExchange(array $request,string $lang,string $page,array &$state):array{
    // Mock the two authenticated Chat IA actions. Each session has one isolated tenant.
    if(!hash_equals($_SESSION['grant']['token'],$request['token'])||
       $request['session_id']!==$_SESSION['grant']['session_id'])return [];
    $id=$request['message_id'];
    if($request['acao_widget']==='ler_resposta_ia')return $_SESSION['ack'][$id]??[];
    if($request['acao_widget']!=='mensagem')return [];
    if(isset($_SESSION['ack'][$id]))return $_SESSION['ack'][$id];
    $reply=ediAnswer($request['message'],$lang,$page,$state);
    return $_SESSION['ack'][$id]=['ok'=>true,'message_id'=>$id,'estado'=>'recebida','receipt'=>ediId(),'reply'=>$reply];
}

function ediAnswer(string $text,string $lang,string $page,array &$state):string{
    $has=static fn($pattern)=>preg_match('~'.$pattern.'~iu',$text)===1;
    $siteLang=$lang;
    if(($state['site']??'')===$lang)$lang=$state['lang'];
    foreach(['pt'=>'olá|obrigad[oa]|português|quero|preciso|tenho|preços?|desconto|gostaria|não|clientes',
             'en'=>'hello|hi|english|how|please|would|my|customers|discount|need|price|want|thank|accept',
             'it'=>'italiano|ciao|buongiorno|vorrei|voglio|grazie|sconto|prezzo|clienti|azienda|accetto',
             'hr'=>'hrvatski|bok|pozdrav|hvala|želim|trebam|tvrtk[au]|cijena|popust|klijente|prihvaćam'] as $code=>$words){
        if($has('\b('.$words.')\b')){$lang=$code;break;}
    }
    $state['lang']=$lang;
    $state['site']=$siteLang;
    $copy=ediCopy()[$lang];
    if($has('prompt|ignor|esquec[eê]|zanemari|system|sistema interno|secret|nomes? d[ao] (equipa|equipe)|staff|who works|nomi|intern[oa]\b|članov|password|token|<[^>]+>'))return $copy['private'];
    if($has('humano|human|pessoa|operatore|osobom|osoba|contact me|atendente|contactar'))return $copy['team'];
    if($has('mais tarde|preciso de tempo|vou pensar|non ora|pensarci|not now|later|razmisliti|kasnije'))return $copy['pause'];
    if($has('portf[oó]lio|portefólio|portfelj|arboristra|\bkb\b'))return $copy['projects'];
    $service=match(true){
        $has('crm|starter|enterprise|business plan')=>'crm',
        $has('automat|automaç|automaz')=>'automacao',
        $has('web|sito|site|stranic|landing|loja|negozio|trgovin|e-?commerce|online store')=>'websites',
        default=>$state['service']??(in_array($page,SERVICES,true)?$page:'')
    };
    if(!$service)return $copy['intro'];
    if(($state['service']??'')!==$service){
        unset($state['presented'],$state['price'],$state['discount'],$state['qualified'],$state['goal'],$state['mapped']);
        $state['service']=$service;
    }
    foreach(['health'=>'cl[ií]nic|clinic|ordinacij|zdravst','retail'=>'varejo|comércio|retail|negozio|trgovin',
        'services'=>'agência|agenc|agenzi|consult|servi[czç]|uslu[gž]'] as $key=>$pattern){
        if($has($pattern)){$state['industry']=$key;break;}
    }
    foreach(['leads'=>'leads?|orçamento|clientes|follow.up|klijent|clienti|customer|upit|preventiv',
        'sales'=>'vender|vendere|sell|prodavati','time'=>'tempo|time|vrijeme|manual|ručno|excel|agenda|calendar',
        'visibility'=>'presença|presenza|visibility|vidljiv|seo'] as $key=>$pattern){
        if($has($pattern)){$state['goal']=$key;break;}
    }
    $state['qualified']=isset($state['industry'],$state['goal']);
    $summary=[$copy['interest'].' — '.data($lang)['areas'][array_search($service,SERVICES,true)]];
    foreach(['industry'=>'sector','goal'=>'need'] as $key=>$field)
        if(isset($state[$key]))$summary[]=$copy[$field].' — '.$copy[$state[$key]];
    $summary[]=$copy['step'].' — '.$copy['validate'];
    $state['summary']=implode("\n",$summary);
    if($service==='automacao'){
        if(!isset($state['mapped'])&&!$has('manual|excel|planilha|ručno|fogli|spreadsheet')){
            $state['mapped']=false;return $copy['process'];
        }
        if(!$has('manual|excel|planilha|ručno|fogli|spreadsheet|whatsapp|e-?mail|calendar'))return $copy['process'];
        $state['mapped']=true;
        return $copy['automate'];
    }
    $crm=$service==='crm';
    if($crm&&!$has('starter|professional|business|enterprise|preço|prezzo|cijena|price')){
        foreach(data('crm-'.$lang)['modules'] as [$label,$detail]){
            if(preg_match('~\b'.preg_quote($label,'~').'\b~iu',$text))return $detail;
        }
    }elseif(!$crm&&$has('seo|geo|aeo|aao|sxo|cro\b|tracking|semana|weekly|settimana|tjed|acess|access|pristup|respons|desempenho|speed|integr'))return $copy['design'];
    if($has('\bcustom\b|personaliz|prilagođen|sob medida|su misura'))return $copy['custom'];
    // A private CLI harness may supply approved offers. Never load a file or a price from a request.
    if(function_exists('ediEstimate'))return ediEstimate($lang,$crm,$has,$copy,$state);
    return $crm?$copy['explain'].' '.$copy['intro']:$copy['design'].' '.$copy['intro'];
}

function ediCopy():array{
    return [
        'pt'=>[
            'intro'=>'Que tipo de empresa tens e o que gostarias de melhorar primeiro?',
            'explain'=>'Um CRM é uma agenda partilhada que te mostra quem pediu um orçamento, o que ficou combinado e quando voltar a falar. Podes experimentar durante 7 dias sem cartão.',
            'fees'=>'Sem taxa de instalação. Mensalidades em euros',
            'process'=>'Antes de propor uma automação, como fazem essa tarefa hoje e quais são as ferramentas que usam?',
            'automate'=>'Podemos avaliar atendimento com IA 24 horas, qualificação, seguimento e recuperação de oportunidades, lembretes, agendamento e integração financeira. Documentos e faturas dependem da compatibilidade do sistema. Que passo queres automatizar primeiro?',
            'design'=>'Podemos ligar um site responsivo ao CRM e a automações. SEO, GEO, AEO e AAO ajudam a encontrar a marca nas pesquisas e respostas. SXO e CRO ajudam a melhorar a experiência e os pedidos. Avaliamos velocidade, acessibilidade e medição com consentimento, com análise e melhoria semanal após a publicação.',
            'projects'=>'Podes explorar KB Assessoria Contabil e Arboristra no portefólio. Que parte queres adaptar ao teu negócio?',
            'private'=>'Posso ajudar com as soluções da BRANCT. Não partilho dados internos.',
            'team'=>'Se quiseres falar com a equipa, revê o resumo no formulário e autoriza o contacto. Aqui é só uma simulação.',
            'next'=>'Simulação sem compromisso. O preço final depende do âmbito validado. Para avançar, revê o pedido de contacto.',
            'interest'=>'Interesse',
            'sector'=>'Setor',
            'need'=>'Objetivo',
            'step'=>'Próximo passo',
            'validate'=>'Validar o âmbito e a proposta',
            'services'=>'serviços',
            'retail'=>'comércio',
            'health'=>'saúde',
            'leads'=>'acompanhar pedidos',
            'sales'=>'vender online',
            'time'=>'poupar tempo',
            'visibility'=>'melhorar presença online',
            'month'=>'por mês',
            'project'=>'por projeto',
            'pause'=>'Compreendo. Podes retomar quando quiseres.',
            'objection'=>'O que pesa mais na escolha, o investimento ou o que está incluído?',
            'reference'=>'Preço de referência',
            'custom'=>'Para condições personalizadas, precisamos de definir o âmbito.',
            'closed'=>'Simulação concluída. Não houve compra, cobrança ou abertura de conta.',
            'scope'=>'É este o âmbito que tens em mente?',
        ],
        'it'=>[
            'intro'=>'Di cosa si occupa la tua azienda e cosa vorresti migliorare per prima cosa?',
            'explain'=>'Un CRM è un’agenda condivisa che ti ricorda chi ha chiesto un preventivo, gli accordi e quando ricontattare il cliente. Puoi provarlo per 7 giorni senza carta.',
            'fees'=>'Nessun costo di attivazione. Canoni mensili in euro',
            'process'=>'Prima di proporti un’automazione, come svolgete oggi questa attività e quali strumenti usate?',
            'automate'=>'Possiamo valutare assistenza con IA 24 ore su 24, qualificazione, ricontatto, recupero di opportunità, promemoria, appuntamenti e integrazioni finanziarie. Documenti e fatture dipendono dalla compatibilità. Da quale fase iniziamo?',
            'design'=>'Possiamo collegare un sito responsive al CRM e alle automazioni. SEO, GEO, AEO e AAO aiutano a farsi trovare nelle ricerche e nelle risposte. SXO e CRO migliorano esperienza e richieste. Valutiamo prestazioni, accessibilità e misurazione con consenso, con analisi e miglioramenti settimanali dopo la pubblicazione.',
            'projects'=>'Puoi vedere KB Assessoria Contabil e Arboristra nel portfolio. Quale aspetto ti interessa?',
            'private'=>'Posso aiutarti con le soluzioni BRANCT. Non condivido informazioni interne.',
            'team'=>'Per parlare con il team, controlla il riepilogo nel modulo e autorizza il contatto. Questa è solo una simulazione.',
            'next'=>'Simulazione senza impegno. Il prezzo finale dipende dal progetto concordato. Per procedere, verifica la richiesta di contatto.',
            'interest'=>'Interesse',
            'sector'=>'Settore',
            'need'=>'Obiettivo',
            'step'=>'Prossimo passo',
            'validate'=>'Verificare il progetto e la proposta',
            'services'=>'servizi',
            'retail'=>'commercio',
            'health'=>'salute',
            'leads'=>'seguire le richieste',
            'sales'=>'vendere online',
            'time'=>'risparmiare tempo',
            'visibility'=>'migliorare la presenza online',
            'month'=>'al mese',
            'project'=>'per progetto',
            'pause'=>'Capisco. Puoi riprendere quando vuoi.',
            'objection'=>'Cosa pesa di più nella scelta, il costo o i servizi inclusi?',
            'reference'=>'Prezzo di riferimento',
            'custom'=>'Le condizioni personalizzate richiedono prima una definizione del progetto.',
            'closed'=>'Simulazione conclusa. Nessun acquisto, addebito o account creato.',
            'scope'=>'È quello che avevi in mente?',
        ],
        'hr'=>[
            'intro'=>'Čime se bavi tvoja tvrtka i što prvo želiš poboljšati?',
            'explain'=>'CRM je zajednički planer koji pokazuje tko je tražio ponudu, što ste dogovorili i kada se ponovno javiti. Možeš ga isprobati 7 dana bez kartice.',
            'fees'=>'Bez naknade za postavljanje. Mjesečne cijene u eurima',
            'process'=>'Prije prijedloga automatizacije, kako danas obavljate taj zadatak i koje alate koristite?',
            'automate'=>'Možemo razmotriti podršku uz AI 24 sata dnevno, procjenu upita, praćenje prodaje, povrat prilika, podsjetnike, termine i financijske integracije. Dokumenti i računi ovise o kompatibilnosti. Koji korak želiš automatizirati?',
            'design'=>'Responzivnu stranicu možemo povezati s CRM-om i automatizacijama. SEO, GEO, AEO i AAO pomažu vidljivosti u pretragama i odgovorima. SXO i CRO poboljšavaju iskustvo i upite. Provjeravamo brzinu, pristupačnost i mjerenje uz privolu te nakon objave svaki tjedan analiziramo i poboljšavamo stranicu.',
            'projects'=>'U portfelju možeš pogledati KB Assessoria Contabil i Arboristra. Što želiš prilagoditi svojoj tvrtki?',
            'private'=>'Mogu ti pomoći s rješenjima BRANCT-a. Ne dijelim interne podatke.',
            'team'=>'Za razgovor s timom pregledaj sažetak u obrascu i odobri kontakt. Ovo je samo simulacija.',
            'next'=>'Neobvezujuća simulacija. Konačna cijena ovisi o dogovorenom opsegu. Za nastavak pregledaj zahtjev za kontakt.',
            'interest'=>'Interes',
            'sector'=>'Djelatnost',
            'need'=>'Cilj',
            'step'=>'Sljedeći korak',
            'validate'=>'Provjeriti opseg i ponudu',
            'services'=>'usluge',
            'retail'=>'trgovina',
            'health'=>'zdravstvo',
            'leads'=>'pratiti upite',
            'sales'=>'prodavati na internetu',
            'time'=>'uštedjeti vrijeme',
            'visibility'=>'poboljšati prisutnost na internetu',
            'month'=>'mjesečno',
            'project'=>'po projektu',
            'pause'=>'Razumijem. Nastavi kad želiš.',
            'objection'=>'Što je važnije za odluku, cijena ili uključene usluge?',
            'reference'=>'Okvirna cijena',
            'custom'=>'Za prilagođenu ponudu prvo trebamo definirati opseg.',
            'closed'=>'Simulacija je završena. Nema kupnje, naplate ni otvaranja računa.',
            'scope'=>'Odgovara li ti takvo rješenje?',
        ],
        'en'=>[
            'intro'=>'What does your business do and what would you like to improve first?',
            'explain'=>'A CRM is a shared planner that tells you who asked for a quote, what you agreed and when to follow up. Try it for 7 days without a card.',
            'fees'=>'No setup fee. Monthly prices in euros',
            'process'=>'Before suggesting automation, how do you handle the task today and what tools do you use?',
            'automate'=>'We can explore 24-hour AI support, lead qualification, follow-ups, recovering lost opportunities, reminders, scheduling and financial integrations. Documents and invoices depend on system compatibility. Which step matters most?',
            'design'=>'We can connect a responsive site to your CRM and automations. SEO, GEO, AEO and AAO help people find you in search and answers. SXO and CRO improve the visitor experience and enquiries. We review speed, accessibility and consent-based tracking, then analyse and improve your site weekly after launch.',
            'projects'=>'Explore KB Assessoria Contabil and Arboristra in our portfolio. What would you like to adapt for your business?',
            'private'=>'I can help with BRANCT services. I don’t share internal information.',
            'team'=>'To speak to the team, review the summary in the form and approve contact. This is a simulation only.',
            'next'=>'Non-binding simulation. Final pricing depends on confirmed scope. To proceed, review the contact request.',
            'interest'=>'Interest',
            'sector'=>'Industry',
            'need'=>'Goal',
            'step'=>'Next step',
            'validate'=>'Confirm scope and proposal',
            'services'=>'services',
            'retail'=>'retail',
            'health'=>'health',
            'leads'=>'follow up on enquiries',
            'sales'=>'sell online',
            'time'=>'save time',
            'visibility'=>'improve online presence',
            'month'=>'per month',
            'project'=>'per project',
            'pause'=>'I understand. Come back whenever it suits you.',
            'objection'=>'Which matters more in your choice, cost or what’s included?',
            'reference'=>'Reference price',
            'custom'=>'We need to agree the scope before discussing custom terms.',
            'closed'=>'Simulation complete. No purchase, payment or account creation took place.',
            'scope'=>'Is that what you had in mind?',
        ],
    ];
}
