<?php
session_start();
include "classes/Item.php";

// connessione al db --> apre la connessione pdo
$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// lettura oggetti --> recupera tutti gli oggetti e li converte in item
$sql = "SELECT items.*, users.username AS author_name, houses.name AS house_name, neighborhoods.name AS neighborhood_name
        FROM items
        INNER JOIN users ON items.user_id = users.id
        LEFT JOIN houses ON items.house_id = houses.id
        LEFT JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
        ORDER BY items.idItem DESC";

$items = array_map(fn($r) => new Item($r), $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
$currentUserId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Home</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <nav>
        <a href="index.php">Home</a> |
        <a href="neighborhoods.php">Quartieri</a> |
        <a href="houses.php">Case</a> |
        <a href="login.php">Login</a> |
        <a href="register.php">Registrazione</a> |
        <a href="insert.php">Inserisci</a> |
        <a href="edit.php">Modifica / Elimina</a>
        <?php if ($currentUserId !== null): ?>
            | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION["username"] ?? "") ?>)</a>
        <?php endif; ?>
    </nav>
    <hr>

    <h1>Thief Simulator</h1>

    <?php if ($currentUserId === null): ?>
        <p>Effettua il <a href="login.php">Login</a> per inserire, modificare o eliminare i tuoi oggetti.</p>
    <?php else: ?>
        <p>Loggato come <strong><?= htmlspecialchars($_SESSION["username"] ?? "") ?></strong>.</p>
    <?php endif; ?>

    <h2>Elenco degli oggetti</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Categoria</th>
                <th>Valore ($)</th>
                <th>Peso (Kg)</th>
                <th>BlackBuy</th>
                <th>Casa / Quartiere</th>
                <th>Autore</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) > 0): ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$item) ?></td>
                        <td><?= htmlspecialchars($item->category) ?></td>
                        <td><?= htmlspecialchars((string)$item->value) ?></td>
                        <td><?= htmlspecialchars((string)$item->weight) ?></td>
                        <td><?= $item->is_on_blackbuy ? "Sì" : "No" ?></td>
                        <td>
                            <?= $item->house_name !== null
                                ? htmlspecialchars($item->house_name) . " (" . htmlspecialchars($item->neighborhood_name ?? "") . ")"
                                : "-" ?>
                        </td>
                        <td><?= htmlspecialchars($item->author_name ?? "Anonimo") ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7">Nessun oggetto nel database</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>