// Dark Mode Toggle
document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('theme-toggle');
    const htmlElement = document.documentElement;
    
    // Vérifier la préférence sauvegardée
    const savedTheme = localStorage.getItem('theme') || 'light';
    
    // Appliquer le thème sauvegardé
    if (savedTheme === 'dark') {
        htmlElement.classList.add('dark-mode');
        updateToggleIcon(true);
    }
    
    // Écouter les clics sur le bouton toggle
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            htmlElement.classList.toggle('dark-mode');
            
            // Sauvegarder la préférence
            const isDarkMode = htmlElement.classList.contains('dark-mode');
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
            
            // Mettre à jour l'icône
            updateToggleIcon(isDarkMode);
        });
    }
    
    // Respecter les préférences système
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        if (localStorage.getItem('theme') === null) {
            htmlElement.classList.add('dark-mode');
            updateToggleIcon(true);
        }
    }
    
    // Écouter les changements de préférence système
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
            if (localStorage.getItem('theme') === null) {
                if (e.matches) {
                    htmlElement.classList.add('dark-mode');
                    updateToggleIcon(true);
                } else {
                    htmlElement.classList.remove('dark-mode');
                    updateToggleIcon(false);
                }
            }
        });
    }
});

function updateToggleIcon(isDarkMode) {
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        const icon = themeToggle.querySelector('i');
        if (icon) {
            icon.classList.remove('fa-moon', 'fa-sun');
            icon.classList.add(isDarkMode ? 'fa-sun' : 'fa-moon');
        }
    }
}
