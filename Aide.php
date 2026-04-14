<?php
$page_title = "Centre d'aide - Location Voitures";
$show_navbar = true;
require_once 'config/config.php';
include 'includes/header.php';
?>

<section class="help-page">
    <div class="section-content">
        <div class="help-header">
            <div class="help-header-copy">
                <span class="section-tag">Centre d'aide</span>
                <h1>Trouvez rapidement les réponses à vos questions</h1>
            </div>
           
        </div>

        <div class="faq-grid">
            <div class="faq-category">
                <h2>Réservation</h2>
                <div class="faq-card">
                    <h3>Comment puis-je réserver une voiture ?</h3>
                    <p>Choisissez un véhicule, sélectionnez vos dates, puis complétez le formulaire de réservation.</p>
                </div>
                <div class="faq-card">
                    <h3>Puis-je modifier ou annuler ma réservation ?</h3>
                    <p>Oui, vous pouvez modifier ou annuler votre réservation depuis votre compte ou en contactant notre support.</p>
                </div>
                <div class="faq-card">
                    <h3>Quel est le délai de réservation minimum ?</h3>
                    <p>Le délai minimum dépend du véhicule, mais nous recommandons de réserver au moins 24 heures à l'avance.</p>
                </div>
            </div>

            <div class="faq-category">
                <h2>Paiement</h2>
                <div class="faq-card">
                    <h3>Quels modes de paiement acceptez-vous ?</h3>
                    <p>Nous acceptons les paiements par carte bancaire, virement et parfois paiement sur place selon l'agence.</p>
                </div>
                <div class="faq-card">
                    <h3>Y a-t-il une caution à verser ?</h3>
                    <p>Oui, une caution est demandée pour couvrir les éventuels dommages ou frais supplémentaires.</p>
                </div>
                <div class="faq-card">
                    <h3>Le prix inclut-il l'assurance ?</h3>
                    <p>Le tarif de base inclut généralement une assurance standard, mais certaines garanties complémentaires peuvent être optionnelles.</p>
                </div>
            </div>

            <div class="faq-category">
                <h2>Conditions de location</h2>
                <div class="faq-card">
                    <h3>Quelles sont les conditions d'âge et de permis ?</h3>
                    <p>Il faut être majeur, titulaire d'un permis en cours de validité et respecter l'âge minimum indiqué pour chaque véhicule.</p>
                </div>
                <div class="faq-card">
                    <h3>Puis-je conduire en dehors de la ville ?</h3>
                    <p>Oui, sauf mention contraire dans les conditions de location. Informez toujours l'agence avant de voyager hors région.</p>
                </div>
                <div class="faq-card">
                    <h3>Le kilométrage est-il limité ?</h3>
                    <p>Certains contrats incluent un kilométrage illimité, d'autres des quotas journaliers. Vérifiez votre offre avant de partir.</p>
                </div>
            </div>

            <div class="faq-category">
                <h2>Prise en charge et retour</h2>
                <div class="faq-card">
                    <h3>Où puis-je récupérer mon véhicule ?</h3>
                    <p>Vous pouvez récupérer le véhicule à l'adresse indiquée lors de la réservation ou dans l'agence la plus proche.</p>
                </div>
                <div class="faq-card">
                    <h3>Que se passe-t-il si je rends le véhicule en retard ?</h3>
                    <p>Des frais de retard peuvent s'appliquer en fonction du temps supplémentaire et des conditions du contrat.</p>
                </div>
                <div class="faq-card">
                    <h3>Le véhicule est-il livré avec le plein ?</h3>
                    <p>La plupart des véhicules sont livrés avec le plein, mais vérifiez toujours l'état du carburant lors de la prise en charge.</p>
                </div>
            </div>
        </div>

        <section class="help-contact">
            <div class="help-contact-card">
                <h2>Vous n'avez pas trouvé votre réponse ?</h2>
                <p>Notre équipe est disponible pour répondre à toutes vos questions.</p>
                <div class="help-contact-actions">
                    <a href="<?= SITE_URL ?>views/pages/contact.php" class="btn btn-primary">Nous contacter</a>
                </div>
            </div>
        </section>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
