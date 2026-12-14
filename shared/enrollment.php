<?php
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__.'/../conn.php';
$conn->set_charset('utf8mb4');
function q($sql,$types='',...$args){global $conn;$s=$conn->prepare($sql);if($types!=='')$s->bind_param($types,...$args);$s->execute();return $s;}
function rows($sql,$types='',...$args){return q($sql,$types,...$args)->get_result()->fetch_all(MYSQLI_ASSOC);}
function one($sql,$types='',...$args){return rows($sql,$types,...$args)[0]??null;}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function role($r){if(($_SESSION['logcheck']??0)!=1||($_SESSION['user_type']??'')!==$r||!isset($_SESSION['userID'])){http_response_code(403);exit('Access denied.');}}
function csrf(){return $_SESSION['portal_csrf']??=bin2hex(random_bytes(32));}
function check_csrf(){if(!is_string($_POST['csrf']??null)||!hash_equals(csrf(),$_POST['csrf'])){http_response_code(403);exit('Invalid request token.');}}
function student(){role('student');$s=one('SELECT * FROM studenttbl WHERE accountID=?','s',(string)$_SESSION['userID']);if(!$s)exit('Student profile missing. Contact the registrar.');return $s;}
require_once __DIR__.'/academic.php';
function available($s,$ay,$sem){$c=course($s['course']);$y=yearlevel($s['yearlvl']);$cl=$s['classification'];return rows("SELECT DISTINCT t.ID,t.subjectcode,t.subjecttitle,t.numofunits,t.description FROM enrollment_curriculum c JOIN subjecttbl t ON t.ID=c.subject_id WHERE c.course=? AND UPPER(TRIM(t.course_con)) IN (?,?) AND c.academic_year=? AND c.semester=? AND (? <> 'REGULAR' OR c.year_level=?) AND (? <> 'ALS' OR c.als_allowed=1) ORDER BY t.subjectcode",'ssssssis',$c,$c,coursefull($c),$ay,$sem,$cl,$y,$cl);}
function page($title,$r){echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).'</title><link rel="stylesheet" href="../shared/portal.css"><header><strong>NumberOne University</strong><nav>';if($r==='student')echo '<a href="studentindex.php">Dashboard</a><a href="enroll.php">Enrollment</a><a href="studentprofile.php">Profile</a><a href="enrollment_details.php">Records</a>';else echo '<a href="index.php">Applications</a><a href="setup.php">Academic setup</a>';echo '<a href="../student/includes/logout.php">Sign out</a></nav></header><main><h1>'.h($title).'</h1>';}
function endpage(){echo '</main></html>';}
function token(){echo '<input type="hidden" name="csrf" value="'.h(csrf()).'">';}
function details($a){echo '<section class="card"><dl>';foreach(['student_number'=>'Student number','full_name'=>'Full name','course'=>'Course','year_level'=>'Year level','classification'=>'Classification','academic_year'=>'Academic year','semester'=>'Semester','total_units'=>'Total units','submitted_at'=>'Submitted','status'=>'Status','remarks'=>'Remarks','processed_at'=>'Processed'] as $k=>$v)echo '<div><dt>'.h($v).'</dt><dd>'.h($k==='classification'?classificationlabel($a[$k]):($a[$k]??'—')).'</dd></div>';echo '</dl></section><section class="card"><h2>Selected subjects</h2><table><tr><th>Code</th><th>Subject</th><th>Description</th><th>Units</th></tr>';foreach(rows('SELECT * FROM enrollment_items WHERE application_id=?','i',$a['id']) as $i)echo '<tr><td>'.h($i['code']).'</td><td>'.h($i['title']).'</td><td>'.h($i['description']??'Not recorded').'</td><td>'.h($i['units']).'</td></tr>';echo '</table></section>';}

function assigned_subjects($s,$ay,$sem){
 $records=rows('SELECT subject_id,classification,course,year_level FROM student_subject_assignments WHERE student_id=? AND academic_year=? AND semester=?','iss',$s['ID'],$ay,$sem);
 if(!$records)return [];
 $eligible=available($s,$ay,$sem);$map=array_column($eligible,null,'ID');$out=[];
 foreach($records as $r){if($r['classification']!==$s['classification']||$r['course']!==course($s['course'])||(int)$r['year_level']!==yearlevel($s['yearlvl'])||!isset($map[$r['subject_id']]))return []; $out[]=$map[$r['subject_id']];}
 if($s['classification']==='REGULAR'&&count($out)!==count($eligible))return [];
 return $out;
}
