<?php

declare(strict_types=1);

namespace TestMe\Tests\Support;

/**
 * Jeu de données minimal, écrit dans un fichier JSON temporaire pour chaque test.
 */
final class Fixture
{
    public const PASSWORD_COST = 4;

    public const CLIENT_EMAIL = 'client@testme.fr';
    public const CLIENT_PASSWORD = 'Client123!';
    public const ADMIN_EMAIL = 'admin@testme.fr';
    public const ADMIN_PASSWORD = 'Admin123!';
    public const COMPTABLE_EMAIL = 'comptable@testme.fr';
    public const COMPTABLE_PASSWORD = 'Compta123!';
    public const EXPEDITEUR_EMAIL = 'expediteur@testme.fr';
    public const EXPEDITEUR_PASSWORD = 'Exped123!';

    /** @return array<string, mixed> */
    public static function data(): array
    {
        return [
            'meta' => ['application' => 'Test Me', 'version' => 1, 'generated_at' => '2026-01-01T00:00:00+00:00'],
            'users' => [
                self::user('usr_client', 'Camille Client', self::CLIENT_EMAIL, self::CLIENT_PASSWORD, 'client'),
                self::user('usr_client2', 'Dominique Dupont', 'client2@testme.fr', self::CLIENT_PASSWORD, 'client'),
                self::user('usr_admin', 'Alice Admin', self::ADMIN_EMAIL, self::ADMIN_PASSWORD, 'admin'),
                self::user('usr_comptable', 'Bruno Comptable', self::COMPTABLE_EMAIL, self::COMPTABLE_PASSWORD, 'comptable'),
                self::user('usr_expediteur', 'Sacha Expéditeur', self::EXPEDITEUR_EMAIL, self::EXPEDITEUR_PASSWORD, 'expediteur'),
            ],
            'products' => [
                self::product('prd_cable', 'TM-100', 'Câble USB-C', 999, 10, 'Accessoires'),
                self::product('prd_adaptateur', 'TM-101', 'Adaptateur HDMI', 999, 8, 'Accessoires'),
                self::product('prd_chargeur', 'TM-102', 'Chargeur 65 W', 999, 6, 'Accessoires'),
                self::product('prd_souris', 'TM-103', 'Souris ergonomique', 1999, 5, 'Informatique'),
                self::product('prd_ecran', 'TM-104', 'Écran 27 pouces', 24990, 2, 'Informatique'),
                self::product('prd_casque', 'TM-105', 'Casque audio', 4990, 0, 'Audio'),
                self::product('prd_retire', 'TM-106', 'Mini clavier', 1000, 3, 'Informatique', false),
            ],
            'orders' => [],
            'payments' => [],
        ];
    }

    public static function write(string $path): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw new \RuntimeException('Dossier temporaire impossible : ' . $directory);
        }

        $json = json_encode(self::data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        file_put_contents($path, $json . PHP_EOL);
    }

    /** @return array<string, mixed> */
    private static function user(string $id, string $name, string $email, string $password, string $role): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => self::PASSWORD_COST]),
            'role' => $role,
            'created_at' => '2026-01-01T00:00:00+00:00',
        ];
    }

    /** @return array<string, mixed> */
    private static function product(string $id, string $sku, string $name, int $price, int $stock, string $category, bool $active = true): array
    {
        return [
            'id' => $id,
            'sku' => $sku,
            'name' => $name,
            'description' => 'Description de ' . $name . '.',
            'price_cents' => $price,
            'stock' => $stock,
            'category' => $category,
            'active' => $active,
            'created_at' => '2026-01-01T00:00:00+00:00',
        ];
    }
}
