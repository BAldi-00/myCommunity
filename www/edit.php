<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

include "items.php";
include "House.php";

$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$currentUserId = (int)$_SESSION["user_id"];
$itemToEdit = null;

$hQuery = $pdo->query(
    "SELECT houses.*, neighborhoods.name AS neighborhood_name
     FROM houses
     INNER JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
     ORDER BY neighborhoods.name ASC, houses.name ASC"
);
$houses = array_map(fn($r) => House::houseFromRow($r), $hQuery->fetchAll(PDO::FETCH_OBJ));

// Eliminazione tramite ?delete=idItem
if (isset($_GET["delete"])) {
    $deleteId = filter_var($_GET["delete"], FILTER_VALIDATE_INT);
    if ($deleteId) {
        $check = $pdo->prepare("SELECT * FROM items WHERE idItem = ?");
        $check->execute([$deleteId]);
        $row = $check->fetch(PDO::FETCH_OBJ);

        if ($row) {
            $target = Item::itemFromRow($row);
            if ($target->user_id === $currentUserId) {
                $del = $pdo->prepare("DELETE FROM items WHERE idItem = ? AND user_id = ?");
                $del->execute([$deleteId, $currentUserId]);
                header("Location: edit.php");
                exit;
            }
        }
    }
}

// Salvataggio modifica tramite POST
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_edit"])) {
    $editId = filter_var($_POST["idItem"] ?? null, FILTER_VALIDATE_INT);
    $name = trim($_POST["name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $value = filter_var($_POST["value"] ?? false, FILTER_VALIDATE_FLOAT);
    $weight = filter_var($_POST["weight"] ?? false, FILTER_VALIDATE_FLOAT);
    $is_on_blackbuy = isset($_POST["is_on_blackbuy"]) ? 1 : 0;
    $houseId = filter_var($_POST["house_id"] ?? "", FILTER_VALIDATE_INT);
    $houseIdValue = $houseId ?: null;

    if ($editId) {
        $check = $pdo->prepare("SELECT * FROM items WHERE idItem = ?");
        $check->execute([$editId]);
        $row = $check->fetch(PDO::FETCH_OBJ);

        if ($row) {
            $target = Item::itemFromRow($row);
            if ($target->user_id === $currentUserId && $name !== "" && $category !== "" && $value !== false && $weight !== false) {
                $upd = $pdo->prepare(
                    "UPDATE items
                     SET name = ?, category = ?, value = ?, weight = ?, is_on_blackbuy = ?, house_id = ?
                     WHERE idItem = ? AND user_id = ?"
                );
                $upd->execute([
                    $name,
                    $category,
                    $value,
                    $weight,
                    $is_on_blackbuy,
                    $houseIdValue,
                    $editId,
                    $currentUserId
                ]);
            }
        }
    }
}

// Caricamento oggetto selezionato per modifica (?idItem=...)
$selectedId = filter_input(INPUT_GET, "idItem", FILTER_VALIDATE_INT);
if ($selectedId) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE idItem = ?");
    $stmt->execute([$selectedId]);
    $row = $stmt->fetch(PDO::FETCH_OBJ);

    if ($row) {
        $candidate = Item::itemFromRow($row);
        if ($candidate->user_id === $currentUserId) {
            $itemToEdit = $candidate;
        }
    }
}


$listStmt = $pdo->prepare(
    "SELECT items.*, houses.name AS house_name, neighborhoods.name AS neighborhood_name
     FROM items
     LEFT JOIN houses ON items.house_id = houses.id
     LEFT JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
     WHERE items.user_id = ?
     ORDER BY items.idItem DESC"
);
$listStmt->execute([$currentUserId]);
$myItems = array_map(fn($r) => Item::itemFromRow($r), $listStmt->fetchAll(PDO::FETCH_OBJ));
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Modifica / Elimina</title>
    <link rel="stylesheet" href="style/style.css">
</head>

<body>

    <nav>
        <a href="index.php">Home</a> |
        <a href="houses.php">Case e Quartieri</a> |
        <a href="login.php">Login</a> |
        <a href="register.php">Registrazione</a> |
        <a href="insert.php">Inserisci</a> |
        <a href="edit.php">Modifica / Elimina</a>
        <?php if (isset($_SESSION["user_id"])): ?>
            | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION["username"] ?? "") ?>)</a>
        <?php endif; ?>
    </nav>
    <hr>

    <h1>Modifica / Elimina oggetti</h1>

    <?php if ($itemToEdit !== null): ?>
        <h2>Modifica oggetto</h2>
        <form action="edit.php?idItem=<?= $itemToEdit->idItem ?>" method="POST">
            <input type="hidden" name="idItem" value="<?= $itemToEdit->idItem ?>">

            <label for="name">Nome:</label><br>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($itemToEdit->name) ?>" required><br><br>

            <label for="category">Categoria:</label><br>
            <input type="text" id="category" name="category" value="<?= htmlspecialchars($itemToEdit->category) ?>" required><br><br>

            <label for="value">Valore ($):</label><br>
            <input type="number" step="0.01" id="value" name="value" value="<?= htmlspecialchars((string)$itemToEdit->value) ?>" required><br><br>

            <label for="weight">Peso (Kg):</label><br>
            <input type="number" step="0.1" id="weight" name="weight" value="<?= htmlspecialchars((string)$itemToEdit->weight) ?>" required><br><br>

            <label for="house_id">Casa (opzionale):</label><br>
            <select id="house_id" name="house_id">
                <option value="">-- Nessuna casa --</option>
                <?php foreach ($houses as $house): ?>
                    <option value="<?= $house->id ?>" <?= $itemToEdit->house_id === $house->id ? "selected" : "" ?>>
                        <?= htmlspecialchars($house->name) ?> (<?= htmlspecialchars($house->neighborhood_name ?? "") ?>)
                    </option>
                <?php endforeach; ?>
            </select><br><br>

            <label>
                <input type="checkbox" name="is_on_blackbuy" value="1" <?= $itemToEdit->is_on_blackbuy ? "checked" : "" ?>> Presente su BlackBuy
            </label><br><br>

            <input type="submit" name="save_edit" value="Salva modifiche">
        </form>
        <hr>
    <?php endif; ?>

    <h2>I tuoi oggetti</h2>

    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Categoria</th>
                <th>Valore ($)</th>
                <th>Peso (Kg)</th>
                <th>BlackBuy</th>
                <th>Casa / Quartiere</th>
                <th>Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if (count($myItems) > 0):
                foreach ($myItems as $item):
            ?>
                    <tr>
                        <td><?= htmlspecialchars($item->name) ?></td>
                        <td><?= htmlspecialchars($item->category) ?></td>
                        <td><?= htmlspecialchars($item->value) ?></td>
                        <td><?= htmlspecialchars($item->weight) ?></td>
                        <td><?= $item->is_on_blackbuy ? "Sì" : "No" ?></td>
                        <td>
                            <?php if ($item->house_name !== null): ?>
                                <?= htmlspecialchars($item->house_name) ?> (<?= htmlspecialchars($item->neighborhood_name ?? "") ?>)
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="edit.php?idItem=<?= $item->idItem ?>">Modifica</a>
                            |
                            <a href="edit.php?delete=<?= $item->idItem ?>">Elimina</a>
                        </td>
                    </tr>
                <?php
                endforeach;
            else:
                ?>
                <tr>
                    <td colspan="7">Non hai ancora inserito alcun oggetto.</td>
                </tr>
            <?php
            endif;
            ?>
        </tbody>
    </table>

</body>

</html>