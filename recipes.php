<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit;
}

function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_recipe') {
        $title = sanitizeInput($_POST['title']);
        $ingredients = sanitizeInput($_POST['ingredients']);
        $instructions = sanitizeInput($_POST['instructions']);

        if (empty($title) || empty($ingredients) || empty($instructions)) {
            $error = 'Tous les champs sont obligatoires.';
        } else {
            try {
                $pdo = connectDB();

                // Gestion de l'upload de photo
                $photo_path = null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $photo_name = uniqid() . '_' . basename($_FILES['photo']['name']);
                    $photo_path = $upload_dir . $photo_name;
                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
                }

                $stmt = $pdo->prepare("INSERT INTO recipes (user_id, title, ingredients, instructions, photo) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $title, $ingredients, $instructions, $photo_path]);

                $success = 'Recette ajoutée avec succès !';
            } catch (PDOException $e) {
                $error = 'Erreur lors de l\'ajout de la recette : ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit_recipe') {
        $recipe_id = (int)$_POST['recipe_id'];
        $title = sanitizeInput($_POST['title']);
        $ingredients = sanitizeInput($_POST['ingredients']);
        $instructions = sanitizeInput($_POST['instructions']);

        if (empty($title) || empty($ingredients) || empty($instructions)) {
            $error = 'Tous les champs sont obligatoires.';
        } else {
            try {
                $pdo = connectDB();

                // Vérifier que la recette appartient à l'utilisateur
                $stmt = $pdo->prepare("SELECT id FROM recipes WHERE id = ? AND user_id = ?");
                $stmt->execute([$recipe_id, $user_id]);
                if (!$stmt->fetch()) {
                    $error = 'Recette non trouvée ou accès non autorisé.';
                } else {
                    // Gestion de l'upload de photo
                    $photo_path = null;
                    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = 'uploads/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        $photo_name = uniqid() . '_' . basename($_FILES['photo']['name']);
                        $photo_path = $upload_dir . $photo_name;
                        move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
                    }

                    $stmt = $pdo->prepare("UPDATE recipes SET title = ?, ingredients = ?, instructions = ?, photo = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$title, $ingredients, $instructions, $photo_path, $recipe_id, $user_id]);

                    $success = 'Recette modifiée avec succès !';
                }
            } catch (PDOException $e) {
                $error = 'Erreur lors de la modification de la recette : ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete_recipe') {
        $recipe_id = (int)$_POST['recipe_id'];

        try {
            $pdo = connectDB();

            $stmt = $pdo->prepare("DELETE FROM recipes WHERE id = ? AND user_id = ?");
            $stmt->execute([$recipe_id, $user_id]);

            $success = 'Recette supprimée avec succès !';
        } catch (PDOException $e) {
            $error = 'Erreur lors de la suppression de la recette : ' . $e->getMessage();
        }
    } elseif ($action === 'moderate' && $role === 'admin') {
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
    }
}

// Récupérer les recettes
try {
    $pdo = connectDB();

    if ($role === 'admin') {
        $stmt = $pdo->query("SELECT r.*, u.username FROM recipes r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM recipes WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user_id]);
    }
    $recipes = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Erreur lors de la récupération des recettes : ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Recettes - Partage de Recettes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Mes Recettes</h1>
        <p>Connecté en tant que : <?php echo htmlspecialchars($_SESSION['username']); ?> 
        <?php if ($role === 'admin'): ?>(Admin)<?php endif; ?> | 
        <a href="auth.php?logout=1">Déconnexion</a> | 
        <a href="index.php">Accueil</a></p>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <button id="add-recipe-btn" class="btn">Ajouter une recette</button>

        <div id="add-recipe-form" class="recipe-form" style="display: none;">
            <h2>Ajouter une recette</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_recipe">
                <div class="form-group">
                    <label for="title">Titre :</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="ingredients">Ingrédients :</label>
                    <textarea id="ingredients" name="ingredients" required></textarea>
                </div>
                <div class="form-group">
                    <label for="instructions">Instructions :</label>
                    <textarea id="instructions" name="instructions" required></textarea>
                </div>
                <div class="form-group">
                    <label for="photo">Photo :</label>
                    <input type="file" id="photo" name="photo" accept="image/*">
                </div>
                <button type="submit" class="btn">Ajouter</button>
                <button type="button" id="cancel-add" class="btn">Annuler</button>
            </form>
        </div>

        <h2><?php echo $role === 'admin' ? 'Toutes les recettes' : 'Mes recettes'; ?></h2>
        <div class="recipes-list">
            <?php if (empty($recipes)): ?>
                <p>Aucune recette trouvée.</p>
            <?php else: ?>
                <?php foreach ($recipes as $recipe): ?>
                    <div class="recipe-card">
                        <h3><?php echo htmlspecialchars($recipe['title']); ?></h3>
                        <?php if ($role === 'admin'): ?>
                            <p>Auteur : <?php echo htmlspecialchars($recipe['username']); ?></p>
                            <p>Statut : <?php echo htmlspecialchars($recipe['status']); ?></p>
                        <?php endif; ?>
                        <p><strong>Ingrédients :</strong> <?php echo nl2br(htmlspecialchars($recipe['ingredients'])); ?></p>
                        <p><strong>Instructions :</strong> <?php echo nl2br(htmlspecialchars($recipe['instructions'])); ?></p>
                        <?php if ($recipe['photo']): ?>
                            <img src="<?php echo htmlspecialchars($recipe['photo']); ?>" alt="Photo de la recette" style="max-width: 200px;">
                        <?php endif; ?>
                        <p>Créée le : <?php echo htmlspecialchars($recipe['created_at']); ?></p>

                        <?php if ($role === 'admin' && $recipe['status'] === 'pending'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="moderate">
                                <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" class="btn">Approuver</button>
                            </form>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="moderate">
                                <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="btn">Rejeter</button>
                            </form>
                        <?php elseif ($recipe['user_id'] == $user_id): ?>
                            <button class="edit-recipe-btn btn" data-id="<?php echo $recipe['id']; ?>" data-title="<?php echo htmlspecialchars($recipe['title']); ?>" data-ingredients="<?php echo htmlspecialchars($recipe['ingredients']); ?>" data-instructions="<?php echo htmlspecialchars($recipe['instructions']); ?>">Modifier</button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="delete_recipe">
                                <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                                <button type="submit" class="btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette recette ?')">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="edit-recipe-form" class="recipe-form" style="display: none;">
            <h2>Modifier la recette</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_recipe">
                <input type="hidden" id="edit-recipe-id" name="recipe_id">
                <div class="form-group">
                    <label for="edit-title">Titre :</label>
                    <input type="text" id="edit-title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="edit-ingredients">Ingrédients :</label>
                    <textarea id="edit-ingredients" name="ingredients" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit-instructions">Instructions :</label>
                    <textarea id="edit-instructions" name="instructions" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit-photo">Nouvelle photo :</label>
                    <input type="file" id="edit-photo" name="photo" accept="image/*">
                </div>
                <button type="submit" class="btn">Modifier</button>
                <button type="button" id="cancel-edit" class="btn">Annuler</button>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
