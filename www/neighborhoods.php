<?php
session_start();

include "classes/Neighborhood.php";

// connessione al db --> apre la connessione pdo
$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// utente corrente --> recupera l'id dalla sessione se loggato
$currentUserId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;


// lettura quartieri --> trasforma ogni riga in oggetto neighborhood
$neighborhoods = array_map(
    fn($r) => new Neighborhood($r),
    $pdo->query("SELECT * FROM neighborhoods ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC)
);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Quartieri</title>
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

    <h1>Quartieri</h1>

    <h2>Elenco Quartieri</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Sicurezza</th>
                <th>Descrizione</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($neighborhoods) > 0): ?>
                <?php foreach ($neighborhoods as $n): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$n) ?></td>
                        <td><?= htmlspecialchars($n->security_level) ?></td>
                        <td><?= htmlspecialchars($n->description ?? "-") ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3">Nessun quartiere nel database</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>