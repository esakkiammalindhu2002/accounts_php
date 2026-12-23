<?php require '../includes/functions.php'; user(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function(){
 $d=day('date');$m=pick(post('mode'),MODES);
 if(post('do')==='take'){$a=amount('amount');
  q('INSERT INTO loan_vouchers(lender,loan_date,amount,purpose,mode,created_by) VALUES(?,?,?,?,?,?)',[need('lender'),$d,money($a),post('purpose'),$m,user()['id']]);
  $id=db()->lastInsertId();q('UPDATE loan_vouchers SET loan_no=? WHERE id=?',[sprintf('LN-%06d',$id),$id]);
  journal($d,'loan',$id,null,cashAcc($m),5,$a);audit('add loan',$id);return;}
 $l=q('SELECT * FROM loan_vouchers WHERE id=? FOR UPDATE',[(int)post('loan_id')])->fetch();if(!$l)throw new InvalidArgumentException('Choose a loan.');
 $pr=paise(post('principal'));$in=paise(post('interest'));
 $left=paise($l['amount'])-paise(q('SELECT COALESCE(SUM(principal),0) FROM loan_repayments WHERE loan_id=?',[$l['id']])->fetchColumn());
 if($pr+$in<=0||$pr>$left)throw new InvalidArgumentException('Enter an amount. Principal cannot exceed '.money($left).'.');
 if($d<$l['loan_date'])throw new InvalidArgumentException('Date cannot be before the loan date.');
 q('INSERT INTO loan_repayments(loan_id,pay_date,principal,interest,mode) VALUES(?,?,?,?,?)',[$l['id'],$d,money($pr),money($in),$m]);$id=db()->lastInsertId();
 q('INSERT INTO financial_transactions(txn_date,source,source_id,created_by) VALUES(?,?,?,?)',[$d,'loan_repayment',$id,user()['id']]);$t=db()->lastInsertId();
 foreach([[5,$pr,0],[8,$in,0],[cashAcc($m),0,$pr+$in]] as [$acc,$dr,$cr])if($dr||$cr)q('INSERT INTO journal_lines(transaction_id,account_id,debit,credit) VALUES(?,?,?,?)',[$t,$acc,money($dr),money($cr)]);
 audit('repay loan',$id);});
 if(!$error){header('Location: index.php');exit;}}
require '../includes/header.php';echo '<h1 class="h3">Loan vouchers</h1>';
$list=q('SELECT l.*,l.amount-COALESCE((SELECT SUM(principal) FROM loan_repayments WHERE loan_id=l.id),0) bal FROM loan_vouchers l ORDER BY id DESC')->fetchAll();
if(canWrite()){echo '<h2 class="h5">New loan</h2>';opened();echo '<input type="hidden" name="do" value="take">';field('date','Date','date',true,date('Y-m-d'));field('lender','Lender','text',true);field('amount','Amount','number',true);select('mode','Received as',MODES);field('purpose','Purpose');closed('Save loan');
 $o=[];foreach($list as $l)if($l['bal']>0)$o['_'.$l['id']]=$l['loan_no'].' '.$l['lender'].' ('.$l['bal'].')';
 if($o){echo '<h2 class="h5">Repay</h2>';opened();select('loan_id','Loan',$o);field('date','Date','date',true,date('Y-m-d'));field('principal','Principal','number');field('interest','Interest','number');select('mode','Paid by',MODES);closed('Record repayment');}}
table(['Number','Date','Lender','Amount','Outstanding'],array_map(fn($l)=>array_map('e',[$l['loan_no'],$l['loan_date'],$l['lender'],$l['amount'],$l['bal']]),$list));
echo '<h2 class="h5">Repayments</h2>';table(['Date','Loan','Principal','Interest','Mode'],rows('SELECT r.pay_date,l.loan_no,r.principal,r.interest,r.mode FROM loan_repayments r JOIN loan_vouchers l ON l.id=r.loan_id ORDER BY r.id DESC'));
require '../includes/footer.php';
