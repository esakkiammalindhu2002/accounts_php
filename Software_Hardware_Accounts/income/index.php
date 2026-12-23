<?php require '../includes/functions.php'; user(); $error='';
$C=['Software Development','Hardware Development','Website Development','Mobile Application Development','IoT Projects','Robotics Projects','Training Fees','Workshop Fees','Maintenance Services','Other Income'];
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function()use($C){
 $a=paise(post('amount'));if($a<=0)throw new InvalidArgumentException('Amount must be above zero.');
 $d=day('income_date');$m=pick(post('mode'),MODES);$pr=(int)post('project_id')?:null;
 q('INSERT INTO incomes(income_date,customer,project_id,category,description,amount,mode,reference,created_by) VALUES(?,?,?,?,?,?,?,?,?)',[$d,need('customer'),$pr,pick(post('category'),$C),post('description'),money($a),$m,post('reference'),user()['id']]);
 $id=db()->lastInsertId();q('UPDATE incomes SET receipt_no=? WHERE id=?',[sprintf('RCP-%06d',$id),$id]);
 journal($d,'income',$id,$pr,$m==='Cash'?1:2,6,$a);audit('add income',$id);});
 if(!$error){header('Location: index.php');exit;}}
require '../includes/header.php';
if($r=q('SELECT * FROM incomes WHERE id=?',[(int)($_GET['id']??0)])->fetch()){echo '<h1 class="h3">Receipt '.e($r['receipt_no']).'</h1><dl>';foreach(['income_date'=>'Date','customer'=>'Received from','category'=>'Category','description'=>'Description','amount'=>'Amount (₹)','mode'=>'Mode','reference'=>'Reference'] as $k=>$l)echo "<dt>$l</dt><dd>".e($r[$k]).'</dd>';echo '</dl><button class="btn btn-secondary d-print-none" onclick="print()">Print receipt</button>';require '../includes/footer.php';exit;}
if(canWrite()){echo '<h1 class="h3">Add income</h1><form method="post" class="row g-2 mb-4">'.csrf();
 field('income_date','Date','date',true,date('Y-m-d'));field('customer','Customer','text',true);projectSelect();select('category','Category',$C);field('amount','Amount','number',true);select('mode','Payment mode',MODES);field('reference','Reference');field('description','Description');
 echo '<div><button class="btn btn-primary">Save income</button></div></form>';}
$from=get('from');$to=get('to');
echo '<form class="row g-2">';field('from','From','date',false,$from);field('to','To','date',false,$to);echo '<div><button class="btn btn-outline-primary mb-3">Filter</button></div></form>';
$rows=q('SELECT * FROM incomes WHERE income_date BETWEEN ? AND ? ORDER BY income_date DESC',[$from?:'1000-01-01',$to?:'9999-12-31'])->fetchAll();
table(['Receipt','Date','Customer','Category','Mode','Amount'],array_map(fn($r)=>["<a href='?id={$r['id']}'>".e($r['receipt_no']).'</a>',e($r['income_date']),e($r['customer']),e($r['category']),e($r['mode']),$r['amount']],$rows));
require '../includes/footer.php';
