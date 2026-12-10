<?php
$dir=getenv('LINGO_DATA')?:'/var/lib/anylingo';
$file=$dir.'/progress.json';
function load_state($file){
  $d=is_file($file)?json_decode(file_get_contents($file),true):null;
  if(!is_array($d))$d=[];
  if(empty($d['users'])||!is_array($d['users']))$d['users']=['You'];
  if(!isset($d['progress'])||!is_array($d['progress']))$d['progress']=[];
  return $d;
}
function fail($msg,$code=500){
  http_response_code($code);header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['error'=>$msg]);exit;
}
function save_state($dir,$file,$d){
  if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))fail('data directory not writable');
  $tmp=$file.'.'.getmypid().'.tmp';
  if(file_put_contents($tmp,json_encode($d,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE))===false)fail('data file not writable');
  if(!rename($tmp,$file)){@unlink($tmp);fail('data file not writable');}
}
function emit($d){
  $d['progress']=(object)$d['progress'];
  echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$a=isset($_GET['a'])?(string)$_GET['a']:'state';
if($_SERVER['REQUEST_METHOD']==='GET'){emit(load_state($file));exit;}
$raw=file_get_contents('php://input');
if(strlen($raw)>1000000)fail('payload too large',413);
$b=json_decode($raw,true);if(!is_array($b))$b=[];
$d=load_state($file);
if($a==='users'){
  $n=isset($b['name'])?trim((string)$b['name']):'';
  $n=function_exists('mb_substr')?mb_substr($n,0,40):substr($n,0,40);
  if($n&&!in_array($n,$d['users'],true)){$d['users'][]=$n;$d['progress'][$n]=$d['progress'][$n]??[];save_state($dir,$file,$d);}
  emit($d);exit;
}
if($a==='delete_user'){
  $n=isset($b['name'])?trim((string)$b['name']):'';
  $n=function_exists('mb_substr')?mb_substr($n,0,40):substr($n,0,40);
  $d['users']=array_values(array_filter($d['users'],fn($u)=>$u!==$n));
  unset($d['progress'][$n]);
  if(empty($d['users'])){$d['users']=['You'];$d['progress']=is_array($d['progress'])?$d['progress']:[];}
  save_state($dir,$file,$d);
  emit($d);exit;
}
if($a==='progress'){
  $n=isset($b['user'])?trim((string)$b['user']):'';
  $c=isset($b['course'])?trim((string)$b['course']):'';
  $s=isset($b['state'])&&is_array($b['state'])?$b['state']:null;
  $n=function_exists('mb_substr')?mb_substr($n,0,40):substr($n,0,40);
  $c=function_exists('mb_substr')?mb_substr($c,0,120):substr($c,0,120);
  if(!$n||!$c||$s===null)fail('invalid payload',400);
  if(!in_array($n,$d['users'],true))$d['users'][]=$n;
  $d['progress'][$n]=$d['progress'][$n]??[];
  $d['progress'][$n][$c]=$s;
  save_state($dir,$file,$d);
  echo json_encode(['ok'=>true]);exit;
}
fail('unknown action',400);
