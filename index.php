<?php
// Chemin: index.php
// Page de Connexion - Design Tecnova avec DIGI-MANAGE PRO

session_start();

// Rediriger si déjà connecté
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/Database.php';
require_once 'models/User.php';

$error = '';
$success_message = '';

// Message de déconnexion
if(isset($_GET['logout']) && $_GET['logout'] == 'success') {
    $success_message = "Vous avez été déconnecté avec succès.";
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = Database::getInstance();
    $db = $database->getConnection();
    $user = new User($db);
    
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];
    
    if($user->login($email, $password)) {
        $_SESSION['user_id'] = $user->id;
        $_SESSION['nom'] = $user->nom;
        $_SESSION['prenom'] = $user->prenom;
        $_SESSION['email'] = $user->email;
        $_SESSION['role'] = $user->role;
        $_SESSION['chef_id'] = $user->chef_id;
        $_SESSION['service'] = $user->service;
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Email ou mot de passe incorrect";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        /* === VARIABLES === */
        :root {
            --primary: #6B4848;
            --primary-dark: #5A3939;
            --primary-light: #8B6B6B;
            
            --bg-dark: #2A1A1A;
            --bg-darker: #1A0F0F;
            
            --text-light: #F5F5F5;
            --text-muted: #B0B0B0;
            
            --error: #EF4444;
            --success: #10B981;
            
            --shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            --shadow-lg: 0 30px 80px rgba(0, 0, 0, 0.7);
            
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* === RESET === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* === BODY === */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-darker);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* === FOND AVEC IMAGE ARRIERE-PLAN === */
        .tecnova-login-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            background: #1a0a0a;
        }

        .circuit-pattern {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('assets/images/arriereplan.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0.85;
        }

        /* === CONTENEUR PRINCIPAL === */
        .tecnova-login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 600px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* === CARD DE CONNEXION === */
        .tecnova-login-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 3.5rem 4rem;
            width: 100%;
            box-shadow: var(--shadow-lg);
            animation: card-appear 0.6s ease-out;
        }

        @keyframes card-appear {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* === LOGO === */
        .tecnova-login-logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .tecnova-login-logo img {
            width: 220px;
            height: 220px;
            object-fit: contain;
            margin-bottom: 1rem;
            animation: logo-float 3s ease-in-out infinite;
        }

        @keyframes logo-float {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        /* === BRANDING DIGI-MANAGE PRO === */
        .tecnova-branding {
            text-align: center;
            margin-bottom: 2rem;
        }

        .tecnova-branding-title {
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #4A1E3C 0%, #6B4848 50%, #8B3A62 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }

        .tecnova-branding-subtitle {
            font-size: 1.1rem;
            font-weight: 500;
            color: #666;
            letter-spacing: 0.5px;
        }

        /* === TITRE === */
        .tecnova-login-title {
            font-size: 1.9rem;
            font-weight: 600;
            color: #2D2D2D;
            text-align: center;
            margin-bottom: 2.5rem;
        }

        /* === ALERTES === */
        .tecnova-login-alert {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            animation: alert-slide 0.4s ease-out;
            transition: var(--transition);
        }

        @keyframes alert-slide {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .tecnova-login-alert i {
            font-size: 1.3rem;
        }

        .tecnova-login-alert span {
            flex: 1;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .tecnova-login-alert-error {
            background: #FEE2E2;
            border-left: 4px solid var(--error);
            color: #991B1B;
        }

        .tecnova-login-alert-error i {
            color: var(--error);
        }

        .tecnova-login-alert-success {
            background: #D1FAE5;
            border-left: 4px solid var(--success);
            color: #065F46;
        }

        .tecnova-login-alert-success i {
            color: var(--success);
        }

        /* === FORMULAIRE === */
        .tecnova-login-form {
            width: 100%;
        }

        .tecnova-form-group {
            margin-bottom: 1.75rem;
            position: relative;
        }

        .tecnova-form-group label {
            display: block;
            font-size: 0.95rem;
            font-weight: 600;
            color: #4A4A4A;
            margin-bottom: 0.6rem;
        }

        .tecnova-form-group input {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid #E5E5E5;
            border-radius: 12px;
            font-size: 1.05rem;
            color: #2D2D2D;
            background: #FAFAFA;
            transition: var(--transition);
            outline: none;
        }

        .tecnova-form-group input:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(107, 72, 72, 0.1);
        }

        .tecnova-form-group input::placeholder {
            color: #ACACAC;
        }

        .tecnova-form-group.focused label {
            color: var(--primary);
        }

        /* === CHAMP MOT DE PASSE AVEC TOGGLE === */
        .tecnova-password-wrapper {
            position: relative;
        }

        .tecnova-password-wrapper input {
            padding-right: 3.5rem;
        }

        .tecnova-password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #8B8B8B;
            font-size: 1.3rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: var(--transition);
        }

        .tecnova-password-toggle:hover {
            color: var(--primary);
        }

        /* === BOUTON CONNEXION === */
        .tecnova-login-btn {
            width: 100%;
            padding: 1.1rem 1.5rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 2rem;
            transition: var(--transition);
            box-shadow: 0 4px 14px rgba(107, 72, 72, 0.4);
        }

        .tecnova-login-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(107, 72, 72, 0.5);
        }

        .tecnova-login-btn:active {
            transform: translateY(0);
        }

        .tecnova-login-btn i {
            font-size: 1.3rem;
            transition: var(--transition);
        }

        .tecnova-login-btn:hover i {
            transform: translateX(5px);
        }

        /* === FOOTER LOGIN === */
        .tecnova-login-footer {
            text-align: center;
            margin-top: 1.75rem;
        }

        .tecnova-forgot-link {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 1rem;
            font-weight: 500;
            transition: var(--transition);
        }

        .tecnova-forgot-link:hover {
            color: var(--primary);
        }

        /* === COPYRIGHT === */
        .tecnova-login-copyright {
            margin-top: 2rem;
            text-align: center;
            color: var(--text-light);
            font-size: 0.85rem;
            opacity: 0.7;
        }

        .tecnova-login-copyright p {
            margin: 0;
        }

        /* === RESPONSIVE === */
        @media (max-width: 768px) {
            .tecnova-login-container {
                max-width: 500px;
            }
            
            .tecnova-login-card {
                padding: 3rem 3rem;
            }
            
            .tecnova-branding-title {
                font-size: 1.8rem;
            }
            
            .tecnova-branding-subtitle {
                font-size: 1rem;
            }
        }

        @media (max-width: 576px) {
            .tecnova-login-container {
                padding: 15px;
            }
            
            .tecnova-login-card {
                padding: 2rem 1.5rem;
                border-radius: 20px;
            }
            
            .tecnova-login-logo img {
                width: 150px;
                height: 150px;
            }
            
            .tecnova-branding-title {
                font-size: 1.5rem;
            }
            
            .tecnova-branding-subtitle {
                font-size: 0.9rem;
            }
            
            .tecnova-login-title {
                font-size: 1.5rem;
            }
            
            .tecnova-form-group input {
                padding: 0.875rem 1rem;
                font-size: 1rem;
            }
            
            .tecnova-login-btn {
                padding: 1rem 1.25rem;
                font-size: 1rem;
            }
        }

        @media (max-width: 400px) {
            .tecnova-login-card {
                padding: 1.5rem 1rem;
            }
            
            .tecnova-branding-title {
                font-size: 1.3rem;
            }
            
            .tecnova-branding-subtitle {
                font-size: 0.85rem;
            }
            
            .tecnova-login-title {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    
    <!-- Fond Animé avec Circuit -->
    <div class="tecnova-login-background">
        <div class="circuit-pattern"></div>
    </div>

    <!-- Conteneur Principal -->
    <div class="tecnova-login-container">
        
        <!-- Card de Connexion -->
        <div class="tecnova-login-card">
            
            <!-- Logo -->
            <div class="tecnova-login-logo">
                <img src="assets/images/logo.png" alt="Tecnova Logo">
            </div>

            <!-- Branding DIGI-MANAGE PRO -->
            <div class="tecnova-branding">
                <h1 class="tecnova-branding-title">DIGI-MANAGE PRO</h1>
                <p class="tecnova-branding-subtitle">Smart Solutions. Trusted Performance.</p>
            </div>

            <!-- Titre -->
            <h2 class="tecnova-login-title">Espace Connexion</h2>

            <!-- Messages -->
            <?php if($error): ?>
                <div class="tecnova-login-alert tecnova-login-alert-error">
                    <i class="bi bi-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if($success_message): ?>
                <div class="tecnova-login-alert tecnova-login-alert-success">
                    <i class="bi bi-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            <?php endif; ?>

            <!-- Formulaire -->
            <form method="POST" action="" class="tecnova-login-form">
                
                <!-- Champ Email -->
                <div class="tecnova-form-group">
                    <label for="email">Adresse Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="votre@email.com"
                        required
                        autocomplete="email"
                    >
                </div>

                <!-- Champ Mot de Passe -->
                <div class="tecnova-form-group">
                    <label for="password">Mot de passe</label>
                    <div class="tecnova-password-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="tecnova-password-toggle" onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Bouton Connexion -->
                <button type="submit" class="tecnova-login-btn">
                    <span>Se connecter</span>
                    <i class="bi bi-arrow-right"></i>
                </button>

            </form>

            <!-- Lien Mot de passe oublié -->
            <div class="tecnova-login-footer">
                <a href="forgot-password.php" class="tecnova-forgot-link">
                    Mot de passe oublié ?
                </a>
            </div>

        </div>

        <!-- Footer -->
        <div class="tecnova-login-copyright">
            <p>&copy; <?php echo date('Y'); ?> Tecnova. Tous droits réservés.</p>
        </div>

    </div>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }

        // Animation des alertes
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.tecnova-login-alert');
            alerts.forEach((alert, index) => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 300);
                }, 5000 + (index * 100));
            });
        });

        // Effet de focus sur les inputs
        document.querySelectorAll('.tecnova-form-group input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if(!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
        });
    </script>

</body>
</html>