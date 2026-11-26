<?php
define('ABSPATH',__DIR__);
$meta=[];$next=20010;$emails=[];$actions=[];$options_store=[];
function add_action(...$args){}
function do_action(...$args){global $actions;$actions[]=$args;}
function add_filter(...$args){}
function add_shortcode(...$args){}
function get_option($name,$default=[]){global $options_store;return array_key_exists($name,$options_store)?$options_store[$name]:$default;}
function update_option($name,$value,...$args){global $options_store;$options_store[$name]=$value;return true;}
function wp_parse_args($a,$b){return array_merge($b,$a);}
function remove_accents($s){return strtr($s,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N']);}
function number_format_i18n($v,$d=0){return number_format($v,$d,',','.');}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_email($v){return filter_var($v,FILTER_SANITIZE_EMAIL);}
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',strtolower($v));}
function esc_url_raw($v){return filter_var($v,FILTER_SANITIZE_URL);}
function wp_parse_url($v){return parse_url($v);}
function home_url($path='/'){return 'https://masmetros.test'.$path;}
function remove_query_arg($keys,$url){$parts=parse_url($url);parse_str($parts['query']??'',$query);foreach((array)$keys as $key)unset($query[$key]);$result=($parts['scheme']??'https').'://'.($parts['host']??'masmetros.test').($parts['path']??'/');return $query?$result.'?'.http_build_query($query):$result;}
function absint($v){return abs((int)$v);}
function wp_unslash($v){return $v;}
function is_email($v){return filter_var($v,FILTER_VALIDATE_EMAIL);}
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function wp_mail($to,$subject,$message,$headers=[]){global $emails;$emails[]=compact('to','subject','message','headers');return true;}
function check_ajax_referer(...$args){}
function wp_generate_password($length,...$args){return bin2hex(random_bytes($length/2));}
function wp_insert_post($post){global $next;return $next++;}
function is_wp_error($v){return false;}
function update_post_meta($id,$key,$value){global $meta;$meta[$id][$key]=$value;}
function get_post_meta($id,$key,$single=true){global $meta;return $meta[$id][$key]??'';}
function get_post_type($id){global $meta;return isset($meta[$id])?'mm_quote':null;}
class Response extends Exception{public $body;function __construct($b){$this->body=$b;}}
function wp_send_json_success($data){throw new Response(['success'=>true,'data'=>$data]);}
function wp_send_json_error($data,$code=400){throw new Response(['success'=>false,'data'=>$data,'code'=>$code]);}
require __DIR__.'/../mas-metros-cotizador.php';
$plugin=new Mas_Metros_Cotizador();
$sanitize=new ReflectionMethod($plugin,'sanitize_quote');$sanitize->setAccessible(true);
$calculate=new ReflectionMethod($plugin,'calculate');$calculate->setAccessible(true);
$normalize_whatsapp=new ReflectionMethod($plugin,'normalize_whatsapp');$normalize_whatsapp->setAccessible(true);
$base=['firstName'=>'Prueba','lastName'=>'Local','email'=>'prueba@example.com','phone'=>'+573001234567','privacy'=>'1','service'=>'local','volume'=>10,'tier'=>'standard','originCity'=>'Bogotá','destinationCity'=>'Cali','originAddress'=>'Calle 100 #15-20','destinationAddress'=>'Carrera 7 #80-10','originNeighbourhood'=>'Chicó','destinationNeighbourhood'=>'Granada','originPropertyType'=>'house','destinationPropertyType'=>'house','originLift'=>'yes','insuredValue'=>0,'storageType'=>'private'];
function expect($ok,$label){if(!$ok)throw new Exception('FAIL: '.$label);echo "OK: $label\n";}
function calcCase($override=[]){global $plugin,$base,$sanitize,$calculate;return $calculate->invoke($plugin,$sanitize->invoke($plugin,array_merge($base,$override)));}
expect($normalize_whatsapp->invoke($plugin,'+57 300 000 0000')==='573102585050','migra únicamente el número de prueba de WhatsApp');
expect($normalize_whatsapp->invoke($plugin,'573112236442')==='573112236442','conserva intactos los números legítimos de WhatsApp');
$options_store['mmc_options']=['whatsapp'=>'57-300-000-0000','custom'=>'se conserva','capture_mode'=>'0'];/* esta prueba cubre el modo con precios */$plugin->maybe_upgrade();
expect($options_store['mmc_options']['whatsapp']==='573102585050' && $options_store['mmc_options']['custom']==='se conserva','corrige el ajuste guardado sin alterar otras opciones');
$c=calcCase();echo json_encode($c).PHP_EOL;expect($c['total']==348300 && !$c['needsAdvisor'],'mudanza local tiene total y descuento');
$c=calcCase(['insuredValue'=>3000000]);expect(end($c['lines'])['amount']===35000.0,'seguro local aplica 0,7 % sobre el mínimo asegurable de 5 millones');
$c=calcCase(['service'=>'national','insuredValue'=>3000000]);expect(end($c['lines'])['amount']===50000.0,'seguro nacional aplica 1 % sobre el mínimo asegurable de 5 millones');
$c=calcCase(['service'=>'storage','insuredValue'=>3000000]);expect(end($c['lines'])['amount']===15000.0,'seguro de bodega aplica 0,3 % sobre el mínimo asegurable de 5 millones');
$c=calcCase(['volume'=>5]);expect($c['total']===348300.0 && false!==strpos($c['lines'][0]['name'],'cobro mínimo de 10 m³'),'mudanza local inferior a 10 m3 cobra el mínimo comercial');
$c=calcCase(['volume'=>39]);expect($c['vehicles']['count']===2 && $c['vehicles']['loads']===array(38.0,1.0),'39 m3 se distribuyen en dos vehículos sin superar 38 m3');
$c=calcCase(['service'=>'national','volume'=>77]);expect($c['vehicles']['count']===3 && $c['vehicles']['loads']===array(38.0,38.0,1.0),'77 m3 se distribuyen en tres vehículos sin superar 38 m3');
$c=calcCase(['service'=>'national']);expect(!$c['needsAdvisor'] && $c['total']>0,'ruta nacional cubierta');
$c=calcCase(['service'=>'international']);expect($c['needsAdvisor'] && $c['lines'][0]['amount']===null,'internacional sin tarifa no inventa total');
$c=calcCase(['volume'=>0]);expect($c['needsAdvisor'],'inventario sin volumen identificado');
$catalog=json_decode(file_get_contents(__DIR__.'/../data/storage-2026.json'),true);
foreach($catalog['products'] as $product){
  if(in_array((int)$product['volume'],array(1,2,4,5,6,8,9,45,55,75),true)) continue;
  $c=calcCase(['service'=>'storage','originCity'=>$product['city'],'volume'=>$product['volume'],'storageType'=>$product['shared']?'shared':'private']);
  expect(!$c['needsAdvisor'] && $c['storage']['monthly']===$product['monthly'] && $c['storage']['area']===$product['area'] && $c['storage']['firstMonth']===$product['monthly']-round($product['monthly']*.1),'bodega '.$product['city'].' '.$product['volume'].' compartida '.(int)$product['shared']);
}
$c=calcCase(['service'=>'storage','volume'=>2]);expect(!$c['needsAdvisor'] && $c['storage']['volume']===3,'bodega omite capacidades retiradas y ofrece la siguiente capacidad disponible');
$c=calcCase(['service'=>'storage','volume'=>10]);
expect($c['total']===306000.0 && $c['storage']['monthly']===340000 && $c['storage']['area']==4,'Bogotá 10m3: 306000 primer mes, 340000 siguientes, 4m2');
$c=calcCase(['service'=>'storage','volume'=>10,'extras'=>['parada'=>1]]);
expect($c['total']===468000.0 && $c['storage']['monthly']===340000,'adicional mantiene 10%, no se repite en mensualidad');
$c=calcCase(['service'=>'storage','originCity'=>'Sin cobertura']);expect($c['needsAdvisor'],'bodega sin cobertura');
$catalogue=new ReflectionMethod($plugin,'city_catalog');$catalogue->setAccessible(true);$cities=$catalogue->invoke($plugin);
expect(in_array('Bogotá',$cities['storage'],true) && in_array('Cali',$cities['storage'],true) && in_array('Carepa',$cities['routes'],true),'ciudades cubiertas por bodegas y zonas nacionales');
expect(count(array_unique(array_merge($cities['storage'],$cities['routes'])))===count(array_merge($cities['storage'],$cities['routes'])),'el selector no duplica ciudades entre grupos');
$_POST=['quote'=>array_merge($base,['originCity'=>'safasadfs'])];try{$plugin->submit_quote();}catch(Response $r){expect(!$r->body['success'] && $r->body['code']===422,'rechaza ciudad ficticia de origen');}
$_POST=['quote'=>array_merge($base,['destinationCity'=>'ABCDE'])];try{$plugin->submit_quote();}catch(Response $r){expect(!$r->body['success'] && $r->body['code']===422,'rechaza ciudad ficticia de destino');}
$_POST=['quote'=>array_merge($base,['service'=>'storage','originCity'=>'Cartagena'])];try{$plugin->submit_quote();}catch(Response $r){expect(!$r->body['success'] && $r->body['code']===422,'bodega solo en ciudad con tarifa de bodega');}
$_POST=['quote'=>array_merge($base,['originAddress'=>'1111'])];try{$plugin->submit_quote();}catch(Response $r){expect(!$r->body['success'] && $r->body['code']===422,'rechaza una dirección de origen evidentemente ficticia');}
$_POST=['quote'=>array_merge($base,['originNeighbourhood'=>'1'])];try{$plugin->submit_quote();}catch(Response $r){expect(!$r->body['success'] && $r->body['code']===422,'exige un barrio válido en el origen');}
$_POST=['quote'=>array_merge($base,['originPropertyType'=>'apartment','originUnit'=>'','originFloor'=>''])];try{$plugin->submit_quote();}catch(Response $r){expect(!$r->body['success'] && $r->body['code']===422,'si es apartamento exige número y piso');}
$_POST=['quote'=>array_merge($base,['service'=>'storage','originCity'=>'Bogotá','destinationCity'=>'','destinationAddress'=>'','destinationNeighbourhood'=>'','destinationPropertyType'=>'','volume'=>10,'storageType'=>'private'])];try{$plugin->submit_quote();}catch(Response $r){$storage_created=$r->body;}
expect($storage_created['success'] && $storage_created['data']['calculation']['storage']['volume']===10 && $storage_created['data']['calculation']['total']===306000.0,'solo bodega acepta origen sin destino y calcula la tarifa de almacenamiento');
$_COOKIE['hubspotutk']='hubspot-cookie-prueba';
$_POST=['quote'=>$base];try{$plugin->submit_quote();}catch(Response $r){$created=$r->body;}
expect($created['success'],'crear solicitud');
$id=$created['data']['id'];$token=$created['data']['token'];
expect(get_post_meta($id,'_mm_hubspot_context')['hutk']==='hubspot-cookie-prueba','conserva el contexto de atribución de HubSpot con la cotización');
$quote_actions=array_values(array_filter($actions,function($action){return ($action[0]??'')==='mmc_quote_created';}));
expect(count($quote_actions)>=1 && $quote_actions[count($quote_actions)-1][1]===$id,'publica el evento HubSpot cuando la cotización está completa');
expect(count($emails)===4,'envía confirmación al cliente y aviso comercial por cada cotización creada');
expect(get_post_meta($id,'_mm_quote_customer_notification_sent')!=='' && get_post_meta($id,'_mm_quote_sales_notification_sent')!=='','registra los avisos de cotización enviados');
expect(strpos($emails[2]['subject'],'Recibimos tu cotización')!==false && strpos($emails[3]['subject'],'Nueva cotización')!==false,'usa asuntos claros de confirmación y seguimiento');
expect(in_array('From: Más Metros <cotizar@masmetros.com.co>',$emails[2]['headers'],true) && in_array('Reply-To: cotizar@masmetros.com.co',$emails[2]['headers'],true),'incluye remitente y respuesta consistentes para el SMTP autenticado');
$_POST=['quote_id'=>$id,'token'=>'incorrecto','intent'=>'reserve'];try{$plugin->update_intent();}catch(Response $r){expect(!$r->body['success'] && $r->body['code']===403,'rechaza token incorrecto');}
$_POST=['quote_id'=>$id,'token'=>$token,'intent'=>'reserve'];try{$plugin->update_intent();}catch(Response $r){expect($r->body['success'],'guardar intención de reserva');}
expect(get_post_meta($id,'_mm_intent')==='reserve' && get_post_meta($id,'_mm_status')==='new','reserva prioritaria no equivale a pagada o cerrada');
$quote_count_before_advisor=count($meta);
$_POST['intent']='advisor';try{$plugin->update_intent();}catch(Response $r){}
expect(get_post_meta($id,'_mm_intent')==='reserve' && count($meta)===$quote_count_before_advisor,'pedir asesor no borra prioridad ni duplica cotización');
echo "Todas las pruebas completadas.\n";
