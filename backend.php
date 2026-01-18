<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  exit("Invalid Request");
}

$to = "rshomecaremaduraiofficial@gmail.com";
$subject = "New Signed Agreement – RS Home Care";

/* SAFE POST VALUES */
$name    = isset($_POST['name']) ? trim($_POST['name']) : "Not Provided";
$phone   = isset($_POST['phone']) ? trim($_POST['phone']) : "Not Provided";
$message = isset($_POST['message']) ? trim($_POST['message']) : "No message";
$signatureData = $_POST['signature'] ?? "";

/* UPLOAD DIRECTORY */
$uploadDir = __DIR__ . "/uploads/";
if (!is_dir($uploadDir)) {
  mkdir($uploadDir, 0777, true);
}

/* SAVE SIGNATURE */
$signatureFile = "";
if (!empty($signatureData)) {
  $signatureFile = $uploadDir . "signature_" . time() . ".png";
  $signatureData = str_replace('data:image/png;base64,', '', $signatureData);
  $signatureData = str_replace(' ', '+', $signatureData);
  file_put_contents($signatureFile, base64_decode($signatureData));
}

/* SAVE AGREEMENT FILE */
$uploadedFilePath = "";
$uploadedFileName = "No file uploaded";

if (!empty($_FILES['agreement_file']['name'])) {
  $uploadedFileName = basename($_FILES['agreement_file']['name']);
  $uploadedFilePath = $uploadDir . time() . "_" . $uploadedFileName;
  move_uploaded_file($_FILES['agreement_file']['tmp_name'], $uploadedFilePath);
}

/* EMAIL BOUNDARY */
$boundary = md5(time());

$headers  = "From: RS Home Care <no-reply@yourdomain.com>\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"";

/* EMAIL BODY */
$body  = "--$boundary\r\n";
$body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
$body .= "New Service Agreement Submitted\n\n";
$body .= "Name: $name\n";
$body .= "Phone: $phone\n";
$body .= "Message: $message\n";
$body .= "Uploaded File: $uploadedFileName\n";
$body .= "Date: " . date("d-m-Y H:i:s") . "\n\n";

/* ATTACHMENTS */
$attachments = [];

if ($uploadedFilePath && file_exists($uploadedFilePath)) {
  $attachments[] = $uploadedFilePath;
}
if ($signatureFile && file_exists($signatureFile)) {
  $attachments[] = $signatureFile;
}

foreach ($attachments as $file) {
  $fileContent = chunk_split(base64_encode(file_get_contents($file)));
  $body .= "--$boundary\r\n";
  $body .= "Content-Type: application/octet-stream; name=\"".basename($file)."\"\r\n";
  $body .= "Content-Disposition: attachment; filename=\"".basename($file)."\"\r\n";
  $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
  $body .= $fileContent . "\r\n";
}

$body .= "--$boundary--";

/* SEND EMAIL */
mail($to, $subject, $body, $headers);

/* RESPONSE */
echo "<script>
alert('Agreement submitted successfully!');
location.href='index.html';
</script>";
