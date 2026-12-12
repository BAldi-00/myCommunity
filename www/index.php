<?php
ini_set("display_errors", "1");
error_reporting(E_ALL);

session_start();
include "classes/Item.php";

// Connessione al database tramite PDO
$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$currentUserId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

// Gestione voto pollice su (1) o pollice giù (-1) per gli oggetti
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["vote_item_id"], $_POST["vote_value"])) {
    if ($currentUserId !== null) {
        $voteItemId = filter_var($_POST["vote_item_id"], FILTER_VALIDATE_INT);
        $voteValue = filter_var($_POST["vote_value"], FILTER_VALIDATE_INT);

        if ($voteItemId !== false && $voteItemId > 0 && ($voteValue === 1 || $voteValue === -1)) {
            $stmtCheck = $pdo->prepare(
                "SELECT id, vote FROM votes WHERE user_id = :user_id AND target_type = 'item' AND target_id = :target_id"
            );
            $stmtCheck->execute([
                ":user_id"   => $currentUserId,
                ":target_id" => $voteItemId,
            ]);
            $existingVote = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$existingVote) {
                $stmtInsert = $pdo->prepare(
                    "INSERT INTO votes (user_id, target_type, target_id, vote) VALUES (:user_id, 'item', :target_id, :vote)"
                );
                $stmtInsert->execute([
                    ":user_id"   => $currentUserId,
                    ":target_id" => $voteItemId,
                    ":vote"      => $voteValue,
                ]);
            } elseif ((int)$existingVote["vote"] === $voteValue) {
                $stmtDelete = $pdo->prepare("DELETE FROM votes WHERE id = :id");
                $stmtDelete->execute([":id" => (int)$existingVote["id"]]);
            } else {
                $stmtUpdate = $pdo->prepare("UPDATE votes SET vote = :vote WHERE id = :id");
                $stmtUpdate->execute([
                    ":vote" => $voteValue,
                    ":id"   => (int)$existingVote["id"],
                ]);
            }
        }
    }

    header("Location: index.php");
    exit;
}

// Recupera gli oggetti insieme ai totali dei voti e al voto dell'utente corrente
$sql = "SELECT items.*,
               users.username AS author_name,
               houses.name AS house_name,
               neighborhoods.name AS neighborhood_name,
               COUNT(CASE WHEN v.vote = 1 THEN 1 END) AS up_votes,
               COUNT(CASE WHEN v.vote = -1 THEN 1 END) AS down_votes,
               uv.vote AS my_vote
        FROM items
        INNER JOIN users ON items.user_id = users.id
        LEFT JOIN houses ON items.house_id = houses.id
        LEFT JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
        LEFT JOIN votes v ON v.target_type = 'item' AND v.target_id = items.idItem
        LEFT JOIN votes uv ON uv.target_type = 'item' AND uv.target_id = items.idItem AND uv.user_id = :current_user_id
        GROUP BY items.idItem, users.username, houses.name, neighborhoods.name, uv.vote
        ORDER BY items.idItem DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([":current_user_id" => $currentUserId ?? 0]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$items = array_map(function ($r) {
    $item = new Item($r);
    $item->upVotes = (int)($r["up_votes"] ?? 0);
    $item->downVotes = (int)($r["down_votes"] ?? 0);
    $item->myVote = isset($r["my_vote"]) ? (int)$r["my_vote"] : null;
    return $item;
}, $rows);


?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Home</title>
    <link rel="stylesheet" href="style/style.css?v=2">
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
        <p>Effettua il <a href="login.php">Login</a> per inserire, modificare, eliminare o votare gli oggetti.</p>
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
                <th>Valutazione</th>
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
                        <td>
                            <form class="vote-form" method="POST" action="index.php">
                                <input type="hidden" name="vote_item_id" value="<?= (int)$item->idItem ?>">
                                <button
                                    type="submit"
                                    name="vote_value"
                                    value="1"
                                    class="vote-btn vote-btn--up <?= $item->myVote === 1 ? "is-active" : "" ?>"
                                    <?= $currentUserId === null ? "disabled" : "" ?>
                                >
                                    <span>👍🏻</span>
                                    <span><?= (int)$item->upVotes ?></span>
                                </button>
                                <button
                                    type="submit"
                                    name="vote_value"
                                    value="-1"
                                    class="vote-btn vote-btn--down <?= $item->myVote === -1 ? "is-active" : "" ?>"
                                    <?= $currentUserId === null ? "disabled" : "" ?>
                                >
                                    <span>👎🏻</span>
                                    <span><?= (int)$item->downVotes ?></span>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="8">Nessun oggetto nel database</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>