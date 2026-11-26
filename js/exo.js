const produit = [
    {nom: "portable lenoir 14", categorie: "portable", prix: 549, stock: 6},
    {nom: "portable techno 15 reconditionné", categorie: "portable", prix: 389.9, stock: 0},
    {nom: "écran 24 pouces full HD ", categorie: "ecran", prix: 119.9, stock: 14},
    {nom: "écran 27 pouces 4K", categorie: "ecran", prix: 299, stock: 14},
    {nom: "souris ergonomique", categorie: "accessoire", prix: 22, stock: 0},
    {nom: "clavier sans fil", categorie: "accessoire", prix: 34.5, stock: 25},
];
//Fonction fournie : formatPrix renvoie "549,00 €"
function formatPrix(n) {
    return n.tolocaleString('fr-FR', { style: 'currency', currency: 'EUR' });