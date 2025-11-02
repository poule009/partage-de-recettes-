<?php
session_start();
require_once 'config.php';

function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $message = sanitizeInput($_POST['message']);

    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Tous les champs sont obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } else {
        try {
            $pdo = connectDB();

            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

            $stmt = $pdo->prepare("INSERT INTO contacts (user_id, name, email, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $email, $message]);

            $success = 'Message envoyé avec succès ! L\'administrateur vous répondra bientôt.';
        } catch (PDOException $e) {
            $error = 'Erreur lors de l\'envoi du message : ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Partage de Recettes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Contactez l'Administrateur</h1>

        <?php if (isset($_SESSION['user_id'])): ?>
            <p>Connecté en tant que : <?php echo htmlspecialchars($_SESSION['username']); ?> | 
            <a href="auth.php?logout=1">Déconnexion</a> | 
            <a href="index.php">Accueil</a></p>
        <?php else: ?>
            <p><a href="auth.php">Se connecter</a> | <a href="index.php">Accueil</a></p>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" class="contact-form">
            <div class="form-group">
                <label for="name">Nom :</label>
                <input type="text" id="name" name="name" value="<?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email :</label>
                <input type="email" id="email" name="email" value="<?php echo isset($_SESSION['user_id']) ? htmlspecialchars($_SESSION['email'] ?? '') : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="message">Message :</label>
                <textarea id="message" name="message" required></textarea>
            </div>
            <button type="submit" class="btn">Envoyer</button>
        </form>
    </div>

    <script src="script.js"></script>
</body>
</html>
