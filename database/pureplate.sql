-- PurePlate database (matches PurePlate_ERD_UML_Final)
-- Import in phpMyAdmin: Import tab -> choose this file -> Go

CREATE DATABASE IF NOT EXISTS `pureplate`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pureplate`;

-- 1. users -------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(255) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('user','admin') NOT NULL DEFAULT 'user',
  `is_blocked`    BOOLEAN NOT NULL DEFAULT 0,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB;

-- 2. categories --------------------------------------------------------
CREATE TABLE `categories` (
  `id`   INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB;

-- 3. dietary_types -----------------------------------------------------
CREATE TABLE `dietary_types` (
  `id`   INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dietary_types_name` (`name`)
) ENGINE=InnoDB;

-- 4. recipes -----------------------------------------------------------
CREATE TABLE `recipes` (
  `id`           INT NOT NULL AUTO_INCREMENT,
  `user_id`      INT NOT NULL,
  `category_id`  INT NOT NULL,
  `title`        VARCHAR(150) NOT NULL,
  `image`        VARCHAR(255) NULL,
  `ingredients`  TEXT NOT NULL,
  `instructions` TEXT NOT NULL,
  `cooking_time` INT NOT NULL COMMENT 'minutes',
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_recipes_user` FOREIGN KEY (`user_id`)
    REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_recipes_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories`(`id`)
) ENGINE=InnoDB;

-- 5. recipe_diets (many-to-many) --------------------------------------
CREATE TABLE `recipe_diets` (
  `recipe_id`       INT NOT NULL,
  `dietary_type_id` INT NOT NULL,
  PRIMARY KEY (`recipe_id`, `dietary_type_id`),
  CONSTRAINT `fk_rd_recipe` FOREIGN KEY (`recipe_id`)
    REFERENCES `recipes`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rd_diet` FOREIGN KEY (`dietary_type_id`)
    REFERENCES `dietary_types`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. meal_plans --------------------------------------------------------
CREATE TABLE `meal_plans` (
  `id`        INT NOT NULL AUTO_INCREMENT,
  `user_id`   INT NOT NULL,
  `recipe_id` INT NOT NULL,
  `meal_date` DATE NOT NULL,
  `meal_type` ENUM('breakfast','lunch','dinner','dessert') NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_mp_user` FOREIGN KEY (`user_id`)
    REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mp_recipe` FOREIGN KEY (`recipe_id`)
    REFERENCES `recipes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Starting data --------------------------------------------------------
INSERT INTO `categories` (`name`) VALUES
  ('Breakfast'), ('Salads'), ('Soups'), ('Main Dishes'), ('Snacks'), ('Desserts');

INSERT INTO `dietary_types` (`name`) VALUES
  ('Gluten-free'), ('High-protein'), ('Sugar-free');
