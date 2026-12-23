<?php require '../includes/functions.php'; user(); $error='';
$F=['code','name','type','client_name','client_email','client_phone','client_address','start_date','end_date','budget','status','description'];
$id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function()use($F,$id){
 if($id&&post('archive')){q('UPDATE projects SET archived=1 WHERE id=?',[$id]);audit('archive project',$id);return;}
 need('code');need('name');need('client_name');pick(post('type'),['Software','Hardware']);pick(post('status'),['Planned','Active','On Hold','Completed','Cancelled']);
 $start=post('start_date')?day('start_date'):'';$end=post('end_date')?day('end_date'):'';
 if($start&&$end&&$end<$start)throw new InvalidArgumentException('Expected completion cannot be before the start date.');
 $v=array_map(fn($f)=>post($f)?:null,$F);$v[9]=money(paise(post('budget')));
 if($id){q('UPDATE projects SET '.implode('=?,',$F).'=? WHERE id=?',[...$v,$id]);}else{q('INSERT INTO projects('.implode(',',$F).') VALUES('.str_repeat('?,',11).'?)',$v);}
 audit('save project',$id?:db()->lastInsertId());});
 if(!$error){header('Location: index.php');exit;}}
$p=$id?q('SELECT * FROM projects WHERE id=? AND archived=0',[$id])->fetch():[];
if($p===false){http_response_code(404);exit('Project not found');}
require '../includes/header.php';
if(canWrite()){echo '<h1 class="h3">'.($id?'Edit':'Add').' project</h1><form method="post" class="row g-2 mb-4">'.csrf();
 foreach([['code','Code'],['name','Name'],['client_name','Client'],['client_email','Email','email'],['client_phone','Phone'],['client_address','Address'],['start_date','Start date','date'],['end_date','Expected completion','date'],['budget','Budget','number'],['description','Description']] as $f)field($f[0],$f[1],$f[2]??'text',in_array($f[0],['code','name','client_name']),$p[$f[0]]??'');
 select('type','Type',['Software','Hardware'],$p['type']??'');select('status','Status',['Planned','Active','On Hold','Completed','Cancelled'],$p['status']??'');
 echo '<div><button class="btn btn-primary">Save project</button>';if($id)echo ' <button class="btn btn-outline-danger" name="archive" value="1" onclick="return confirm(\'Archive this project?\')">Archive</button>';echo '</div></form>';}
$rows=q("SELECT p.*,COALESCE(SUM(IF(l.account_id=6,l.credit,0)),0) inc,COALESCE(SUM(IF(l.account_id=7,l.debit,0)),0) exp FROM projects p LEFT JOIN financial_transactions t ON t.project_id=p.id LEFT JOIN journal_lines l ON l.transaction_id=t.id WHERE p.archived=0 GROUP BY p.id,p.code,p.name,p.type,p.client_name,p.client_email,p.client_phone,p.client_address,p.start_date,p.end_date,p.budget,p.status,p.description,p.archived")->fetchAll();
table(['Code','Name','Type','Status','Budget','Income','Expense','Estimated margin'],array_map(fn($r)=>["<a href='?id={$r['id']}'>".e($r['code']).'</a>',e($r['name']),e($r['type']),e($r['status']),$r['budget'],$r['inc'],$r['exp'],money((int)round(($r['inc']-$r['exp'])*100))],$rows));
require '../includes/footer.php';
