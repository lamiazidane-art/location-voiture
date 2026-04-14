<?php
session_start();
require_once dirname(__DIR__, 3) . '/middleware/AuthMiddleware.php';
require_once dirname(__DIR__, 3) . '/models/Marque.php';

Dashboard_admin_check_roleConnect();

$marqueModel = new Marque();
$marques = $marqueModel->getAllMarques();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$totalMarques = count($marques);
$totalPages = (int) ceil($totalMarques / $perPage);
$offset = ($page - 1) * $perPage;
$paginatedMarques = array_slice($marques, $offset, $perPage);

$page_title = "Gestion des marques";

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';

    $uploadDir = dirname(__DIR__, 3) . '/assets/uploads/marques/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $saveLogo = function($file) use ($uploadDir) {
        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }
        $safeName = uniqid('marque_', true) . '.' . $ext;
        $target = $uploadDir . $safeName;
        if (move_uploaded_file($file['tmp_name'], $target)) {
            return 'assets/uploads/marques/' . $safeName;
        }
        return null;
    };

    if ($action === 'ajouter') {
        $marque_names = $_POST['marque_name'] ?? [];
        $marque_logos = $_POST['marque_logo'] ?? [];
        $marque_logo_files = $_FILES['marque_logo_file'] ?? null;
        $successCount = 0;
        $errorCount = 0;

        $existingMarques = $marqueModel->getAllMarques();
        $existingNames = array_map(function($m) {
            return strtolower(trim($m['nom']));
        }, $existingMarques);

        foreach ($marque_names as $index => $name) {
            $name = trim($name);
            $logo = isset($marque_logos[$index]) ? trim($marque_logos[$index]) : null;
            if ($marque_logo_files && isset($marque_logo_files['name'][$index]) && $marque_logo_files['name'][$index]) {
                $file = [
                    'name' => $marque_logo_files['name'][$index],
                    'type' => $marque_logo_files['type'][$index] ?? '',
                    'tmp_name' => $marque_logo_files['tmp_name'][$index],
                    'error' => $marque_logo_files['error'][$index],
                    'size' => $marque_logo_files['size'][$index] ?? 0,
                ];
                $uploaded = $saveLogo($file);
                if ($uploaded) {
                    $logo = $uploaded;
                }
            }

            if (!empty($name)) {
                if (strlen($name) < 2 || strlen($name) > 50) {
                    $errorCount++;
                    continue;
                }
                if (in_array(strtolower($name), $existingNames)) {
                    $errorCount++;
                    continue;
                }

            $result = $marqueModel->AjouterMarque($name, $logo ?: null);
            if (is_numeric($result) && $result > 0) {
                $successCount++;
                $existingNames[] = strtolower($name);
                } else {
                    $errorCount++;
                }
            }
        }

        if ($successCount > 0) {
            $_SESSION['success'] = "$successCount marque(s) ajoutee(s) avec succes";
        }
        if ($errorCount > 0) {
            $_SESSION['error'] = "Erreur lors de l'ajout de $errorCount marque(s)";
        }

        header("Location: index.php");
        exit;
    }

    if ($action === 'modifier') {
        $id = $_POST['id_marque'] ?? 0;
        $name = trim($_POST['marque_name'] ?? '');
        $logo = trim($_POST['marque_logo'] ?? '');
        if (isset($_FILES['marque_logo_file']) && $_FILES['marque_logo_file']['name']) {
            $uploaded = $saveLogo($_FILES['marque_logo_file']);
            if ($uploaded) {
                $logo = $uploaded;
            }
        }

        if ($id && $name) {
            if (strlen($name) < 2 || strlen($name) > 50) {
                $_SESSION['error'] = "Le nom doit contenir entre 2 et 50 caracteres";
                header("Location: index.php?edit=form&id=$id");
                exit;
            }

            $existingMarques = $marqueModel->getAllMarques();
            foreach ($existingMarques as $m) {
                if ($m['id_marque'] != $id && strtolower($m['nom']) === strtolower($name)) {
                    $_SESSION['error'] = "Une marque avec ce nom existe deja";
                    header("Location: index.php?edit=form&id=$id");
                    exit;
                }
            }

            $result = $marqueModel->ModifierMarque($id, $name, $logo ?: null);
            if ($result > 0) {
                $_SESSION['success'] = "Marque modifiee avec succes";
            } else {
                $_SESSION['warning'] = "Aucune modification effectuee";
            }
        } else {
            $_SESSION['error'] = "Donnees invalides";
        }

        header("Location: index.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'supprimer') {
    $id = $_GET['id'] ?? 0;

    if ($id) {
        $countCars = $marqueModel->countAssociatedCars($id);
        if ($countCars > 0) {
            $_SESSION['error'] = "Impossible de supprimer : cette marque contient $countCars voiture(s)";
        } else {
            $result = $marqueModel->SupprimerMarque($id);
            if (is_numeric($result) && $result > 0) {
                $_SESSION['success'] = "Marque supprimee avec succes";
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression";
            }
        }
    } else {
        $_SESSION['error'] = "ID de marque manquant";
    }

    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'supprimer') {
    $id = $_POST['id'] ?? 0;
    $result = ['success' => false, 'message' => 'ID manquant'];

    if ($id) {
        $countCars = $marqueModel->countAssociatedCars($id);
        if ($countCars > 0) {
            $result = [
                'success' => false,
                'message' => "Impossible de supprimer : cette marque contient $countCars voiture(s)"
            ];
        } else {
            $deleteResult = $marqueModel->SupprimerMarque($id);
            if (is_numeric($deleteResult) && $deleteResult > 0) {
                $result = [
                    'success' => true,
                    'message' => 'Marque supprimee avec succes'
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

// Mode ajout / edition
$showForm = isset($_GET['showForm']) && $_GET['showForm'] === 'add';
$isEditing = isset($_GET['edit']) && $_GET['edit'] === 'form';
$editingMarque = null;

if ($isEditing && isset($_GET['id'])) {
    $editingMarque = $marqueModel->getMarqueId($_GET['id']);
    if (!$editingMarque) {
        $_SESSION['error'] = "Marque non trouvee";
        header("Location: index.php");
        exit;
    }
}

ob_start();
?>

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
    <div style="display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 200px);">
        <div class="form-container" style="width: 100%; max-width: 600px; margin: 0;">
            <div class="form-header">
                <h2>
                    <i class="fas <?= $isEditing ? 'fa-edit' : 'fa-tag' ?>"></i>
                    <?= $isEditing ? 'Modifier la marque' : 'Ajouter une marque' ?>
                </h2>
                <p><?= $isEditing ? 'Modifiez les informations de la marque' : 'Creez une nouvelle marque pour vos vehicules' ?></p>
            </div>

            <form action="index.php?action=<?= $isEditing ? 'modifier' : 'ajouter' ?>" method="POST" id="marqueForm" enctype="multipart/form-data">
                <?php if ($isEditing): ?>
                    <input type="hidden" name="id_marque" value="<?= $editingMarque['id_marque'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="marque_name">
                        <i class="fas fa-tag"></i>
                        Nom de la marque<?= $isEditing ? '' : ' 1' ?>
                    </label>
                    <input type="text"
                           class="form-control"
                           id="marque_name"
                           name="marque_name<?= $isEditing ? '' : '[]' ?>"
                           value="<?= $isEditing ? htmlspecialchars($editingMarque['nom']) : '' ?>"
                           placeholder="Ex: Audi, BMW, Mercedes..."
                           required
                           minlength="2"
                           maxlength="50">
                    <div class="form-text">Minimum 2 caracteres, maximum 50 caracteres</div>
                </div>

                <div class="form-group">
                    <label for="marque_logo">
                        <i class="fas fa-image"></i>
                        Logo (URL ou chemin)<?= $isEditing ? '' : ' 1' ?>
                    </label>
                    <input type="text"
                           class="form-control"
                           id="marque_logo"
                           name="marque_logo<?= $isEditing ? '' : '[]' ?>"
                           value="<?= $isEditing ? htmlspecialchars($editingMarque['logo'] ?? '') : '' ?>"
                           placeholder="Ex: assets/images/brands/audi.svg">
                </div>
                <div class="form-group">
                    <label for="marque_logo_file">
                        <i class="fas fa-upload"></i>
                        Logo (fichier)<?= $isEditing ? '' : ' 1' ?>
                    </label>
                    <input type="file"
                           class="form-control"
                           id="marque_logo_file"
                           name="marque_logo_file<?= $isEditing ? '' : '[]' ?>"
                           accept=".jpg,.jpeg,.png,.webp,.svg">
                </div>

                <?php if (!$isEditing): ?>
                    <div id="additionalMarques"></div>
                <?php endif; ?>

                <div class="form-actions">
                    <?php if (!$isEditing): ?>
                        <button type="button" class="btn btn-secondary" onclick="addMarqueField()">
                            <i class="fas fa-plus"></i>
                            Ajouter une autre
                        </button>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <?= $isEditing ? 'Mettre a jour' : 'Enregistrer' ?>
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

    <div class="stats-grid" style="margin-bottom: 20px;">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-tags"></i>
            </div>
            <div class="stat-details">
                <h3><?= $totalMarques ?></h3>
                <p>Total marques</p>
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
                    foreach ($marques as $m) {
                        $totalVoitures += $marqueModel->countAssociatedCars($m['id_marque']);
                    }
                    echo $totalVoitures;
                    ?>
                </h3>
                <p>Vehicules associes</p>
            </div>
        </div>
    </div>

    <div class="quick-actions" style="margin-bottom: 25px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <h2>
                <i class="fas fa-tags"></i>
                Liste des marques
            </h2>
            <a href="add.php" class="action-card" style="width: auto; padding: 10px 20px; flex-direction: row; margin: 0;">
                <i class="fas fa-plus-circle"></i>
                <span>Nouvelle marque</span>
            </a>
        </div>
    </div>

    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Logo</th>
                    <th>Nom de la marque</th>
                    <th>Vehicules</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($paginatedMarques)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 40px;">
                            <div class="empty-state">
                                <i class="fas fa-folder-open"></i>
                                <h3>Aucune marque</h3>
                                <p>Commencez par ajouter votre première marque</p>
                                <a href="add.php" class="btn btn-primary">
                                    <i class="fas fa-plus"></i>
                                    Ajouter une marque
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($paginatedMarques as $marque):
                        $countVoitures = $marqueModel->countAssociatedCars($marque['id_marque']);
                        $logoPath = !empty($marque['logo']) ? $marque['logo'] : '/location/assets/images/brands/audi.svg';
                        if (!empty($logoPath) && strpos($logoPath, 'http') !== 0 && strpos($logoPath, '/location/') !== 0 && strpos($logoPath, '/') !== 0) {
                            $logoPath = '/location/' . ltrim($logoPath, '/');
                        }
                    ?>
                        <tr>
                            <td><strong>#<?= $marque['id_marque'] ?></strong></td>
                            <td>
                                <img src="<?= htmlspecialchars($logoPath) ?>" alt="<?= htmlspecialchars($marque['nom']) ?>" style="width: 40px; height: 40px; object-fit: contain; border-radius: 8px; background: #f5f7fa; padding: 4px;">
                            </td>
                            <td>
                                <i class="fas fa-tag" style="color: var(--primary); margin-right: 10px;"></i>
                                <?= htmlspecialchars($marque['nom']) ?>
                            </td>
                            <td>
                                <span class="badge <?= $countVoitures > 0 ? 'badge-primary' : '' ?>">
                                    <?= $countVoitures ?> vehicule(s)
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="?edit=form&id=<?= $marque['id_marque'] ?>"
                                       class="btn btn-primary"
                                       style="padding: 8px 12px; font-size: 13px;"
                                       title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <?php if ($countVoitures == 0): ?>
                                        <button onclick="confirmDelete(<?= $marque['id_marque'] ?>, '<?= addslashes($marque['nom']) ?>')"
                                                class="btn btn-danger"
                                                style="padding: 8px 12px; font-size: 13px;"
                                                title="Supprimer">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-danger"
                                                style="padding: 8px 12px; font-size: 13px; opacity: 0.5; cursor: not-allowed;"
                                                title="Impossible de supprimer : marque utilisee"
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

    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Confirmation de suppression</h3>
            </div>
            <div class="modal-body">
                <p>
                    Etes-vous sur de vouloir supprimer la marque<br>
                    <strong id="marqueName" style="color: var(--primary);"></strong> ?
                </p>
                <p style="margin-top: 10px; font-size: 14px; color: var(--text-light);">
                    Cette action est irreversible.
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
let marqueCount = 1;

function addMarqueField() {
    if (marqueCount >= 5) {
        alert('Vous ne pouvez pas ajouter plus de 5 marques a la fois.');
        return;
    }

    marqueCount++;
    const container = document.getElementById('additionalMarques');
    const div = document.createElement('div');
    div.className = 'form-group';
    div.style.marginTop = '15px';
    div.innerHTML = `
        <label for="marque_name_${marqueCount}">
            <i class="fas fa-tag"></i>
            Nom de la marque ${marqueCount}
            <button type="button" class="btn-remove" onclick="removeMarqueField(this)" style="margin-left: 10px; background: none; border: none; color: #EF4444; cursor: pointer;">
                <i class="fas fa-trash-alt"></i>
            </button>
        </label>
        <input type="text"
               class="form-control"
               id="marque_name_${marqueCount}"
               name="marque_name[]"
               placeholder="Ex: Audi, BMW, Mercedes..."
               required
               minlength="2"
               maxlength="50">
        <div class="form-group" style="margin-top: 10px;">
            <label for="marque_logo_${marqueCount}">
                <i class="fas fa-image"></i>
                Logo (URL ou chemin) ${marqueCount}
            </label>
            <input type="text"
                   class="form-control"
                   id="marque_logo_${marqueCount}"
                   name="marque_logo[]"
                   placeholder="Ex: assets/images/brands/audi.svg">
        </div>
        <div class="form-group" style="margin-top: 10px;">
            <label for="marque_logo_file_${marqueCount}">
                <i class="fas fa-upload"></i>
                Logo (fichier) ${marqueCount}
            </label>
            <input type="file"
                   class="form-control"
                   id="marque_logo_file_${marqueCount}"
                   name="marque_logo_file[]"
                   accept=".jpg,.jpeg,.png,.webp,.svg">
        </div>
    `;
    container.appendChild(div);
}

function removeMarqueField(button) {
    if (marqueCount > 1) {
        button.closest('.form-group').remove();
        marqueCount--;
    }
}

function confirmDelete(id, name) {
    document.getElementById('marqueName').innerHTML = name;
    document.getElementById('confirmDeleteBtn').href = '?action=supprimer&id=' + id;
    document.getElementById('deleteModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    return false;
}

function closeModal() {
    document.getElementById('deleteModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

window.onclick = function(event) {
    var modal = document.getElementById('deleteModal');
    if (event.target == modal) {
        closeModal();
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
});

document.getElementById('marqueForm')?.addEventListener('submit', function(e) {
    const inputs = this.querySelectorAll('input[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else if (input.value.length < 2) {
            input.classList.add('error');
            isValid = false;
            alert('Le nom doit contenir au moins 2 caracteres');
        } else if (input.value.length > 50) {
            input.classList.add('error');
            isValid = false;
            alert('Le nom ne doit pas depasser 50 caracteres');
        } else {
            input.classList.remove('error');
        }
    });

    if (!isValid) {
        e.preventDefault();
    } else if (this.querySelector('button[type=\"submit\"]')) {
        const btn = this.querySelector('button[type=\"submit\"]');
        btn.innerHTML = '<span class=\"spinner\"></span> ' + (btn.textContent.includes('Mettre') ? 'Modification...' : 'Enregistrement...');
        btn.disabled = true;
    }
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/admin_header.php';
?>
