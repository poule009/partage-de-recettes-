<?php
session_start();
require_once 'config.php';

// Récupérer toutes les recettes pour les utilisateurs connectés (approuvées et en attente)
$recipes = [];
if (isset($_SESSION['user_id'])) {
    try {
        $pdo = connectDB();
        $stmt = $pdo->query("SELECT r.*, u.username FROM recipes r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
        $recipes = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Erreur lors de la récupération des recettes : ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🍳 Partage de Recettes - Découvrez de nouvelles saveurs !</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php if (isset($_SESSION['user_id'])): ?>
            <div style="text-align: right; margin-bottom: 20px;">
                <p style="color: white; font-weight: 500;">
                    👋 Connecté en tant que : <?php echo htmlspecialchars($_SESSION['username']); ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>(Admin)<?php endif; ?> |
                    <a href="auth.php?logout=1" style="color: #FF6B6B; text-decoration: none;">Déconnexion</a>
                </p>
            </div>

            <nav>
                <a href="recipes.php" class="btn">📝 Mes Recettes</a>
                <a href="contact.php" class="btn">💬 Contact</a>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="admin.php" class="btn">⚙️ Administration</a>
                <?php endif; ?>
            </nav>

            <div class="hero">
                <h1>🍽️ Bienvenue sur Partage de Recettes !</h1>
                <p>Découvrez des recettes délicieuses partagées par notre communauté culinaire. Ajoutez vos propres créations et inspirez les autres !</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <h2>⭐ Toutes les Recettes</h2>
            <div class="recipes-list">
                <?php if (empty($recipes)): ?>
                    <p style="text-align: center; color: white; font-size: 1.1em;">Aucune recette pour le moment. Soyez le premier à partager !</p>
                <?php else: ?>
                    <?php foreach ($recipes as $recipe): ?>
                        <div class="recipe-card">
                            <h3><?php echo htmlspecialchars($recipe['title']); ?></h3>
                            <p class="author">👨‍🍳 Par <?php echo htmlspecialchars($recipe['username']); ?></p>
                            <div class="ingredients">
                                <strong>🥕 Ingrédients :</strong><br>
                                <?php echo nl2br(htmlspecialchars($recipe['ingredients'])); ?>
                            </div>
                            <div class="instructions">
                                <strong>📋 Instructions :</strong><br>
                                <?php echo nl2br(htmlspecialchars($recipe['instructions'])); ?>
                            </div>
                            <?php if ($recipe['photo']): ?>
                                <img src="<?php echo htmlspecialchars($recipe['photo']); ?>" alt="Photo de la recette">
                            <?php endif; ?>
                            <p class="date">📅 Créée le : <?php echo htmlspecialchars($recipe['created_at']); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="hero">
                <h1>🍳 Partage de Recettes</h1>
                <p>Rejoignez notre communauté culinaire ! Inscrivez-vous pour découvrir et partager des recettes délicieuses.</p>
                <nav>
                    <a href="auth.php" class="btn" style="font-size: 1.2em; padding: 15px 30px;">🚀 Se connecter / S'inscrire</a>
                    <a href="contact.php" class="btn" style="font-size: 1.2em; padding: 15px 30px;">💬 Contact</a>
                </nav>
            </div>
        <?php endif; ?>
    </div>

    <script src="script.js"></script>
</body>
</html>
