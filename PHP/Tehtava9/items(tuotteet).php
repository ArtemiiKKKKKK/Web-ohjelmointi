<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

$products = [
    [
        'name' => 'Langaton hiiri',
        'price' => 24.90,
        'image' => 'wirelessMouse.jpg', // Image filename for wireless mouse
    ],
    [
        'name' => 'Mekaaninen näppäimistö',
        'price' => 79.00,
        'image' => 'keyboard.webp', // Image filename for mechanical keyboard
    ],
    [
        'name' => 'USB-C-kaapeli',
        'price' => 9.95,
        'image' => 'usb.webp', // Image filename for USB-C cable
    ],
    [
        'name' => 'Sähköpotkulauta',
        'price' => 349.90,
        'image' => 'electricScooter.avif', // Image filename for electric scooter
    ],
    [
        'name' => 'Mysteerinen tuote',
        'price' => 1499999.35,
        'image' => 'mysteryItem.png', // Image filename for mystery item
    ]
];

function calculateDeliveryCosts($shippingmethod): float
{
    switch ($shippingmethod) {
        case "nouto":
            return 0.00;
        case "postipaketti":
            return 6.90;
        case "kotiinkuljetus":
            return 12.50;
        default:
            return -1;
    }
}

function processSubmittedData($productsArray): array
{
    $amount = (int) ($_POST["amount"] ?? 1);
    $deliveryMethod = $_POST["delivery_method"] ?? "nouto";
    $chosenItem = $_POST["chosenItem"] ?? "";
    $price_pcs = 0;
    $chosenImage = $productsArray[0]['image']; // Default image falls back to the first product's image

    foreach ($productsArray as $product) {
        if ($product['name'] === $chosenItem) {
            $price_pcs = $product['price'];
            $chosenImage = $product['image']; // Store the image matching the chosen product
            break;
        }
    }

    $subtotal = $amount * $price_pcs;
    $deliveryCost = calculateDeliveryCosts($deliveryMethod);
    $total = $subtotal + $deliveryCost;

    return [
        $chosenItem,
        $amount,
        $deliveryMethod,
        $subtotal,
        $deliveryCost,
        $total,
        $chosenImage, // Return the chosen product's image filename
    ];
}


function getDefaultVariables($productsArray): array // Accept products array so default image can be read from it
{
    return ["", 1, "nouto", 0, 0, 0, $productsArray[0]['image']]; // Include the first product's image as the initial preview image
}

[$chosenItem, $amount, $deliveryMethod, $subtotal, $deliveryCost, $total, $chosenImage] = getDefaultVariables($products); // Unpack default order variables including the default image

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    [$chosenItem, $amount, $deliveryMethod, $subtotal, $deliveryCost, $total, $chosenImage] = processSubmittedData($products); // Unpack submitted order variables including the selected product image
}

?>

<!DOCTYPE html>
<html lang="fi">

<head>
    <meta charset="UTF-8">
    <title>Tuotteet - Verkkokauppa</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <?php include 'navigaatio.php'; ?>
    </header>
    <main>
        <h1>Tilaa tuote</h1>
        <div class="order-layout">
            <form method="post" action="items(tuotteet).php"> <!-- Order form stays on the left side of the layout -->
                <label for="itemInput">Tuote:</label><br>
                <select name="chosenItem" id="chosenItem">
                    <?php foreach ($products as $product): ?>
                        <?php $price = number_format($product['price'], 2, ',', ' '); ?>
                        <option value="<?= $product['name'] ?>" data-image="<?= htmlspecialchars($product['image']) ?>"
                            <?php if ($product['name'] === $chosenItem) /* Attach each product's image path via data-image for live JS switching */
                                echo ' selected'; ?>>
                            <?= $product['name'] ?> (<?= $price ?>€)
                        </option>
                    <?php endforeach; ?>
                </select>

                <br><br>
                <label for="numberInput">Määrä:</label><br>
                <input type="number" id="numberInput" name="amount" min="1" value="<?= $amount ?>">

                <br><br>
                <label for="deliveryMethod">Toimitustapa:</label><br>
                <select id="deliveryMethod" name="delivery_method">
                    <option value="nouto" <?= $deliveryMethod === 'nouto' ? 'selected' : '' ?>>Nouto</option>
                    <option value="postipaketti" <?= $deliveryMethod === 'postipaketti' ? 'selected' : '' ?>>Postipaketti
                    </option>
                    <option value="kotiinkuljetus" <?= $deliveryMethod === 'kotiinkuljetus' ? 'selected' : '' ?>>
                        Kotiinkuljetus
                    </option>
                </select>
                <br>

                <br>
                <button type="submit">Laske hinta</button>
                <br>
            </form> <!-- End of order form -->

            <?php if ($_SERVER["REQUEST_METHOD"] == "POST"): ?>
                <div class="summary-box">
                    <h2>Tilauksen yhteenveto</h2>
                    <p>Määrä: <?= $amount ?> kpl</p>
                    <p>Välisumma: <?= number_format($subtotal, 2, ',', ' ') ?> €</p>
                    <p>Toimitustapa: <?= ucfirst($deliveryMethod) ?></p>
                    <p>Toimituskulut: <?= number_format($deliveryCost, 2, ',', ' ') ?> €</p>
                    <h3>Yhteensä: <?= number_format($total, 2, ',', ' ') ?> €</h3>
                    <p>Lähetämme sinulle viestin tilauksestasi vahvistamisen jälkeen sähköpostitse.</p>

                    <form action="lahetys.php" method="post">
                        <input type="hidden" name="chosenItem" value="<?= htmlspecialchars($chosenItem) ?>">
                        <input type="hidden" name="chosenImage" value="<?= htmlspecialchars($chosenImage) ?>">
                        <!-- Pass the selected product's image filename to lahetys.php -->
                        <input type="hidden" name="amount" value="<?= $amount ?>">
                        <input type="hidden" name="deliveryMethod" value="<?= htmlspecialchars($deliveryMethod) ?>">
                        <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
                        <input type="hidden" name="deliveryCost" value="<?= $deliveryCost ?>">
                        <input type="hidden" name="total" value="<?= $total ?>">

                        <p>Nimi: <br>
                            <input type="text" name="nimi" required>
                        </p>

                        <p>Sähköposti: <br>
                            <input type="email" name="email" required>
                        </p>

                        <p>Lisäinfo: <br>
                            <textarea name="viesti"></textarea>
                        </p>

                        <p><input type="submit" value="Tilaa"></p>
                    </form>
                </div>
            <?php endif; ?>

            <div class="product-preview">
                <!-- Place product preview container last so it aligns to the right side of the page -->
                <img id="productImage" src="<?= htmlspecialchars($chosenImage) ?>"
                    alt="<?= htmlspecialchars($chosenItem ?: $products[0]['name']) ?>">
                <!-- Product image updated by PHP on load and by JS on selection change -->
            </div> <!-- End of right-aligned product preview container -->
        </div>
    </main>
    <script> // Script to dynamically change the product picture when a different item is chosen
        const itemSelect = document.getElementById("chosenItem"); // Get the product dropdown element
        const productImage = document.getElementById("productImage"); // Get the product preview image element
        const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)"); // Respect user motion preferences
        let imageTransitionToken = 0; // Track latest selection so rapid changes cancel stale swaps
        let imageHideTimer = null; // Store pending fade-out timer

        itemSelect.addEventListener("change", function () { // Listen for changes in the product dropdown
            const selectedOption = itemSelect.options[itemSelect.selectedIndex]; // Get the currently selected option element
            const imagePath = selectedOption.getAttribute("data-image"); // Read the image filename from the option's data-image attribute
            const currentToken = ++imageTransitionToken; // Advance token for this selection change

            clearTimeout(imageHideTimer); // Cancel any previous pending image swap

            if (!imagePath) { // Hide image smoothly when no image path is available
                productImage.classList.add("is-hidden");
                return;
            }

            if (productImage.getAttribute("src") === imagePath && !productImage.classList.contains("is-hidden")) {
                productImage.alt = selectedOption.value;
                return;
            }

            const fadeDuration = prefersReducedMotion.matches ? 0 : 180; // Match CSS transition duration
            productImage.classList.add("is-hidden"); // Fade and scale out the current image

            imageHideTimer = setTimeout(function () {
                if (currentToken !== imageTransitionToken) return;

                let revealed = false;
                const revealImage = function () {
                    if (revealed || currentToken !== imageTransitionToken) return;
                    revealed = true;
                    requestAnimationFrame(function () {
                        if (currentToken === imageTransitionToken) {
                            productImage.classList.remove("is-hidden"); // Fade and scale in the new image
                        }
                    });
                };

                productImage.onload = revealImage;
                productImage.onerror = function () {
                    if (currentToken === imageTransitionToken) {
                        productImage.classList.add("is-hidden"); // Keep broken image hidden
                    }
                };

                productImage.src = imagePath; // Update the image source to the chosen product's picture
                productImage.alt = selectedOption.value; // Update the image alt text to the chosen product's name

                if (productImage.complete && productImage.naturalWidth > 0) {
                    revealImage(); // Reveal immediately when served synchronously from cache
                }
            }, fadeDuration);
        }); // End change event listener
    </script> <!-- End of product image switching script -->
</body>

</html>