# Module Activités

Le catalogue public est disponible sous `/activites`. Les catégories, activités et séances sont gérées dans l’administration (`/admin/categories-activites` et `/admin/activites`). Les réservations des clients sont dans `/mon-compte/activites`; leur gestion administrative est sous `/admin/reservations-activites`.

Les catégories d’activités sont distinctes des catégories de chambres. Une séance porte son horaire et sa capacité; les réservations enregistrent le client, le nombre de participants, le statut et les prix calculés au moment de la réservation. Les places sont réservées par une mise à jour atomique dans la même transaction que l’enregistrement de la réservation.

Après déploiement, vérifier d’abord l’état avec `php bin/console doctrine:migrations:status`, puis appliquer les migrations avec `php bin/console doctrine:migrations:migrate`. Ne pas supprimer la base ni recharger les fixtures pour installer le module. Une ancienne migration redondante a été rendue inoffensive; les migrations existantes restent intactes dans l’historique et la nouvelle migration ne crée que les tables d’activités.
