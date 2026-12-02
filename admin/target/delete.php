<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$activeMenu = 'target';
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: POST');http_response_code(405);exit('Method Not Allowed');}
$t=$_POST['csrf_token']??null;if(!is_string($t)||empty($_SESSION['csrf_token'])||!hash_equals($_SESSION['csrf_token'],$t)){http_response_code(403);exit('Forbidden');}
$id=filter_input(INPUT_POST,'id_target',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);if(!$id){http_response_code(400);exit('ID target tidak valid.');}
try{$pdo->beginTransaction();$s=$pdo->prepare('SELECT id_target FROM target_hafalan WHERE id_target=? FOR UPDATE');$s->execute([$id]);if(!$s->fetchColumn()){$pdo->rollBack();http_response_code(404);exit('Target tidak ditemukan.');}
$s=$pdo->prepare('SELECT id_target FROM setoran_tahfidz WHERE id_target=? LIMIT 1 FOR UPDATE');$s->execute([$id]);if($s->fetchColumn()){$pdo->rollBack();http_response_code(409);exit('Target masih memiliki riwayat setoran.');}
$s=$pdo->prepare('DELETE FROM target_hafalan WHERE id_target=?');$s->execute([$id]);if($s->rowCount()!==1)throw new RuntimeException('Unexpected delete count');$pdo->commit();$_SESSION['target_flash']='Target berhasil dihapus.';header('Location: index.php',true,303);exit;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();error_log($ex->getMessage());if($ex instanceof PDOException&&(int)($ex->errorInfo[1]??0)===1451){http_response_code(409);exit('Target masih memiliki relasi.');}http_response_code(500);exit('Target gagal dihapus.');}
