<?php
require __DIR__.'/bootstrap.php';
requireAuth();
if(!canManageCatalog()){http_response_code(403);exit('No autorizado.');}
$error='';$sections=[];$collections=[];
try{
 $pdo=db();
 $collections=$pdo->query('SELECT id,name FROM collections WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
 $q=$pdo->prepare(inyouSettingsSql($pdo,'SELECT `value` FROM settings WHERE `key`=?'));$q->execute(['home_sections']);
 $raw=$q->fetchColumn();$sections=$raw===false?[['title'=>'Novedades','collection'=>0,'limit'=>5,'enabled'=>true,'order'=>10]]:(json_decode($raw,true)??[]);
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!validCsrf())throw new RuntimeException('La sesión venció.');
  $rows=$_POST['sections']??[];if(!is_array($rows)||count($rows)>20)throw new RuntimeException('Máximo 20 secciones.');
  $valid=array_map('intval',array_column($collections,'id'));$next=[];
  foreach($rows as $row){
   if(!is_array($row)||isset($row['remove']))continue;
   $title=trim((string)($row['title']??''));$collection=filter_var($row['collection']??null,FILTER_VALIDATE_INT);$limit=filter_var($row['limit']??null,FILTER_VALIDATE_INT);$order=filter_var($row['order']??null,FILTER_VALIDATE_INT);
   if($title===''||mb_strlen($title)>80||$collection===false||($collection!==0&&!in_array($collection,$valid,true))||$limit===false||$limit<1||$limit>24||$order===false||$order<0||$order>9999)throw new RuntimeException('Revisá título, colección, cantidad y orden.');
   $next[]=['title'=>$title,'collection'=>$collection,'limit'=>$limit,'enabled'=>isset($row['enabled']),'order'=>$order];
  }
  usort($next,static fn($a,$b)=>$a['order']<=>$b['order']);
  $q=$pdo->prepare(inyouSettingsSql($pdo,'INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)'));$q->execute(['home_sections',json_encode($next,JSON_UNESCAPED_UNICODE)]);
  auditLog($pdo,'home.update','settings',null);header('Location: /admin/home-sections.php?saved=1',true,303);exit;
 }
}catch(Throwable $e){$error=$e instanceof PDOException?'No se pudo acceder a la configuración.':$e->getMessage();}
function homeRow(array $s,$i,array $collections):void{ ?>
<div class="home-row"><label>Título<input name="sections[<?=$i?>][title]" maxlength="80" required value="<?=h($s['title'])?>"></label><label>Colección<select name="sections[<?=$i?>][collection]"><option value="0">Todos los productos</option><?php foreach($collections as $c):?><option value="<?=(int)$c['id']?>" <?=(int)$s['collection']===(int)$c['id']?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?><?php if($s['collection']&&!in_array((int)$s['collection'],array_map('intval',array_column($collections,'id')),true)):?><option selected value="<?=(int)$s['collection']?>">Colección inactiva (reemplazar)</option><?php endif;?></select></label><label>Cantidad<input type="number" min="1" max="24" required name="sections[<?=$i?>][limit]" value="<?=(int)$s['limit']?>"></label><label>Orden<input type="number" min="0" max="9999" required name="sections[<?=$i?>][order]" value="<?=(int)$s['order']?>"></label><label><input type="checkbox" name="sections[<?=$i?>][enabled]" <?=!empty($s['enabled'])?'checked':''?>> Visible</label><button type="button" class="remove-row">Quitar</button></div>
<?php } ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Página de inicio · InYou</title><link rel="stylesheet" href="/admin/style.css"><style>.home-wrap{max-width:1100px;margin:auto}.home-row{display:grid;grid-template-columns:2fr 2fr 1fr 1fr auto auto;gap:12px;align-items:end;padding:16px;background:white;border:1px solid #e5e2dd;border-radius:10px;margin:12px 0}.home-row label{display:grid;gap:6px;font-size:13px}.home-row input:not([type=checkbox]),.home-row select{width:100%;min-width:0;padding:10px;border:1px solid #ccc;border-radius:6px}.home-wrap button{padding:10px 15px;border:1px solid #ccc;border-radius:6px;cursor:pointer}.save-home{background:#202321;color:white}.home-actions{display:flex;gap:12px;margin:18px 0}@media(max-width:800px){.home-row{grid-template-columns:1fr 1fr}}</style></head><body class="dashboard"><?php adminSidebar('home-sections');?><main class="content"><div class="home-wrap"><h1>Página de inicio</h1><p>Configurá las secciones de productos. Los banners y categorías conservan su ubicación.</p><?php if($error):?><p role="alert"><?=h($error)?></p><?php endif;?><?php if(isset($_GET['saved'])):?><p>Configuración guardada.</p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><div id="homeRows"><?php foreach($sections as $i=>$s)homeRow($s,$i,$collections);?></div><div class="home-actions"><button type="button" id="addRow">Agregar sección</button><button class="save-home">Guardar cambios</button><a href="/" target="_blank" rel="noopener">Ver tienda</a></div></form><template id="rowTemplate"><?php homeRow(['title'=>'','collection'=>0,'limit'=>5,'enabled'=>true,'order'=>10],'NEW',$collections);?></template></div></main><script>let next=<?=count($sections)?>;const rows=document.getElementById('homeRows');document.getElementById('addRow').onclick=()=>{if(rows.children.length>=20)return;const t=document.getElementById('rowTemplate');rows.insertAdjacentHTML('beforeend',t.innerHTML.replaceAll('[NEW]','['+next+++']'));};rows.addEventListener('click',e=>{if(e.target.classList.contains('remove-row'))e.target.closest('.home-row').remove()});</script></body></html>