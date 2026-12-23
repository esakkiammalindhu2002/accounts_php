<?php require '../includes/functions.php'; user(); require '../includes/header.php';
$bal=fn($id)=>q('SELECT COALESCE(SUM(debit-credit),0) FROM journal_lines WHERE account_id=?',[$id])->fetchColumn();
$cards=['Total income'=>-1*$bal(6),'Total expenses'=>$bal(7)+$bal(8),'Advances outstanding'=>$bal(3),'Loans outstanding'=>-1*$bal(5),'Cash balance'=>$bal(1),'Bank balance'=>$bal(2),'Supplier payments pending'=>-1*$bal(4),
'Projects'=>q('SELECT COUNT(*) FROM projects WHERE archived=0')->fetchColumn(),'Active projects'=>q("SELECT COUNT(*) FROM projects WHERE archived=0 AND status='Active'")->fetchColumn()];
echo '<h1 class="h3">Dashboard</h1><div class="row g-3 mb-4">';foreach($cards as $k=>$v)echo "<div class='col-6 col-md-3'><div class='card card-body'>$k<strong class='fs-4'>".e(str_contains($k,'rojects')?$v:money((int)round($v*100)))."</strong></div></div>";echo '</div>';
echo '<h2 class="h5">Monthly income and expense</h2>';
table(['Month','Income','Expense'],array_map(fn($r)=>array_map('e',$r),q("SELECT DATE_FORMAT(t.txn_date,'%Y-%m') m,SUM(IF(l.account_id=6,l.credit-l.debit,0)),SUM(IF(l.account_id IN(7,8),l.debit-l.credit,0)) FROM financial_transactions t JOIN journal_lines l ON l.transaction_id=t.id GROUP BY m ORDER BY m DESC LIMIT 12")->fetchAll()));
require '../includes/footer.php';
