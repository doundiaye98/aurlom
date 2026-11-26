<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Politique relative aux cookies';
include __DIR__ . '/includes/header.php';
?>

<main class="legal-page">
    <div class="container">
        <div class="legal-header">
            <p class="eyebrow">Navigation et préférences</p>
            <h1>Politique relative aux cookies</h1>
            <p>Dernière mise à jour : 12 novembre 2026</p>
        </div>

        <div class="legal-content">
            <section>
                <h2>1. Qu’est-ce qu’un cookie ?</h2>
                <p>
                    Un cookie est un petit fichier enregistré par le navigateur. Il permet notamment de maintenir une session,
                    de mémoriser un choix ou de mesurer l’utilisation d’un site.
                </p>
            </section>

            <section>
                <h2>2. Cookies utilisés</h2>
                <div class="table-responsive">
                    <table class="table legal-table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Finalité</th>
                                <th>Durée</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>PHPSESSID</code></td>
                                <td>Connexion, sécurité et conservation du panier pendant la navigation.</td>
                                <td>Session du navigateur</td>
                                <td>Strictement nécessaire</td>
                            </tr>
                            <tr>
                                <td><code>teranga_cookie_consent</code></td>
                                <td>Mémorisation de votre choix relatif aux cookies.</td>
                                <td>6 mois</td>
                                <td>Préférence</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section>
                <h2>3. Cookies optionnels</h2>
                <p>
                    Aucun cookie publicitaire, aucun outil d’analyse d’audience et aucun traceur de réseau social
                    ne sont actuellement déposés par <?php echo e(SHOP_NAME); ?>.
                    Refuser les cookies optionnels ne bloque donc aucune fonctionnalité de la boutique.
                </p>
            </section>

            <section>
                <h2>4. Gérer votre choix</h2>
                <p>
                    Vous pouvez rouvrir le bandeau à tout moment avec le bouton ci-dessous. Vous pouvez aussi supprimer
                    les cookies depuis les réglages de votre navigateur. Le blocage du cookie de session peut empêcher
                    la connexion et le fonctionnement du panier.
                </p>
                <button class="btn btn-primary" type="button" data-manage-cookies>Gérer mes cookies</button>
            </section>

            <section>
                <h2>5. Données personnelles</h2>
                <p>
                    Pour en savoir plus sur l’utilisation de vos données, consultez notre
                    <a href="<?php echo e(url('confidentialite.php')); ?>">politique de confidentialité</a>.
                </p>
            </section>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
