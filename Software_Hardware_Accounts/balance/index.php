<?php require '../includes/functions.php'; user(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function(){
 $acc=pick(post('account'),['Cash','Bank'])==='Cash'?1:2;$a=amount('amount');
 journal(day('date'),'opening',$acc,null,$acc,9,$a);audit('opening balance',$acc);});
 if(!$error){header('Location: index.php');exit;}}
require '../includes/header.php';echo '<h1 class="h3">Balance</h1>';
table(['Account','Type','Debit','Credit','Debit minus credit'],rows('SELECT a.name,a.type,COALESCE(SUM(l.debit),0),COALESCE(SUM(l.credit),0),COALESCE(SUM(l.debit-l.credit),0) FROM accounts a LEFT JOIN journal_lines l ON l.account_id=a.id GROUP BY a.id,a.name,a.type ORDER BY a.id'));
if(canWrite()){echo '<h2 class="h5">Opening balance (once each for Cash and Bank)</h2>';opened();select('account','Account',['Cash','Bank']);field('date','As on','date',true,date('Y-m-d'));field('amount','Amount','number',true);closed('Save opening balance');}
require '../includes/footer.php';
