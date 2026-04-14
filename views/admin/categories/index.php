<?php
session_start();
require_once dirname(__DIR__, 3) . '/middleware/AuthMiddleware.php';
require_once dirname(__DIR__, 3) . '/models/Category.php';

Dashboard_admin_check_roleConnect();

$CategoryController = new Category();
$categories = $CategoryController->getCategories();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$totalCategories = count($categories);
$totalPages = ceil($totalCategories / $perPage);
$offset = ($page - 1) * $perPage;
$paginatedCategories = array_slice($categories, $offset, $perPage);

$page_title = "Gestion des catégories";

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'ajouter') {
        $category_names = $_POST['category_name'] ?? [];
        $successCount = 0;
        $errorCount = 0;
        
        // Récupérer toutes les catégories existantes pour vérifier les doublons
        $existingCategories = $CategoryController->getCategories();
        $existingNames = array_map(function($cat) {
            return strtolower(trim($cat['category_name']));
        }, $existingCategories);
        
        foreach ($category_names as $name) {
            $name = trim($name);
            if (!empty($name)) {
                // Validation
                if (strlen($name) < 2) {
                    $errorCount++;
                    continue;
                }
                if (strlen($name) > 50) {
                    $errorCount++;
                    continue;
                }
                // Vérifier doublon
                if (in_array(strtolower($name), $existingNames)) {
                    $errorCount++;
                    continue;
                }
                
                $result = $CategoryController->Ajouter_Category($name);
                if ($result > 0) {
                    $successCount++;
                    $existingNames[] = strtolower($name);
                } else {
                    $errorCount++;
                }
            }
        }
        
        if ($successCount > 0) {
            $_SESSION['success'] = "$successCount catégorie(s) ajoutée(s) avec succès";
        }
        if ($errorCount > 0) {
            $_SESSION['error'] = "Erreur lors de l'ajout de $errorCount catégorie(s)";
        }
        
        header("Location: index.php");
        exit;
    }
    
    if ($action === 'modifier') {
        $id = $_POST['id_category'] ?? 0;
        $name = trim($_POST['category_name'] ?? '');
        
        if ($id && $name) {
            // Validation
            if (strlen($name) < 2) {
                $_SESSION['error'] = "Le nom doit contenir au moins 2 caractères";
                header("Location: index.php?edit=form&id=$id");
                exit;
            }
            if (strlen($name) > 50) {
                $_SESSION['error'] = "Le nom ne doit pas dépasser 50 caractères";
                header("Location: index.php?edit=form&id=$id");
                exit;
            }
            
            // Vérifier si le nom existe déjà
            $existingCategories = $CategoryController->getCategories();
            foreach ($existingCategories as $cat) {
                if ($cat['id_category'] != $id && strtolower($cat['category_name']) == strtolower($name)) {
                    $_SESSION['error'] = "Une catégorie avec ce nom existe déjà";
                    header("Location: index.php?edit=form&id=$id");
                    exit;
                }
            }
            
            $result = $CategoryController->Modifier_Category($id, $name);
            if ($result > 0) {
                $_SESSION['success'] = "Catégorie modifiée avec succès";
            } else {
                $_SESSION['error'] = "Aucune modification effectuée";
            }
        } else {
            $_SESSION['error'] = "Données invalides";
        }
        
        header("Location: index.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'supprimer') {
    $id = $_GET['id'] ?? 0;
    
    if ($id) {
        // Vérifier si la catégorie a des voitures
        $voitures = $CategoryController->All_VoituresByCategory($id);
        
        if (count($voitures) > 0) {
            $_SESSION['error'] = 'Impossible de supprimer : cette catégorie contient ' . count($voitures) . ' voiture(s)';
        } else {
            $result = $CategoryController->DeleteCategory($id);
            if ($result > 0) {
                $_SESSION['success'] = 'Catégorie supprimée avec succès';
            } else {
                $_SESSION['error'] = 'Erreur lors de la suppression';
            }
        }
    } else {
        $_SESSION['error'] = "ID de catégorie manquant";
    }
    
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'supprimer') {
    $id = $_POST['id'] ?? 0;
    $result = ['success' => false, 'message' => 'ID manquant'];
    
    if ($id) {
        $voitures = $CategoryController->All_VoituresByCategory($id);
        
        if (count($voitures) > 0) {
            $result = [
                'success' => false,
                'message' => 'Impossible de supprimer : cette catégorie contient ' . count($voitures) . ' voiture(s)'
            ];
        } else {
            $deleteResult = $CategoryController->DeleteCategory($id);
            if ($deleteResult > 0) {
                $result = [
                    'success' => true,
                    'message' => 'Catégorie supprimée avec succès'
                ];
            } else {
                $result = [
                    'success' => false,
                    'message' => 'Erreur lors de la suppression'
                ];
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

// Vérifier si on est en mode édition ou ajout
$showForm = isset($_GET['showForm']) && $_GET['showForm'] === 'add';
$isEditing = isset($_GET['edit']) && $_GET['edit'] === 'form';
$editingCategory = null;

if ($isEditing && isset($_GET['id'])) {
    $editingCategory = $CategoryController->get_One_Category($_GET['id']);
    if (!$editingCategory) {
        $_SESSION['error'] = "Catégorie non trouvée";
        header("Location: index.php");
        exit;
    }
}

ob_start();
?>

<!-- Messages d'alerte -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert success">
        <i class="fas fa-check-circle"></i>
        <span><?= $_SESSION['success'] ?></span>
        <button class="close-alert" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert error">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= $_SESSION['error'] ?></span>
        <button class="close-alert" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if ($showForm || $isEditing): ?>
    <!-- Mode Formulaire uniquement -->
    <div style="display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 200px);">
        <div class="form-container" style="width: 100%; max-width: 600px; margin: 0;">
            <div class="form-header">
                <h2>
                    <i class="fas <?= $isEditing ? 'fa-edit' : 'fa-tag' ?>"></i>
                    <?= $isEditing ? 'Modifier la catégorie' : 'Ajouter une catégorie' ?>
                </h2>
                <p><?= $isEditing ? 'Modifiez le nom de la catégorie' : 'Créez une nouvelle catégorie pour vos véhicules' ?></p>
            </div>

            <form action="index.php?action=<?= $isEditing ? 'modifier' : 'ajouter' ?>" method="POST" id="categoryForm">
                <?php if ($isEditing): ?>
                    <input type="hidden" name="id_category" value="<?= $editingCategory['id_category'] ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="category_name">
                        <i class="fas fa-tag"></i>
                        Nom de la catégorie<?= $isEditing ? '' : ' 1' ?>
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="category_name" 
                           name="category_name<?= $isEditing ? '' : '[]' ?>" 
                           value="<?= $isEditing ? htmlspecialchars($editingCategory['category_name']) : '' ?>"
                           placeholder="Ex: SUV, Berline, Sportive..." 
                           required
                           minlength="2"
                           maxlength="50">
                    <div class="form-text">Minimum 2 caractères, maximum 50 caractères</div>
                </div>

                <?php if (!$isEditing): ?>
                    <div id="additionalCategories"></div>
                <?php endif; ?>

                <div class="form-actions">
                    <?php if (!$isEditing): ?>
                        <button type="button" class="btn btn-secondary" onclick="addCategoryField()">
                            <i class="fas fa-plus"></i>
                            Ajouter un autre
                        </button>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <?= $isEditing ? 'Mettre à jour' : 'Enregistrer' ?>
                    </button>
                    
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <!-- Mode Liste uniquement -->
    
    <!-- En-tête avec statistiques -->
    <div class="stats-grid" style="margin-bottom: 20px;">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-tags"></i>
            </div>
            <div class="stat-details">
                <h3><?= $totalCategories ?></h3>
                <p>Total catégories</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-car"></i>
            </div>
            <div class="stat-details">
                <h3>
                    <?php
                    $totalVoitures = 0;
                    foreach ($categories as $cat) {
                        $voitures = $CategoryController->All_VoituresByCategory($cat['id_category']);
                        $totalVoitures += count($voitures);
                    }
                    echo $totalVoitures;
                    ?>
                </h3>
                <p>Véhicules associés</p>
            </div>
        </div>
    </div>

    <!-- Actions rapides -->
    <div class="quick-actions" style="margin-bottom: 25px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <h2>
                <i class="fas fa-tags"></i>
                Liste des catégories
            </h2>
            <a href="?showForm=add" class="action-card" style="width: auto; padding: 10px 20px; flex-direction: row; margin: 0;">
                <i class="fas fa-plus-circle"></i>
                <span>Nouvelle catégorie</span>
            </a>
        </div>
    </div>

    <!-- Tableau des catégories -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom de la catégorie</th>
                    <th>Véhicules</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($paginatedCategories)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 40px;">
                            <div class="empty-state">
                                <i class="fas fa-folder-open"></i>
                                <h3>Aucune catégorie</h3>
                                <p>Commencez par ajouter votre première catégorie</p>
                                <a href="?showForm=add" class="btn btn-primary">
                                    <i class="fas fa-plus"></i>
                                    Ajouter une catégorie
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($paginatedCategories as $category): 
                        $voitures = $CategoryController->All_VoituresByCategory($category['id_category']);
                        $countVoitures = count($voitures);
                    ?>
                        <tr>
                            <td><strong>#<?= $category['id_category'] ?></strong></td>
                            <td>
                                <i class="fas fa-tag" style="color: var(--primary); margin-right: 10px;"></i>
                                <?= htmlspecialchars($category['category_name']) ?>
                            </td>
                            <td>
                                <span class="badge <?= $countVoitures > 0 ? 'badge-primary' : '' ?>">
                                    <?= $countVoitures ?> véhicule(s)
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="?edit=form&id=<?= $category['id_category'] ?>"
                                       class="btn btn-primary"
                                       style="padding: 8px 12px; font-size: 13px;"
                                       title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    
                                    <?php if ($countVoitures == 0): ?>
                                        <button onclick="confirmDelete(<?= $category['id_category'] ?>, '<?= addslashes($category['category_name']) ?>')"
                                                class="btn btn-danger"
                                                style="padding: 8px 12px; font-size: 13px;"
                                                title="Supprimer">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-danger" 
                                                style="padding: 8px 12px; font-size: 13px; opacity: 0.5; cursor: not-allowed;"
                                                title="Impossible de supprimer : catégorie utilisée"
                                                disabled>
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <a href="?page=<?= max(1, $page-1) ?>" 
               class="pagination-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                <i class="fas fa-chevron-left"></i>
            </a>
            
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?>" 
                   class="pagination-item <?= ($i == $page) ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
            
            <a href="?page=<?= min($totalPages, $page+1) ?>" 
               class="pagination-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    <?php endif; ?>

    <!-- Modal de confirmation de suppression -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Confirmation de suppression</h3>
            </div>
            <div class="modal-body">
                <p>
                    Êtes-vous sûr de vouloir supprimer la catégorie<br>
                    <strong id="categoryName" style="color: var(--primary);"></strong> ?
                </p>
                <p style="margin-top: 10px; font-size: 14px; color: var(--text-light);">
                    Cette action est irréversible.
                </p>
            </div>
            <div class="modal-footer">
                <button onclick="closeModal()" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Annuler
                </button>
                <a id="confirmDeleteBtn" href="#" class="btn btn-danger">
                    <i class="fas fa-trash-alt"></i> Supprimer
                </a>
            </div>
        </div>
    </div>

<?php endif; ?>

<script>
let categoryCount = 1;

function addCategoryField() {
    if (categoryCount >= 5) {
        alert('Vous ne pouvez pas ajouter plus de 5 catégories à la fois.');
        return;
    }
    
    categoryCount++;
    
    const container = document.getElementById('additionalCategories');
    const div = document.createElement('div');
    div.className = 'form-group';
    div.style.marginTop = '15px';
    div.innerHTML = `
        <label for="category_name_${categoryCount}">
            <i class="fas fa-tag"></i>
            Nom de la catégorie ${categoryCount}
            <button type="button" class="btn-remove" onclick="removeCategoryField(this)" style="margin-left: 10px; background: none; border: none; color: #EF4444; cursor: pointer;">
                <i class="fas fa-trash-alt"></i>
            </button>
        </label>
        <input type="text" 
               class="form-control" 
               id="category_name_${categoryCount}" 
               name="category_name[]" 
               placeholder="Ex: SUV, Berline, Sportive..." 
               required
               minlength="2"
               maxlength="50">
    `;
    container.appendChild(div);
}

function removeCategoryField(button) {
    if (categoryCount > 1) {
        button.closest('.form-group').remove();
        categoryCount--;
    }
}

function confirmDelete(id, name) {
    document.getElementById('categoryName').innerHTML = name;
    document.getElementById('confirmDeleteBtn').href = '?action=supprimer&id=' + id;
    document.getElementById('deleteModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    return false;
}

function closeModal() {
    document.getElementById('deleteModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Fermeture du modal en cliquant en dehors
window.onclick = function(event) {
    var modal = document.getElementById('deleteModal');
    if (event.target == modal) {
        closeModal();
    }
}

// Fermeture avec la touche Echap
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
});

// Validation du formulaire
document.getElementById('categoryForm')?.addEventListener('submit', function(e) {
    const inputs = this.querySelectorAll('input[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else if (input.value.length < 2) {
            input.classList.add('error');
            isValid = false;
            alert('Le nom doit contenir au moins 2 caractères');
        } else if (input.value.length > 50) {
            input.classList.add('error');
            isValid = false;
            alert('Le nom ne doit pas dépasser 50 caractères');
        } else {
            input.classList.remove('error');
        }
    });
    
    if (!isValid) {
        e.preventDefault();
    } else if (this.querySelector('button[type="submit"]')) {
        const btn = this.querySelector('button[type="submit"]');
        btn.innerHTML = '<span class="spinner"></span> ' + (btn.textContent.includes('Mettre') ? 'Modification...' : 'Enregistrement...');
        btn.disabled = true;
    }
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/admin_header.php';
?>

