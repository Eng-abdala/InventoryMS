<?php
include '../includes/auth_check.php';
include '../config/db.php';
$from=$_GET['from']??'';$to=$_GET['to']??'';
$validDate=static function($value){if(!is_string($value))return false;$date=DateTime::createFromFormat('!Y-m-d',$value);return $date&&$date->format('Y-m-d')===$value;};
if(!$validDate($from)||!$validDate($to)||$from>$to){http_response_code(400);exit('Choose a valid date range.');}
$q=mysqli_prepare($conn,"SELECT s.id,s.sale_date,s.customer_name,u.username,s.total_amount,COALESCE(SUM((d.unit_price-d.unit_cost)*d.quantity),0) profit,s.amount_paid,s.balance_due,s.payment_status FROM sales s LEFT JOIN users u ON u.id=s.user_id LEFT JOIN sale_details d ON d.sale_id=s.id WHERE DATE(s.sale_date) BETWEEN ? AND ? GROUP BY s.id ORDER BY s.sale_date DESC");
mysqli_stmt_bind_param($q,'ss',$from,$to);mysqli_stmt_execute($q);$rows=mysqli_stmt_get_result($q);
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="inventory-sales-'.$from.'-to-'.$to.'.csv"');
$out=fopen('php://output','w');fputcsv($out,['Sale ID','Date','Customer','Staff','Revenue','Gross profit','Amount received','Balance due','Payment status']);
while($row=mysqli_fetch_assoc($rows)){$customer=$row['customer_name']?:'Walk-in';if(preg_match('/^[=+\-@\t\r]/',$customer))$customer="'".$customer;fputcsv($out,[$row['id'],$row['sale_date'],$customer,$row['username']??'',number_format((float)$row['total_amount'],2,'.',''),number_format((float)$row['profit'],2,'.',''),number_format((float)$row['amount_paid'],2,'.',''),number_format((float)$row['balance_due'],2,'.',''),$row['payment_status']]);}
fclose($out);exit;
