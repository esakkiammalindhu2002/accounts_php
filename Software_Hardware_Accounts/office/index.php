<?php require '../includes/functions.php'; user(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function(){
 $a=amount('amount');$d=day('expense_date');$m=pick(post('mode'),MODES);$pr=(int)post('project_id')?:null;
 q('INSERT INTO office_expenses(expense_date,category,paid_to,description,project_id,amount,mode,reference,created_by) VALUES(?,?,?,?,?,?,?,?,?)',[$d,pick(post('category'),OFFICE),need('paid_to'),post('description'),$pr,money($a),$m,post('reference'),user()['id']]);
 $id=db()->lastInsertId();q('UPDATE office_expenses SET voucher_no=? WHERE id=?',[sprintf('OFF-%06d',$id),$id]);
 journal($d,'office_expense',$id,$pr,7,cashAcc($m),$a);audit('add office expense',$id);});
 if(!$error){header('Location: index.php');exit;}}
require '../includes/header.php';echo '<h1 class="h3">Office expenses</h1>';
if(canWrite()){opened();field('expense_date','Date','date',true,date('Y-m-d'));select('category','Category',OFFICE);field('paid_to','Paid to','text',true);field('amount','Amount','number',true);select('mode','Mode',MODES);projectSelect();field('reference','Reference');field('description','Description');closed('Save expense');}
table(['Number','Date','Category','Paid to','Mode','Amount'],rows('SELECT voucher_no,expense_date,category,paid_to,COALESCE(mode,\'Advance\'),amount FROM office_expenses ORDER BY expense_date DESC,id DESC'));
require '../includes/footer.php';
