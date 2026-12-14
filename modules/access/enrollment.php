<?php
if (!defined('ABSPATH')) exit;
function forge_enrollment_courses(){ $out=[];foreach(NVS_Forge_Course_Access::courses() as $c){$id=absint($c['parent']??0);if($id&&get_post_status($id)==='publish')$out[$id]=$c;}return $out;}
