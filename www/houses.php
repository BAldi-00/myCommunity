<?php
session_start();

include "classes/Neighborhood.php";
include "classes/House.php";

// connessione al db --> apre la connessione pdo
$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// utente corrente --> recupera l'id dalla sessione se loggato
$currentUserId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

// gestione voto casa --> pollice su (1) o pollice giu (-1) per utenti autenticati
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["vote_house_id"], $_POST["vote_value"])) {
    if ($currentUserId !== null) {
        $voteHouseId = filter_var($_POST["vote_house_id"], FILTER_VALIDATE_INT);
        $voteValue = filter_var($_POST["vote_value"], FILTER_VALIDATE_INT);

        if ($voteHouseId !== false && $voteHouseId > 0 && ($voteValue === 1 || $voteValue === -1)) {
            $stmtCheck = $pdo->prepare(
                "SELECT id, vote FROM votes WHERE user_id = :user_id AND target_type = 'house' AND target_id = :target_id"
            );
            $stmtCheck->execute([
                ":user_id"   => $currentUserId,
                ":target_id" => $voteHouseId,
            ]);
            $existingVote = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$existingVote) {
                $stmtInsert = $pdo->prepare(
                    "INSERT INTO votes (user_id, target_type, target_id, vote) VALUES (:user_id, 'house', :target_id, :vote)"
                );
                $stmtInsert->execute([
                    ":user_id"   => $currentUserId,
                    ":target_id" => $voteHouseId,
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

    header("Location: houses.php");
    exit;
}

// inserimento casa --> salva una nuova casa se arriva una post
if ($_SERVER["REQUEST_METHOD"] === "POST" && $currentUserId !== null) {
    $name = trim($_POST["name"] ?? "");
    $neighborhoodId = filter_var($_POST["neighborhood_id"] ?? false, FILTER_VALIDATE_INT);
    $difficulty = trim($_POST["difficulty"] ?? "Normale");
    $notes = trim($_POST["notes"] ?? "");

    if ($name !== "" && $neighborhoodId) {
        $pdo->prepare("INSERT INTO houses (neighborhood_id, user_id, name, difficulty, notes) VALUES (?, ?, ?, ?, ?)")
            ->execute([$neighborhoodId, $currentUserId, $name, $difficulty, $notes !== "" ? $notes : null]);
        header("Location: houses.php");
        exit;
    }
}

// eliminazione casa --> carica l'oggetto casa e chiama delete()
if (isset($_GET["delete"]) && $currentUserId !== null) {
    $deleteId = filter_var($_GET["delete"], FILTER_VALIDATE_INT);
    if ($deleteId) {
        $stmt = $pdo->prepare("SELECT * FROM houses WHERE id = ? AND user_id = ?");
        $stmt->execute([$deleteId, $currentUserId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            (new House($row))->delete($pdo);
        }
        header("Location: houses.php");
        exit;
    }
}

// lettura quartieri --> trasforma ogni riga in oggetto neighborhood
$neighborhoods = array_map(
    fn($r) => new Neighborhood($r),
    $pdo->query("SELECT * FROM neighborhoods ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC)
);

// lettura case --> trasforma ogni riga con join e conteggio voti in oggetto house
$stmtHouses = $pdo->prepare(
    "SELECT houses.*,
            neighborhoods.name AS neighborhood_name,
            users.username AS author_name,
            COUNT(CASE WHEN v.vote = 1 THEN 1 END) AS up_votes,
            COUNT(CASE WHEN v.vote = -1 THEN 1 END) AS down_votes,
            uv.vote AS my_vote
     FROM houses
     INNER JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
     INNER JOIN users ON houses.user_id = users.id
     LEFT JOIN votes v ON v.target_type = 'house' AND v.target_id = houses.id
     LEFT JOIN votes uv ON uv.target_type = 'house' AND uv.target_id = houses.id AND uv.user_id = :current_user_id
     GROUP BY houses.id, neighborhoods.name, users.username, uv.vote
     ORDER BY neighborhoods.name ASC, houses.name ASC"
);
$stmtHouses->execute([":current_user_id" => $currentUserId ?? 0]);

$houses = array_map(function ($r) {
    $house = new House($r);
    $house->upVotes = (int)($r["up_votes"] ?? 0);
    $house->downVotes = (int)($r["down_votes"] ?? 0);
    $house->myVote = isset($r["my_vote"]) ? (int)$r["my_vote"] : null;
    return $house;
}, $stmtHouses->fetchAll(PDO::FETCH_ASSOC));
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Case</title>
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

    <h1>Case</h1>

    <?php if ($currentUserId !== null): ?>
        <h2>Aggiungi Casa</h2>
        <form action="houses.php" method="POST">
            <label for="name">Nome / Indirizzo Casa:</label><br>
            <input type="text" id="name" name="name" required><br><br>

            <label for="neighborhood_id">Quartiere:</label><br>
            <select id="neighborhood_id" name="neighborhood_id" required>
                <option value=""> Quartiere </option>
                <?php foreach ($neighborhoods as $n): ?>
                    <option value="<?= $n->id ?>"><?= htmlspecialchars((string)$n) ?> (<?= htmlspecialchars($n->security_level) ?>)</option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="difficulty">Difficoltà:</label><br>
            <input type="text" id="difficulty" name="difficulty" value="Normale" required><br><br>

            <label for="notes">Note:</label><br>
            <input type="text" id="notes" name="notes"><br><br>

            <input type="submit" value="Salva Casa">
        </form>
        <hr>
    <?php endif; ?>

    <h2>Elenco Case</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Casa</th>
                <th>Quartiere</th>
                <th>Difficoltà</th>
                <th>Note</th>
                <th>Autore</th>
                <th>Valutazione</th>
                <th>Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($houses) > 0): ?>
                <?php foreach ($houses as $house): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$house) ?></td>
                        <td><?= htmlspecialchars($house->neighborhood_name ?? "-") ?></td>
                        <td><?= htmlspecialchars($house->difficulty) ?></td>
                        <td><?= htmlspecialchars($house->notes ?? "-") ?></td>
                        <td><?= htmlspecialchars($house->author_name ?? "-") ?></td>
                        <td>
                            <form class="vote-form" method="POST" action="houses.php">
                                <input type="hidden" name="vote_house_id" value="<?= (int)$house->id ?>">
                                <button
                                    type="submit"
                                    name="vote_value"
                                    value="1"
                                    class="vote-btn vote-btn--up <?= $house->myVote === 1 ? "is-active" : "" ?>"
                                    <?= $currentUserId === null ? "disabled" : "" ?>
                                >
                                    <span>👍🏻</span>
                                    <span><?= (int)$house->upVotes ?></span>
                                </button>
                                <button
                                    type="submit"
                                    name="vote_value"
                                    value="-1"
                                    class="vote-btn vote-btn--down <?= $house->myVote === -1 ? "is-active" : "" ?>"
                                    <?= $currentUserId === null ? "disabled" : "" ?>
                                >
                                    <span>👎🏻</span>
                                    <span><?= (int)$house->downVotes ?></span>
                                </button>
                            </form>
                        </td>
                        <td>
                            <?php if ($currentUserId !== null && $house->user_id === $currentUserId): ?>
                                <a href="houses.php?delete=<?= $house->id ?>">Elimina</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7">Nessuna casa nel database</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>