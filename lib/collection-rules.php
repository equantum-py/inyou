<?php
declare(strict_types=1);
// Rules stored in existing settings; manual memberships remain intact.
function inyouCollectionRules(PDO $pdo): array {
 $q=$pdo->query(inyouSettingsSql($pdo,"SELECT `key`,`value` FROM settings WHERE `key` LIKE 'collection_rule_%'"));
 $rules=[];
 foreach($q->fetchAll() as $row){if(preg_match('/^collection_rule_(\d+)$/',$row['key'],$m)){ $rule=json_decode($row['value'],true);if(is_array($rule))$rules[(int)$m[1]]=$rule;}}
 return $rules;
}
function inyouCollectionMatches(array $p,array $r): bool {
 if(($r['mode']??'manual')!=='automatic')return false;
 if(($r['type']??'')!==''&&$p['product_type']!==$r['type'])return false;
 if(($r['audience']??'')!==''&&$p['audience']!==$r['audience'])return false;
 if(($r['min']??0)>0&&(int)$p['base_price']<(int)$r['min'])return false;
 if(($r['max']??0)>0&&(int)$p['base_price']>(int)$r['max'])return false;
 if(!empty($r['featured'])&&empty($p['featured']))return false;
 return true;
}
function inyouMemberships(array $p,array $collections,array $manual,array $rules): array {
 $names=[];
 foreach($collections as $c){$id=(int)$c['id'];$r=$rules[$id]??[];if(($r['mode']??'manual')==='automatic'?inyouCollectionMatches($p,$r):in_array($id,$manual,true))$names[]=$c['name'];}
 return array_values(array_unique($names));
}
