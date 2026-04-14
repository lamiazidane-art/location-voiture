<?php
$page_title = "Contact";
require_once __DIR__ . '/../../config/config.php';
include __DIR__ . '/../layouts/header.php';
?>

<section class="contact-page">
    <div class="section-content">
        <div class="contact-page-header">
            <span class="contact-page-tag">Assistance</span>
            <h1>Contactez notre equipe</h1>
            <p>Une question sur votre reservation ou sur un vehicule ? Nous vous repondons rapidement.</p>
        </div>

        <!-- New Hero Form Section -->
        <div class="contact-page-hero">
            <div class="contact-page-hero-card">
                <!-- Left: Contact Info & Text -->
                <div class="contact-page-hero-left">
                    <span class="contact-page-kicker">Besoin d'aide ?</span>
                    <h2 class="contact-page-hero-title">Nous sommes à votre écoute</h2>
                    <p class="contact-page-hero-subtitle">Nos équipes répondent à vos questions sur les réservations, les véhicules et les conditions de location.</p>
                    
                    <div class="contact-lines">
                        <div class="contact-line">
                            <div class="contact-line-icon"><i class="fas fa-envelope"></i></div>
                            <div class="contact-line-content">
                                <span class="contact-line-label">Email</span>
                                <span class="contact-line-value"><a href="mailto:admin@location.com">admin@location.com</a></span>
                            </div>
                        </div>
                        <div class="contact-line">
                            <div class="contact-line-icon"><i class="fas fa-phone"></i></div>
                            <div class="contact-line-content">
                                <span class="contact-line-label">Telephone</span>
                                <span class="contact-line-value"><a href="tel:0555555555">0555555555</a></span>
                            </div>
                        </div>
                        <div class="contact-line">
                            <div class="contact-line-icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div class="contact-line-content">
                                <span class="contact-line-label">Adresse</span>
                                <span class="contact-line-value">Lotissement Aokas, Bejaia - Villa 40</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Contact Form -->
                <div class="contact-page-hero-right">
                    <div class="formulaire">
                        <h2>Envoyez-nous un message</h2>
                        <form method="post" action="<?= SITE_URL ?>traitement.php">
                            <div class="form-field">
                                <label for="name">Votre nom</label>
                                <input type="text" id="name" name="name" placeholder="Prénom et nom" required>
                            </div>

                            <div class="form-field">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" placeholder="votre@email.com" required>
                            </div>

                            <div class="form-field">
                                <label for="message">Message</label>
                                <textarea id="message" name="message" placeholder="Décrivez votre demande..." required></textarea>
                            </div>

                            <input type="submit" value="Envoyer">
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Old Section: Contact Info Cards (Below Hero) -->
        <section class="contact contact-page-card" style="display: none;">
            <div class="informations">
                <h2><i class="fas fa-address-card"></i> Nos coordonnees</h2>

                <div class="contact-info-list">
                    <div class="contact-info-item">
                        <div class="contact-info-icon"><i class="fas fa-envelope"></i></div>
                        <div class="contact-info-content">
                            <small>Email</small>
                            <a href="mailto:admin@location.com">admin@location.com</a>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-icon"><i class="fas fa-phone"></i></div>
                        <div class="contact-info-content">
                            <small>Telephone</small>
                            <a href="tel:0555555555">0555555555</a>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="contact-info-content">
                            <small>Adresse</small>
                            <span>Lotissement Aokas, Bejaia - Villa 40</span>
                        </div>
                    </div>
                </div>

                <div class="social-links">
                    <a href="https://www.facebook.com/tonprofil" target="_blank" title="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" target="_blank" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" target="_blank" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" target="_blank" title="LinkedIn">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>
</section>

<section class="contact-page-map mapp">
    <div class="map">
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d51155.389692771896!2d5.025599184083986!3d36.74148558075819!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x128d33405b7371f9%3A0x4dbc1a59829a11bb!2sLocation%20de%20voitures%20Bejaia%20(Danil%20Drive)!5e0!3m2!1sfr!2sdz!4v1773173630570!5m2!1sfr!2sdz" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
</section>

</main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
