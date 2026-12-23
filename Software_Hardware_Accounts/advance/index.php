<?php require '../includes/functions.php'; user(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function(){
 $a=amount('amount');$d=day('date');
 if(post('do')==='give'){$m=pick(post('mode'),MODES);$pr=(int)post('project_id')?:null;
  q('INSERT INTO advance_vouchers(person,adv_date,project_id,purpose,amount,mode,created_by) VALUES(?,?,?,?,?,?,?)',[need('person'),$d,$pr,post('purpose'),money($a),$m,user()['id']]);
  $id=db()->lastInsertId();q('UPDATE advance_vouchers SET voucher_no=? WHERE id=?',[sprintf('ADV-%06d',$id),$id]);
  journal($d,'advance',$id,$pr,3,cashAcc($m),$a);audit('give advance',$id);return;}
 $v=q('SELECT * FROM advance_vouchers WHERE id=? FOR UPDATE',[(int)post('voucher_id')])->fetch();if(!$v)throw new InvalidArgumentException('Choose an advance.');
 $used=q('SELECT COALESCE(SUM(amount),0) FROM advance_adjustments WHERE voucher_id=?',[$v['id']])->fetchColumn();$left=paise($v['amount'])-paise($used);
 if($a>$left)throw new InvalidArgumentException('Only '.money($left).' is left on this advance.');
 if($d<$v['adv_date'])throw new InvalidArgumentException('Date cannot be before the advance date.');
 $how=pick(post('how'),['Supplier bill','Office expense','Returned']);$bill=$off=$m=null;$pr=$v['project_id'];
 if($how==='Supplier bill'){$b=q('SELECT * FROM expense_bills WHERE id=? FOR UPDATE',[(int)post('bill_id')])->fetch();
  if(!$b||$a>billDue($b))throw new InvalidArgumentException('Choose a bill; amount cannot exceed its pending amount.');
  if($d<$b['expense_date'])throw new InvalidArgumentException('Date cannot be before the bill date.');$bill=$b['id'];$pr=$b['project_id'];}
 if($how==='Office expense'){q('INSERT INTO office_expenses(expense_date,category,paid_to,project_id,amount,created_by) VALUES(?,?,?,?,?,?)',[$d,pick(post('category'),OFFICE),$v['person'],$pr,money($a),user()['id']]);
  $off=db()->lastInsertId();q('UPDATE office_expenses SET voucher_no=? WHERE id=?',[sprintf('OFF-%06d',$off),$off]);}
 if($how==='Returned')$m=pick(post('mode'),MODES);
 q('INSERT INTO advance_adjustments(voucher_id,adj_date,kind,bill_id,amount,mode,office_expense_id) VALUES(?,?,?,?,?,?,?)',[$v['id'],$d,$how==='Returned'?'Returned':'Expense',$bill,money($a),$m,$off]);
 $id=db()->lastInsertId();
 if($off)journal($d,'office_expense',$off,$pr,7,3,$a);else journal($d,'advance_adj',$id,$pr,$bill?4:cashAcc($m),3,$a);
 audit('adjust advance',$id);});
 if(!$error){header('Location: index.php');exit;}}
require '../includes/header.php';echo '<h1 class="h3">Advance vouchers</h1>';
$list=q('SELECT v.*,v.amount-COALESCE((SELECT SUM(amount) FROM advance_adjustments WHERE voucher_id=v.id),0) bal FROM advance_vouchers v ORDER BY id DESC')->fetchAll();
if(canWrite()){echo '<h2 class="h5">Give advance</h2>';opened();echo '<input type="hidden" name="do" value="give">';field('date','Date','date',true,date('Y-m-d'));field('person','Person / supplier','text',true);field('amount','Amount','number',true);select('mode','Mode',MODES);projectSelect();field('purpose','Purpose');closed('Save advance');
 $o=[];foreach($list as $v)if($v['bal']>0)$o['_'.$v['id']]=$v['voucher_no'].' '.$v['person'].' ('.$v['bal'].')';
 $bills=['_'=>'-'];foreach(q('SELECT * FROM expense_bills')->fetchAll() as $b)if(billDue($b)>0)$bills['_'.$b['id']]=$b['expense_no'].' '.$b['supplier'].' ('.money(billDue($b)).')';
 if($o){echo '<h2 class="h5">Settle advance</h2>';opened();select('voucher_id','Advance',$o);select('how','Settled by',['Supplier bill','Office expense','Returned']);field('date','Date','date',true,date('Y-m-d'));field('amount','Amount','number',true);select('bill_id','Bill (if supplier bill)',$bills);select('category','Category (if office expense)',OFFICE);select('mode','Mode (if returned)',MODES);closed('Settle');}}
table(['Number','Date','Person','Amount','Balance'],array_map(fn($v)=>array_map('e',[$v['voucher_no'],$v['adv_date'],$v['person'],$v['amount'],$v['bal']]),$list));
require '../includes/footer.php';
