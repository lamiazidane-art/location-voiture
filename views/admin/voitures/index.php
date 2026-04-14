<?php
session_start();
require_once dirname(__DIR__, 3) . '/middleware/AuthMiddleware.php';
require_once dirname(__DIR__, 3) . '/models/Voiture.php';
require_once dirname(__DIR__, 3) . '/models/Category.php';
require_once dirname(__DIR__, 3) . '/models/Marque.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$showForm = isset($_GET['action']) && $_GET['action'] === 'ajouter';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

$ListVoitureController = new Voiture();
$listVoiture = $ListVoitureController->getVoitures($page);

$totalLignes = $ListVoitureController->Nbr_Voiture();
$LigneParPage = $ListVoitureController->getLinesParPage();
$totalPages = ceil($totalLignes / $LigneParPage);

// RÃ©cupÃ©rer les catÃ©gories
$categoryModel = new Category();
$categories = $categoryModel->getCategories();
// RÃ©cupÃ©rer les marques
$marqueModel = new Marque();
$marques = $marqueModel->getAllMarques();
$marquesEmpty = empty($marques);

// RÃ©cupÃ©rer les donnÃ©es d'une voiture Ã  modifier avec ses images
$voitureToEdit = null;
if ($editId > 0) {
    $voitureToEdit = $ListVoitureController->getVoitureWithImages($editId);
    if ($voitureToEdit) {
        $showForm = true;
    }
}

$page_title = "Gestion des vÃ©hicules";

ob_start();
?>

<!-- Boutons d'action principaux -->
<div class="quick-actions" style="margin-bottom: 25px; padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <h2 style="font-size: var(--font-size-xl); color: var(--text-dark); display: flex; align-items: center; gap: 10px; margin: 0;">
            <i class="fas fa-car" style="color: var(--primary);"></i>
            Liste des vÃ©hicules
        </h2>
        <div style="display: flex; gap: 10px;">
            <?php if ($showForm): ?>
                <a href="index.php" class="action-card" style="width: auto; padding: 10px 20px; flex-direction: row; margin: 0; background: #6c757d;">
                    <i class="fas fa-times-circle"></i>
                    <span>Fermer le formulaire</span>
                </a>
            <?php else: ?>
                <a href="?action=ajouter" class="action-card" style="width: auto; padding: 10px 20px; flex-direction: row; margin: 0;">
                    <i class="fas fa-plus-circle"></i>
                    <span>Ajouter un vÃ©hicule</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Formulaire d'ajout/modification avec images multiples -->
<?php if ($showForm): ?>
<div class="form-container" style="margin-bottom: 30px;">
    <div class="form-header">
        <h2>
            <i class="fas fa-<?= $editId > 0 ? 'edit' : 'plus-circle' ?>"></i>
            <?= $editId > 0 ? 'Modifier le vÃ©hicule' : 'Ajouter un nouveau vÃ©hicule' ?>
        </h2>
        <p><?= $editId > 0 ? 'Modifiez les informations du vÃ©hicule' : 'Remplissez les informations pour ajouter un vÃ©hicule' ?></p>
    </div>

    <form action="/location/controllers/VoitureController.php?action=<?= $editId > 0 ? 'update' : 'add' ?>" 
          method="POST" 
          enctype="multipart/form-data" 
          id="carForm">
        
        <?php if ($editId > 0): ?>
            <input type="hidden" name="id" value="<?= $editId ?>">
        <?php endif; ?>

        <div class="vehicle-card" style="background: var(--bg-light); padding: 25px; border-radius: var(--border-radius-m);">
            <h3 style="margin-bottom: 20px; color: var(--primary);">
                <i class="fas fa-car-side"></i>
                Informations du vÃ©hicule
            </h3>
            
            <!-- PremiÃ¨re ligne -->
            <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                <div class="form-group">
                    <label>
                        <i class="fas fa-tag"></i>
                        Marque <span style="color: #EF4444;">*</span>
                    </label>
                    <select name="marque_id" class="form-control" required <?= $marquesEmpty ? 'disabled' : '' ?>>
                        <?php if ($marquesEmpty): ?>
                            <option value="">Aucune marque disponible</option>
                        <?php else: ?>
                            <option value="">Choisissez une marque</option>
                            <?php foreach ($marques as $m): ?>
                                <option value="<?= $m['id_marque'] ?>"
                                    <?= (isset($voitureToEdit['marque_id']) && (int)$voitureToEdit['marque_id'] === (int)$m['id_marque']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <?php if ($marquesEmpty): ?>
                        <div class="form-text" style="color:#EF4444;">
                            Aucune marque n'existe. <a href="/location/views/admin/marques/index.php?showForm=add">CrÃ©er une marque</a> avant d'ajouter un vÃ©hicule.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-car"></i>
                        ModÃ¨le <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="text" name="modele" class="form-control"
                           value="<?= htmlspecialchars($voitureToEdit['modele'] ?? '') ?>"
                           placeholder="Ex: Clio, 208, Corolla" required>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-money-bill"></i>
                        Prix/Jour (FCFA) <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="number" name="prix_jour" class="form-control"
                           value="<?= htmlspecialchars($voitureToEdit['prix_jour'] ?? '') ?>"
                           placeholder="Ex: 5000" min="0" step="100" required>
                </div>
            </div>

            <!-- DeuxiÃ¨me ligne -->
            <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                <div class="form-group">
                    <label>
                        <i class="fas fa-cogs"></i>
                        Transmission <span style="color: #EF4444;">*</span>
                    </label>
                    <select name="transmission" class="form-control" required>
                        <option value="">SÃ©lectionnez</option>
                        <option value="Manuelle" <?= (isset($voitureToEdit['transmission']) && $voitureToEdit['transmission'] == 'Manuelle') ? 'selected' : '' ?>>Manuelle</option>
                        <option value="Automatique" <?= (isset($voitureToEdit['transmission']) && $voitureToEdit['transmission'] == 'Automatique') ? 'selected' : '' ?>>Automatique</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-palette"></i>
                        Couleur <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="text" name="couleur" class="form-control"
                           value="<?= htmlspecialchars($voitureToEdit['couleur'] ?? '') ?>"
                           placeholder="Ex: Rouge, Noir, Blanc" required>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-tachometer-alt"></i>
                        KilomÃ©trage <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="number" name="kilometrage" class="form-control"
                           value="<?= htmlspecialchars($voitureToEdit['kilometrage'] ?? '') ?>"
                           placeholder="Ex: 50000" min="0" required>
                </div>
            </div>

            <!-- TroisiÃ¨me ligne -->
            <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                <div class="form-group">
                    <label>
                        <i class="fas fa-list"></i>
                        CatÃ©gorie <span style="color: #EF4444;">*</span>
                    </label>
                    <select name="categorie_id" class="form-control" required>
                        <option value="">Choisissez une catÃ©gorie</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id_category'] ?>" 
                                <?= (isset($voitureToEdit['categorie_id']) && $voitureToEdit['categorie_id'] == $cat['id_category']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-gas-pump"></i>
                        Carburant <span style="color: #EF4444;">*</span>
                    </label>
                    <?php $fuel = $voitureToEdit['carburant'] ?? ''; ?>
                    <select name="carburant" class="form-control" required>
                        <option value="">Choisissez un carburant</option>
                        <option value="essence" <?= $fuel === 'essence' ? 'selected' : '' ?>>Essence</option>
                        <option value="diesel" <?= $fuel === 'diesel' ? 'selected' : '' ?>>Diesel</option>
                        <option value="electrique" <?= $fuel === 'electrique' ? 'selected' : '' ?>>Électrique</option>
                        <option value="hybride" <?= $fuel === 'hybride' ? 'selected' : '' ?>>Hybride</option>
                        <option value="gpl" <?= $fuel === 'gpl' ? 'selected' : '' ?>>GPL</option>
                        <option value="gnv" <?= $fuel === 'gnv' ? 'selected' : '' ?>>GNV</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-users"></i>
                        Places <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="number" name="places" class="form-control"
                           value="<?= htmlspecialchars($voitureToEdit['places'] ?? 5) ?>"
                           placeholder="Nombre de places" min="1" max="9" required>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-hand-holding-dollar"></i>
                        Caution (FCFA) <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="number" name="caution" class="form-control"
                           value="<?= htmlspecialchars($voitureToEdit['caution'] ?? 0) ?>"
                           placeholder="Montant de la caution" min="0" step="100" required>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-check-circle"></i>
                        Disponible
                    </label>
                    <div style="display: flex; gap: 15px; margin-top: 8px;">
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="checkbox" name="disponible" value="1" <?= (isset($voitureToEdit['disponible']) && $voitureToEdit['disponible'] == 1) ? 'checked' : '' ?>>
                            <span>Oui, disponible Ã  la location</span>
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label>
                        <i class="fas fa-info-circle"></i>
                        Statut
                    </label>
                    <select name="status" class="form-control">
                        <option value="active" <?= (isset($voitureToEdit['status']) && $voitureToEdit['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= (isset($voitureToEdit['status']) && $voitureToEdit['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <!-- QuatriÃ¨me ligne - Description -->
            <div class="form-row" style="margin-bottom: 20px;">
                <div class="form-group" style="width: 100%;">
                    <label>
                        <i class="fas fa-align-left"></i>
                        Description
                    </label>
                    <textarea name="description" class="form-control" rows="4" 
                              placeholder="Description dÃ©taillÃ©e du vÃ©hicule..."><?= htmlspecialchars($voitureToEdit['description'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Section Images Multiples -->
            <div class="form-group">
                <label style="font-size: 1.1em; margin-bottom: 15px; display: block;">
                    <i class="fas fa-images"></i>
                    Images du vÃ©hicule <?= $editId > 0 ? '' : '<span style="color: #EF4444;">*</span>' ?>
                </label>

                <?php if ($editId > 0 && !empty($voitureToEdit['images'])): ?>
                    <!-- Images existantes (mode modification) -->
                    <div style="margin-bottom: 30px;">
                        <h4 style="margin-bottom: 15px; color: var(--text-dark);">Images actuelles</h4>
                        <div class="images-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px;">
                            <?php foreach ($voitureToEdit['images'] as $image): ?>
                                <?php
                                    $edit_img_path = ltrim($image['image_path'], '/');
                                    if (strpos($edit_img_path, 'location/') === 0) {
                                        $edit_final_img = '/' . $edit_img_path;
                                    } else {
                                        $edit_final_img = '/location/' . $edit_img_path;
                                    }
                                ?>
                                <div class="image-item" style="position: relative; border: 2px solid <?= $image['is_primary'] ? 'var(--primary)' : '#ddd' ?>; border-radius: 8px; padding: 5px;">
                                    <img src="<?= htmlspecialchars($edit_final_img) ?>" 
                                         alt="Image véhicule" 
                                         style="width: 100%; height: 120px; object-fit: cover; border-radius: 4px;"
                                         onerror="this.src='/location/assets/images/no-car-placeholder.svg'">
                                    
                                    <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 5px;">
                                        <label style="display: flex; align-items: center; gap: 5px; font-size: 12px;">
                                            <input type="radio" name="primary_image" value="<?= $image['id'] ?>" <?= $image['is_primary'] ? 'checked' : '' ?>> 
                                            Image principale
                                        </label>
                                        
                                        <label style="display: flex; align-items: center; gap: 5px; font-size: 12px; color: #EF4444;">
                                            <input type="checkbox" name="delete_images[]" value="<?= $image['id'] ?>" class="delete-image-checkbox"> 
                                            Supprimer
                                        </label>
                                        
                                        <div style="display: flex; align-items: center; gap: 5px;">
                                            <i class="fas fa-sort" style="color: #999; font-size: 12px;"></i>
                                            <input type="number" name="sort_order[<?= $image['id'] ?>]" 
                                                   value="<?= $image['sort_order'] ?>" 
                                                   placeholder="Ordre" 
                                                   style="width: 60px; padding: 3px; border: 1px solid #ddd; border-radius: 4px;"
                                                   min="0">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Ajout de nouvelles images -->
                <div style="margin-top: 20px;">
                    <h4 style="margin-bottom: 15px; color: var(--text-dark);">
                        <?= $editId > 0 ? 'Ajouter des images supplÃ©mentaires' : 'Images du vÃ©hicule' ?>
                    </h4>
                    
                    <div id="new-images-container">
                        <div class="new-image-input" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">
                            <input type="file" name="images[]" accept="image/*" class="form-control" style="flex: 1;" onchange="updateImagePreviews()" <?= $editId > 0 ? '' : 'required' ?>>
                            <button type="button" class="btn btn-secondary" onclick="removeImageInput(this)" style="padding: 8px 12px;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div id="image-preview-container" class="images-grid" style="display:none; margin-top: 15px;"></div>
                    
                    <button type="button" class="btn btn-secondary" onclick="addImageInput()" style="margin-top: 10px;">
                        <i class="fas fa-plus"></i> Ajouter une autre image
                    </button>
                    
                    <small class="form-text" style="display: block; margin-top: 10px;">
                        <i class="fas fa-info-circle"></i> 
                        Formats acceptÃ©s: JPG, PNG, GIF (max 2MB par image). 
                        <?= $editId > 0 ? 'Laissez vide pour conserver les images actuelles.' : 'Au moins une image est requise.' ?>
                    </small>
                </div>
            </div>
        </div>

        <div class="form-actions" style="display: flex; gap: 15px; margin-top: 20px;">
            <a href="index.php" class="btn btn-secondary" style="flex: 1; text-align: center; text-decoration: none;">
                <i class="fas fa-times"></i>
                Annuler
            </a>
            <button type="submit" class="btn btn-primary" style="flex: 2;<?= $marquesEmpty ? ' opacity:0.6; cursor:not-allowed;' : '' ?>" <?= $marquesEmpty ? 'disabled' : '' ?>>
                <i class="fas fa-save"></i>
                <?= $editId > 0 ? 'Mettre Ã  jour' : 'Enregistrer' ?>
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Tableau des voitures avec images multiples -->
<?php if (!$showForm): ?>
<div class="quick-actions" style="padding: 0; overflow-x: auto;">
    <table class="data-table" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="border-bottom: 2px solid var(--primary);">
                <th style="padding: 15px 10px; text-align: left;">ID</th>
                <th style="padding: 15px 10px; text-align: left;">Image</th>
                <th style="padding: 15px 10px; text-align: left;">ModÃ¨le</th>
                <th style="padding: 15px 10px; text-align: left;">Marque</th>
                <th style="padding: 15px 10px; text-align: left;">Prix/Jour</th>
                <th style="padding: 15px 10px; text-align: left;">Transmission</th>
                <th style="padding: 15px 10px; text-align: left;">Couleur</th>
                <th style="padding: 15px 10px; text-align: left;">KilomÃ©trage</th>
                <th style="padding: 15px 10px; text-align: left;">Disponible</th>
                <th style="padding: 15px 10px; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($listVoiture)): ?>
                <tr>
                    <td colspan="10" style="padding: 30px; text-align: center; color: var(--text-medium);">
                        <i class="fas fa-car" style="font-size: 48px; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                        Aucune voiture trouvÃ©e
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($listVoiture as $voiture): ?>
                    <tr style="border-bottom: 1px solid rgba(85, 120, 160, 0.1);">
                        <td style="padding: 12px 10px;"><?= $voiture['id'] ?? 'N/A' ?></td>
                        <td style="padding: 12px 10px;">
                            <?php if (!empty($voiture['image_principale'])): ?>
                                <?php
                                    $img_path = ltrim($voiture['image_principale'], '/');
                                    if (strpos($img_path, 'location/') === 0) {
                                        $final_img = '/' . $img_path;
                                    } else {
                                        $final_img = '/location/' . $img_path;
                                    }
                                ?>
                                <img src="<?= htmlspecialchars($final_img) ?>" 
                                     alt="Image" style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;"
                                     onerror="this.src='/location/assets/images/no-car-placeholder.svg'">
                                <?php if (isset($voiture['images_count']) && $voiture['images_count'] > 1): ?>
                                    <span class="badge badge-primary" style="margin-top: 3px; font-size: 10px;">
                                        +<?= $voiture['images_count'] - 1 ?> images
                                    </span>
                                <?php endif; ?>
                            <?php else: ?>
                                <i class="fas fa-car" style="font-size: 30px; color: #ccc;"></i>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px 10px; font-weight: 500;"><?= htmlspecialchars($voiture['modele'] ?? '') ?></td>
                        <td style="padding: 12px 10px;">
                            <?php
                                $marqueLogo = $voiture['marque_logo'] ?? '';
                                if (!empty($marqueLogo) && strpos($marqueLogo, 'http') !== 0 && strpos($marqueLogo, '/location/') !== 0 && strpos($marqueLogo, '/') !== 0) {
                                    $marqueLogo = '/location/' . ltrim($marqueLogo, '/');
                                }
                            ?>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <?php if (!empty($marqueLogo)): ?>
                                    <img src="<?= htmlspecialchars($marqueLogo) ?>" alt="Logo" style="width: 28px; height: 28px; object-fit: contain; border-radius: 6px; background:#f5f7fa; padding:2px;">
                                <?php endif; ?>
                                <span><?= htmlspecialchars($voiture['marque'] ?? '') ?></span>
                            </div>
                        </td>
                        <td style="padding: 12px 10px; font-weight: 600; color: var(--primary);"><?= number_format($voiture['prix_jour'] ?? 0, 0, ',', ' ') ?> FCFA</td>
                        <td style="padding: 12px 10px;">
                            <span class="badge badge-primary"><?= htmlspecialchars($voiture['transmission'] ?? 'N/A') ?></span>
                        </td>
                        <td style="padding: 12px 10px;">
                            <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: <?= strtolower($voiture['couleur'] ?? '#ccc') ?>; margin-right: 5px;"></span>
                            <?= htmlspecialchars($voiture['couleur'] ?? 'N/A') ?>
                        </td>
                        <td style="padding: 12px 10px;"><?= number_format($voiture['kilometrage'] ?? 0, 0, ',', ' ') ?> km</td>
                        <td style="padding: 12px 10px;">
                            <?php if (($voiture['disponible'] ?? 0) == 1): ?>
                                <span class="badge badge-success">Disponible</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Indisponible</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px 10px; text-align: center;">
                            <div style="display: flex; gap: 5px; justify-content: center;">
                                <a href="?edit=<?= $voiture['id'] ?? 0 ?>" 
                                   class="btn-edit" style="background: var(--primary); color: white; padding: 8px 12px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;"
                                   title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="/location/controllers/VoitureController.php?action=delete&id=<?= $voiture['id'] ?? 0 ?>" 
                                   class="btn-delete" style="background: #EF4444; color: white; padding: 8px 12px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;"
                                   onclick="return confirm('ÃŠtes-vous sÃ»r de vouloir supprimer ce vÃ©hicule ? Toutes ses images seront Ã©galement supprimÃ©es.')"
                                   title="Supprimer">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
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
    <div class="pagination" style="display: flex; justify-content: center; margin-top: 25px;">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>" class="pagination-item <?= ($i == $page) ? 'active' : '' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>
<?php endif; ?>

<style>
/* Styles pour les badges */
.badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}

.badge-success {
    background: linear-gradient(135deg, #4CAF50, #45a049);
    color: white;
}

.badge-danger {
    background: linear-gradient(135deg, #EF4444, #dc2626);
    color: white;
}

.badge-primary {
    background: var(--primary-soft);
    color: var(--primary);
}

/* Animation pour le formulaire */
.form-container {
    animation: slideInDown 0.5s ease-out;
}

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Style pour les boutons */
.btn-edit, .btn-delete {
    transition: all 0.3s ease;
}

.btn-edit:hover, .btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

/* Style pour la grille d'images */
.images-grid {
    transition: all 0.3s ease;
}

.image-item {
    transition: transform 0.2s ease;
}

.image-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

/* Responsive */
@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr !important;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .images-grid {
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    }
}
</style>

<script>
// Fonction pour ajouter un champ d'upload d'image
function addImageInput() {
    const container = document.getElementById('new-images-container');
    const div = document.createElement('div');
    div.className = 'new-image-input';
    div.style.display = 'flex';
    div.style.gap = '10px';
    div.style.marginBottom = '10px';
    div.style.alignItems = 'center';
    div.innerHTML = `
        <input type="file" name="images[]" accept="image/*" class="form-control" style="flex: 1;" onchange="updateImagePreviews()">
        <button type="button" class="btn btn-secondary" onclick="removeImageInput(this)" style="padding: 8px 12px;">
            <i class="fas fa-times"></i>
        </button>
    `;
    container.appendChild(div);
}

// Fonction pour supprimer un champ d'upload
function removeImageInput(button) {
    if (document.querySelectorAll('.new-image-input').length > 1) {
        button.parentElement.remove();
    } else {
        alert('Vous devez garder au moins un champ d\'upload d\'image.');
    }
}

// Validation du formulaire
document.getElementById('carForm')?.addEventListener('submit', function(e) {
    const files = document.querySelectorAll('input[name="images[]"]');
    let hasFile = false;
    
    <?php if ($editId == 0): ?>
    // En mode ajout, vÃ©rifier qu'au moins un fichier est sÃ©lectionnÃ©
    files.forEach(input => {
        if (input.files.length > 0) {
            hasFile = true;
        }
    });
    
    if (!hasFile) {
        e.preventDefault();
        alert('Veuillez sÃ©lectionner au moins une image pour le vÃ©hicule.');
    }
    <?php endif; ?>
});

function updateImagePreviews() {
    const previewContainer = document.getElementById('image-preview-container');
    const files = Array.from(document.querySelectorAll('input[name="images[]"]')).flatMap(input => Array.from(input.files));
    previewContainer.innerHTML = '';

    if (files.length === 0) {
        previewContainer.style.display = 'none';
        return;
    }

    files.forEach(file => {
        const reader = new FileReader();
        reader.onload = function(event) {
            const img = document.createElement('img');
            img.src = event.target.result;
            img.alt = file.name;
            img.style.width = '120px';
            img.style.height = '120px';
            img.style.objectFit = 'cover';
            img.style.borderRadius = '8px';
            img.style.border = '1px solid #ddd';
            previewContainer.appendChild(img);
        };
        reader.readAsDataURL(file);
    });

    previewContainer.style.display = 'grid';
    previewContainer.style.gridTemplateColumns = 'repeat(auto-fit, minmax(120px, 1fr))';
    previewContainer.style.gap = '10px';
}

// Mettre Ã  jour l'aperÃ§u lors du premier champ d'image
updateImagePreviews();

// Confirmation pour la suppression d'image
document.querySelectorAll('.delete-image-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const imageItem = this.closest('.image-item');
        if (this.checked) {
            imageItem.style.opacity = '0.5';
        } else {
            imageItem.style.opacity = '1';
        }
    });
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/admin_header.php';
?>




