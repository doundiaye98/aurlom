<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Politique de confidentialité';
include __DIR__ . '/includes/header.php';
?>

<main class="legal-page">
    <div class="container">
        <div class="legal-header">
            <p class="eyebrow">Protection des données</p>
            <h1>Politique de confidentialité</h1>
            <p>Dernière mise à jour : 12 novembre 2026</p>
        </div>

        <div class="legal-content">
            <section>
                <h2>1. Responsable du traitement</h2>
                <p>
                    <?php echo e(SHOP_NAME); ?> est responsable des traitements de données réalisés sur cette boutique en ligne.
                    Pour toute question ou demande concernant vos données, vous pouvez vous adresser directement à la boutique.
                </p>
            </section>

            <section>
                <h2>2. Données collectées</h2>
                <ul>
                    <li><strong>Compte client :</strong> nom, adresse e-mail et mot de passe conservé uniquement sous forme de hash sécurisé.</li>
                    <li><strong>Commande :</strong> nom, adresse e-mail, téléphone, adresse de livraison, ville, produits commandés et montant.</li>
                    <li><strong>Avis :</strong> note, commentaire, produit concerné et compte associé.</li>
                    <li><strong>Données techniques :</strong> identifiant de session et préférence relative aux cookies.</li>
                </ul>
                <p>Aucune donnée bancaire n’est collectée par le site, le paiement étant effectué à la réception.</p>
            </section>

            <section>
                <h2>3. Finalités et bases légales</h2>
                <ul>
                    <li>création et gestion du compte client : exécution du service demandé ;</li>
                    <li>préparation, livraison et suivi des commandes : exécution du contrat ;</li>
                    <li>gestion des avis et de la relation client : intérêt légitime de la boutique ;</li>
                    <li>sécurisation du site et prévention des accès non autorisés : intérêt légitime ;</li>
                    <li>respect des obligations comptables et légales : obligation légale.</li>
                </ul>
            </section>

            <section>
                <h2>4. Destinataires</h2>
                <p>
                    Les données sont accessibles uniquement aux personnes autorisées de <?php echo e(SHOP_NAME); ?> et,
                    lorsque cela est nécessaire, aux prestataires intervenant dans l’hébergement ou la livraison.
                    Elles ne sont ni vendues ni louées à des tiers.
                </p>
            </section>

            <section>
                <h2>5. Durée de conservation</h2>
                <ul>
                    <li>compte client : pendant son utilisation, puis jusqu’à sa suppression à votre demande, sous réserve des obligations légales ;</li>
                    <li>commandes et pièces comptables : pendant la durée imposée par la réglementation applicable ;</li>
                    <li>panier et session : jusqu’à la fin de la session du navigateur ;</li>
                    <li>choix relatif aux cookies : six mois maximum.</li>
                </ul>
            </section>

            <section>
                <h2>6. Vos droits</h2>
                <p>
                    Vous pouvez demander l’accès, la rectification, l’effacement ou la portabilité de vos données,
                    ainsi que la limitation d’un traitement ou vous y opposer lorsque la loi le permet.
                    Depuis la page « Mon compte », vous pouvez télécharger vos données au format JSON,
                    modifier votre mot de passe ou supprimer définitivement votre compte.
                </p>
                <p>
                    Pour exercer vos droits, adressez votre demande à la boutique en précisant votre identité et l’adresse e-mail du compte.
                    En cas de difficulté non résolue, vous pouvez introduire une réclamation auprès de la
                    <a href="https://www.cnil.fr/" target="_blank" rel="noopener noreferrer">CNIL</a>.
                </p>
            </section>

            <section>
                <h2>7. Sécurité</h2>
                <p>
                    Les mots de passe sont hachés et ne sont jamais enregistrés en clair. Les formulaires sensibles sont protégés
                    contre les requêtes frauduleuses et le cookie de session est configuré avec les attributs
                    <code>HttpOnly</code> et <code>SameSite=Lax</code>.
                </p>
            </section>

            <section>
                <h2>8. Cookies</h2>
                <p>
                    Pour connaître les cookies utilisés et modifier votre choix, consultez notre
                    <a href="<?php echo e(url('cookies.php')); ?>">politique relative aux cookies</a>.
                </p>
            </section>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
