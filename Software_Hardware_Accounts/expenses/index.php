<?php require '../includes/functions.php'; user(); $error='';
$C=['Electronic Components','Sensors','ESP32 and Arduino Boards','PCB Materials','Motors','Batteries','Wires and Connectors','Robotics Materials','Tools and Equipment','Hosting','Domain','Software Subscriptions','Cloud Services','Development Tools','Office Supplies','Rent','Electricity','Internet','Salary','Travel','Transport','Maintenance','Marketing','Other Expenses'];
$id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function()use($C,$id){
 if($id){ // payment
  $b=q('SELECT * FROM expense_bills WHERE id=? FOR UPDATE',[$id])->fetch();if(!$b)throw new InvalidArgumentException('Bill not found.');
  $paid=q('SELECT amount FROM expense_payments WHERE bill_id=? FOR UPDATE',[$id])->fetchAll(PDO::FETCH_COLUMN);
  $due=billDue($b);$a=paise(post('amount'));$d=day('pay_date');$m=pick(post('mode'),MODES);
  if($d<$b['expense_date'])throw new InvalidArgumentException('Payment date cannot be before the bill date.');
  if($a<=0||$a>$due)throw new InvalidArgumentException('Payment must be above zero and no more than '.money($due).'.');
  q('INSERT INTO expense_payments(bill_id,pay_date,amount,mode,reference,created_by) VALUES(?,?,?,?,?,?)',[$id,$d,money($a),$m,post('reference'),user()['id']]);
  $pid=db()->lastInsertId();journal($d,'payment',$pid,$b['project_id'],4,$m==='Cash'?1:2,$a);audit('pay bill',$id);return;}
 $items=[];$sub=0;
 foreach((array)($_POST['material']??[]) as $i=>$name){$name=trim((string)$name);if($name==='')continue;
  $qty=(string)($_POST['qty'][$i]??'');if(!preg_match('/^(\d{1,5})(?:\.(\d{1,3}))?$/',$qty,$x))throw new InvalidArgumentException('Invalid quantity.');
  $milli=(int)$x[1]*1000+(int)str_pad($x[2]??'',3,'0');$rate=paise((string)($_POST['rate'][$i]??''));
  if($milli<=0||$rate>9999999999)throw new InvalidArgumentException('Check quantity and rate.');
  $amt=intdiv($milli*$rate+500,1000);$sub+=$amt;$items[]=[$name,$qty,trim((string)($_POST['unit'][$i]??'')),money($rate),money($amt)];}
 $disc=paise(post('discount'));$ch=paise(post('charges'));$total=$sub-$disc+$ch;
 if(!$items||$disc>$sub||$total<=0)throw new InvalidArgumentException('Add items and check the discount.');
 $d=day('expense_date');$pr=(int)post('project_id')?:null;
 q('INSERT INTO expense_bills(supplier,supplier_phone,bill_no,expense_date,project_id,category,subtotal,discount,charges,total,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[need('supplier'),post('phone'),need('bill_no'),$d,$pr,pick(post('category'),$C),money($sub),money($disc),money($ch),money($total),user()['id']]);
 $b=db()->lastInsertId();q('UPDATE expense_bills SET expense_no=? WHERE id=?',[sprintf('EXP-%06d',$b),$b]);
 foreach($items as $it)q('INSERT INTO expense_items(bill_id,material,quantity,unit,rate,amount) VALUES(?,?,?,?,?,?)',[$b,...$it]);
 journal($d,'bill',$b,$pr,7,4,$total);audit('add bill',$b);});
 if(!$error){header('Location: index.php'.($id?"?id=$id":''));exit;}}
require '../includes/header.php';
if($id&&($b=q('SELECT * FROM expense_bills WHERE id=?',[$id])->fetch())){
 $pays=q('SELECT pay_date,mode,reference,amount FROM expense_payments WHERE bill_id=?',[$id])->fetchAll();$paid=array_sum(array_map(fn($p)=>paise($p['amount']),$pays));$due=billDue($b);$paid=paise($b['total'])-$due;
 echo '<h1 class="h3">'.e($b['expense_no'].' '.$b['supplier']).'</h1><p>Total '.$b['total'].'. Pending '.money($due).'. '.($due==0?'Paid':($paid?'Partially paid':'Unpaid')).'.</p>';
 table(['Material','Qty','Unit','Rate','Amount'],array_map(fn($r)=>array_map('e',$r),q('SELECT material,quantity,unit,rate,amount FROM expense_items WHERE bill_id=?',[$id])->fetchAll()));
 echo '<h2 class="h5">Payments</h2>';table(['Date','Mode','Reference','Amount'],array_map(fn($r)=>array_map('e',$r),$pays));
 if($due&&canWrite()){echo '<form method="post" class="row g-2">'.csrf();field('pay_date','Date','date',true,date('Y-m-d'));field('amount','Amount','number',true);select('mode','Mode',MODES);field('reference','Reference');echo '<div><button class="btn btn-primary">Record payment</button></div></form>';}
}else{
 if(canWrite()){echo '<h1 class="h3">Add supplier bill</h1><form method="post" class="row g-2 mb-4">'.csrf();
  field('supplier','Supplier','text',true);field('phone','Phone');field('bill_no','Bill number','text',true);field('expense_date','Date','date',true,date('Y-m-d'));projectSelect();select('category','Category',$C);
  echo '<div id="items"><div class="row g-2 mb-1 item"><div class="col-5"><input class="form-control" name="material[]" placeholder="Material" required></div><div class="col-2"><input class="form-control" name="qty[]" placeholder="Qty" required></div><div class="col-2"><input class="form-control" name="unit[]" placeholder="Unit"></div><div class="col-3"><input class="form-control" name="rate[]" placeholder="Rate" required></div></div></div><div><button type="button" class="btn btn-sm btn-outline-secondary" onclick="const c=document.querySelector(\'.item\').cloneNode(true);c.querySelectorAll(\'input\').forEach(i=>i.value=\'\');document.getElementById(\'items\').append(c)">Add item</button></div>';
  field('discount','Discount','number');field('charges','Additional charges','number');echo '<div><button class="btn btn-primary">Save bill</button></div></form>';}
 $rows=q('SELECT b.*,b.total-COALESCE((SELECT SUM(amount) FROM expense_payments WHERE bill_id=b.id),0)-COALESCE((SELECT SUM(amount) FROM advance_adjustments WHERE bill_id=b.id),0) due FROM expense_bills b ORDER BY expense_date DESC')->fetchAll();
 table(['Number','Date','Supplier','Category','Total','Pending'],array_map(fn($r)=>["<a href='?id={$r['id']}'>".e($r['expense_no']).'</a>',e($r['expense_date']),e($r['supplier']),e($r['category']),$r['total'],$r['due']],$rows));}
require '../includes/footer.php';
