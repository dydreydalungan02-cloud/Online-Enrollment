<?php
function namefmt($s){$s=trim(preg_replace('/\s+/u',' ',$s));return function_exists('mb_convert_case')?mb_convert_case($s,MB_CASE_TITLE,'UTF-8'):ucwords(strtolower($s)," -'");}
function fullname($s){return namefmt($s['fname'].' '.$s['minitial'].' '.$s['lname']);}
function course($s){$s=strtoupper(trim(preg_replace('/\s+/',' ',$s)));return ['BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY'=>'BSIT','BACHELOR OF SECONDARY EDUCATION'=>'BSED','BACHELOR OF SCIENCE IN COMPUTER SCIENCE'=>'BSCS'][$s]??$s;}
function yearlevel($s){$a=explode('-',strtoupper(trim($s)))[0];return ['I'=>1,'II'=>2,'III'=>3,'IV'=>4,'1'=>1,'2'=>2,'3'=>3,'4'=>4][$a]??0;}
function period($ay,$sem){return preg_match('/^\d{4}-\d{4}$/D',$ay)&&((int)substr($ay,5)==(int)substr($ay,0,4)+1)&&in_array($sem,['1st Sem','2nd Sem','Summer'],true);}

function validname($s,$optional=false){$s=trim($s);return ($optional&&$s==='')||preg_match("/^[\p{L}\p{M}]+(?:[ .’'\-][\p{L}\p{M}]+)*\.?$/uD",$s)===1;}
function mobilefmt($s){$s=preg_replace('/[\s()-]+/','',trim($s));if(preg_match('/^(?:\+63|63)9[0-9]{9}$/D',$s))$s='0'.substr($s,-10);return $s;}
function validmobile($s){return preg_match('/^09[0-9]{9}$/D',mobilefmt($s))===1;}
function knowncourse($s){return in_array(course($s),['BSIT','BSCS','BSED'],true);}
function classificationlabel($s){return ['REGULAR'=>'Regular','IRREGULAR'=>'Irregular','ALS'=>'ALS'][strtoupper((string)$s)]??'Unassigned';}

function coursefull($s){return ['BSIT'=>'BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY','BSCS'=>'BACHELOR OF SCIENCE IN COMPUTER SCIENCE','BSED'=>'BACHELOR OF SECONDARY EDUCATION'][course($s)]??course($s);}
