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

-- PurePlate starting recipes (36). Import AFTER pureplate.sql.


-- Owner of the starting recipes: the PurePlate admin account.
-- Login: admin@pureplate.com / PurePlate2026  (change it after the first login)
INSERT IGNORE INTO `users` (`name`, `email`, `password_hash`, `role`)
VALUES ('PurePlate Team', 'admin@pureplate.com', '$2y$10$Q3f5LNv4vOZQIuE43gFt/OVsuxi1/HqQ48z5F4ZjbwV8l/kp5TPU6', 'admin');
SET @admin_id = (SELECT `id` FROM `users` WHERE `email` = 'admin@pureplate.com');

-- Breakfast: Avocado Toast with Cherry Tomatoes
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Breakfast'), 'Avocado Toast with Cherry Tomatoes', 'avocado-toast-with-cherry-tomatoes.jpg',
  '4 slices wholegrain bread\n1 ripe avocado\n100 g cherry tomatoes\n1 tbsp lemon juice\n1 tsp olive oil\nsalt and black pepper',
  'Toast the bread.\nMash the avocado with lemon juice, salt and pepper.\nSpread it over the toast, add halved cherry tomatoes and drizzle with olive oil.',
  10);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Sugar-free');

-- Breakfast: Blueberry Overnight Oats
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Breakfast'), 'Blueberry Overnight Oats', 'blueberry-overnight-oats.jpg',
  '100 g certified gluten-free oats\n250 ml unsweetened oat milk (gluten-free)\n100 g blueberries\n2 tbsp chia seeds\n1 banana\n½ tsp cinnamon',
  'Mix the oats, oat milk, chia seeds and cinnamon.\nDivide into two jars and refrigerate overnight.\nTop with blueberries and sliced banana before serving.\nChilling time: 6 hours.',
  10);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Breakfast: Banana and Peanut Butter Pancakes
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Breakfast'), 'Banana and Peanut Butter Pancakes', 'banana-and-peanut-butter-pancakes.jpg',
  '2 ripe bananas\n120 g certified gluten-free oat flour\n180 ml unsweetened soy milk\n2 tbsp peanut butter without added sugar\n1 tsp gluten-free baking powder\n1 tsp oil',
  'Mash the bananas and mix with the flour, soy milk, peanut butter and baking powder.\nHeat oil in a pan and cook small pancakes for 2–3 minutes on each side.',
  20);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Breakfast: Scrambled Tofu with Spinach
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Breakfast'), 'Scrambled Tofu with Spinach', 'scrambled-tofu-with-spinach.jpg',
  '400 g firm tofu\n100 g spinach\n½ onion\n1 tbsp olive oil\n½ tsp turmeric\n2 tbsp nutritional yeast\nsalt and pepper',
  'Chop the onion and sauté in olive oil.\nCrumble the tofu into the pan and add turmeric and nutritional yeast.\nCook for 7 minutes, add the spinach and stir until wilted.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'High-protein', 'Sugar-free');

-- Breakfast: Mango Coconut Chia Pudding
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Breakfast'), 'Mango Coconut Chia Pudding', 'mango-coconut-chia-pudding.jpg',
  '5 tbsp chia seeds\n300 ml unsweetened coconut milk drink\n1 ripe mango\n2 tbsp unsweetened coconut flakes',
  'Mix the chia seeds with coconut milk and refrigerate for at least 4 hours.\nDice the mango and add it to the pudding.\nSprinkle with coconut flakes before serving.\nChilling time: 4 hours.',
  10);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Breakfast: Apple Cinnamon Porridge
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Breakfast'), 'Apple Cinnamon Porridge', 'apple-cinnamon-porridge.jpg',
  '100 g certified gluten-free oats\n350 ml unsweetened soy milk\n1 apple\n1 tsp cinnamon\n30 g walnuts',
  'Cook the oats in soy milk for 8–10 minutes.\nAdd diced apple and cinnamon, stir well and serve with chopped walnuts.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Salads: Mediterranean Quinoa Salad
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Salads'), 'Mediterranean Quinoa Salad', 'mediterranean-quinoa-salad.jpg',
  '120 g quinoa\n1 cucumber\n150 g cherry tomatoes\n50 g olives\n½ red onion\n2 tbsp olive oil\n1 tbsp lemon juice',
  'Cook the quinoa according to the package instructions and allow it to cool.\nChop the vegetables, combine all ingredients and dress with olive oil and lemon juice.',
  25);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Salads: Chickpea and Avocado Salad
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Salads'), 'Chickpea and Avocado Salad', 'chickpea-and-avocado-salad.jpg',
  '240 g cooked chickpeas\n1 avocado\n1 cucumber\n100 g cherry tomatoes\n1 tbsp lemon juice\n1 tbsp olive oil\nfresh parsley\nsalt and pepper',
  'Drain the chickpeas and chop the vegetables.\nCombine everything in a bowl.\nAdd lemon juice, olive oil and parsley, then season and serve.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Salads: Lentil and Roasted Vegetable Salad
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Salads'), 'Lentil and Roasted Vegetable Salad', 'lentil-and-roasted-vegetable-salad.jpg',
  '400 g cooked lentils\n1 zucchini\n1 red bell pepper\n1 carrot\n40 g pumpkin seeds\n1 tbsp olive oil\n1 tbsp lemon juice',
  'Chop the vegetables and roast at 200°C for 25 minutes.\nCombine with the cooked lentils, pumpkin seeds and lemon juice.\nServe warm or cold.',
  35);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'High-protein', 'Sugar-free');

-- Salads: Asian Edamame Salad
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Salads'), 'Asian Edamame Salad', 'asian-edamame-salad.jpg',
  '350 g shelled edamame\n1 carrot\n1 cucumber\n100 g red cabbage\n2 tbsp gluten-free tamari without added sugar\n1 tbsp sesame seeds\n1 tbsp lime juice',
  'Cook the edamame according to the package instructions.\nShred the carrot and cabbage and slice the cucumber.\nCombine and dress with tamari and lime juice.\nSprinkle with sesame seeds.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'High-protein', 'Sugar-free');

-- Salads: Beetroot and Walnut Salad
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Salads'), 'Beetroot and Walnut Salad', 'beetroot-and-walnut-salad.jpg',
  '300 g cooked beetroot\n100 g rocket leaves\n50 g walnuts\n1 apple\n1 tbsp olive oil\n1 tbsp lemon juice',
  'Slice the beetroot and apple.\nArrange over the rocket leaves and sprinkle with walnuts.\nFinish with olive oil and lemon juice.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Salads: Crispy Tofu Caesar Salad
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Salads'), 'Crispy Tofu Caesar Salad', 'crispy-tofu-caesar-salad.jpg',
  '400 g firm tofu\n1 romaine lettuce\n2 slices wholegrain bread\n2 tbsp tahini\n1 tbsp lemon juice\n1 garlic clove\n1 tbsp olive oil\n2 tbsp water',
  'Cube the tofu and bread and bake at 200°C for 20 minutes.\nMix tahini, lemon juice, garlic and water to make the dressing.\nCombine with chopped lettuce, tofu and croutons.',
  25);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('High-protein', 'Sugar-free');

-- Soups: Creamy Pumpkin Soup
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Soups'), 'Creamy Pumpkin Soup', 'creamy-pumpkin-soup.jpg',
  '500 g pumpkin\n1 carrot\n1 onion\n500 ml vegetable stock\n100 ml unsweetened coconut milk\n1 tbsp olive oil\nnutmeg\nsalt and pepper',
  'Chop the vegetables and sauté the onion in olive oil.\nAdd pumpkin, carrot and vegetable stock.\nSimmer for 25 minutes, blend until smooth and stir in coconut milk.',
  35);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Soups: Red Lentil and Carrot Soup
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Soups'), 'Red Lentil and Carrot Soup', 'red-lentil-and-carrot-soup.jpg',
  '200 g dry red lentils\n2 carrots\n1 onion\n2 garlic cloves\n750 ml vegetable stock\n1 tsp cumin\n1 tbsp olive oil',
  'Sauté chopped onion and garlic.\nAdd carrots, rinsed lentils, cumin and vegetable stock.\nSimmer for 25 minutes and blend until the desired consistency is reached.',
  30);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'High-protein', 'Sugar-free');

-- Soups: Tomato and Basil Soup
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Soups'), 'Tomato and Basil Soup', 'tomato-and-basil-soup.jpg',
  '600 g tomatoes\n1 onion\n2 garlic cloves\n300 ml vegetable stock\n1 tbsp olive oil\nfresh basil\nsalt and pepper',
  'Sauté onion and garlic in olive oil.\nAdd chopped tomatoes and vegetable stock.\nSimmer for 20 minutes, blend and finish with fresh basil.',
  30);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Soups: Creamy Broccoli and Potato Soup
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Soups'), 'Creamy Broccoli and Potato Soup', 'creamy-broccoli-and-potato-soup.jpg',
  '300 g broccoli\n250 g potatoes\n1 onion\n600 ml vegetable stock\n100 ml unsweetened soy cream\n1 tbsp olive oil',
  'Chop the vegetables and sauté the onion.\nAdd broccoli, potatoes and stock.\nSimmer until tender, blend until creamy and stir in soy cream.',
  30);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Soups: Mushroom and Thyme Soup
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Soups'), 'Mushroom and Thyme Soup', 'mushroom-and-thyme-soup.jpg',
  '400 g mushrooms\n1 onion\n2 garlic cloves\n400 ml vegetable stock\n150 ml unsweetened soy cream\n1 tbsp olive oil\n1 tsp thyme',
  'Slice the mushrooms and sauté with onion and garlic.\nAdd thyme and vegetable stock.\nSimmer for 20 minutes, blend partially and stir in the soy cream.',
  30);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Soups: Ginger Miso Soup with Tofu
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Soups'), 'Ginger Miso Soup with Tofu', 'ginger-miso-soup-with-tofu.jpg',
  '400 g firm tofu\n700 ml water\n2 tbsp gluten-free vegan miso paste\n100 g mushrooms\n100 g spinach\n1 tsp grated ginger\n2 spring onions',
  'Simmer mushrooms and ginger in water for 10 minutes.\nAdd cubed tofu and spinach.\nRemove from the heat, dissolve the miso paste in the soup and garnish with spring onions.',
  20);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'High-protein', 'Sugar-free');

-- Main Dishes: Creamy Mushroom Pasta
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Main Dishes'), 'Creamy Mushroom Pasta', 'creamy-mushroom-pasta.jpg',
  '200 g pasta without eggs\n300 g mushrooms\n200 ml unsweetened soy cream\n1 onion\n2 garlic cloves\n1 tbsp olive oil\nfresh parsley\nsalt and pepper',
  'Cook the pasta according to the package instructions.\nSauté onion, garlic and sliced mushrooms in olive oil.\nAdd soy cream and simmer for 5 minutes.\nMix with the pasta and garnish with parsley.',
  25);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Sugar-free');

-- Main Dishes: Chickpea and Spinach Curry
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Main Dishes'), 'Chickpea and Spinach Curry', 'chickpea-and-spinach-curry.jpg',
  '300 g cooked chickpeas\n150 g spinach\n200 ml coconut milk\n200 g chopped tomatoes\n1 onion\n2 garlic cloves\n1 tbsp curry powder\n120 g dry rice\n1 tbsp oil',
  'Cook the rice.\nSauté onion and garlic, then add curry powder, chickpeas, tomatoes and coconut milk.\nSimmer for 20 minutes, add spinach and serve with rice.',
  30);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Main Dishes: Teriyaki Tofu with Rice
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Main Dishes'), 'Teriyaki Tofu with Rice', 'teriyaki-tofu-with-rice.jpg',
  '400 g firm tofu\n120 g dry rice\n200 g broccoli\n3 tbsp gluten-free tamari\n1 tbsp maple syrup\n1 tsp grated ginger\n1 tsp cornstarch\n1 tbsp sesame oil',
  'Cook the rice and steam the broccoli.\nFry cubed tofu until golden.\nMix tamari, maple syrup, ginger and cornstarch with 3 tbsp water.\nAdd to the tofu and cook until the sauce thickens.\nServe with rice and broccoli.',
  30);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'High-protein');

-- Main Dishes: Vegan Lentil Bolognese
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Main Dishes'), 'Vegan Lentil Bolognese', 'vegan-lentil-bolognese.jpg',
  '150 g dry wholegrain pasta without eggs\n400 g cooked lentils\n400 g chopped tomatoes\n1 carrot\n1 onion\n2 garlic cloves\n1 tbsp olive oil\n1 tsp oregano',
  'Cook the pasta.\nSauté chopped onion, garlic and carrot.\nAdd lentils, tomatoes and oregano.\nSimmer for 20 minutes and serve over the pasta.',
  35);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('High-protein', 'Sugar-free');

-- Main Dishes: Black Bean and Sweet Potato Tacos
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Main Dishes'), 'Black Bean and Sweet Potato Tacos', 'black-bean-and-sweet-potato-tacos.jpg',
  '6 gluten-free corn tortillas\n300 g sweet potato\n240 g cooked black beans\n1 avocado\n1 lime\n1 tsp smoked paprika\n1 tbsp olive oil\nfresh coriander',
  'Dice the sweet potato, season with paprika and oil and roast at 200°C for 25 minutes.\nWarm the beans and tortillas.\nFill the tortillas with sweet potato, beans and avocado.\nFinish with lime juice and coriander.',
  35);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Main Dishes: Stuffed Bell Peppers with Quinoa
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Main Dishes'), 'Stuffed Bell Peppers with Quinoa', 'stuffed-bell-peppers-with-quinoa.jpg',
  '2 large bell peppers\n100 g quinoa\n200 g cooked black beans\n100 g sweetcorn\n150 g chopped tomatoes\n1 tsp paprika\n1 tbsp olive oil',
  'Cook the quinoa.\nCombine it with black beans, sweetcorn, tomatoes and paprika.\nHalve the peppers and fill them with the mixture.\nDrizzle with olive oil and bake at 190°C for 30 minutes.',
  45);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Snacks: Homemade Classic Hummus
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Snacks'), 'Homemade Classic Hummus', 'homemade-classic-hummus.jpg',
  '240 g cooked chickpeas\n2 tbsp tahini\n2 tbsp lemon juice\n1 garlic clove\n1 tbsp olive oil\n3 tbsp water\n½ tsp cumin\nsalt',
  'Place all ingredients in a food processor and blend until smooth.\nAdd more water if necessary.\nServe with fresh vegetables.',
  10);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Snacks: Crispy Roasted Chickpeas
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Snacks'), 'Crispy Roasted Chickpeas', 'crispy-roasted-chickpeas.jpg',
  '240 g cooked chickpeas\n1 tbsp olive oil\n1 tsp smoked paprika\n½ tsp garlic powder\nsalt',
  'Drain and dry the chickpeas thoroughly.\nToss with olive oil and spices.\nRoast at 200°C for 25–30 minutes, shaking the tray halfway through.',
  35);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Snacks: Peanut Butter Energy Balls
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Snacks'), 'Peanut Butter Energy Balls', 'peanut-butter-energy-balls.jpg',
  '80 g certified gluten-free oats\n60 g peanut butter\n2 tbsp maple syrup\n1 tbsp unsweetened cocoa powder\n1 tbsp chia seeds',
  'Mix all ingredients in a bowl until a sticky mixture forms.\nRoll into small balls and refrigerate for 30 minutes before serving.\nChilling time: 30 minutes.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free');

-- Snacks: Homemade Kale Chips
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Snacks'), 'Homemade Kale Chips', 'homemade-kale-chips.jpg',
  '150 g kale\n1 tbsp olive oil\n1 tbsp nutritional yeast\n½ tsp garlic powder\nsalt',
  'Remove the thick stems, wash and thoroughly dry the kale.\nToss with olive oil and seasoning.\nSpread on a baking tray and bake at 150°C for 12–15 minutes until crispy.',
  20);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Snacks: Spicy Edamame with Sea Salt
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Snacks'), 'Spicy Edamame with Sea Salt', 'spicy-edamame-with-sea-salt.jpg',
  '300 g shelled edamame\n1 tsp sesame oil\n½ tsp chili flakes\n1 tsp lime juice\nsea salt',
  'Boil the edamame for 5 minutes or according to the package instructions.\nDrain and toss with sesame oil, chili flakes, lime juice and sea salt.',
  10);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'High-protein', 'Sugar-free');

-- Snacks: Baked Sweet Potato Fries
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Snacks'), 'Baked Sweet Potato Fries', 'baked-sweet-potato-fries.jpg',
  '2 medium sweet potatoes\n1 tbsp olive oil\n1 tbsp cornstarch\n1 tsp paprika\n½ tsp garlic powder\nsalt',
  'Cut the sweet potatoes into thin fries.\nToss with cornstarch, oil and spices.\nSpread on a baking tray and bake at 220°C for 25–30 minutes, turning halfway through.',
  35);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Desserts: Vegan Chocolate Mousse
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Desserts'), 'Vegan Chocolate Mousse', 'vegan-chocolate-mousse.jpg',
  '200 g silken tofu\n100 g vegan dark chocolate\n1 tbsp maple syrup\n½ tsp vanilla extract',
  'Melt the chocolate gently.\nBlend the silken tofu with melted chocolate, maple syrup and vanilla until smooth.\nDivide into two glasses and refrigerate for at least 1 hour.\nChilling time: 1 hour.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free');

-- Desserts: Banana and Strawberry Nice Cream
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Desserts'), 'Banana and Strawberry Nice Cream', 'banana-and-strawberry-nice-cream.jpg',
  '2 frozen bananas\n150 g frozen strawberries\n50 ml unsweetened almond milk',
  'Place all ingredients in a blender and blend until smooth and creamy.\nServe immediately or freeze for a firmer texture.',
  10);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Desserts: Vegan Apple Crumble
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Desserts'), 'Vegan Apple Crumble', 'vegan-apple-crumble.jpg',
  '2 apples\n80 g certified gluten-free oats\n30 g almond flour\n2 tbsp coconut oil\n2 tbsp maple syrup\n1 tsp cinnamon',
  'Slice the apples and place them in a baking dish.\nMix oats, almond flour, coconut oil, maple syrup and cinnamon.\nSpread over the apples and bake at 180°C for 30 minutes.',
  40);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free');

-- Desserts: Coconut and Raspberry Bliss Balls
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Desserts'), 'Coconut and Raspberry Bliss Balls', 'coconut-and-raspberry-bliss-balls.jpg',
  '100 g raspberries\n80 g unsweetened coconut flakes\n50 g almond flour\n1 tbsp maple syrup',
  'Mash the raspberries and combine with almond flour, maple syrup and most of the coconut flakes.\nRoll into small balls, coat with the remaining coconut and refrigerate for 30 minutes.\nChilling time: 30 minutes.',
  15);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free');

-- Desserts: Baked Pears with Cinnamon and Walnuts
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Desserts'), 'Baked Pears with Cinnamon and Walnuts', 'baked-pears-with-cinnamon-and-walnuts.jpg',
  '2 ripe pears\n40 g walnuts\n1 tsp cinnamon\n1 tsp coconut oil',
  'Halve the pears and remove the cores.\nFill with chopped walnuts and sprinkle with cinnamon.\nBrush with coconut oil and bake at 180°C for 25 minutes.',
  30);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free', 'Sugar-free');

-- Desserts: Vegan Chocolate Brownies
INSERT INTO `recipes` (`user_id`, `category_id`, `title`, `image`, `ingredients`, `instructions`, `cooking_time`) VALUES (
  @admin_id, (SELECT `id` FROM `categories` WHERE `name` = 'Desserts'), 'Vegan Chocolate Brownies', 'vegan-chocolate-brownies.jpg',
  '120 g cooked black beans\n30 g certified gluten-free oat flour\n25 g unsweetened cocoa powder\n3 tbsp maple syrup\n1 tbsp coconut oil\n½ tsp gluten-free baking powder\n30 g vegan dark chocolate',
  'Blend the black beans, oat flour, cocoa, maple syrup, coconut oil and baking powder until smooth.\nFold in chopped chocolate.\nTransfer to a small baking dish and bake at 180°C for 25 minutes.\nAllow to cool before slicing.',
  35);
SET @rid = LAST_INSERT_ID();
INSERT INTO `recipe_diets` (`recipe_id`, `dietary_type_id`) SELECT @rid, `id` FROM `dietary_types` WHERE `name` IN ('Gluten-free');
