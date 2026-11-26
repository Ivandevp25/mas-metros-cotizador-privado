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
$base=['firstName'=>'Prueba','lastName'=>'Local','email'=>'prueba@example.com','phone'=>'+573001234567','privacy'=>'1','service'=>'local','volume'=>10,'tier'=>'standard','originCity'=>'Bogotá','destinationCity'=>'Cali','originAddress'=>'Calle 100 #15-20','destinationAddress'=>'Carrera 7 #80-10','originNeighbourhood'=>'Chicó','destinationNeighbourhood'=>'Granada','originPropertyType'=>'house','destinationPropertyType'=>'house','originLift'=>'yes','insuredValue'=>0,'storageType'=>'private'];
function expect($ok,$label){if(!$ok)throw new Exception('FAIL: '.$label);echo "OK: $label\n";}
function submitQuote($q){global $plugin;$_POST=['quote'=>$q];try{$plugin->submit_quote();}catch(Response $r){return $r->body;}return null;}

// ---------- Modo solo captura (predeterminado) ----------
expect($plugin->capture_mode()===true,'el modo solo captura viene encendido por defecto');
$before=count($emails);$actions=[];
$r=submitQuote($base);
expect($r['success'] && $r['data']['calculation']===null && $r['data']['captureMode']===true,'el navegador no recibe ningún valor calculado');
$id=$r['data']['id'];$token=$r['data']['token'];
expect(preg_match('/^MM-\d{5}$/',$r['data']['ticket'])===1,'devuelve el número de cotización MM');
expect(get_post_meta($id,'_mm_capture_mode')==='1','marca la cotización como recibida en modo solo captura');
$calc=get_post_meta($id,'_mm_calculation');
expect(!empty($calc['captureMode']) && strpos($calc['referenceNote'],'no confiable')!==false && isset($calc['total']),'conserva el cálculo para el equipo marcado como referencia no confiable');
$hub=array_values(array_filter($actions,function($a){return ($a[0]??'')==='mmc_quote_created';}));
expect(count($hub)===1 && $hub[0][1]===$id && !empty($hub[0][3]['captureMode']),'sigue enviando la cotización completa a HubSpot con la marca de referencia');
$new=array_slice($emails,$before);
expect(count($new)===2,'envía confirmación al cliente y aviso comercial');
$customer=$new[0]['message'];$team=$new[1]['message'];
expect(strpos($customer,'Gracias por compartirnos tu información')!==false,'el correo del cliente usa el mensaje de gracias');
foreach(['Total estimado','Reserva estimada','Desglose estimado','Bodega seleccionada','Estado del pago','COP'] as $word) expect(strpos($customer,$word)===false,'el correo del cliente no muestra «'.$word.'»');
expect(strpos($customer,'Volumen estimado')!==false,'el correo del cliente conserva el volumen estimado');
expect(strpos($team,'Total estimado (referencia, no confiable)')!==false && strpos($team,'Modo del cotizador')!==false && strpos($team,'COP')!==false,'el correo comercial trae los valores marcados como referencia no confiable');
$_POST=['quote_id'=>$id,'token'=>$token,'intent'=>'reserve'];try{$plugin->update_intent();}catch(Response $x){expect(!$x->body['success'] && $x->body['code']===409,'rechaza solicitudes de reserva en modo solo captura');}
$_POST=['quote_id'=>$id,'token'=>$token,'intent'=>'advisor'];try{$plugin->update_intent();}catch(Response $x){expect($x->body['success'] && get_post_meta($id,'_mm_intent')==='advisor','el botón de asesor sigue registrando la solicitud');}

// ---------- Modo con precios (interruptor apagado) ----------
$options_store['mmc_options']=['capture_mode'=>'0'];
expect($plugin->capture_mode()===false,'el interruptor apagado vuelve al modo con precios');
$before=count($emails);
$r=submitQuote($base);
expect($r['success'] && is_array($r['data']['calculation']) && $r['data']['calculation']['total']>0,'con el modo apagado el navegador vuelve a recibir el cálculo');
$id2=$r['data']['id'];
expect(get_post_meta($id2,'_mm_capture_mode')==='','la cotización con precios no queda marcada como captura');
$new=array_slice($emails,$before);
expect(strpos($new[0]['message'],'Total estimado')!==false && strpos($new[1]['message'],'no confiable')===false,'los correos vuelven a su formato original');
echo "Todas las pruebas del modo solo captura fueron completadas.\n";
