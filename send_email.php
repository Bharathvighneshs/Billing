<?php
include 'generate_gstr1.php';

$from = $_POST['from'];
$to = $_POST['to'];
$type = $_POST['type'] ?? 'json';

$filename = "gstr1.".$type;

// Create temporary file
file_put_contents($filename, $type=='json'?json_encode($gstr1, JSON_PRETTY_PRINT):"");

// Email headers
$subject = "GSTR-1 Report";
$message = "Please find attached the GSTR-1 report.";
$headers = "From: $from";

// Read file content
$file = file_get_contents($filename);
$boundary = md5(time());
$headers .= "\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"".$boundary."\"";

// Multipart message
$body = "--$boundary\r\n";
$body .= "Content-Type: text/plain; charset=ISO-8859-1\r\n\r\n";
$body .= $message . "\r\n";
$body .= "--$boundary\r\n";
$body .= "Content-Type: application/octet-stream; name=\"".$filename."\"\r\n";
$body .= "Content-Transfer-Encoding: base64\r\n";
$body .= "Content-Disposition: attachment; filename=\"".$filename."\"\r\n\r\n";
$body .= chunk_split(base64_encode($file));
$body .= "--$boundary--";

// Send email
if(mail($to, $subject, $body, $headers)){
    echo json_encode(['status'=>'success']);
} else {
    echo json_encode(['status'=>'error']);
}

// Delete temporary file
unlink($filename);
?>
