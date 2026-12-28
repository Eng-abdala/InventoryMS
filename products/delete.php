<?php
include '../includes/auth_check.php'; include '../config/db.php';
if($_SERVER['REQUEST_METHOD']==='POST'){$id=(int)($_POST['id']??0);$q=mysqli_prepare($conn,"DELETE FROM products WHERE id=?");mysqli_stmt_bind_param($q,'i',$id);mysqli_stmt_execute($q);} header('Location: index.php'); exit;
