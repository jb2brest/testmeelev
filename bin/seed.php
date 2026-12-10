<?php

declare(strict_types=1);

/**
 * Réinitialise la base JSON avec les données de démonstration.
 *
 * Usage : php bin/seed.php [chemin/vers/db.json]
 */

use TestMe\Domain\Pricing;
use TestMe\Repository\OrderRepository;
use TestMe\Repository\PaymentRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

$dataPath = $argv[1] ?? dirname(__DIR__) . '/data/db.json';
$year = (int) date('Y');

$jours = static fn (int $offset): string => (new DateTimeImmutable('now', new DateTimeZone('UTC')))
    ->modify(sprintf('%+d days', $offset))
    ->format('c');

/**
 * @return array<string, mixed>
 */
$utilisateur = static function (string $id, string $nom, string $email, string $motDePasse, string $role) use ($jours): array {
    return [
        'id' => $id,
        'name' => $nom,
        'email' => $email,
        'password_hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
        'role' => $role,
        'created_at' => $jours(-120),
    ];
};

$users = [
    $utilisateur('usr_client', 'Camille Client', 'client@testme.fr', 'Client123!', 'client'),
    $utilisateur('usr_client2', 'Dominique Dupont', 'client2@testme.fr', 'Client123!', 'client'),
    $utilisateur('usr_admin', 'Alice Admin', 'admin@testme.fr', 'Admin123!', 'admin'),
    $utilisateur('usr_comptable', 'Bruno Comptable', 'comptable@testme.fr', 'Compta123!', 'comptable'),
    $utilisateur('usr_expediteur', 'Sacha Expéditeur', 'expediteur@testme.fr', 'Exped123!', 'expediteur'),
];

$produits = [
    ['prd_001', 'TM-001', 'Casque audio Studio Pro', 'Casque circum-aural de monitoring, réduction de bruit active et câble détachable.', 12990, 12, 'Audio'],
    ['prd_002', 'TM-002', 'Enceinte Bluetooth Nomade', 'Enceinte étanche IPX7, autonomie 16 h, appairage stéréo.', 5990, 25, 'Audio'],
    ['prd_003', 'TM-003', 'Écouteurs filaires Basic', 'Écouteurs intra-auriculaires avec micro et commande volume.', 1990, 40, 'Audio'],
    ['prd_004', 'TM-004', 'Clavier mécanique AZERTY', 'Clavier filaire rétroéclairé, commutateurs tactiles, châssis aluminium.', 8990, 18, 'Informatique'],
    ['prd_005', 'TM-005', 'Souris ergonomique verticale', 'Souris verticale sans fil, 6 boutons, réglage 800-2400 dpi.', 3490, 30, 'Informatique'],
    ['prd_006', 'TM-006', 'Webcam HD 1080p', 'Webcam USB avec double micro et cache de confidentialité.', 4990, 8, 'Informatique'],
    ['prd_007', 'TM-007', 'Câble USB-C 2 m', 'Câble tressé USB-C vers USB-C, charge 100 W et transfert 10 Gb/s.', 1290, 100, 'Accessoires'],
    ['prd_008', 'TM-008', 'Chargeur rapide 65 W', 'Chargeur GaN deux ports USB-C et un port USB-A.', 2990, 50, 'Accessoires'],
    ['prd_009', 'TM-009', 'Sac à dos 15 pouces', 'Sac à dos urbain compartiment ordinateur 15 pouces, dos renforcé.', 4490, 22, 'Accessoires'],
    ['prd_010', 'TM-010', 'Lampe de bureau LED', 'Lampe articulée cinq températures de couleur, variateur tactile.', 2490, 15, 'Maison'],
    ['prd_011', 'TM-011', 'Support d’écran réglable', 'Support aluminium hauteur et inclinaison réglables, jusqu’à 32 pouces.', 6990, 5, 'Maison'],
    ['prd_012', 'TM-012', 'Déshumidificateur compact', 'Déshumidificateur silencieux 700 ml pour pièces jusqu’à 20 m².', 14990, 0, 'Maison'],
];

$products = [];
foreach ($produits as [$id, $sku, $nom, $description, $prix, $stock, $categorie]) {
    $products[] = [
        'id' => $id,
        'sku' => $sku,
        'name' => $nom,
        'description' => $description,
        'price_cents' => $prix,
        'stock' => $stock,
        'category' => $categorie,
        'active' => true,
        'created_at' => $jours(-90),
    ];
}

/**
 * Construit une commande de démonstration.
 *
 * @param list<array{0: string, 1: int}> $panier [identifiant produit, quantité]
 * @param array<string, mixed> $client
 * @return array{order: array<string, mixed>, payment: array<string, mixed>}
 */
$construireCommande = static function (
    string $ref,
    array $client,
    array $panier,
    string $statut,
    string $statutPaiement,
    string $carte,
    int $joursOffset,
    ?string $suivi = null,
) use ($products, $year, $jours): array {
    $items = [];
    $totalHt = 0;
    $tva = 0;

    foreach ($panier as [$productId, $qte]) {
        $produit = null;
        foreach ($products as $candidat) {
            if ($candidat['id'] === $productId) {
                $produit = $candidat;
                break;
            }
        }
        if ($produit === null) {
            throw new RuntimeException('Produit inconnu dans le jeu de données : ' . $productId);
        }

        $ligneHt = $produit['price_cents'] * $qte;
        $totalHt += $ligneHt;
        $tva += Pricing::tvaForLine($ligneHt);

        $items[] = [
            'product_id' => $produit['id'],
            'sku' => $produit['sku'],
            'name' => $produit['name'],
            'unit_price_cents' => $produit['price_cents'],
            'qty' => $qte,
        ];
    }

    $accepte = $statutPaiement === PaymentRepository::STATUS_ACCEPTED;
    $orderId = 'ord_' . substr(md5($ref), 0, 12);

    $order = [
        'id' => $orderId,
        'ref' => $ref,
        'user_id' => $client['id'],
        'customer_name' => $client['name'],
        'customer_email' => $client['email'],
        'items' => $items,
        'total_ht_cents' => $totalHt,
        'tva_cents' => $tva,
        'total_ttc_cents' => $totalHt + $tva,
        'status' => $statut,
        'shipping' => [
            'name' => $client['name'],
            'address' => '12 rue des Lilas',
            'zip' => '69003',
            'city' => 'Lyon',
            'country' => 'France',
        ],
        'created_at' => $jours($joursOffset),
        'paid_at' => $accepte ? $jours($joursOffset) : null,
        'tracking_number' => $suivi,
    ];

    $payment = [
        'id' => 'pay_' . substr(md5('pay' . $ref), 0, 12),
        'order_id' => $orderId,
        'order_ref' => $ref,
        'customer_email' => $client['email'],
        'amount_cents' => $totalHt + $tva,
        'status' => $statutPaiement,
        'card_brand' => str_starts_with($carte, '4') ? 'Visa' : 'Mastercard',
        'card_last4' => substr($carte, -4),
        'failure_code' => $accepte ? 'ok' : 'refus_banque',
        'failure_reason' => $accepte ? null : 'Paiement refusé par la banque : provision insuffisante.',
        'created_at' => $jours($joursOffset),
        'reconciled' => $accepte && $joursOffset < -15,
    ];

    return ['order' => $order, 'payment' => $payment];
};

$client1 = $users[0];
$client2 = $users[1];

$commandes = [
    $construireCommande(
        sprintf('CMD-%d-0001', $year),
        $client1,
        [['prd_004', 1], ['prd_005', 2]],
        OrderRepository::STATUS_DELIVERED,
        PaymentRepository::STATUS_ACCEPTED,
        '4242424242424242',
        -22,
        'TM0001SUIVI',
    ),
    $construireCommande(
        sprintf('CMD-%d-0002', $year),
        $client1,
        [['prd_001', 1]],
        OrderRepository::STATUS_SHIPPED,
        PaymentRepository::STATUS_ACCEPTED,
        '4242424242424242',
        -9,
        'TM0002SUIVI',
    ),
    $construireCommande(
        sprintf('CMD-%d-0003', $year),
        $client2,
        [['prd_007', 3], ['prd_008', 1]],
        OrderRepository::STATUS_CANCELLED,
        PaymentRepository::STATUS_DECLINED,
        '4000000000000002',
        -6,
    ),
    $construireCommande(
        sprintf('CMD-%d-0004', $year),
        $client2,
        [['prd_009', 1], ['prd_010', 1]],
        OrderRepository::STATUS_PAID,
        PaymentRepository::STATUS_ACCEPTED,
        '4242424242424242',
        -2,
    ),
];

$data = [
    'meta' => [
        'application' => 'Test Me',
        'version' => 1,
        'generated_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('c'),
        'note' => 'Base de démonstration. Régénérez-la avec : php bin/seed.php',
    ],
    'users' => $users,
    'products' => $products,
    'orders' => array_map(static fn (array $c): array => $c['order'], $commandes),
    'payments' => array_map(static fn (array $c): array => $c['payment'], $commandes),
];

$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false) {
    fwrite(STDERR, 'Sérialisation impossible : ' . json_last_error_msg() . PHP_EOL);
    exit(1);
}

$dossier = dirname($dataPath);
if (!is_dir($dossier) && !mkdir($dossier, 0o775, true) && !is_dir($dossier)) {
    fwrite(STDERR, 'Impossible de créer le dossier ' . $dossier . PHP_EOL);
    exit(1);
}

file_put_contents($dataPath, $json . PHP_EOL);

printf(
    "Base de démonstration écrite dans %s\n  %d comptes, %d produits, %d commandes, %d paiements\n",
    $dataPath,
    count($data['users']),
    count($data['products']),
    count($data['orders']),
    count($data['payments']),
);
