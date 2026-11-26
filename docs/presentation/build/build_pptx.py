# -*- coding: utf-8 -*-
"""Présentation Teranga Tech : pages du site et extraits de code."""
import struct
from pathlib import Path

from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.oxml.ns import qn
from pptx.util import Emu, Inches, Pt

ROOT = Path(r"c:\wamp\www\aurloum\docs\presentation")
CAP = ROOT / "captures"
OUT = ROOT / "Teranga-Tech-presentation.pptx"

NAVY = RGBColor(0x0B, 0x1F, 0x33)
BLUE = RGBColor(0x07, 0x59, 0x85)
SKY = RGBColor(0x0E, 0xA5, 0xE9)
ICE = RGBColor(0xF4, 0xF8, 0xFB)
INK = RGBColor(0x14, 0x22, 0x35)
MUTED = RGBColor(0x5C, 0x6B, 0x80)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)
LINE = RGBColor(0xDB, 0xE5, 0xEF)
PALE = RGBColor(0xE7, 0xF2, 0xF9)
CARD = RGBColor(0xFF, 0xFF, 0xFF)
SOFT = RGBColor(0xF8, 0xFB, 0xFE)

W = 13.333
H = 7.5
FONT = "Calibri"


def png_size(path):
    with open(path, "rb") as handle:
        handle.read(16)
        width, height = struct.unpack(">II", handle.read(8))
    return width, height


def fit(path, max_w, max_h):
    width, height = png_size(path)
    aspect = width / float(height)
    box_w = max_w
    box_h = box_w / aspect
    if box_h > max_h:
        box_h = max_h
        box_w = box_h * aspect
    return box_w, box_h


def set_run(run, size, color, bold=False):
    run.font.name = FONT
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.color.rgb = color
    run.font.italic = False
    rpr = run._r.get_or_add_rPr()
    for tag in ("latin", "ea", "cs"):
        node = rpr.find(qn("a:%s" % tag))
        if node is None:
            node = rpr.makeelement(qn("a:%s" % tag), {})
            rpr.append(node)
        node.set("typeface", FONT)


def add_rect(slide, x, y, w, h, fill, line=None):
    shape = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h))
    shape.fill.solid()
    shape.fill.fore_color.rgb = fill
    if line is None:
        shape.line.fill.background()
    else:
        shape.line.color.rgb = line
        shape.line.width = Pt(1)
    return shape


def add_round(slide, x, y, w, h, fill, line=None):
    shape = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h))
    shape.fill.solid()
    shape.fill.fore_color.rgb = fill
    if line is None:
        shape.line.fill.background()
    else:
        shape.line.color.rgb = line
        shape.line.width = Pt(1)
    shape.adjustments[0] = 0.08
    return shape


def add_text(slide, x, y, w, h, text, size, color, bold=False, align=PP_ALIGN.LEFT, anchor=MSO_ANCHOR.TOP):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    frame = box.text_frame
    frame.word_wrap = True
    frame.auto_size = None
    frame.margin_left = Emu(0)
    frame.margin_right = Emu(0)
    frame.margin_top = Emu(0)
    frame.margin_bottom = Emu(0)
    frame.vertical_anchor = anchor
    paragraph = frame.paragraphs[0]
    paragraph.alignment = align
    paragraph.space_before = Pt(0)
    paragraph.space_after = Pt(0)
    run = paragraph.add_run()
    run.text = text
    set_run(run, size, color, bold)
    return box


def add_lines(slide, x, y, w, h, lines, size, color, bold=False, spacing=6, align=PP_ALIGN.LEFT):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    frame = box.text_frame
    frame.word_wrap = True
    frame.auto_size = None
    frame.margin_left = Emu(0)
    frame.margin_right = Emu(0)
    frame.margin_top = Emu(0)
    frame.margin_bottom = Emu(0)
    for index, line in enumerate(lines):
        paragraph = frame.paragraphs[0] if index == 0 else frame.add_paragraph()
        paragraph.alignment = align
        paragraph.space_before = Pt(0)
        paragraph.space_after = Pt(spacing)
        run = paragraph.add_run()
        run.text = line
        set_run(run, size, color, bold)
    return box


def footer(slide, number):
    add_text(slide, 0.42, 7.18, 8, 0.26, "Teranga Tech  ·  Présentation du site", 12, MUTED, anchor=MSO_ANCHOR.MIDDLE)
    add_text(slide, 11.3, 7.18, 1.6, 0.26, str(number), 12, MUTED, align=PP_ALIGN.RIGHT, anchor=MSO_ANCHOR.MIDDLE)


def new_slide(prs, title):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    add_rect(slide, 0, 0, W, H, ICE)
    add_rect(slide, 0, 0, W, 0.98, NAVY)
    add_rect(slide, 0, 0.98, W, 0.055, SKY)
    add_text(slide, 0.42, 0.22, 12.4, 0.58, title, 28, WHITE, True, anchor=MSO_ANCHOR.MIDDLE)
    return slide


def code_slide(prs, title, explanation):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    add_rect(slide, 0, 0, W, H, ICE)
    add_rect(slide, 0, 0, W, 1.58, NAVY)
    add_rect(slide, 0, 1.58, W, 0.055, SKY)
    add_text(slide, 0.42, 0.14, 12.4, 0.46, title, 26, WHITE, True)
    add_text(slide, 0.42, 0.64, 12.45, 0.84, explanation, 16, RGBColor(0xE0, 0xF2, 0xFE))
    return slide


def place(slide, path, x, y, max_w, max_h):
    width, height = fit(path, max_w, max_h)
    slide.shapes.add_picture(str(path), Inches(x), Inches(y), Inches(width), Inches(height))
    return width, height


def browser(slide, path, url, x, y, max_w, max_h):
    width, height = fit(path, max_w, max_h - 0.34)
    add_rect(slide, x, y, width, 0.34, RGBColor(0xE8, 0xEE, 0xF4))
    colors = [RGBColor(0xE1, 0x1D, 0x48), RGBColor(0xF5, 0x9E, 0x0B), RGBColor(0x22, 0xC5, 0x5E)]
    for index, color in enumerate(colors):
        dot = slide.shapes.add_shape(
            MSO_SHAPE.OVAL,
            Inches(x + 0.12 + index * 0.18),
            Inches(y + 0.10),
            Inches(0.14),
            Inches(0.14),
        )
        dot.fill.solid()
        dot.fill.fore_color.rgb = color
        dot.line.fill.background()
    add_text(slide, x + 0.72, y + 0.04, width - 0.85, 0.26, url, 11, MUTED, anchor=MSO_ANCHOR.MIDDLE)
    slide.shapes.add_picture(str(path), Inches(x), Inches(y + 0.34), Inches(width), Inches(height))
    return width, height + 0.34


def panel(slide, x, y, w, h, title, bullets):
    add_round(slide, x, y, w, h, WHITE, LINE)
    add_text(slide, x + 0.22, y + 0.16, w - 0.4, 0.36, title, 16, BLUE, True)
    add_lines(slide, x + 0.22, y + 0.58, w - 0.42, h - 0.74, bullets, 15, INK, spacing=10)


def page_and_notes(prs, title, image, url, notes_title, bullets):
    slide = new_slide(prs, title)
    used_w, used_h = browser(slide, CAP / image, url, 0.32, 1.18, 8.15, 5.85)
    panel(slide, 0.32 + used_w + 0.18, 1.18, W - (0.32 + used_w + 0.18) - 0.32, used_h, notes_title, bullets)
    return slide


def cards(slide, items, x, y, cols, card_w, card_h, gap_x, gap_y):
    for index, item in enumerate(items):
        col = index % cols
        row = index // cols
        left = x + col * (card_w + gap_x)
        top = y + row * (card_h + gap_y)
        add_round(slide, left, top, card_w, card_h, WHITE, LINE)
        add_rect(slide, left, top, 0.08, card_h, SKY)
        add_text(slide, left + 0.24, top + 0.14, card_w - 0.4, 0.34, item[0], 16, BLUE, True)
        add_text(slide, left + 0.24, top + 0.50, card_w - 0.4, card_h - 0.62, item[1], 14, INK)


def build():
    prs = Presentation()
    prs.slide_width = Inches(W)
    prs.slide_height = Inches(H)
    prs.core_properties.title = "Teranga Tech — présentation du site"
    prs.core_properties.subject = "Pages, code et base de données de la boutique Aurloum"
    prs.core_properties.category = "Présentation de projet"
    number = 0

    def stamp(slide):
        nonlocal number
        number += 1
        footer(slide, number)

    # 1. Titre
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    add_rect(slide, 0, 0, W, H, NAVY)
    add_rect(slide, 7.05, 0, W - 7.05, H, ICE)
    add_rect(slide, 7.05, 0, 0.06, H, SKY)
    add_text(slide, 0.48, 1.7, 6.3, 0.32, "PROJET WEB  ·  PHP ET MYSQL", 14, SKY, True)
    add_text(slide, 0.48, 2.15, 6.3, 1.05, "Teranga Tech", 46, WHITE, True)
    add_text(slide, 0.48, 3.35, 6.25, 1.15, "Boutique en ligne de matériel informatique, neuf et reconditionné.", 20, RGBColor(0xD6, 0xE8, 0xF5))
    add_text(slide, 0.48, 4.75, 6.25, 0.9, "Pages du site, extraits de code\net explications du fonctionnement.", 16, RGBColor(0x9B, 0xC7, 0xDE))
    browser(slide, CAP / "home.png", "localhost/aurloum", 7.38, 1.35, 5.65, 5.5)

    # 2. Sommaire
    slide = new_slide(prs, "Sommaire")
    stamp(slide)
    sommaire = [
        ("01", "Le projet", "À quoi sert le site, et avec quels outils il est construit."),
        ("02", "Le parcours client", "Accueil, catalogue, fiche, panier, compte et commande."),
        ("03", "Le code", "Filtres, panier, transaction, avis et protection des formulaires."),
        ("04", "Les données", "Les six tables et le lien entre un produit et une commande."),
        ("05", "Les comptes", "Inscription, mot de passe, session et droits."),
        ("06", "La gestion", "Back-office, stock, clients, facture et cookies."),
    ]
    for index, item in enumerate(sommaire):
        col = index % 2
        row = index // 2
        left = 0.4 + col * 6.45
        top = 1.28 + row * 1.85
        add_round(slide, left, top, 6.2, 1.68, WHITE, LINE)
        add_text(slide, left + 0.28, top + 0.28, 1.15, 0.7, item[0], 28, SKY, True)
        add_text(slide, left + 1.55, top + 0.32, 4.3, 0.42, item[1], 22, NAVY, True)
        add_text(slide, left + 1.55, top + 0.84, 4.3, 0.6, item[2], 15, MUTED)

    # 3. Projet
    slide = new_slide(prs, "À quoi sert le site")
    stamp(slide)
    add_text(slide, 0.45, 1.25, 12.4, 0.85, "Teranga Tech vend des PC, des écrans et des composants. Chaque article est neuf ou reconditionné, avec une garantie affichée.", 20, INK)
    cards(slide, [
        ("Choisir", "Le visiteur filtre le catalogue, ouvre une fiche et lit les avis."),
        ("Commander", "Il remplit un panier, se connecte, puis confirme une adresse."),
        ("Suivre", "Son compte liste les commandes et propose la facture PDF."),
        ("Gérer", "L’administrateur tient le stock, les produits, les clients et les avis."),
    ], 0.4, 2.35, 4, 3.05, 2.15, 0.18, 0.18)

    # 4. Parcours
    slide = new_slide(prs, "Le parcours d’un client")
    stamp(slide)
    steps = [
        ("1", "Catalogue", "Il cherche un modèle ou une catégorie."),
        ("2", "Fiche", "Il vérifie l’état, le stock et le prix."),
        ("3", "Panier", "L’article reste mémorisé pendant la visite."),
        ("4", "Compte", "La commande demande une connexion."),
        ("5", "Adresse", "Il indique où livrer ou qui contacter."),
        ("6", "Facture", "Le PDF reste disponible dans son compte."),
    ]
    for index, step in enumerate(steps):
        left = 0.38 + index * 2.15
        add_round(slide, left, 1.85, 2.02, 3.55, WHITE, LINE)
        circle = slide.shapes.add_shape(MSO_SHAPE.OVAL, Inches(left + 0.62), Inches(2.15), Inches(0.78), Inches(0.78))
        circle.fill.solid()
        circle.fill.fore_color.rgb = BLUE
        circle.line.fill.background()
        add_text(slide, left + 0.62, 2.28, 0.78, 0.52, step[0], 22, WHITE, True, PP_ALIGN.CENTER)
        add_text(slide, left + 0.12, 3.15, 1.78, 0.7, step[1], 18, NAVY, True, PP_ALIGN.CENTER)
        add_text(slide, left + 0.14, 3.9, 1.74, 1.2, step[2], 13, MUTED, align=PP_ALIGN.CENTER)
    add_text(slide, 0.45, 5.7, 12.4, 1.2, "Le panier peut être rempli avant la connexion. Au moment de payer, le site garde le panier et ouvre la page de connexion.", 18, INK)

    # 5. Technologies
    slide = new_slide(prs, "Les outils utilisés")
    stamp(slide)
    cards(slide, [
        ("PHP", "Construit chaque page et décide ce que le visiteur a le droit de faire."),
        ("MySQL", "Range les produits, les comptes, les commandes et les avis."),
        ("PDO", "Envoie les requêtes avec des paramètres, sans coller le texte saisi."),
        ("Sessions", "Retiennent le panier et la personne connectée d’une page à l’autre."),
        ("Bootstrap 5", "Organise la page sur un grand écran comme sur un téléphone."),
        ("JavaScript", "Ajoute au panier et affiche le choix des cookies, dans le navigateur."),
    ], 0.4, 1.28, 3, 4.1, 2.55, 0.18, 0.22)

    # 6. Fichiers
    slide = new_slide(prs, "Où se trouve le code")
    stamp(slide)
    columns = [
        ("Pages du client", [
            "index.php — accueil et catalogue",
            "product.php — fiche et avis",
            "cart.php — panier",
            "checkout.php — validation",
            "account.php — commandes",
            "invoice.php — facture PDF",
        ]),
        ("Code partagé", [
            "config.php — nom de la boutique, base",
            "includes/init.php — démarrage",
            "includes/db.php — connexion PDO",
            "includes/functions.php — règles métier",
            "includes/header.php — menu",
            "sql/schema.sql — tables",
        ]),
        ("Back-office", [
            "admin/dashboard.php — synthèse",
            "admin/index.php — produits",
            "admin/stock.php — quantités",
            "admin/orders.php — commandes",
            "admin/customers.php — clients",
            "admin/users.php — rôles",
        ]),
    ]
    for index, column in enumerate(columns):
        left = 0.4 + index * 4.28
        add_round(slide, left, 1.28, 4.08, 5.55, WHITE, LINE)
        add_rect(slide, left, 1.28, 4.08, 0.62, BLUE)
        add_text(slide, left + 0.22, 1.4, 3.65, 0.4, column[0], 18, WHITE, True)
        add_lines(slide, left + 0.22, 2.12, 3.65, 4.4, column[1], 15, INK, spacing=12)

    # 7. Démarrage
    slide = new_slide(prs, "Comment une page démarre")
    stamp(slide)
    flow = [
        ("1", "La page", "index.php, product.php, cart.php…"),
        ("2", "init.php", "Session, base, fonctions"),
        ("3", "header.php", "Menu, recherche, panier"),
        ("4", "Le contenu", "La liste, le formulaire, le tableau"),
        ("5", "footer.php", "Liens, message cookies"),
    ]
    for index, item in enumerate(flow):
        left = 0.38 + index * 2.58
        add_round(slide, left, 1.7, 2.4, 2.35, WHITE, LINE)
        add_text(slide, left + 0.16, 1.88, 2.08, 0.4, item[0], 20, SKY, True, PP_ALIGN.CENTER)
        add_text(slide, left + 0.12, 2.35, 2.16, 0.55, item[1], 18, NAVY, True, PP_ALIGN.CENTER)
        add_text(slide, left + 0.14, 3.0, 2.12, 0.8, item[2], 13, MUTED, align=PP_ALIGN.CENTER)
        if index < 4:
            add_text(slide, left + 2.22, 2.45, 0.4, 0.4, "›", 22, SKY, True, PP_ALIGN.CENTER)
    add_round(slide, 0.4, 4.4, 12.5, 2.4, WHITE, LINE)
    add_text(slide, 0.7, 4.62, 12, 0.4, "Une seule porte d’entrée", 18, BLUE, True)
    add_lines(slide, 0.7, 5.15, 11.9, 1.4, [
        "Chaque page commence par includes/init.php. La session, la connexion MySQL et les fonctions sont donc prêtes avant le moindre affichage.",
        "Le menu et le pied de page sont les mêmes partout : on les inclut, on ne les recopie pas.",
    ], 16, INK, spacing=8)

    # 8. Code init
    slide = code_slide(
        prs,
        "La session est ouverte avant la page",
        "Le cookie de session expire à la fermeture du navigateur. httponly empêche JavaScript de le lire. samesite limite son envoi vers un autre site. Ensuite seulement, le projet charge la base et les fonctions.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-init.png", 0.45, 1.85, 12.4, 5.1)
    # recentre
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.82 + max(0, (5.15 - height) / 2))

    # 9. Tables
    slide = new_slide(prs, "Les six tables")
    stamp(slide)
    tables = [
        ("categories", "Le rayon : PC portables, écrans, stockage…"),
        ("products", "La fiche : nom, prix, stock, état, image."),
        ("users", "Le compte : nom, email, empreinte, rôle."),
        ("orders", "La commande : client, adresse, total, statut."),
        ("order_items", "Les lignes : produit, prix du jour, quantité."),
        ("reviews", "L’avis : une note et un texte par client."),
    ]
    for index, item in enumerate(tables):
        col = index % 3
        row = index // 3
        left = 0.4 + col * 4.28
        top = 1.28 + row * 2.35
        add_round(slide, left, top, 4.08, 2.15, WHITE, LINE)
        add_text(slide, left + 0.24, top + 0.28, 3.6, 0.45, item[0], 20, BLUE, True)
        add_text(slide, left + 0.24, top + 0.9, 3.6, 0.9, item[1], 16, INK)
    add_text(slide, 0.45, 6.15, 12.4, 0.85, "Le prix est recopié dans la ligne de commande. Une modification du catalogue ne change pas une facture déjà émise.", 16, MUTED)

    # 10. Schema code
    slide = code_slide(
        prs,
        "Un produit appartient à une catégorie",
        "category_id relie le produit à son rayon. Si la catégorie est supprimée, le produit reste en base et ce lien devient vide. Le slug sert d’adresse lisible, unique pour chaque fiche.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-schema.png", 0.4, 1.85, 12.5, 5.1)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.82 + max(0, (5.15 - height) / 2))

    # Pages
    slide = page_and_notes(prs, "La page d’accueil", "home.png", "localhost/aurloum/index.php", "Ce que l’on voit", [
        "Le bandeau pose la promesse : matériel neuf ou reconditionné, testé en magasin.",
        "Deux boutons mènent à la vitrine et au catalogue.",
        "Quatre repères suivent : contrôle, garantie, retrait, livraison.",
        "Le menu garde la recherche, le compte et le nombre d’articles du panier.",
    ])
    stamp(slide)

    slide = page_and_notes(prs, "Le catalogue", "catalogue.png", "localhost/aurloum/index.php#produits", "Filtrer sans se perdre", [
        "Chaque tuile est un rayon, avec le nombre d’articles encore en vente.",
        "Neuf et Reconditionné se combinent avec le rayon choisi.",
        "La recherche lit le nom et la description.",
        "Le compteur 9 / 9 indique le résultat par rapport à tout le stock visible.",
    ])
    stamp(slide)

    slide = code_slide(
        prs,
        "Les filtres sont dans l’adresse de la page",
        "cat choisit le rayon, etat choisit neuf ou reconditionné, q contient la recherche. La page relit ces trois valeurs, puis demande à get_products uniquement les articles actifs qui correspondent.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-filtres.png", 0.4, 1.85, 12.5, 5.1)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.82 + max(0, (5.15 - height) / 2))

    slide = code_slide(
        prs,
        "La recherche n’est pas collée dans le SQL",
        "Chaque filtre ajoute une condition. Le texte tapé par le visiteur remplace un point d’interrogation au moment de l’exécution. La base reçoit la valeur à part : elle ne peut pas devenir une commande SQL.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-sql.png", 0.35, 1.85, 12.55, 5.1)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.82 + max(0, (5.15 - height) / 2))

    slide = code_slide(
        prs,
        "La même carte pour chaque article",
        "La carte affiche l’état, le prix et un formulaire d’ajout. e() prépare le texte avant de l’écrire dans la page. csrf_field() glisse un jeton caché : le serveur le réclamera au moment de l’ajout.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-carte.png", 0.3, 1.85, 12.7, 5.1)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.82 + max(0, (5.15 - height) / 2))

    slide = page_and_notes(prs, "La fiche produit", "produit.png", "localhost/aurloum/product.php?id=9", "Tout décider sur une page", [
        "Le fil d’Ariane situe l’article : boutique, rayon, nom.",
        "L’état, la garantie, le stock et la livraison sont lisibles avant le prix d’achat.",
        "La quantité est limitée au stock restant.",
        "À zéro pièce, le bouton d’ajout est désactivé.",
    ])
    stamp(slide)

    slide = page_and_notes(prs, "Les avis des clients", "avis.png", "localhost/aurloum/product.php?id=9#avis", "Une note, un auteur", [
        "Sans compte, la fiche propose de se connecter.",
        "Avec un compte, le client laisse une note de 1 à 5 et un commentaire.",
        "Le texte doit contenir au moins 8 caractères.",
        "Un client ne possède qu’un avis par produit : un nouvel envoi remplace le précédent.",
    ])
    stamp(slide)

    slide = code_slide(
        prs,
        "Un avis est contrôlé avant d’être enregistré",
        "Le serveur vérifie le jeton, exige une personne connectée, borne la note entre 1 et 5, puis refuse un commentaire trop court. save_review crée l’avis ou met à jour celui qui existe déjà pour ce couple client / produit.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-avis.png", 0.28, 1.82, 12.75, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.8 + max(0, (5.15 - height) / 2))

    slide = page_and_notes(prs, "Le panier", "panier.png", "localhost/aurloum/cart.php", "Mémorisé le temps de la visite", [
        "Le panier est gardé dans la session, pas encore dans une commande.",
        "On peut changer la quantité ou retirer la ligne.",
        "Le total est recalculé avec le prix actuel du produit.",
        "Le bouton suivant ouvre la connexion si le visiteur n’a pas de compte.",
    ])
    stamp(slide)

    slide = code_slide(
        prs,
        "Le serveur revérifie le stock à chaque ajout",
        "cart-action.php relit le produit. Il refuse une rupture. Il additionne la quantité déjà dans le panier et refuse le total si celui-ci dépasse le stock. Le panier ne peut donc pas promettre une pièce qui n’existe plus.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-panier.png", 0.28, 1.82, 12.75, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.8 + max(0, (5.15 - height) / 2))

    slide = code_slide(
        prs,
        "L’ajout au panier ne recharge pas toute la page",
        "Le JavaScript bloque l’envoi classique, puis poste le même formulaire avec l’en-tête XMLHttpRequest. La réponse JSON met à jour le badge et affiche un message. Si cet appel échoue, le formulaire est renvoyé de façon normale.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-ajax.png", 0.28, 1.82, 12.75, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.8 + max(0, (5.15 - height) / 2))

    slide = page_and_notes(prs, "Valider la commande", "commande.png", "localhost/aurloum/checkout.php", "Une adresse, puis un enregistrement", [
        "Cette page n’est accessible qu’avec un compte et un panier rempli.",
        "Le nom et l’email viennent du compte. Ils restent modifiables.",
        "Le téléphone, l’adresse et la ville sont obligatoires.",
        "Le règlement se fait à la réception. Aucun numéro de carte n’est demandé.",
    ])
    stamp(slide)

    slide = code_slide(
        prs,
        "La commande et le stock bougent ensemble",
        "beginTransaction ouvre un bloc. La commande est créée, puis chaque ligne baisse le stock seulement si la quantité existe encore. Si une ligne échoue, rollBack efface tout le bloc. Sinon commit valide, et le panier de session est vidé.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-commande.png", 0.22, 1.8, 12.9, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.78 + max(0, (5.15 - height) / 2))

    # Login + register
    slide = new_slide(prs, "Créer un compte ou se connecter")
    stamp(slide)
    left_w, left_h = browser(slide, CAP / "login.png", "localhost/aurloum/login.php", 0.28, 1.18, 6.35, 4.55)
    browser(slide, CAP / "register.png", "localhost/aurloum/register.php", 0.28 + left_w + 0.22, 1.18, 6.35, 4.55)
    add_round(slide, 0.28, 5.85, 12.75, 1.18, WHITE, LINE)
    add_text(slide, 0.5, 6.02, 12.3, 0.85, "Le même écran de connexion sert au client et à l’administrateur. L’inscription crée toujours un rôle utilisateur. Le mot de passe demandé contient au moins 12 caractères, une majuscule, une minuscule, un chiffre et un symbole.", 16, INK)

    slide = code_slide(
        prs,
        "Le mot de passe n’est pas enregistré en clair",
        "password_verify compare la saisie à l’empreinte stockée. Le message d’erreur est le même si l’email est inconnu ou si le mot de passe est faux. login_user change l’identifiant de session, puis range seulement l’id du compte.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-auth.png", 0.22, 1.8, 12.9, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.78 + max(0, (5.15 - height) / 2))

    slide = code_slide(
        prs,
        "Afficher proprement, et refuser un formulaire étranger",
        "e() transforme les caractères spéciaux avant l’affichage : un nom de produit ne peut pas devenir du HTML. Chaque formulaire reçoit un jeton de session. csrf_check refuse la requête quand ce jeton manque ou ne correspond pas.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-csrf.png", 0.22, 1.8, 12.9, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.78 + max(0, (5.15 - height) / 2))

    slide = page_and_notes(prs, "L’espace du client", "compte.png", "localhost/aurloum/account.php", "Après la connexion", [
        "Un message confirme la connexion et le menu affiche le prénom.",
        "Le rôle indiqué ici est utilisateur. L’administrateur a un autre écran.",
        "Le mot de passe se change si l’ancien est le bon et si le nouveau respecte la règle.",
        "Plus bas, le compte propose l’export des données et la suppression.",
    ])
    stamp(slide)

    slide = page_and_notes(prs, "Commandes et données personnelles", "compte-donnees.png", "localhost/aurloum/account.php#personal-data", "Ce que le client récupère", [
        "L’export JSON contient le profil, les commandes et les avis.",
        "La suppression demande le mot de passe et une confirmation.",
        "Les commandes déjà passées restent, sans le nom ni l’adresse d’origine.",
        "Chaque commande affiche son statut, son total et le bouton Facture PDF.",
    ])
    stamp(slide)

    slide = page_and_notes(prs, "Le tableau de bord", "admin-dashboard.png", "localhost/aurloum/admin/dashboard.php", "Réservé à l’administrateur", [
        "Les pastilles comptent les ruptures, le stock faible et les nouvelles commandes.",
        "Chaque chiffre ouvre la page qui permet d’agir.",
        "Le seuil de stock faible est fixé à 5 pièces.",
        "Les dernières commandes et les clients récents sont rappelés dessous.",
    ])
    stamp(slide)

    slide = new_slide(prs, "Produits et stock")
    stamp(slide)
    w1, h1 = browser(slide, CAP / "admin-produits.png", "admin/index.php", 0.28, 1.16, 6.35, 4.35)
    browser(slide, CAP / "admin-stock.png", "admin/stock.php", 0.28 + w1 + 0.2, 1.16, 6.35, 4.35)
    add_round(slide, 0.28, 5.7, 12.75, 1.32, WHITE, LINE)
    add_text(slide, 0.5, 5.86, 12.3, 1.05, "À gauche, la fiche se crée, se modifie, se masque ou se supprime. Un produit masqué sort du catalogue et reste en base. À droite, la quantité se corrige directement. Le stock vendu, lui, baisse tout seul au moment de la commande.", 16, INK)

    slide = page_and_notes(prs, "Les commandes côté boutique", "admin-commandes.png", "localhost/aurloum/admin/orders.php", "Suivre chaque vente", [
        "La liste montre toutes les commandes, de la plus récente à la plus ancienne.",
        "Le statut se met à jour depuis cette page.",
        "Le client lié reste accessible par sa fiche.",
        "Le total affiché est celui enregistré au moment de l’achat.",
    ])
    stamp(slide)

    slide = page_and_notes(prs, "La fiche client", "admin-clients.png", "localhost/aurloum/admin/customers.php", "Voir l’historique", [
        "Chaque client affiche son nombre de commandes et le montant cumulé.",
        "La recherche retrouve un nom ou un email.",
        "Une note interne peut être ajoutée sur la fiche.",
        "Cette note reste dans l’administration. Elle n’est pas publiée sur la boutique.",
    ])
    stamp(slide)

    slide = code_slide(
        prs,
        "Une page admin vérifie le rôle à chaque ouverture",
        "require_admin() est appelé en haut de chaque écran de gestion. Sans session, la personne revient à la connexion. Avec un compte client, elle revient à son espace. Le rôle est relu dans la table users.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-admin.png", 0.28, 1.8, 12.7, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.78 + max(0, (5.15 - height) / 2))

    slide = code_slide(
        prs,
        "La facture n’est visible que par son destinataire",
        "Un client ouvre seulement la commande rattachée à son compte. L’administrateur peut ouvrir toutes les factures. Le numéro suit la forme FAC-année-000123. Le fichier PDF est produit par le projet, puis proposé au téléchargement.",
    )
    stamp(slide)
    width, height = place(slide, CAP / "code-facture.png", 0.28, 1.8, 12.7, 5.15)
    slide.shapes[-1].left = Inches((W - width) / 2)
    slide.shapes[-1].top = Inches(1.78 + max(0, (5.15 - height) / 2))

    if CAP.joinpath("facture.png").exists() and CAP.joinpath("facture.png").stat().st_size > 20000:
        slide = page_and_notes(prs, "Exemple de facture", "facture.png", "invoice.php?id=5", "Ce que contient le PDF", [
            "L’en-tête porte le nom de la boutique et le numéro de facture.",
            "Le bloc client reprend le nom, l’adresse et le contact de la commande.",
            "Chaque ligne indique la quantité, le prix unitaire et le total.",
            "Le total TTC est celui qui a été figé dans la table orders.",
        ])
        stamp(slide)

    slide = page_and_notes(prs, "Le choix des cookies", "home-banner.png", "localhost/aurloum/index.php", "Un cookie utile, annoncé", [
        "Le bandeau apparaît tant que le visiteur n’a pas choisi.",
        "Le cookie de session sert au panier et à la connexion.",
        "Aucun cookie publicitaire n’est déposé.",
        "Les pages Cookies et Confidentialité détaillent cet usage.",
    ])
    stamp(slide)

    slide = new_slide(prs, "Quatre idées à retenir")
    stamp(slide)
    ideas = [
        ("01", "Une page, un fichier", "Le commun — session, base, menu — est dans includes. La page ne contient que son sujet."),
        ("02", "Session, puis base", "Le panier vit dans la session. Il devient une commande, avec des lignes, seulement à la validation."),
        ("03", "Le stock est une transaction", "La commande et la baisse des quantités réussissent ensemble, ou elles sont annulées ensemble."),
        ("04", "Deux rôles, deux espaces", "Le client voit ses commandes. L’administrateur voit le stock, les fiches et tous les comptes."),
    ]
    for index, idea in enumerate(ideas):
        top = 1.25 + index * 1.4
        add_round(slide, 0.4, top, 12.5, 1.26, WHITE, LINE)
        add_text(slide, 0.62, top + 0.32, 1.0, 0.6, idea[0], 22, SKY, True)
        add_text(slide, 1.85, top + 0.18, 10.6, 0.4, idea[1], 20, NAVY, True)
        add_text(slide, 1.85, top + 0.64, 10.6, 0.46, idea[2], 16, INK)

    slide = prs.slides.add_slide(prs.slide_layouts[6])
    add_rect(slide, 0, 0, W, H, NAVY)
    add_rect(slide, 0, 0, 0.16, H, SKY)
    add_text(slide, 0.7, 1.9, 11.5, 0.4, "POUR FINIR", 14, SKY, True)
    add_text(slide, 0.7, 2.4, 11.8, 1.3, "Le site va de la vitrine jusqu’à la facture.", 36, WHITE, True)
    add_text(slide, 0.7, 4.0, 11.2, 1.3, "Chaque écran correspond à un fichier. Les règles sensibles — stock, rôle, formulaire — sont revérifiées sur le serveur.", 20, RGBColor(0xD6, 0xE8, 0xF5))
    add_text(slide, 0.7, 5.7, 11, 0.5, "Questions", 22, SKY, True)

    prs.save(str(OUT))
    print("slides", number + 2)
    print("file", OUT, OUT.stat().st_size)


if __name__ == "__main__":
    build()
