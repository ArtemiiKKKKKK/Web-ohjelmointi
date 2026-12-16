<?php
$nimi = $_POST['nimi'] ?? "";
$viesti = $_POST['viesti'] ?? "";
$email = $_POST['email'] ?? "";
$chosenItem = $_POST['chosenItem'] ?? "";
$amount = $_POST['amount'] ?? "";
$deliveryMethod = $_POST['deliveryMethod'] ?? "";
$subtotal = $_POST['subtotal'] ?? "";
$deliveryCost = $_POST['deliveryCost'] ?? "";
$total = $_POST['total'] ?? "";

$productImages = [
    'Langaton hiiri' => 'wirelessMouse.jpg',
    'Mekaaninen näppäimistö' => 'keyboard.webp',
    'USB-C-kaapeli' => 'usb.webp',
    'Sähköpotkulauta' => 'electricScooter.avif',
    'Mysteerinen tuote' => 'mysteryItem.png',
];

$chosenImage = $productImages[$chosenItem];
$imagePath = __DIR__ . '/' . $chosenImage;

$imageHtml = "<p><img src='cid:product_image' width='250'></p>";

$htmlBody = "
<html>
<body>
    <p>Hyvä $nimi!</p>
    <p>Tilauksesi on vastaanotettu.</p>

    $imageHtml

    <p>
        Tuote: $chosenItem<br>
        Määrä: $amount kpl<br>
        Toimitustapa: " . ucfirst($deliveryMethod) . "<br>
    </p>

    <p>
        Välisumma: " . number_format($subtotal, 2, ',', ' ') . " €<br>
        Toimituskulut: " . number_format($deliveryCost, 2, ',', ' ') . " €<br>
        <strong>Yhteensä: " . number_format($total, 2, ',', ' ') . " €</strong>
    </p>

    <p>Lisäinfo:<br>$viesti</p>

    <p>Ystävällisin terveisin,<br>Kemppi Oyj</p>
</body>
</html>
";

$boundary = md5(uniqid());

$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/related; boundary=\"$boundary\"";

$message = "--$boundary\r\n";
$message .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
$message .= $htmlBody . "\r\n";

$data = chunk_split(base64_encode(file_get_contents($imagePath)));

$message .= "--$boundary\r\n";
$message .= "Content-Type: image/jpeg; name=\"$chosenImage\"\r\n";
$message .= "Content-Transfer-Encoding: base64\r\n";
$message .= "Content-ID: <product_image>\r\n";
$message .= "Content-Disposition: inline; filename=\"$chosenImage\"\r\n\r\n";
$message .= $data . "\r\n";

$message .= "--$boundary--";

$ok = mail($email, 'Palaute tilauksestasi', $message, $headers);

header('Location: ' . ($ok ? 'kiitos.php' : 'virhe.php'));
exit;