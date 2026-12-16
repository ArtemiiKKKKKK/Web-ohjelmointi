<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

$products = [
    'Langaton hiiri' => ['price' => 24.90, 'image' => 'wirelessMouse.jpg'],
    'Mekaaninen näppäimistö' => ['price' => 79.00, 'image' => 'keyboard.webp'],
    'USB-C-kaapeli' => ['price' => 9.95, 'image' => 'usb.webp'],
    'Sähköpotkulauta' => ['price' => 349.90, 'image' => 'electricScooter.avif'],
    'Mysteerinen tuote' => ['price' => 1499999.35, 'image' => 'mysteryItem.png'],
];

function calculateDeliveryCosts($shippingmethod): float
{
    $costs = [
        'nouto' => 0.00,
        'postipaketti' => 6.90,
        'kotiinkuljetus' => 12.50,
    ];
    return $costs[$shippingmethod] ?? -1;
}

function processSubmittedData($productsArray): array
{
    $chosenItem = (string) ($_POST['chosenItem'] ?? '');
    $amount = (int) ($_POST['amount'] ?? 1);
    $deliveryMethod = (string) ($_POST['delivery_method'] ?? 'nouto');

    $default = reset($productsArray);
    $selected = $productsArray[$chosenItem] ?? null;
    $chosenImage = $selected['image'] ?? $default['image'];
    $subtotal = $amount * ($selected['price'] ?? 0);
    $deliveryCost = calculateDeliveryCosts($deliveryMethod);

    return [
        $chosenItem,
        $amount,
        $deliveryMethod,
        $subtotal,
        $deliveryCost,
        $subtotal + $deliveryCost,
        $chosenImage,
    ];
}

function getDefaultVariables($productsArray): array
{
    $default = reset($productsArray);
    return ['', 1, 'nouto', 0, 0, 0, $default['image']];
}

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$defaultProductName = array_keys($products)[0];
[$chosenItem, $amount, $deliveryMethod, $subtotal, $deliveryCost, $total, $chosenImage] = $isPost
    ? processSubmittedData($products)
    : getDefaultVariables($products);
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
            <form method="post" action="items(tuotteet).php">
                <label for="chosenItem">Tuote:</label><br>
                <select name="chosenItem" id="chosenItem">
                    <?php foreach ($products as $name => $product): ?>
                        <option value="<?= htmlspecialchars($name) ?>" <?= $name === $chosenItem ? 'selected' : '' ?>>
                            <?= htmlspecialchars($name) ?> (<?= number_format($product['price'], 2, ',', ' ') ?>€)
                        </option>
                    <?php endforeach; ?>
                </select>

                <br><br>
                <label for="numberInput">Määrä:</label><br>
                <input type="number" id="numberInput" name="amount" min="1" value="<?= $amount ?>">

                <br><br>
                <label for="deliveryMethod">Toimitustapa:</label><br>
                <select id="deliveryMethod" name="delivery_method">
                    <?php foreach (['nouto', 'postipaketti', 'kotiinkuljetus'] as $method): ?>
                        <option value="<?= $method ?>" <?= $deliveryMethod === $method ? 'selected' : '' ?>>
                            <?= ucfirst($method) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <br><br>
                <button type="submit">Laske hinta</button>
            </form>

            <?php if ($isPost): ?>
                <div class="summary-box">
                    <h2>Tilauksen yhteenveto</h2>
                    <p>Määrä: <?= $amount ?> kpl</p>
                    <p>Välisumma: <?= number_format($subtotal, 2, ',', ' ') ?> €</p>
                    <p>Toimitustapa: <?= htmlspecialchars(ucfirst($deliveryMethod)) ?></p>
                    <p>Toimituskulut: <?= number_format($deliveryCost, 2, ',', ' ') ?> €</p>
                    <h3>Yhteensä: <?= number_format($total, 2, ',', ' ') ?> €</h3>
                    <?php if ($isPost && $chosenItem !== "Mysteerinen tuote"): ?>
                        <p>
                            <a href="https://www.google.com/search?q=<?= urlencode($chosenItem) ?>" target="_blank">
                                Täältä
                            </a>
                            löydät muita samanlaisia vaihtoehtoja.
                        </p>
                    <?php endif; ?>
                    <p>Lähetämme sinulle viestin tilauksestasi vahvistamisen jälkeen sähköpostitse.</p>

                    <form action="lahetys.php" method="post">
                        <input type="hidden" name="chosenItem" value="<?= htmlspecialchars($chosenItem) ?>">
                        <input type="hidden" name="chosenImage" value="<?= htmlspecialchars($chosenImage) ?>">
                        <input type="hidden" name="amount" value="<?= $amount ?>">
                        <input type="hidden" name="deliveryMethod" value="<?= htmlspecialchars($deliveryMethod) ?>">
                        <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
                        <input type="hidden" name="deliveryCost" value="<?= $deliveryCost ?>">
                        <input type="hidden" name="total" value="<?= $total ?>">

                        <p>Nimi:<br><input type="text" name="nimi" required></p>
                        <p>Sähköposti:<br><input type="email" name="email" required></p>
                        <p>Lisäinfo:<br><textarea name="viesti"
                                style="width: 260px; height: 90px; resize: none;"></textarea></p>
                        <p><input type="submit" value="Tilaa"></p>
                    </form>
                </div>
            <?php endif; ?>

            <div class="product-preview">
                <img src="<?= htmlspecialchars($chosenImage) ?>"
                    alt="<?= htmlspecialchars($chosenItem ?: $defaultProductName) ?>">
            </div>
        </div>
    </main>
</body>

</html>