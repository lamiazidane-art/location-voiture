<?php
session_start();
require_once dirname(__DIR__, 3) . '/middleware/AuthMiddleware.php';
require_once dirname(__DIR__, 3) . '/models/Marque.php';

Dashboard_admin_check_roleConnect();

$marqueModel = new Marque();
$page_title = "Ajouter une marque";

// Traitement du formulaire
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $logo_file = $_FILES['logo'] ?? null;
    
    // Validation du nom
    if (empty($nom)) {
        $error = "Le nom de la marque est obligatoire";
    } elseif (strlen($nom) < 2 || strlen($nom) > 50) {
        $error = "Le nom doit contenir entre 2 et 50 caractères";
    }
    
    // Vérifier si la marque existe déjà
    if (!$error) {
        $existingMarques = $marqueModel->getAllMarques();
        foreach ($existingMarques as $m) {
            if (strtolower(trim($m['nom'])) === strtolower($nom)) {
                $error = "Cette marque existe déjà";
                break;
            }
        }
    }
    
    // Gérer l'upload du logo
    $logo_path = null;
    if (!$error && isset($logo_file['name']) && $logo_file['name']) {
        if ($logo_file['error'] !== UPLOAD_ERR_OK) {
            $error = "Erreur lors de l'upload du fichier";
        } else {
            // Valider le type de fichier
            $ext = strtolower(pathinfo($logo_file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];
            
            if (!in_array($ext, $allowed)) {
                $error = "Format d'image non autorisé. Formats acceptés : JPG, PNG, WebP, SVG, GIF";
            } elseif ($logo_file['size'] > 5 * 1024 * 1024) { // 5MB
                $error = "Le fichier ne doit pas dépasser 5 MB";
            }
            
            // Créer le répertoire s'il n'existe pas
            if (!$error) {
                $uploadDir = dirname(__DIR__, 3) . '/assets/uploads/marques/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                // Générer un nom unique
                $filename = uniqid('marque_', true) . '.' . $ext;
                $target = $uploadDir . $filename;
                
                if (move_uploaded_file($logo_file['tmp_name'], $target)) {
                    $logo_path = 'assets/uploads/marques/' . $filename;
                } else {
                    $error = "Erreur lors de la sauvegarde du fichier";
                }
            }
        }
    }
    
    // Ajouter la marque si pas d'erreur
    if (!$error) {
        $result = $marqueModel->AjouterMarque($nom, $logo_path);
        if (is_numeric($result) && $result > 0) {
            $success = true;
            $_SESSION['success'] = "Marque ajoutée avec succès !";
            // Rediriger vers la liste des marques
            header("Location: index.php");
            exit;
        } else {
            $error = "Erreur lors de l'ajout de la marque";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Admin</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .add-marque-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .add-marque-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .add-marque-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .add-marque-header p {
            color: #666;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group label i {
            margin-right: 6px;
            color: #5578a0;
        }

        .form-group input[type="text"],
        .form-group input[type="file"] {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="file"]:focus {
            outline: none;
            border-color: #5578a0;
            box-shadow: 0 0 0 3px rgba(85, 120, 160, 0.1);
        }

        .form-group input[type="file"] {
            padding: 8px;
            cursor: pointer;
        }

        .form-text {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }

        .preview-container {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            text-align: center;
            display: none;
        }

        .preview-container.show {
            display: block;
        }

        .preview-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit {
            background: #5578a0;
            color: white;
        }

        .btn-submit:hover {
            background: #3a5a7a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(85, 120, 160, 0.3);
        }

        .btn-cancel {
            background: #f0f0f0;
            color: #333;
            text-decoration: none;
        }

        .btn-cancel:hover {
            background: #e0e0e0;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert i {
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="add-marque-container">
        <div class="add-marque-header">
            <h1><i class="fas fa-tag"></i> Ajouter une marque</h1>
            <p>Créez une nouvelle marque pour vos véhicules</p>
        </div>

        <?php if ($error): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="nom">
                    <i class="fas fa-pen"></i> Nom de la marque
                </label>
                <input type="text"
                       id="nom"
                       name="nom"
                       placeholder="Ex: Audi, BMW, Mercedes, Toyota..."
                       value="<?= isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : '' ?>"
                       required
                       minlength="2"
                       maxlength="50">
                <div class="form-text">Minimum 2 caractères, maximum 50 caractères</div>
            </div>

            <div class="form-group">
                <label for="logo">
                    <i class="fas fa-image"></i> Logo (fichier image)
                </label>
                <input type="file"
                       id="logo"
                       name="logo"
                       accept=".jpg,.jpeg,.png,.webp,.svg,.gif"
                       onchange="previewImage(event)">
                <div class="form-text">Formats acceptés : JPG, PNG, WebP, SVG, GIF (max 5 MB)</div>
                
                <div id="preview" class="preview-container">
                    <img id="previewImage" class="preview-image" alt="Aperçu du logo">
                    <p id="previewName" style="font-size: 12px; color: #666;"></p>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-submit">
                    <i class="fas fa-plus"></i> Ajouter la marque
                </button>
                <a href="index.php" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Annuler
                </a>
            </div>
        </form>
    </div>

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('preview');
            const previewImage = document.getElementById('previewImage');
            const previewName = document.getElementById('previewName');

            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    previewName.textContent = 'Fichier : ' + file.name;
                    preview.classList.add('show');
                };
                reader.readAsDataURL(file);
            } else {
                preview.classList.remove('show');
            }
        }
    </script>
</body>
</html>