<?php
session_start();
require_once dirname(__DIR__, 2) . '/middleware/Check_user_connexion.php';
require_once dirname(__DIR__, 2) . '/config/Database.php';
require_once dirname(__DIR__, 2) . '/models/Reservation.php';

$page_title = "Gestion des réservations";

// Récupérer toutes les réservations
$db = new Database();
$conn = $db->connect_Db();

$query = $conn->prepare("
    SELECT r.*, 
           u.nom, u.prenom, u.email, u.telephone,
           v.modele, m.nom as marque,
           (SELECT COUNT(*) FROM reservations) as total
    FROM reservations r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN voitures v ON r.voiture_id = v.id
    LEFT JOIN marques m ON v.marque_id = m.id_marque
    ORDER BY r.created_at DESC
");
$query->execute();
$reservations = $query->fetchAll(PDO::FETCH_ASSOC);

ob_start();
?>

<div class="admin-section">
    <div class="section-header">
        <h1><i class="fas fa-calendar-check"></i> Gestion des réservations</h1>
        <p>Gérez toutes les réservations et marquez les voitures comme rendues</p>
    </div>

    <?php if (!empty($reservations)): ?>
        <div class="reservations-table">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Passager</th>
                        <th>Email</th>
                        <th>Véhicule</th>
                        <th>Dates</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $res): ?>
                        <tr class="reservation-row status-<?= htmlspecialchars($res['statut']) ?>">
                            <td>
                                <strong><?= htmlspecialchars($res['code_reservation']) ?></strong>
                            </td>
                            <td>
                                <?= htmlspecialchars($res['nom'] . ' ' . $res['prenom']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($res['email']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($res['marque'] . ' ' . $res['modele']) ?>
                            </td>
                            <td>
                                <?= date('d/m/Y', strtotime($res['date_debut'])) ?> → 
                                <?= date('d/m/Y', strtotime($res['date_fin'])) ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?= htmlspecialchars($res['statut']) ?>">
                                    <?= ucfirst($res['statut']) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <?php if ($res['statut'] === 'en_attente'): ?>
                                    <button class="btn btn-sm btn-success" onclick="markReturned(<?= $res['id'] ?>)">
                                        ✓ Rendue
                                    </button>
                                <?php elseif ($res['statut'] === 'confirmee'): ?>
                                    <button class="btn btn-sm btn-success" onclick="markReturned(<?= $res['id'] ?>)">
                                        ✓ Rendue
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>Aucune réservation trouvée</p>
        </div>
    <?php endif; ?>
</div>

<style>
.reservations-table {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-top: 20px;
}

.reservations-table table {
    width: 100%;
    border-collapse: collapse;
}

.reservations-table th {
    background: #f5f5f5;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
}

.reservations-table td {
    padding: 15px;
    border-bottom: 1px solid #e0e0e0;
}

.reservations-table tbody tr:hover {
    background: #fafafa;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-en_attente {
    background: #fff3cd;
    color: #856404;
}

.status-confirmee {
    background: #d4edda;
    color: #155724;
}

.status-annulee {
    background: #f8d7da;
    color: #721c24;
}

.status-terminee {
    background: #d1ecf1;
    color: #0c5460;
}

.actions-cell {
    text-align: center;
}

.btn-sm {
    padding: 8px 12px;
    font-size: 0.85rem;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-success {
    background: #28a745;
    color: white;
}

.btn-success:hover {
    background: #218838;
}

.text-muted {
    color: #999;
}
</style>

<script>
function markReturned(reservationId) {
    if (!confirm('Êtes-vous sûr de marquer cette voiture comme rendue ?')) {
        return;
    }
    
    fetch('<?= SITE_URL ?>actions/reservations/mark-returned.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'reservation_id=' + reservationId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Voiture marquée comme rendue !');
            location.reload();
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue');
    });
}
</script>

<?php
$content = ob_get_clean();
include dirname(__DIR__, 2) . '/includes/header.php';
echo $content;
include dirname(__DIR__, 2) . '/includes/footer.php';
?>
