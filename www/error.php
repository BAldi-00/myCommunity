<?php
session_start();
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Errore Login - Thief Simulator</title>
    <link rel="stylesheet" href="style/style.css?v=2">
</head>
<body>

    <nav>
        <a href="index.php">Home</a> |
        <a href="houses.php">Case e Quartieri</a> |
        <a href="login.php">Login</a> |
        <a href="register.php">Registrazione</a> |
        <a href="insert.php">Inserisci</a> |
        <a href="edit.php">Modifica / Elimina</a>
    </nav>
    <hr>

    <h1>Errore di accesso</h1>

    <div class="error-box">
        <p><strong>ACCESSO NEGATO:</strong> Nome utente o password non validi</p>
        <p>Ritenta sarai più fortunato</p>
        <a class="btn-retry" href="login.php">Login</a>
    </div>

</body>
</html>