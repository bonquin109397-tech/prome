<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../services/DocumentAnalyzer.php';
require_login();verify_csrf();
$body=json_decode((string)file_get_contents('php://input'),true)?:[];
$practiceId=(int)($body['practice_id']??0);$examId=(int)($body['exam_id']??0);$document=(string)($body['document']??'');
if($practiceId<1||$examId<1)json_response(['success'=>false,'message'=>'Practice and exam are required.'],422);
try{
 db()->beginTransaction();
 $s=db()->prepare("SELECT COALESCE(MAX(version_number),0)+1 FROM client_practice_versions WHERE practice_id=?");$s->execute([$practiceId]);$number=(int)$s->fetchColumn();
 $s=db()->prepare("INSERT INTO client_practice_versions(practice_id,version_number,original_document,analysis_status,verification_status,created_by) VALUES(?,?,?,?, 'NOT_VERIFIED',?)");
 $s->execute([$practiceId,$number,$document,'ANALYZING',(int)current_user()['id']]);$versionId=(int)db()->lastInsertId();
 $analysis=(new DocumentAnalyzer())->analyze($document);
 $insert=db()->prepare("INSERT INTO exam_rules(practice_id,exam_id,version_id,category,description,source_text,rule_status,verification_status,active) VALUES(?,?,?,?,?,?,?, 'NEEDS_REVIEW',0)");
 foreach($analysis['rules'] as$r)$insert->execute([$practiceId,$examId,$versionId,$r['category'],$r['description'],$r['source_text'],$r['rule_status']]);
 db()->prepare("UPDATE client_practice_versions SET analysis_status='NEEDS_REVIEW' WHERE id=?")->execute([$versionId]);
 db()->prepare("INSERT INTO analysis_logs(version_id,status,provider,extracted_count) VALUES(?, 'NEEDS_REVIEW','CONSERVATIVE_PATTERN_ENGINE',?)")->execute([$versionId,$analysis['extracted_count']]);
 db()->commit();
 json_response(['success'=>true,'message'=>'Document analyzed. Extracted rules require review.','count'=>$analysis['extracted_count'],'version_id'=>$versionId]);
}catch(Throwable $e){
 if(db()->inTransaction())db()->rollBack();log_error('Document analysis failed',['error'=>$e->getMessage()]);
 json_response(['success'=>false,'message'=>'Analysis failed. The original document was not activated.'],500);
}
