<?php
session_start();

$pdo = new PDO("
    mysql:host=db;
    dbname=community;
    charset=utf8mb4
    ",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$errorMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_OBJ);

    if ($user && password_verify($password, $user->password_hash)) {
        $_SESSION['user_id'] = (int)$user->id;
        $_SESSION['username'] = $user->username;
        header("Location: index.php");
        exit;
    } else {
        $errorMessage = "Credenziali non valide.";
    }
}
?>


<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Login - Thief Simulator</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>

    <nav>
    <a href="index.php">Home</a> |
    <a href="login.php">Login</a> |
    <a href="register.php">Registrazione</a> |
    <a href="insert.php">Inserisci</a> |
    <a href="edit.php">Modifica / Elimina</a>
    <?php if (isset($_SESSION['user_id'])): ?>
        | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['username'] ?? '') ?>)</a>
    <?php endif; ?>
</nav>
<hr>

    <h1>Login</h1>

    <?php if ($errorMessage !== ""): ?>
        <p><strong><?=htmlspecialchars($errorMessage)?></strong></p>
    <?php endif; ?>

    <form action="login.php" method="POST">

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