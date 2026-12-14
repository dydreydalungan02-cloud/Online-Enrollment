<?php
require __DIR__.'/../shared/academic.php';
$tests=[namefmt('jUaN')==='Juan',namefmt('  juan   cruz ')==='Juan Cruz',course('bsit')==='BSIT',course('Bachelor of Science in Information Technology')==='BSIT',course('Bachelor of Secondary Education')==='BSED',course('Bachelor of Science in Computer Science')==='BSCS',yearlevel('II-2')===2,yearlevel('5')===0,period('2026-2027','1st Sem')===true,period('2026-2028','1st Sem')===false,period('2026-2027','invalid')===false];foreach($tests as $i=>$v)echo ($v?'PASS':'FAIL').' '.($i+1).PHP_EOL;exit(in_array(false,$tests,true)?1:0);
