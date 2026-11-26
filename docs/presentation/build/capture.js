const fs = require('fs');
const path = require('path');
const { pathToFileURL } = require('url');

const tools = path.join(process.env.TEMP, 'aurloum-pptx-tools', 'node_modules', 'puppeteer-core');
const puppeteer = require(tools);

const ROOT = 'c:/wamp/www/aurloum';
const OUT = path.join(ROOT, 'docs', 'presentation', 'captures');
const CODE = path.join(ROOT, 'docs', 'presentation', 'build', 'code');
const BASE = 'http://127.0.0.1/aurloum';
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

fs.mkdirSync(OUT, { recursive: true });
fs.mkdirSync(CODE, { recursive: true });

const config = fs.readFileSync(path.join(ROOT, 'config.php'), 'utf8');
function phpConst(name) {
  const re = new RegExp("define\\('" + name + "',\\s*'([^']*)'\\)");
  const match = config.match(re);
  if (!match) {
    throw new Error('Constante introuvable : ' + name);
  }
  return match[1];
}

const ADMIN_EMAIL = phpConst('DEFAULT_ADMIN_EMAIL');
const ADMIN_PASS = phpConst('DEFAULT_ADMIN_PASS');
const CLIENT_EMAIL = phpConst('DEFAULT_USER_EMAIL');
const CLIENT_PASS = phpConst('DEFAULT_USER_PASS');

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function esc(value) {
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function colorize(raw) {
  let html = esc(raw);
  const saved = [];
  function stash(chunk) {
    saved.push(chunk);
    return '%%TOK' + (saved.length - 1) + 'END%%';
  }
  html = html.replace(/(\/\/.*$|'(?:\\'|[^'])*'|"(?:\\"|[^"])*")/g, (token) => {
    const kind = token.indexOf('//') === 0 ? 'cm' : 'str';
    return stash('<span class="' + kind + '">' + token + '</span>');
  });
  html = html.replace(/\$[A-Za-z_][A-Za-z0-9_]*/g, (token) => {
    return stash('<span class="var">' + token + '</span>');
  });
  html = html.replace(/\b([A-Za-z_][A-Za-z0-9_]*)\s*\(/g, (all, name) => {
    if (/^(if|elseif|foreach|for|while|switch|catch|array|isset|empty|echo|list)$/.test(name)) {
      return all;
    }
    return stash('<span class="fn">' + name + '</span>') + '(';
  });
  html = html.replace(/\b(function|if|else|elseif|return|foreach|for|while|as|new|array|true|false|throw|try|catch|isset|empty|echo|require_once|public|and|or|use|namespace)\b/g, (word) => {
    return stash('<span class="kw">' + word + '</span>');
  });
  html = html.replace(/(^|[^A-Za-z0-9_%])(\d+)(?![A-Za-z0-9])/g, (all, prefix, num) => {
    return prefix + stash('<span class="num">' + num + '</span>');
  });
  html = html.replace(/%%TOK(\d+)END%%/g, (_, index) => saved[Number(index)]);
  return html;
}

function codeHtml(filename, rows) {
  const lines = rows.map((row) => {
    return '<span class="ln">' + String(row[0]).padStart(2, ' ') + '</span>' + colorize(row[1]);
  }).join('\n');
  return '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><style>'
    + 'html,body{margin:0;background:#0d1b2a;}'
    + '.tab{background:#123044;color:#e0f2fe;padding:14px 20px;font-family:"Segoe UI",sans-serif;font-size:18px;font-weight:650;border-bottom:4px solid #0ea5e9;}'
    + 'pre{margin:0;padding:18px 22px 22px;font-family:Consolas,"Cascadia Mono",monospace;font-size:23px;line-height:1.45;color:#e8eef6;white-space:pre;}'
    + '.ln{color:#64748b;display:inline-block;width:46px;text-align:right;margin-right:22px;}'
    + '.kw{color:#7dd3fc;}.fn{color:#fde68a;}.str{color:#86efac;}.cm{color:#94a3b8;}.num{color:#fdba74;}.var{color:#f8fafc;}'
    + '</style></head><body><div class="tab">' + filename + '</div><pre>' + lines + '</pre></body></html>';
}

async function shotCode(page, name, filename, rows) {
  const file = path.join(CODE, name + '.html');
  fs.writeFileSync(file, codeHtml(filename, rows), 'utf8');
  await page.setViewport({ width: 1500, height: 800, deviceScaleFactor: 2 });
  await page.goto(pathToFileURL(file).href, { waitUntil: 'load' });
  const box = await page.evaluate(() => {
    const tab = document.querySelector('.tab');
    const pre = document.querySelector('pre');
    const range = document.createRange();
    range.selectNodeContents(pre);
    const rect = range.getBoundingClientRect();
    return {
      height: Math.ceil(tab.offsetHeight + pre.offsetHeight),
      width: Math.ceil(Math.max(rect.width + 56, 820))
    };
  });
  await page.setViewport({
    width: Math.min(1500, box.width + 4),
    height: Math.max(120, box.height),
    deviceScaleFactor: 2
  });
  await page.screenshot({ path: path.join(OUT, name + '.png') });
  console.log('code', name, box.width, box.height);
}

async function prepare(page) {
  await page.addStyleTag({
    content: '.product-card,.spotlight{opacity:1!important;transform:none!important;transition:none!important;}'
  });
  await page.evaluate(() => {
    document.querySelectorAll('.js-product-card').forEach((el) => el.classList.add('is-visible'));
  });
  await page.evaluate(async () => {
    const images = Array.from(document.images || []);
    await Promise.race([
      Promise.all(images.map((img) => img.complete ? true : new Promise((resolve) => {
        img.addEventListener('load', resolve, { once: true });
        img.addEventListener('error', resolve, { once: true });
      }))),
      new Promise((resolve) => setTimeout(resolve, 6000))
    ]);
  });
  await sleep(250);
}

async function open(page, url) {
  await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.waitForNetworkIdle({ idleTime: 600, timeout: 12000 }).catch(() => {});
  await prepare(page);
}

async function shot(page, name) {
  await page.screenshot({ path: path.join(OUT, name + '.png') });
  console.log('page', name, page.url());
}

async function acceptCookies(page) {
  const visible = await page.$eval('#cookie-banner', (el) => !el.hidden).catch(() => false);
  if (!visible) {
    return;
  }
  await page.click('[data-cookie-choice="accepted"]');
  await sleep(200);
}

async function scrollTo(page, selector) {
  await page.evaluate((sel) => {
    const el = document.querySelector(sel);
    if (!el) {
      return;
    }
    const y = el.getBoundingClientRect().top + window.scrollY - 86;
    window.scrollTo(0, Math.max(0, y));
  }, selector);
  await sleep(350);
}

async function login(page, email, password) {
  await open(page, BASE + '/login.php');
  await acceptCookies(page);
  await page.click('#email', { clickCount: 3 });
  await page.type('#email', email, { delay: 8 });
  await page.type('#password', password, { delay: 8 });
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 20000 }),
    page.click('form.card-panel button[type="submit"]')
  ]);
  await page.waitForNetworkIdle({ idleTime: 500, timeout: 10000 }).catch(() => {});
  await prepare(page);
  console.log('logged', email, page.url());
  if (page.url().indexOf('login.php') !== -1) {
    throw new Error('Connexion refusée pour ' + email);
  }
}

async function newPage(browser) {
  const context = await browser.createBrowserContext();
  const page = await context.newPage();
  await page.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1.5 });
  return page;
}

const snippets = {
  'code-init': ['includes/init.php', [
    [8, "session_set_cookie_params(array("],
    [9, "    'lifetime' => 0,"],
    [10, "    'path' => rtrim(BASE_URL, '/') . '/',"],
    [12, "    'secure' => $secureCookie,"],
    [13, "    'httponly' => true,"],
    [14, "    'samesite' => 'Lax',"],
    [15, "));"],
    [16, "session_start();"],
    [19, "require_once __DIR__ . '/schema.php';"],
    [21, "require_once __DIR__ . '/db.php';"],
    [22, "require_once __DIR__ . '/functions.php';"]
  ]],
  'code-filtres': ['index.php', [
    [4, "$categoryId = isset($_GET['cat']) ? (int) $_GET['cat'] : 0;"],
    [5, "$etat = isset($_GET['etat']) ? $_GET['etat'] : '';"],
    [9, "$search = trim(isset($_GET['q']) ? $_GET['q'] : '');"],
    [21, "$products = get_products(array("],
    [22, "    'active_only' => true,"],
    [23, "    'category_id' => $categoryId,"],
    [24, "    'q' => $search,"],
    [25, "    'item_condition' => $etat,"],
    [26, "));"]
  ]],
  'code-sql': ['includes/functions.php', [
    [192, "if (!empty($filters['active_only'])) {"],
    [193, "    $sql .= ' AND p.is_active = 1';"],
    [199, "if (!empty($filters['category_id'])) {"],
    [200, "    $sql .= ' AND p.category_id = ?';"],
    [201, "    $params[] = (int) $filters['category_id'];"],
    [203, "if (!empty($filters['q'])) {"],
    [204, "    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';"],
    [206, "    $params[] = $like;"],
    [207, "    $params[] = $like;"],
    [233, "$stmt = db()->prepare($sql);"],
    [234, "$stmt->execute($params);"]
  ]],
  'code-carte': ['includes/product-card.php — extrait', [
    [2, "<a href=\"product.php?id=...\" class=\"product-card-image\">"],
    [5, "    <span class=\"condition-badge ...\">"],
    [6, "        <?php echo e(condition_label($product['item_condition'])); ?>"],
    [7, "    </span>"],
    [26, "<p class=\"price\"><?php echo e(format_price($product['price'])); ?></p>"],
    [28, "<form class=\"js-add-to-cart\" method=\"post\" action=\"cart-action.php\">"],
    [29, "    <?php echo csrf_field(); ?>"],
    [30, "    <input type=\"hidden\" name=\"action\" value=\"add\">"],
    [31, "    <input type=\"hidden\" name=\"product_id\" value=\"<?php echo (int) $product['id']; ?>\">"],
    [33, "    <button type=\"submit\">Ajouter</button>"],
    [36, "</form>"]
  ]],
  'code-avis': ['product.php', [
    [19, "if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_rating'])) {"],
    [20, "    csrf_check();"],
    [21, "    if (!$user) {"],
    [23, "        redirect('login.php');"],
    [25, "    $rating = (int) $_POST['review_rating'];"],
    [28, "    if ($rating < 1 || $rating > 5) {"],
    [29, "        $reviewErrors[] = 'Choisissez une note de 1 à 5.';"],
    [31, "    if (mb_strlen($comment) < 8) {"],
    [32, "        $reviewErrors[] = 'Le commentaire doit faire au moins 8 caractères.';"],
    [34, "        save_review($product['id'], $user['id'], $rating, $comment);"]
  ]],
  'code-panier': ['cart-action.php', [
    [10, "csrf_check();"],
    [17, "if ($action === 'add') {"],
    [18, "    $product = get_product($productId);"],
    [19, "    if (!$product || (int) $product['stock'] < 1) {"],
    [20, "        throw new Exception('Produit indisponible.');"],
    [22, "    $current = isset(cart()[$productId]) ? (int) cart()[$productId] : 0;"],
    [23, "    $wanted = $current + max(1, $qty);"],
    [24, "    if ($wanted > (int) $product['stock']) {"],
    [25, "        throw new Exception('Stock insuffisant.');"],
    [27, "    cart_add($productId, $qty);"]
  ]],
  'code-ajax': ['assets/js/app.js — extrait', [
    [24, "document.querySelectorAll('.js-add-to-cart').forEach(function (form) {"],
    [25, "    form.addEventListener('submit', function (event) {"],
    [26, "        event.preventDefault();"],
    [27, "        var data = new FormData(form);"],
    [28, "        fetch(form.action, {"],
    [29, "            method: 'POST',"],
    [30, "            headers: { 'X-Requested-With': 'XMLHttpRequest' },"],
    [31, "            body: data"],
    [43, "        setCartCount(result.json.count);"],
    [44, "        showToast(result.json.message);"]
  ]],
  'code-commande': ['checkout.php — extrait', [
    [51, "$pdo->beginTransaction();"],
    [59, "$stmt = $pdo->prepare('INSERT INTO orders (...) VALUES (?, ?, ...)');"],
    [70, "$orderId = (int) $pdo->lastInsertId();"],
    [73, "$stockStmt = $pdo->prepare("],
    [74, "    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');"],
    [83, "$stockStmt->execute(array($item['qty'], $item['product']['id'], $item['qty']));"],
    [84, "if ($stockStmt->rowCount() !== 1) {"],
    [85, "    throw new Exception('Stock insuffisant');"],
    [89, "$pdo->commit();"],
    [90, "cart_clear();"],
    [93, "$pdo->rollBack();"]
  ]],
  'code-auth': ['login.php  +  functions.php', [
    [15, "$user = $email !== '' ? find_user_by_email($email) : null;"],
    [16, "if (!$user || !password_verify($pass, $user['password_hash'])) {"],
    [17, "    $error = 'Email ou mot de passe incorrect.';"],
    [23, "    login_user($user);"],
    [488, "function login_user(array $user)"],
    [490, "    session_regenerate_id(true);"],
    [491, "    $_SESSION['user_id'] = (int) $user['id'];"],
    [508, "function password_policy_errors($password)"],
    [510, "    if (mb_strlen($password, 'UTF-8') < 12) {"],
    [511, "        $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.';"]
  ]],
  'code-csrf': ['includes/functions.php', [
    [2, "function e($value)"],
    [4, "    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');"],
    [29, "function csrf_token()"],
    [31, "    if (empty($_SESSION['csrf_token'])) {"],
    [32, "        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));"],
    [37, "function csrf_field()"],
    [39, "    return '<input type=\"hidden\" name=\"csrf_token\" value=\"' . e(csrf_token()) . '\">';"],
    [42, "function csrf_check()"],
    [45, "    if (!$token || !hash_equals(csrf_token(), $token)) {"],
    [46, "        http_response_code(400);"],
    [47, "        exit('Requête invalide.');"]
  ]],
  'code-facture': ['invoice.php — extrait', [
    [17, "if (!is_admin() && (int) $order['user_id'] !== (int) $user['id']) {"],
    [18, "    http_response_code(403);"],
    [19, "    exit('Accès interdit.');"],
    [46, "$invoiceNumber = 'FAC-' . date('Y', strtotime($order['created_at']))"],
    [46, "    . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);"],
    [143, "header('Content-Type: application/pdf');"]
  ]],
  'code-admin': ['includes/functions.php', [
    [420, "function is_admin()"],
    [422, "    $user = current_user();"],
    [423, "    return $user && $user['role'] === 'admin';"],
    [476, "function require_admin()"],
    [478, "    if (!is_logged_in()) {"],
    [480, "        redirect('login.php');"],
    [482, "    if (!is_admin()) {"],
    [483, "        flash_set('error', 'Accès réservé à l’administrateur.');"],
    [484, "        redirect('account.php');"]
  ]],
  'code-schema': ['sql/schema.sql', [
    [11, "CREATE TABLE products ("],
    [12, "    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,"],
    [13, "    category_id INT UNSIGNED DEFAULT NULL,"],
    [14, "    name VARCHAR(150) NOT NULL,"],
    [16, "    price DECIMAL(10,2) NOT NULL,"],
    [18, "    stock INT UNSIGNED NOT NULL DEFAULT 0,"],
    [19, "    item_condition VARCHAR(20) NOT NULL DEFAULT 'neuf',"],
    [21, "    is_active TINYINT(1) NOT NULL DEFAULT 1,"],
    [27, "    CONSTRAINT fk_products_category"],
    [28, "        FOREIGN KEY (category_id) REFERENCES categories(id)"]
  ]]
};

async function main() {
  const browser = await puppeteer.launch({
    executablePath: CHROME,
    headless: true,
    args: ['--hide-scrollbars', '--disable-gpu', '--lang=fr-FR', '--force-device-scale-factor=1']
  });

  try {
    const visitor = await newPage(browser);
    await open(visitor, BASE + '/index.php');
    await shot(visitor, 'home-banner');
    await acceptCookies(visitor);
    await shot(visitor, 'home');
    await scrollTo(visitor, '#produits');
    await shot(visitor, 'catalogue');
    await open(visitor, BASE + '/product.php?id=9');
    await shot(visitor, 'produit');
    await scrollTo(visitor, '#avis');
    await shot(visitor, 'avis');
    await open(visitor, BASE + '/login.php');
    await shot(visitor, 'login');
    await open(visitor, BASE + '/register.php');
    await shot(visitor, 'register');
    await open(visitor, BASE + '/cookies.php');
    await shot(visitor, 'cookies');
    await open(visitor, BASE + '/cart.php');
    await shot(visitor, 'panier-vide');

    const client = await newPage(browser);
    await login(client, CLIENT_EMAIL, CLIENT_PASS);
    await shot(client, 'compte');
    await scrollTo(client, '#personal-data');
    await shot(client, 'compte-donnees');
    await open(client, BASE + '/product.php?id=9');
    await client.click('.buy-box button[type="submit"]');
    await sleep(900);
    await open(client, BASE + '/cart.php');
    await shot(client, 'panier');
    await open(client, BASE + '/checkout.php');
    await shot(client, 'commande');

    const admin = await newPage(browser);
    await login(admin, ADMIN_EMAIL, ADMIN_PASS);
    await shot(admin, 'admin-dashboard');
    await open(admin, BASE + '/admin/index.php');
    await shot(admin, 'admin-produits');
    await open(admin, BASE + '/admin/stock.php');
    await shot(admin, 'admin-stock');
    await open(admin, BASE + '/admin/orders.php');
    await shot(admin, 'admin-commandes');
    await open(admin, BASE + '/admin/customers.php');
    await shot(admin, 'admin-clients');

    const codePage = await browser.newPage();
    for (const name of Object.keys(snippets)) {
      const spec = snippets[name];
      await shotCode(codePage, name, spec[0], spec[1]);
    }

    const cookies = await admin.cookies('http://127.0.0.1');
    const header = cookies.map((cookie) => cookie.name + '=' + cookie.value).join('; ');
    const pdfRes = await fetch(BASE + '/invoice.php?id=5', { headers: { Cookie: header } });
    const pdfBuf = Buffer.from(await pdfRes.arrayBuffer());
    const pdfType = pdfRes.headers.get('content-type') || '';
    const pdfPath = path.join(OUT, 'facture.pdf');
    fs.writeFileSync(pdfPath, pdfBuf);
    console.log('pdf', pdfRes.status, pdfBuf.length, pdfType);
    if (pdfType.indexOf('pdf') === -1) {
      throw new Error('La facture n’est pas un PDF');
    }
    const pdfPage = await browser.newPage();
    await pdfPage.setViewport({ width: 980, height: 1280, deviceScaleFactor: 1.5 });
    await pdfPage.goto(pathToFileURL(pdfPath).href, { waitUntil: 'load', timeout: 20000 });
    await sleep(1200);
    await pdfPage.screenshot({ path: path.join(OUT, 'facture.png') });
    console.log('facture.png');
  } finally {
    await browser.close();
  }
}

async function codeOnly() {
  const browser = await puppeteer.launch({
    executablePath: CHROME,
    headless: true,
    args: ['--hide-scrollbars', '--disable-gpu']
  });
  try {
    const codePage = await browser.newPage();
    for (const name of Object.keys(snippets)) {
      const spec = snippets[name];
      await shotCode(codePage, name, spec[0], spec[1]);
    }
  } finally {
    await browser.close();
  }
}

const runner = process.argv.includes('--code') ? codeOnly : main;
runner().catch((error) => {
  console.error(error);
  process.exit(1);
});
