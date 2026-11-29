# Gestion des besoins

Application PHP et MySQL de gestion des demandes internes, avec des parcours
distincts pour les demandeurs, les validateurs et les administrateurs.

## Installation locale

1. Préparez PHP 8.0 ou supérieur avec PDO MySQL et un serveur MySQL.
2. Importez [`database.sql`](database.sql) dans une base locale dédiée et
   renseignez les paramètres de connexion dans `includes/config.php`.
3. Dans le terminal, définissez `GESTION_BESOINS_ADMIN_PASSWORD` à partir d'un
   gestionnaire de secrets ou d'une saisie privée. Le mot de passe doit contenir
   de 12 à 72 octets.
4. Depuis la racine du dépôt, créez le premier compte administrateur avec
   `php scripts/create-admin.php admin@example.com Demo Admin`. Remplacez
   l'adresse et les noms par ceux du compte à créer, puis effacez la variable
   d'environnement de la session.

Le script s'exécute uniquement en ligne de commande et refuse de remplacer un
compte existant. Le fichier SQL contient le schéma et les types de demandes.
