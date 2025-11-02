<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: auth.php');
    exit;
}

function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'moderate_recipe') {
        $recipe_id = (int)$_POST['recipe_id'];
        $status = $_POST['status'];

        if (in_array($status, ['approved', 'rejected'])) {
            try {
                $pdo = connectDB();

                $stmt = $pdo->prepare("UPDATE recipes SET status = ? WHERE id = ?");
                $stmt->execute([$status, $recipe_id]);

                $success = 'Statut de la recette mis à jour.';
            } catch (PDOException $e) {
                $error = 'Erreur lors de la modération : ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete_recipe') {
        $recipe_id = (int)$_POST['recipe_id'];

        try {
            $pdo = connectDB();

            $stmt = $pdo->prepare("DELETE FROM recipes WHERE id = ?");
            $stmt->execute([$recipe_id]);

            $success = 'Recette supprimée avec succès !';
        } catch (PDOException $e) {
            $error = 'Erreur lors de la suppression de la recette : ' . $e->getMessage();
        }
    }
}

// Récupérer les messages de contact
try {
    $pdo = connectDB();

    $stmt = $pdo->query("SELECT c.*, u.username FROM contacts c LEFT JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC");
    $contacts = $stmt->fetchAll();

    // Récupérer les recettes en attente de modération
    $stmt = $pdo->query("SELECT r.*, u.username FROM recipes r JOIN users u ON r.user_id = u.id WHERE r.status = 'pending' ORDER BY r.created_at DESC");
    $pending_recipes = $stmt->fetchAll();

    // Récupérer toutes les recettes
    $stmt = $pdo->query("SELECT r.*, u.username FROM recipes r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
    $all_recipes = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Erreur lors de la récupération des données : ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Partage de Recettes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Panneau d'Administration</h1>
        <p>Connecté en tant que : <?php echo htmlspecialchars($_SESSION['username']); ?> (Admin) | 
        <a href="auth.php?logout=1">Déconnexion</a> | 
        <a href="index.php">Accueil</a></p>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="admin-tabs">
            <button id="pending-tab" class="tab active">Recettes en attente</button>
            <button id="all-recipes-tab" class="tab">Toutes les recettes</button>
            <button id="contacts-tab" class="tab">Messages de contact</button>
        </div>

        <div id="pending-recipes" class="admin-section">
            <h2>Recettes en attente de modération</h2>
            <?php if (empty($pending_recipes)): ?>
                <p>Aucune recette en attente.</p>
            <?php else: ?>
                <?php foreach ($pending_recipes as $recipe): ?>
                    <div class="recipe-card">
                        <h3><?php echo htmlspecialchars($recipe['title']); ?></h3>
                        <p>Auteur : <?php echo htmlspecialchars($recipe['username']); ?></p>
                        <p><strong>Ingrédients :</strong> <?php echo nl2br(htmlspecialchars($recipe['ingredients'])); ?></p>
                        <p><strong>Instructions :</strong> <?php echo nl2br(htmlspecialchars($recipe['instructions'])); ?></p>
                        <?php if ($recipe['photo']): ?>
                            <img src="<?php echo htmlspecialchars($recipe['photo']); ?>" alt="Photo de la recette" style="max-width: 200px;">
                        <?php endif; ?>
                        <p>Créée le : <?php echo htmlspecialchars($recipe['created_at']); ?></p>

                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="moderate_recipe">
                            <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                            <input type="hidden" name="status" value="approved">
                            <button type="submit" class="btn">Approuver</button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="moderate_recipe">
                            <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                            <input type="hidden" name="status" value="rejected">
                            <button type="submit" class="btn">Rejeter</button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete_recipe">
                            <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                            <button type="submit" class="btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette recette ?')">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="all-recipes" class="admin-section" style="display: none;">
            <h2>Toutes les recettes</h2>
            <?php if (empty($all_recipes)): ?>
                <p>Aucune recette trouvée.</p>
            <?php else: ?>
                <?php foreach ($all_recipes as $recipe): ?>
                    <div class="recipe-card">
                        <h3><?php echo htmlspecialchars($recipe['title']); ?></h3>
                        <p>Auteur : <?php echo htmlspecialchars($recipe['username']); ?></p>
                        <p>Statut : <?php echo htmlspecialchars($recipe['status']); ?></p>
                        <p><strong>Ingrédients :</strong> <?php echo nl2br(htmlspecialchars($recipe['ingredients'])); ?></p>
                        <p><strong>Instructions :</strong> <?php echo nl2br(htmlspecialchars($recipe['instructions'])); ?></p>
                        <?php if ($recipe['photo']): ?>
                            <img src="<?php echo htmlspecialchars($recipe['photo']); ?>" alt="Photo de la recette" style="max-width: 200px;">
                        <?php endif; ?>
                        <p>Créée le : <?php echo htmlspecialchars($recipe['created_at']); ?></p>

                        <?php if ($recipe['status'] !== 'approved'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="moderate_recipe">
                                <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" class="btn">Approuver</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete_recipe">
                            <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                            <button type="submit" class="btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette recette ?')">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="contacts" class="admin-section" style="display: none;">
            <h2>Messages de contact</h2>
            <?php if (empty($contacts)): ?>
                <p>Aucun message de contact.</p>
            <?php else: ?>
                <?php foreach ($contacts as $contact): ?>
                    <div class="contact-card">
                        <h3>De : <?php echo htmlspecialchars($contact['name']); ?> (<?php echo htmlspecialchars($contact['email']); ?>)</h3>
                        <?php if ($contact['username']): ?>
                            <p>Utilisateur : <?php echo htmlspecialchars($contact['username']); ?></p>
                        <?php endif; ?>
                        <p><strong>Message :</strong> <?php echo nl2br(htmlspecialchars($contact['message'])); ?></p>
                        <p>Envoyé le : <?php echo htmlspecialchars($contact['created_at']); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
