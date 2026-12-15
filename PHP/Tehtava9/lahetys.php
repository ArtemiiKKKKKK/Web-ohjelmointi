<?php
$nimi = (string) ($_POST["nimi"] ?? "");
$viesti = (string) ($_POST["viesti"] ?? "");
$email = (string) ($_POST["email"] ?? "");

$chosenItem = (string) ($_POST["chosenItem"] ?? "");
$chosenImage = basename((string) ($_POST["chosenImage"] ?? "")); // Get submitted image filename safely without directory paths
$amount = (int) ($_POST["amount"] ?? 1);
$deliveryMethod = (string) ($_POST["deliveryMethod"] ?? "");

$subtotal = (float) ($_POST["subtotal"] ?? 0);
$deliveryCost = (float) ($_POST["deliveryCost"] ?? 0);
$total = (float) ($_POST["total"] ?? 0);

$productImages = [ // Map product names to their corresponding image filenames in this folder
    'Langaton hiiri' => 'wirelessMouse.jpg', // Image file for wireless mouse
    'Mekaaninen näppäimistö' => 'keyboard.webp', // Image file for mechanical keyboard
    'USB-C-kaapeli' => 'usb.webp', // Image file for USB-C cable
    'Sähköpotkulauta' => 'electricScooter.avif', // Image file for electric scooter
    'Mysteerinen tuote' => 'mysteryItem.png', // Image file for mystery item
]; // End of product image lookup table

if (!in_array($chosenImage, $productImages, true)) { // Verify submitted image filename is one of the allowed product images
    $chosenImage = $productImages[$chosenItem] ?? ''; // Fall back to looking up the image by the chosen item name
} // End of image filename validation

$imagePath = $chosenImage !== '' ? __DIR__ . '/' . $chosenImage : ''; // Build full local filesystem path to the image file
$hasImage = $imagePath !== '' && is_file($imagePath) && is_readable($imagePath); // Check that the image file exists and can be read

$boundary = md5(uniqid((string) mt_rand(), true)); // Generate a unique MIME boundary string for multipart email

$headers = implode("\r\n", [ // Combine email headers using CRLF line endings
    "MIME-Version: 1.0", // Declare MIME version 1.0 support
    "Content-Type: multipart/related; boundary=\"$boundary\"", // Set multipart/related so HTML can embed inline CID images
]); // End of email headers string

$safeNimi = htmlspecialchars($nimi, ENT_QUOTES, 'UTF-8'); // Escape customer name for safe HTML email output
$safeItem = htmlspecialchars($chosenItem, ENT_QUOTES, 'UTF-8'); // Escape product name for safe HTML email output
$safeDelivery = htmlspecialchars($deliveryMethod, ENT_QUOTES, 'UTF-8'); // Escape delivery method for safe HTML email output
$safeViesti = nl2br(htmlspecialchars($viesti, ENT_QUOTES, 'UTF-8')); // Escape driver note and preserve line breaks in HTML
$formattedSubtotal = number_format($subtotal, 2, ',', ' '); // Format subtotal price with comma decimal separator
$formattedDeliveryCost = number_format($deliveryCost, 2, ',', ' '); // Format delivery cost with comma decimal separator
$formattedTotal = number_format($total, 2, ',', ' '); // Format total price with comma decimal separator
$imageHtml = $hasImage ? "<p><img src=\"cid:product_image\" alt=\"$safeItem\" style=\"max-width: 250px; height: auto;\"></p>" : ""; // Include inline CID image tag if the product image exists

$htmlBody = implode("\r\n", [ // Build the HTML content of the confirmation email
    "<!DOCTYPE html>", // Declare HTML5 document type for the email
    "<html lang=\"fi\">", // Set Finnish language attribute on HTML root
    "<head><meta charset=\"UTF-8\"></head>", // Specify UTF-8 encoding so Finnish characters render properly
    "<body>", // Open HTML email body
    "<p>Hyvä $safeNimi!</p>", // Personalized greeting to the customer
    "<p>Tilauksesi on vastaanotettu.</p>", // Order confirmation statement
    $imageHtml, // Display the chosen product's picture in the email
    "<p>", // Open order details paragraph
    "Tuote: $safeItem<br>", // Show ordered product name
    "Määrä: $amount kpl<br>", // Show ordered quantity
    "Toimitustapa: $safeDelivery", // Show chosen delivery method
    "</p>", // Close order details paragraph
    "<p>", // Open pricing summary paragraph
    "Välisumma: $formattedSubtotal €<br>", // Show formatted subtotal
    "Toimituskulut: $formattedDeliveryCost €<br>", // Show formatted delivery cost
    "<strong>Yhteensä: $formattedTotal €</strong>", // Show formatted total in bold
    "</p>", // Close pricing summary paragraph
    "<p>Lisäinfo:<br>$safeViesti</p>", // Show driver instructions
    "<p>Ystävällisin terveisin,<br>Kemppi Oyj</p>", // Closing signature
    "</body>", // Close HTML email body
    "</html>", // Close HTML document
]); // End of HTML email body

$bodyParts = [ // Start collecting MIME parts for the full email message
    "--$boundary", // Start first MIME part for HTML content
    "Content-Type: text/html; charset=UTF-8", // Declare HTML MIME type and UTF-8 charset
    "Content-Transfer-Encoding: 8bit", // Specify 8-bit encoding for UTF-8 HTML text
    "", // Blank line separating MIME headers from HTML body
    $htmlBody, // Insert the HTML email body
]; // End of initial HTML MIME part

if ($hasImage) { // Attach the chosen product picture inline if the file is available
    $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION)); // Extract lowercase file extension to determine MIME type
    $mimeMap = [ // Lookup table from image file extension to MIME type
        'jpg' => 'image/jpeg', // MIME type for JPEG images
        'jpeg' => 'image/jpeg', // MIME type for JPEG images with .jpeg extension
        'png' => 'image/png', // MIME type for PNG images
        'webp' => 'image/webp', // MIME type for WebP images
        'avif' => 'image/avif', // MIME type for AVIF images
    ]; // End of MIME type lookup table
    $mimeType = $mimeMap[$extension] ?? 'application/octet-stream'; // Pick matching MIME type or generic binary fallback
    $imageData = chunk_split(base64_encode((string) file_get_contents($imagePath))); // Read and base64-encode the product image for MIME transport

    $bodyParts[] = "--$boundary"; // Start second MIME part for the inline product image
    $bodyParts[] = "Content-Type: $mimeType; name=\"$chosenImage\""; // Set image MIME type and filename
    $bodyParts[] = "Content-Transfer-Encoding: base64"; // Declare base64 encoding for binary image data
    $bodyParts[] = "Content-ID: <product_image>"; // Assign Content-ID matching cid:product_image in the HTML img tag
    $bodyParts[] = "Content-Disposition: inline; filename=\"$chosenImage\""; // Mark image as inline so mail clients display it in the body
    $bodyParts[] = ""; // Blank line separating MIME headers from base64 image payload
    $bodyParts[] = $imageData; // Insert base64-encoded image data
} // End of conditional inline image attachment

$bodyParts[] = "--$boundary--"; // Close the MIME multipart message with trailing boundary
$message = implode("\r\n", $bodyParts); // Join all MIME parts into the final email body string

$ok = mail(
    $email,
    "Palaute tilauksestasi",
    $message, // Pass the MIME multipart message body containing the HTML and embedded image
    $headers // Pass the MIME headers so the email client renders HTML and the inline image
);

if ($ok) {
    header("Location: kiitos.php");
    exit;
} else {
    header("Location: virhe.php");
    exit;
}
?>