<?php
require_once __DIR__ . '/../../config/app.php';
require_login();verify_csrf();
$body=json_decode((string)file_get_contents('php://input'),true)?:[];
$exam=trim((string)($body['exam_name']??''));$text=trim((string)($body['generated_text']??''));
if($exam===''||$text==='')json_response(['success'=>false,'message'=>'Exam and generated note are required.'],422);
$stmt=db()->prepare("INSERT INTO generated_notes(note_type,exam_name,generated_text,created_by) VALUES('RA',?,?,?)");
$stmt->execute([$exam,$text,(int)current_user()['id']]);
$activity=db()->prepare("INSERT INTO user_activity_logs(user_id,activity,details,ip_address) VALUES(?, 'Generated RA note', ?, ?)");
$activity->execute([(int)current_user()['id'],$exam,$_SERVER['REMOTE_ADDR']??null]);
json_response(['success'=>true,'message'=>'RA note saved.']);
