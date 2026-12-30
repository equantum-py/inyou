<?php

declare(strict_types=1);
require_once dirname(__DIR__,2).'/lib/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

try{
    $pdo=inyouDb();
    $rows=$pdo->query(inyouSettingsSql($pdo, "SELECT `key`,`value` FROM settings WHERE `key` IN ('whatsapp_phone','whatsapp_enabled','store_ready','currency','home_sections')"))->fetchAll(PDO::FETCH_KEY_PAIR);
    $sections=json_decode($rows['home_sections']??'null',true);
    if(is_array($sections)){
      $names=$pdo->query('SELECT id,name FROM collections WHERE is_active=1')->fetchAll(PDO::FETCH_KEY_PAIR);
      $sections=array_values(array_filter($sections,static fn($s)=>!empty($s['enabled'])&&((int)$s['collection']===0||isset($names[$s['collection']]))));
      foreach($sections as &$s){$s['collectionName']=(int)$s['collection']===0?'':$names[$s['collection']];}unset($s);
    }
    echo json_encode([
        'homeSections'=>$sections,
        'whatsappPhone'=>(string)($rows['whatsapp_phone']??''),
        'whatsappEnabled'=>(string)($rows['whatsapp_enabled']??'0')==='1',
        'currency'=>(string)($rows['currency']??'PYG'),
        'storeReady'=>(string)($rows['store_ready']??'0')==='1',
    ],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}catch(Throwable $e){
    error_log('InYou public config: '.$e->getMessage());
    http_response_code(503);
    echo json_encode(['whatsappPhone'=>'','whatsappEnabled'=>false,'currency'=>'PYG','storeReady'=>false]);
}
