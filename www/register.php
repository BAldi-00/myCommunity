<?php
session_start();

$pdo = new PDO("
    mysql:host=db;
    dbname=community;
    ",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$errorMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $errorMessage = "Inserisci nome utente e password.";
    } else {
        $sql = "SELECT id FROM users WHERE username = ?";

        $check = $pdo->prepare($sql);
        $check->execute([$username]);

        if ($check->fetch(PDO::FETCH_OBJ)) {
            $errorMessage = "Nome utente già esistente.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
            $ins->execute([$username, $hash]);
            $errorMessage = "Registrazione completata. Ora puoi effettuare il login.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Registrazione - Thief Simulator</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>

    <nav>
    <a href="index.php">Home</a> |
    <a href="login.php">Login</a> |
    <a href="register.php">Registrazione</a> |
    <a href="insert.php">Inserisci</a> |
    <a href="edit.php">Modifica / Elimina</a>
    <!-- aggiunge pulsante logout se l utente è loggato -->
    <?php if (isset($_SESSION["user_id"])): ?>
        | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION["username"] ?? "") ?>)</a>
    <?php endif; ?>

</nav>
<hr>

    <h1>Registrazione</h1>

    <?php if ($errorMessage !== ""): ?>
        <p><strong><?=htmlspecialchars($errorMessage)?></strong></p>
    <?php endif; ?>

    <form action="register.php" method="POST">
        
        <!-- nome utente -->
        <label for="username">Nome utente:</label><br>
        <input type="text" id="username" name="username" required><br><br>

        <!-- password -->
        <label for="password">Password:</label><br>
        <input type="password" id="password" name="password" required><br><br>

        <!-- invio dati -->
        <input type="submit" value="Accedi">
    </form>

</body>
</html>