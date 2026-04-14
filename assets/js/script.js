// Filtrage dynamique des véhicules
document.addEventListener('DOMContentLoaded', function() {
    const categoryFilter = document.getElementById('categoryFilter');
    const priceFilter = document.getElementById('priceFilter');
    const transmissionFilter = document.getElementById('transmissionFilter');
    const vehicules = document.querySelectorAll('.vehicule-card');
    
    // Vérifier si les filtres existent avant d'ajouter les écouteurs
    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterVehicules);
    }
    
    if (priceFilter) {
        priceFilter.addEventListener('change', filterVehicules);
    }
    
    if (transmissionFilter) {
        transmissionFilter.addEventListener('change', filterVehicules);
    }
    
    const menuOpenButton = document.getElementById('menu-open-button');
    const menuCloseButton = document.getElementById('menu-close-button');
    const body = document.body;
    const navMenu = document.querySelector('.navbar .nav-menu');

    if (menuOpenButton && menuCloseButton && navMenu) {
        menuOpenButton.addEventListener('click', () => {
            body.classList.add('show-mobile-menu');
        });

        menuCloseButton.addEventListener('click', () => {
            body.classList.remove('show-mobile-menu');
        });

        navMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                body.classList.remove('show-mobile-menu');
            });
        });

        document.addEventListener('click', (event) => {
            if (!body.classList.contains('show-mobile-menu')) return;
            if (navMenu.contains(event.target) || menuOpenButton.contains(event.target)) return;
            body.classList.remove('show-mobile-menu');
        });
    }

    function filterVehicules() {
        if (!vehicules || vehicules.length === 0) return;
        
        const categoryValue = categoryFilter ? categoryFilter.value : '';
        const transmissionValue = transmissionFilter ? transmissionFilter.value : '';
        const priceValue = priceFilter ? priceFilter.value : '';
        
        // Créer un tableau des véhicules pour le tri
        let vehiculesArray = Array.from(vehicules);
        
        // Filtrer par catégorie
        if (categoryValue) {
            vehiculesArray = vehiculesArray.filter(v => 
                v.dataset.category === categoryValue
            );
        }
        
        // Filtrer par transmission
        if (transmissionValue) {
            vehiculesArray = vehiculesArray.filter(v => 
                v.dataset.transmission === transmissionValue
            );
        }
        
        // Trier par prix
        if (priceValue) {
            vehiculesArray.sort((a, b) => {
                const priceA = parseFloat(a.dataset.price);
                const priceB = parseFloat(b.dataset.price);
                
                if (priceValue === 'asc') {
                    return priceA - priceB;
                } else {
                    return priceB - priceA;
                }
            });
        }
        
        // Masquer tous les véhicules
        vehicules.forEach(v => v.style.display = 'none');
        
        // Afficher les véhicules filtrés
        vehiculesArray.forEach(v => v.style.display = 'block');
        
        // Réorganiser dans la grille
        const grid = document.getElementById('vehiculesGrid');
        if (grid) {
            vehiculesArray.forEach(v => grid.appendChild(v));
        }
    }

    // Accordéon FAQ sur la page d'aide
    const faqCards = document.querySelectorAll('.faq-card');
    if (faqCards.length > 0) {
        faqCards.forEach(card => {
            card.addEventListener('click', () => {
                const isActive = card.classList.contains('active');
                faqCards.forEach(item => item.classList.remove('active'));
                if (!isActive) {
                    card.classList.add('active');
                }
            });
        });
    }
});