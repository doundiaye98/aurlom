<?php
if (!isset($pageTitle)) {
    $pageTitle = SHOP_NAME;
}
$flash = flash_get();
$cartCount = cart_count();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1f33">
    <title><?php echo e($pageTitle); ?> — <?php echo e(SHOP_NAME); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Source+Sans+3:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('css/style.css')); ?>?v=15">
</head>
<body>
<div class="site-topbar">
    <div class="container topbar-inner">
        <span><i class="bi bi-patch-check"></i> Matériel neuf &amp; reconditionné contrôlé</span>
        <div class="topbar-services">
            <span><i class="bi bi-shop"></i> Retrait en boutique</span>
            <span><i class="bi bi-truck"></i> Livraison à domicile</span>
        </div>
    </div>
</div>
<nav class="navbar navbar-expand-xl sticky-top navbar-aurloum">
    <div class="container nav-shell">
        <a class="navbar-brand" href="<?php echo e(url('index.php')); ?>">
            <span class="brand-mark"><i class="bi bi-cpu"></i></span>
            <span class="brand-text">
                <?php echo e(SHOP_NAME); ?>
                <span class="brand-sub">Tech store</span>
            </span>
        </a>
        <div class="nav-tools">
            <a class="nav-icon-btn d-xl-none" href="<?php echo e(url(is_logged_in() ? 'account.php' : 'login.php')); ?>" aria-label="<?php echo is_logged_in() ? 'Mon compte' : 'Connexion'; ?>">
                <i class="bi bi-person"></i>
            </a>
            <a class="nav-icon-btn d-xl-none" href="<?php echo e(url('cart.php')); ?>" aria-label="Panier">
                <i class="bi bi-bag"></i>
                <span class="badge cart-badge" id="cart-count-mobile"><?php echo (int) $cartCount; ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
                <span></span><span></span><span></span>
            </button>
        </div>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav nav-primary">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo e(url('index.php#vitrine')); ?>">Vitrine</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo e(url('index.php#produits')); ?>">Catalogue</a>
                </li>
            </ul>
            <form class="nav-search" method="get" action="<?php echo e(url('index.php')); ?>#produits">
                <i class="bi bi-search"></i>
                <input type="search" name="q" placeholder="Rechercher un PC, écran, SSD…" value="<?php echo e(isset($_GET['q']) ? $_GET['q'] : ''); ?>" aria-label="Rechercher">
                <button type="submit" aria-label="Lancer la recherche"><i class="bi bi-arrow-right"></i></button>
            </form>
            <ul class="navbar-nav nav-actions">
                <?php if (is_admin()): ?>
                <li class="nav-item dropdown">
                    <a class="nav-action-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-grid"></i> Gestion
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/dashboard.php')); ?>">Tableau de bord</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/stock.php')); ?>">Gestion du stock</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/customers.php')); ?>">Relation clients</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/index.php')); ?>">Produits</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/categories.php')); ?>">Catégories</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/orders.php')); ?>">Commandes</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/reviews.php')); ?>">Notes &amp; avis</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('admin/users.php')); ?>">Comptes &amp; rôles</a></li>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if (is_logged_in()): ?>
                <li class="nav-item dropdown">
                    <a class="nav-action-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <span class="nav-avatar"><?php echo e(mb_strtoupper(mb_substr(current_user()['name'], 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
                        <span><?php echo e(current_user()['name']); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?php echo e(url('account.php')); ?>">Mon compte</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo e(url('logout.php')); ?>">Déconnexion</a></li>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-login-link" href="<?php echo e(url('login.php')); ?>">
                        <i class="bi bi-person"></i> Connexion
                    </a>
                </li>
                <li class="nav-item nav-register-item">
                    <a class="btn btn-primary btn-register" href="<?php echo e(url('register.php')); ?>">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                        <span>Créer un compte</span>
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item d-none d-xl-block">
                    <a class="nav-cart-btn" href="<?php echo e(url('cart.php')); ?>">
                        <i class="bi bi-bag"></i>
                        <span>Panier</span>
                        <span class="badge cart-badge" id="cart-count"><?php echo (int) $cartCount; ?></span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<?php if ($flash): ?>
<div class="container mt-3">
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
        <?php echo e($flash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>
