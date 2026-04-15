-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 15 avr. 2026 à 23:35
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `restaurant_ecole`
--

-- --------------------------------------------------------

--
-- Structure de la table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `admins`
--

INSERT INTO `admins` (`id`, `nom`, `email`, `mot_de_passe`, `date_inscription`) VALUES
(1, 'Administrateur', 'admin@ecole.com', 'admin123', '2026-01-22 15:37:25');

-- --------------------------------------------------------

--
-- Structure de la table `avis`
--

CREATE TABLE `avis` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plat_id` int(11) NOT NULL,
  `note` int(11) NOT NULL CHECK (`note` between 1 and 5),
  `commentaire` text DEFAULT NULL,
  `date_avis` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `avis`
--

INSERT INTO `avis` (`id`, `user_id`, `plat_id`, `note`, `commentaire`, `date_avis`) VALUES
(2, 8, 8, 5, 'delicieux!', '2026-04-15 19:07:32'),
(3, 8, 1, 4, 'delicieux', '2026-04-15 19:44:28'),
(4, 8, 5, 5, 'J AIME', '2026-04-15 19:45:06'),
(5, 4, 2, 4, 'sympa', '2026-04-15 20:45:14'),
(6, 4, 5, 4, 'tres delicieux', '2026-04-15 20:46:04'),
(7, 4, 6, 5, 'rafraichissante', '2026-04-15 20:47:33');

-- --------------------------------------------------------

--
-- Structure de la table `chefs`
--

CREATE TABLE `chefs` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `mot_de_passe` varchar(255) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `specialite` varchar(100) DEFAULT NULL,
  `date_embauche` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `chefs`
--

INSERT INTO `chefs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `telephone`, `specialite`, `date_embauche`) VALUES
(1, 'chef', 'P', 'chef@ecole.com', 'password', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

CREATE TABLE `commandes` (
  `user_id` int(11) NOT NULL,
  `plat_id` int(11) NOT NULL,
  `quantite` int(11) NOT NULL DEFAULT 1,
  `montant_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `date_commande` timestamp NOT NULL DEFAULT current_timestamp(),
  `facture_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `commandes`
--

INSERT INTO `commandes` (`user_id`, `plat_id`, `quantite`, `montant_total`, `date_commande`, `facture_id`) VALUES
(1, 1, 1, 4.50, '2026-04-14 23:20:11', NULL),
(1, 3, 1, 7.50, '2026-02-07 20:36:48', NULL),
(1, 3, 1, 7.50, '2026-04-14 23:20:11', NULL),
(1, 4, 1, 6.00, '2026-02-07 20:35:50', NULL),
(1, 7, 1, 5.00, '2026-02-07 20:35:40', NULL),
(3, 1, 1, 4.50, '2026-02-08 12:21:46', NULL),
(3, 5, 1, 3.50, '2026-02-08 12:21:32', NULL),
(3, 7, 1, 5.00, '2026-02-08 12:17:09', NULL),
(4, 2, 1, 8.90, '2026-04-15 20:49:40', NULL),
(4, 5, 1, 3.50, '2026-04-15 20:49:41', NULL),
(4, 6, 2, 4.00, '2026-04-15 20:49:41', NULL),
(8, 1, 1, 4.50, '2026-04-15 19:18:46', NULL),
(8, 5, 3, 10.50, '2026-04-15 19:18:46', NULL),
(8, 7, 1, 5.00, '2026-04-15 19:18:46', NULL),
(8, 8, 2, 4.00, '2026-04-15 19:18:46', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `eleves`
--

CREATE TABLE `eleves` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `classe` varchar(50) DEFAULT NULL,
  `allergie` varchar(100) DEFAULT NULL,
  `parent_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `eleves`
--

INSERT INTO `eleves` (`id`, `nom`, `prenom`, `mot_de_passe`, `classe`, `allergie`, `parent_id`, `admin_id`, `date_inscription`) VALUES
(1, 'Dili', 'Lina', 'lina123', '5ème A', 'lactose', 1, NULL, '2026-01-22 15:37:25'),
(2, 'Dili', 'Emmilia', 'emmilia123', '3ème B', NULL, 1, NULL, '2026-01-22 15:37:25'),
(3, 'Raouane', 'aya', 'aya123', '4ème C', NULL, 2, NULL, '2026-01-22 15:37:25'),
(4, 'Raouane', 'taha', 'taha123', '6ème A', 'Gluten', 2, NULL, '2026-01-22 15:37:25'),
(5, 'darni', 'Nouh', 'nouh123', '5ème B', NULL, 3, NULL, '2026-01-22 15:37:25'),
(6, 'Dili', 'Chaimaa', 'chaimaa123', '4ème A', NULL, 1, NULL, '2026-01-22 15:37:25'),
(7, 'Benani', 'salma', 'salma123', '3ème C', NULL, 4, NULL, '2026-01-23 15:10:32'),
(8, 'Benani', 'houda', 'houda123', '5eme', 'Arachides', 4, NULL, '2026-01-23 15:10:32');

-- --------------------------------------------------------

--
-- Structure de la table `factures`
--

CREATE TABLE `factures` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `montant_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `date_facture` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` enum('en attente','en_verification','payée','annulée') DEFAULT 'en attente',
  `ref_virement` varchar(100) DEFAULT NULL,
  `preuve_url` varchar(255) DEFAULT NULL,
  `commentaire_admin` text DEFAULT NULL,
  `date_paiement` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `factures`
--

INSERT INTO `factures` (`id`, `parent_id`, `montant_total`, `date_facture`, `statut`, `ref_virement`, `preuve_url`, `commentaire_admin`, `date_paiement`) VALUES
(7, 1, 12.00, '2026-03-31 23:00:00', 'en attente', NULL, NULL, NULL, NULL),
(8, 4, 24.00, '2026-03-31 23:00:00', 'payée', 'CANT-2026-04-4', 'uploads/preuves/preuve_facture_4_1776281557.png', NULL, '2026-04-15 20:33:01');

-- --------------------------------------------------------

--
-- Structure de la table `parents`
--

CREATE TABLE `parents` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `parents`
--

INSERT INTO `parents` (`id`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `admin_id`, `date_inscription`) VALUES
(1, 'Dili', 'Maria', 'maria.dili@email.com', '0612345678', 'parent123', NULL, '2026-01-22 15:37:25'),
(2, 'Raouane', 'Ahmed', 'ahmed.raouane@email.com', '0687654321', 'parent123', NULL, '2026-01-22 15:37:25'),
(3, 'darni', 'Sophia', 'sophia.darni@email.com', '0698765432', 'parent123', NULL, '2026-01-22 15:37:25'),
(4, 'Benani', 'abd errahim', 'abd@mail.com', '06123456', 'parent123', NULL, '2026-01-22 23:16:25');

-- --------------------------------------------------------

--
-- Structure de la table `plats`
--

CREATE TABLE `plats` (
  `id` int(11) NOT NULL,
  `nom` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `ingredients` text NOT NULL,
  `allergies` varchar(255) DEFAULT NULL,
  `type_plat` enum('entrée','plat principal','dessert','boisson') NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT 'default.jpg',
  `stock` int(11) DEFAULT 0,
  `remise` decimal(5,2) DEFAULT 0.00,
  `date_ajout` timestamp NOT NULL DEFAULT current_timestamp(),
  `chef_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `plats`
--

INSERT INTO `plats` (`id`, `nom`, `description`, `ingredients`, `allergies`, `type_plat`, `prix`, `image`, `stock`, `remise`, `date_ajout`, `chef_id`) VALUES
(1, 'Salade César', 'Salade fraîche avec poulet grillé', 'Laitue, poulet, parmesan, croûtons, sauce césar', NULL, 'entrée', 4.50, 'salad.jpg', 9, 0.00, '2026-01-21 22:13:14', 1),
(2, 'Couscous Royal', 'Couscous marocain avec viandes variées', 'Semoule, agneau, poulet, merguez, légumes, pois chiches', '', 'plat principal', 8.90, 'couscous.jpg', 6, 0.00, '2026-01-21 22:13:14', 1),
(3, 'Tajine Poulet', 'Tajine aux olives et citron confit', 'Poulet, olives, citron confit, épices', '', 'plat principal', 15.50, 'tajinep.jpg', 5, 0.00, '2026-01-21 22:13:14', 1),
(4, 'Pizza Margherita', 'Pizza classique italienne', 'Pâte, tomate, mozzarella, basilic', NULL, 'plat principal', 6.00, 'pizza.jpg', 23, 0.00, '2026-01-21 22:13:14', 1),
(5, 'Tiramisu', 'Dessert italien au café', 'Mascarpone, café, biscuits, cacao', NULL, 'dessert', 3.50, 'tiramisu.jpg', 14, 0.00, '2026-01-21 22:13:14', 1),
(6, 'Jus d\'Orange', 'Jus d\'orange frais pressé', 'Oranges fraîches', NULL, 'boisson', 2.00, 'drinks.jpg', 49, 0.00, '2026-01-21 22:13:14', 1),
(7, 'grape juce', '', 'grape', '', 'boisson', 5.00, 'grapefruit.jpg', 20, 0.00, '2026-01-22 23:02:22', 1),
(8, 'Croissant', '', 'beurre,ble,sucre,huile', 'lactose', 'dessert', 2.00, 'croissant.jpg', 15, 10.00, '2026-01-23 10:47:22', 1);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `avis`
--
ALTER TABLE `avis`
  ADD PRIMARY KEY (`id`),
  ADD KEY `eleve_id` (`user_id`),
  ADD KEY `plat_id` (`plat_id`);

--
-- Index pour la table `chefs`
--
ALTER TABLE `chefs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`user_id`,`plat_id`,`date_commande`);

--
-- Index pour la table `eleves`
--
ALTER TABLE `eleves`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `factures`
--
ALTER TABLE `factures`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `parents`
--
ALTER TABLE `parents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `plats`
--
ALTER TABLE `plats`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `avis`
--
ALTER TABLE `avis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `chefs`
--
ALTER TABLE `chefs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `eleves`
--
ALTER TABLE `eleves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `factures`
--
ALTER TABLE `factures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `parents`
--
ALTER TABLE `parents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `plats`
--
ALTER TABLE `plats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
