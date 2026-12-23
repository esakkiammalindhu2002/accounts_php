<?php
require __DIR__.'/../config/database.php';
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true,'cookie_secure'=>!empty($_SERVER['HTTPS'])]);
if(isset($_SESSION['seen']) && time()-$_SESSION['seen']>1800){$_SESSION=[];session_regenerate_id(true);}
$_SESSION['seen']=time(); $_SESSION['csrf']??=bin2hex(random_bytes(32));
const MODES=['Cash','UPI','Bank Transfer','Cheque'];
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function q($sql,$a=[]){$s=db()->prepare($sql);$s->execute($a);return $s;}
function get($k){$v=$_GET[$k]??'';return is_string($v)?trim($v):'';}
function post($k){$v=$_POST[$k]??'';return is_string($v)?trim($v):'';}
function need($k){$v=post($k);if($v==='')throw new InvalidArgumentException("Enter $k.");return $v;}
function day($k){$v=need($k);$d=DateTime::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new InvalidArgumentException('Invalid date.');return $v;}
function pick($v,$list){if(!in_array($v,$list,true))throw new InvalidArgumentException('Invalid choice.');return $v;}
// money is handled as integer paise, never floats
function paise($v){if(!preg_match('/^(\d{1,11})(?:\.(\d{1,2}))?$/',$v?:'0',$m))throw new InvalidArgumentException('Invalid amount.');return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');}
function money($p){return sprintf('%s%d.%02d',$p<0?'-':'',intdiv(abs($p),100),abs($p)%100);}
// re-read the account on each request, so deactivation and role changes apply at once
function user(){static $u;if($u)return $u;
 $r=empty($_SESSION['user'])?false:q('SELECT id,role FROM users WHERE id=? AND active=1',[$_SESSION['user']['id']])->fetch();
 if(!$r){unset($_SESSION['user']);header('Location: ../auth/login.php');exit;}return $u=$r;}
function canWrite(){return in_array(user()['role'],['admin','accountant'],true);}
function csrf(){return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function checkPost($write=true){if(!hash_equals($_SESSION['csrf'],post('csrf'))||($write&&!canWrite())){http_response_code(403);exit('Not allowed');}}
function audit($a,$id){q('INSERT INTO audit_logs(user_id,action,record_id) VALUES(?,?,?)',[user()['id'],$a,$id]);}
// balanced double entry: one debit, one credit
function journal($date,$source,$id,$project,$dr,$cr,$p){
 q('INSERT INTO financial_transactions(txn_date,source,source_id,project_id,created_by) VALUES(?,?,?,?,?)',[$date,$source,$id,$project,user()['id']]);
 $t=db()->lastInsertId();
 q('INSERT INTO journal_lines(transaction_id,account_id,debit,credit) VALUES(?,?,?,0),(?,?,0,?)',[$t,$dr,money($p),$t,$cr,money($p)]);}
function atomic(callable $f){db()->beginTransaction();try{$f();db()->commit();return '';}
 catch(Throwable $x){db()->rollBack();if($x instanceof InvalidArgumentException)return $x->getMessage();error_log($x);return 'Could not save. Check for a duplicate code or bill number.';}}
function projects(){return q('SELECT id,name FROM projects WHERE archived=0 ORDER BY name')->fetchAll();}
function field($n,$label,$type='text',$req=false,$val=''){echo "<div class='col-md-4'><label class='form-label'>$label<input class='form-control' name='$n' type='$type' value='".e($val)."'".($type==='number'?" step='0.01' min='0'":'').($req?' required':'')."></label></div>";}
function select($n,$label,$opts,$val=''){echo "<div class='col-md-4'><label class='form-label'>$label<select class='form-select' name='$n'>";foreach($opts as $k=>$o){$k=is_int($k)?$o:substr($k,1);echo "<option value='".e($k)."'".($k==$val?' selected':'').">".e($o)."</option>";}echo '</select></label></div>';}
function projectSelect($val=''){$o=['_'=>'General (no project)'];foreach(projects() as $p)$o['_'.$p['id']]=$p['name'];select('project_id','Project',$o,$val);}
function table($head,$rows){echo "<input class='form-control mb-2' placeholder='Search this list' oninput='for(const r of this.nextElementSibling.querySelectorAll(\"tbody tr\"))r.hidden=!r.textContent.toLowerCase().includes(this.value.toLowerCase())'><div class='table-responsive'><table class='table table-striped'><thead><tr>";foreach($head as $h)echo "<th>$h</th>";echo '</tr></thead><tbody>';foreach($rows as $r)echo '<tr><td>'.implode('</td><td>',$r).'</td></tr>';echo '</tbody></table></div>';}

const OFFICE=['Rent','Electricity','Internet','Salary','Office Supplies','Travel','Maintenance','Marketing','Other Expenses'];
function amount($k){$a=paise(post($k));if($a<=0)throw new InvalidArgumentException('Amount must be above zero.');return $a;}
function cashAcc($m){return $m==='Cash'?1:2;}
function billDue($b){return paise($b['total'])-paise(q('SELECT (SELECT COALESCE(SUM(amount),0) FROM expense_payments WHERE bill_id=?)+(SELECT COALESCE(SUM(amount),0) FROM advance_adjustments WHERE bill_id=?)',[$b['id'],$b['id']])->fetchColumn());}
function rows($sql,$a=[]){return array_map(fn($r)=>array_map('e',array_values($r)),q($sql,$a)->fetchAll());}
function opened(){echo '<form method="post" class="row g-2 mb-4">'.csrf();}
function closed($l){echo "<div><button class='btn btn-primary'>$l</button></div></form>";}
