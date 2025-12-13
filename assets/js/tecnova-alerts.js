/**
 * TECNOVA - Alerts Script
 * Gestion des alertes (fermeture auto et manuelle)
 */

(function() {
    'use strict';

    // Fonction pour fermer une alerte
    function closeAlert(alertElement) {
        alertElement.style.opacity = '0';
        alertElement.style.transform = 'translateY(-20px)';
        
        setTimeout(function() {
            alertElement.remove();
        }, 300);
    }

    // Gestion des boutons de fermeture
    const closeButtons = document.querySelectorAll('.tecnova-alert-close');
    closeButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const alert = this.closest('.tecnova-alert');
            if (alert) {
                closeAlert(alert);
            }
        });
    });

    // Auto-fermeture après 5 secondes pour les alertes de succès
    const successAlerts = document.querySelectorAll('.tecnova-alert-success');
    successAlerts.forEach(function(alert) {
        setTimeout(function() {
            if (alert.parentElement) {
                closeAlert(alert);
            }
        }, 5000);
    });

    // Animation d'entrée des alertes
    const allAlerts = document.querySelectorAll('.tecnova-alert');
    allAlerts.forEach(function(alert, index) {
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-20px)';
        
        setTimeout(function() {
            alert.style.transition = 'all 0.3s ease';
            alert.style.opacity = '1';
            alert.style.transform = 'translateY(0)';
        }, 100 * (index + 1));
    });

})();