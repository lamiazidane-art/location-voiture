
<?php $currentYear = date('Y'); ?>

<footer class="site-footer">
    <div class="footer-shell section-content">
        <div class="footer-brand-block">
            <a class="footer-logo" href="<?= SITE_URL ?>index.php">
                <span class="logo-black">Loc'</span><span class="logo-yellow">Voiture</span>
            </a>
            <p>Location simple, véhicules récents et service clair pour vos trajets en ville, voyages et déplacements professionnels.</p>
        </div>

        <div class="footer-links-block">
            <h3>Navigation</h3>
            <a href="<?= SITE_URL ?>index.php">Accueil</a>
            <a href="<?= SITE_URL ?>views/voitures/index.php">Véhicules</a>
            <a href="<?= SITE_URL ?>Aide.php">Aide</a>
            <a href="<?= SITE_URL ?>views/pages/contact.php">Contact</a>
        </div>

        <div class="footer-links-block">
            <h3>Contact</h3>
            <p>Lotissement Aokas, Bejaia - Villa 40</p>
            <a href="mailto:admin@location.com">admin@location.com</a>
            <a href="tel:0555555555">0555555555</a>
        </div>

        <div class="footer-social-block">
            <h3>Suivez-nous</h3>
            <div class="footer-social-links">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="section-content footer-bottom-inner">
            <p>&copy; <?= $currentYear ?> Location Voitures Algerie. Tous droits réservés.</p>
            <p>Réservation, confiance et simplicité.</p>
        </div>
    </div>
</footer>
</main>
</body>
</html>
        </div>
    </div>
</footer>

<script src="<?= SITE_URL ?>assets/js/script.js"></script>
</body>
</html>