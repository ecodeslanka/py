-- Hasthi Containers CMS – full database with default content
-- Import in phpMyAdmin, then create includes/db-config.php (see db-config.sample.php).
-- Default admin login: admin / admin123

/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(120) NOT NULL DEFAULT '',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','$2y$10$TLUJqVHR6ywBNxD5H4Cm1u/lY7msF8rUyLl5cs0OHc9dHewbe.fIy','Administrator',NULL,'2026-12-04 06:29:14');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
DROP TABLE IF EXISTS `blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `blocks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `grp` varchar(40) NOT NULL,
  `icon` varchar(80) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  `text` text DEFAULT NULL,
  `value` varchar(60) NOT NULL DEFAULT '',
  `suffix` varchar(20) NOT NULL DEFAULT '',
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `grp` (`grp`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `blocks` DISABLE KEYS */;
INSERT INTO `blocks` VALUES (1,'stats','','Years of experience','','13','+',1,1);
INSERT INTO `blocks` VALUES (2,'stats','','Workforce managed','','250','+',2,1);
INSERT INTO `blocks` VALUES (3,'stats','','Container solutions','','6','',3,1);
INSERT INTO `blocks` VALUES (4,'stats','','Districts we deliver to','','25','',4,1);
INSERT INTO `blocks` VALUES (5,'strengths','fa-regular fa-clock','13+ Years Industrial Experience','Over a decade in industrial and fabrication work behind every unit we build.','','',1,1);
INSERT INTO `blocks` VALUES (6,'strengths','fa-solid fa-shield-halved','Strong Project Handling','Clear timelines, regular updates and one team responsible from drawing to handover.','','',2,1);
INSERT INTO `blocks` VALUES (7,'strengths','fa-solid fa-users','250+ Workforce Management','Experience leading large teams means we can handle big, multi-unit projects.','','',3,1);
INSERT INTO `blocks` VALUES (8,'strengths','fa-solid fa-screwdriver-wrench','Practical Engineering Knowledge','Structural cutting, reinforcement, insulation and ventilation done the right way.','','',4,1);
INSERT INTO `blocks` VALUES (9,'strengths','fa-solid fa-coins','Low-Cost Custom Solutions','Smart designs that cut construction cost without cutting quality.','','',5,1);
INSERT INTO `blocks` VALUES (10,'strengths','fa-regular fa-circle-check','Proven Completed Projects','Real units in use by businesses, sites and homeowners around the island.','','',6,1);
INSERT INTO `blocks` VALUES (11,'audiences','','Construction Companies','Site offices, stores and labour accommodation.','','',1,1);
INSERT INTO `blocks` VALUES (12,'audiences','','Tourism & Hospitality Investors','Eco villas, cabanas and boutique stays.','','',2,1);
INSERT INTO `blocks` VALUES (13,'audiences','','Landowners for Tourism Projects','Turn idle land into income-earning villas.','','',3,1);
INSERT INTO `blocks` VALUES (14,'audiences','','Small Business Owners','Cafés, shops and kiosks at a low start-up cost.','','',4,1);
INSERT INTO `blocks` VALUES (15,'audiences','','Industrial & Factory Projects','Guard rooms, offices and utility units.','','',5,1);
INSERT INTO `blocks` VALUES (16,'audiences','','Event Organizers','Pop-up bars, ticket booths and VIP lounges.','','',6,1);
INSERT INTO `blocks` VALUES (17,'steps','','Consult','Call or WhatsApp us with your idea, site location and budget.','','',1,1);
INSERT INTO `blocks` VALUES (18,'steps','','Design & Quote','We prepare a layout and a clear, itemised quotation.','','',2,1);
INSERT INTO `blocks` VALUES (19,'steps','','Fabricate','Your unit is cut, reinforced, insulated and finished in our workshop.','','',3,1);
INSERT INTO `blocks` VALUES (20,'steps','','Deliver & Install','We transport, crane-lift and set it up on your site, ready to use.','','',4,1);
INSERT INTO `blocks` VALUES (21,'benefits','fa-regular fa-clock','Faster','Most units are built in our workshop while your site is prepared, so they’re ready much sooner than a conventional build.','','',1,1);
INSERT INTO `blocks` VALUES (22,'benefits','fa-solid fa-coins','Lower Cost','Less masonry, less labour on site and fewer delays mean real savings on your project.','','',2,1);
INSERT INTO `blocks` VALUES (23,'benefits','fa-solid fa-truck','Relocatable','Move your office, café or cabin to a new site when your project or business changes.','','',3,1);
INSERT INTO `blocks` VALUES (24,'benefits','fa-solid fa-leaf','Eco-Friendly','Upcycling containers reduces waste and the need for new building materials.','','',4,1);
INSERT INTO `blocks` VALUES (25,'applications','fa-solid fa-briefcase','Offices','Corporate, sales and site offices with A/C provision and modern finishes.','','',1,1);
INSERT INTO `blocks` VALUES (26,'applications','fa-solid fa-mug-hot','Cafés & Restaurants','Serving hatches, counters, plumbing and rooftop seating.','','',2,1);
INSERT INTO `blocks` VALUES (27,'applications','fa-solid fa-house','Container Homes','One- or two-bedroom homes with kitchen and bathroom.','','',3,1);
INSERT INTO `blocks` VALUES (28,'applications','fa-solid fa-helmet-safety','Site Offices','Durable, relocatable units for construction projects.','','',4,1);
INSERT INTO `blocks` VALUES (29,'applications','fa-solid fa-store','Shops & Kiosks','Retail pods, mobile shops and pop-up stores.','','',5,1);
INSERT INTO `blocks` VALUES (30,'applications','fa-solid fa-umbrella-beach','Tourism Villas','Eco cabanas and boutique stays with decks and glass fronts.','','',6,1);
INSERT INTO `blocks` VALUES (31,'faqs','','How long does it take to build a container unit?','Most standard models take about 2–4 weeks from confirmed order, depending on size, finishes and workshop schedule. Custom and multi-unit projects are planned with you individually.','','',1,1);
INSERT INTO `blocks` VALUES (32,'faqs','','Do container buildings get too hot?','Not when they are built correctly. We insulate walls and ceilings, add ventilation and can provide A/C provision, roof shading and reflective paint to keep interiors comfortable in Sri Lanka’s climate.','','',2,1);
INSERT INTO `blocks` VALUES (33,'faqs','','Do you deliver outside Colombo and Gampaha?','Yes. We deliver island-wide and provide crane handling and site installation support. Transport cost depends on distance and site access.','','',3,1);
INSERT INTO `blocks` VALUES (34,'faqs','','Can I rent instead of buying?','Yes. Office containers are available for rent — ideal for construction projects and short-term needs. Converted units are also available for sale.','','',4,1);
INSERT INTO `blocks` VALUES (35,'faqs','','What foundation do I need?','Usually a simple level base such as concrete pads or plinths is enough. We will advise you on what suits your land before delivery.','','',5,1);
INSERT INTO `blocks` VALUES (36,'faqs','','Can you customise the standard models?','Absolutely. Every model can be changed — size, layout, windows, colours, washrooms, kitchen, electrical and plumbing.','','',6,1);
INSERT INTO `blocks` VALUES (37,'faqs','','Do I need approval from the local council?','Requirements vary by area and use. For permanent homes or commercial buildings, check with your local authority. We can provide drawings to support your application.','','',7,1);
INSERT INTO `blocks` VALUES (38,'faqs','','How do I get a price?','Use our Request a Quote form, call or WhatsApp 077 274 4742. Share the model, location and any special needs, and we will send an itemised quotation.','','',8,1);
/*!40000 ALTER TABLE `blocks` ENABLE KEYS */;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Homes & Villas','homes-villas',1);
INSERT INTO `categories` VALUES (2,'Cafés & Shops','caf-s-shops',2);
INSERT INTO `categories` VALUES (3,'Offices','offices',3);
INSERT INTO `categories` VALUES (4,'Site & Industrial','site-industrial',4);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
DROP TABLE IF EXISTS `enquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `enquiries` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(30) NOT NULL,
  `name` varchar(200) NOT NULL DEFAULT '',
  `phone` varchar(60) NOT NULL DEFAULT '',
  `email` varchar(200) NOT NULL DEFAULT '',
  `data` text DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `enquiries` DISABLE KEYS */;
/*!40000 ALTER TABLE `enquiries` ENABLE KEYS */;
DROP TABLE IF EXISTS `menu_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(120) NOT NULL,
  `url` varchar(500) NOT NULL DEFAULT '#',
  `icon` varchar(80) NOT NULL DEFAULT '',
  `location` varchar(20) NOT NULL DEFAULT 'header',
  `new_tab` tinyint(1) NOT NULL DEFAULT 0,
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `menu_links` DISABLE KEYS */;
INSERT INTO `menu_links` VALUES (1,'Home','index.php','','header',0,1,1);
INSERT INTO `menu_links` VALUES (2,'About','about.php','','header',0,2,1);
INSERT INTO `menu_links` VALUES (3,'Services','services.php','','header',0,3,1);
INSERT INTO `menu_links` VALUES (4,'Products','products.php','','header',0,4,1);
INSERT INTO `menu_links` VALUES (5,'Our Work','projects.php','','header',0,5,1);
INSERT INTO `menu_links` VALUES (6,'Contact','contact.php','','header',0,6,1);
INSERT INTO `menu_links` VALUES (7,'About Us','about.php','','footer',0,1,1);
INSERT INTO `menu_links` VALUES (8,'Services','services.php','','footer',0,2,1);
INSERT INTO `menu_links` VALUES (9,'Our Work','projects.php','','footer',0,3,1);
INSERT INTO `menu_links` VALUES (10,'FAQ','faq.php','','footer',0,4,1);
INSERT INTO `menu_links` VALUES (11,'Request a Quote','quote.php','','footer',0,5,1);
INSERT INTO `menu_links` VALUES (12,'Contact','contact.php','','footer',0,6,1);
/*!40000 ALTER TABLE `menu_links` ENABLE KEYS */;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(150) NOT NULL,
  `name` varchar(200) NOT NULL,
  `tag` varchar(200) NOT NULL DEFAULT '',
  `image` varchar(500) NOT NULL DEFAULT '',
  `size` varchar(200) NOT NULL DEFAULT '',
  `best_for` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `features` text DEFAULT NULL,
  `price` varchar(120) NOT NULL DEFAULT '',
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'site-office-20ft','20ft Site Office','Basic Functional Model','assets/img/container-yard.jpg','20ft (approx. 6.0m × 2.4m)','Construction sites, project offices, temporary admin units','A practical, ready-to-use site office built from a 20ft shipping container. Insulated walls, a lockable steel door, windows with security grills and full electrical wiring make it ideal for construction and industrial projects.','Insulated walls & ceiling\nSteel door with lock\nWindows with grills\nLighting, fan & power sockets\nVinyl flooring\nExterior anti-rust paint','',1,1);
INSERT INTO `products` VALUES (2,'luxury-office-20ft','20ft Luxury Office Container','Premium Business Setup','assets/img/multi-storey.jpg','20ft (approx. 6.0m × 2.4m)','Corporate offices, sales galleries, showrooms, reception units','A premium office container with modern glass frontage, interior panelling and A/C provision. Designed to impress clients while staying cost-effective and fully relocatable.','Aluminium & glass frontage\nGypsum / panel ceiling\nA/C provision & LED lighting\nPremium flooring\nOptional washroom\nCustom branding & colours','',2,1);
INSERT INTO `products` VALUES (3,'container-cafe','Container Café Unit','Starter Business Package','assets/img/container-cafe.jpg','20ft or 40ft','Cafés, juice bars, fast food outlets, kiosks','Start your food or retail business quickly with a container café. Includes a serving hatch, counter, plumbing points and electrical setup — ready for your kitchen equipment and branding.','Lift-up serving hatch\nService counter\nSink & plumbing points\nHeavy-duty electrical\nMenu board area\nOptional rooftop deck','',3,1);
INSERT INTO `products` VALUES (4,'container-home-40ft','40ft Container Home','1 Bedroom Living Space','assets/img/container-home-black.jpg','40ft (approx. 12.0m × 2.4m)','Homes, tourism villas, staff quarters, holiday cabins','A comfortable one-bedroom home with living area, pantry and bathroom. Fully insulated and finished inside, delivered and installed on your land — an affordable alternative to traditional construction.','1 bedroom + living area\nPantry with sink\nBathroom with fittings\nFull insulation\nSliding / glass doors\nDeck & roof options','',4,1);
INSERT INTO `products` VALUES (5,'security-cabin','Security Cabin','Budget-Friendly Guard Room','assets/img/garden-units.jpg','10ft or 20ft','Factories, gates, car parks, construction sites','A compact, durable guard room with all-round visibility. Quick to deliver and easy to relocate, it is the budget-friendly choice for gate security.','Wide viewing windows\nSteel door with lock\nLight, fan & sockets\nOptional toilet\nWeather-proof roof\nEasy relocation','',5,1);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
DROP TABLE IF EXISTS `project_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_media` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` int(10) unsigned NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'image',
  `path` varchar(500) NOT NULL,
  `caption` varchar(255) NOT NULL DEFAULT '',
  `sort` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `project_media` DISABLE KEYS */;
INSERT INTO `project_media` VALUES (1,1,'image','assets/img/container-cafe.jpg','',1,'2026-12-04 06:29:14');
INSERT INTO `project_media` VALUES (2,2,'image','assets/img/stack-colour.jpg','',1,'2026-12-04 06:29:14');
INSERT INTO `project_media` VALUES (3,3,'image','assets/img/container-home-black.jpg','',1,'2026-12-04 06:29:14');
INSERT INTO `project_media` VALUES (4,4,'image','assets/img/multi-storey.jpg','',1,'2026-12-04 06:29:14');
INSERT INTO `project_media` VALUES (5,5,'image','assets/img/green-home.jpg','',1,'2026-12-04 06:29:14');
INSERT INTO `project_media` VALUES (6,6,'image','assets/img/garden-units.jpg','',1,'2026-12-04 06:29:14');
INSERT INTO `project_media` VALUES (7,7,'image','assets/img/container-yard.jpg','',1,'2026-12-04 06:29:14');
/*!40000 ALTER TABLE `project_media` ENABLE KEYS */;
DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `location` varchar(200) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `cover_media_id` int(10) unsigned DEFAULT NULL,
  `featured` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,2,'Container Café','','Two-level café with rooftop pergola',NULL,1,1,1,'2026-12-04 06:29:14');
INSERT INTO `projects` VALUES (2,1,'Colourful Villa Concept','','Stacked 2-storey container home',NULL,1,2,1,'2026-12-04 06:29:14');
INSERT INTO `projects` VALUES (3,1,'40ft Container Home','','Black finish with timber deck',NULL,1,3,1,'2026-12-04 06:29:14');
INSERT INTO `projects` VALUES (4,3,'Multi-storey Office','','Stacked modular building',NULL,1,4,1,'2026-12-04 06:29:14');
INSERT INTO `projects` VALUES (5,1,'Garden Container Home','','Spiral stair & roof access',NULL,1,5,1,'2026-12-04 06:29:14');
INSERT INTO `projects` VALUES (6,2,'Garden Units','','Leisure & tourism cabins',NULL,1,6,1,'2026-12-04 06:29:14');
INSERT INTO `projects` VALUES (7,4,'Container Sourcing','','',NULL,1,7,1,'2026-12-04 06:29:14');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `icon` varchar(80) NOT NULL DEFAULT '',
  `image` varchar(500) NOT NULL DEFAULT '',
  `summary` text DEFAULT NULL,
  `body` text DEFAULT NULL,
  `items` text DEFAULT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'Container Conversion','fa-solid fa-boxes-stacked','assets/img/stack-colour.jpg','We turn shipping containers into offices, cafés, homes and cabins that are ready to use.','Each conversion includes cutting openings, structural reinforcement, rust treatment, insulation, flooring, wall and ceiling panels, doors, windows and painting — so the unit is comfortable in our hot, humid climate.','Office containers (site & corporate)\nContainer cafés & shops\nContainer homes\nSecurity cabins & guard rooms',1,1);
INSERT INTO `services` VALUES (2,'Custom Design & Fabrication','fa-solid fa-pen-ruler','assets/img/green-home.jpg','Every unit can be designed around your layout, brand and budget, with finishing done in-house.','Share a sketch, a photo or just an idea. We’ll draw a layout, suggest finishes and fittings, then fabricate everything in-house, including electrical and plumbing work.','Tailor-made designs\nInterior & exterior finishing\nElectrical installation\nPlumbing installation',2,1);
INSERT INTO `services` VALUES (3,'Rental & Sales','fa-solid fa-key','assets/img/container-yard.jpg','Need a unit for a project? Rent an office container, or buy a converted unit outright.','Rental units are ideal for construction projects and short-term needs. When you’d rather own, choose from our converted units for sale or order a new build.','Office containers for rent\nSale of converted units\nShort and long-term rentals\nBuy-back options',3,1);
INSERT INTO `services` VALUES (4,'Transport & Installation','fa-solid fa-truck','assets/img/multi-storey.jpg','We deliver anywhere in Sri Lanka and handle the crane work and installation on site.','We plan the access route, provide crane handling, and position and level the unit on your prepared base. We can also guide you on simple foundations for your site.','Island-wide delivery\nCrane handling\nFull site installation support\nFoundation guidance',4,1);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `skey` varchar(100) NOT NULL,
  `svalue` mediumtext DEFAULT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('about.banner_image','assets/img/container-yard.jpg');
INSERT INTO `settings` VALUES ('about.banner_text','Smart container solutions for modern businesses — affordable, durable and sustainable.');
INSERT INTO `settings` VALUES ('about.banner_title','About Hasthi Containers');
INSERT INTO `settings` VALUES ('about.benefits_eyebrow','Why Container Construction?');
INSERT INTO `settings` VALUES ('about.benefits_title','The smarter way to build');
INSERT INTO `settings` VALUES ('about.intro_badge_num','250+');
INSERT INTO `settings` VALUES ('about.intro_badge_text','Workforce experience');
INSERT INTO `settings` VALUES ('about.intro_eyebrow','Who We Are');
INSERT INTO `settings` VALUES ('about.intro_image','assets/img/multi-storey.jpg');
INSERT INTO `settings` VALUES ('about.intro_text','Hasthi Containers is a Sri Lanka–based container conversion and fabrication company based in Kotugoda. We specialise in transforming shipping containers into functional, modern and cost-effective structures.\n\nWe provide innovative solutions for businesses and individuals by converting containers into offices, cafés and restaurants, container homes, site offices, shops and kiosks, and tourism villas.\n\nOur focus is on **durability, sustainability and affordability**. Reusing a container gives a strong steel structure a second life, cuts construction waste, and gets you a usable building in weeks rather than months.');
INSERT INTO `settings` VALUES ('about.intro_title','Turning steel boxes into spaces people love');
INSERT INTO `settings` VALUES ('about.mission_text','To deliver high-quality, customised container solutions that meet customer needs while promoting sustainable and efficient construction practices.');
INSERT INTO `settings` VALUES ('about.mission_title','Our Mission');
INSERT INTO `settings` VALUES ('about.vision_text','To become a leading container conversion company in Sri Lanka and expand into innovative housing and tourism solutions.');
INSERT INTO `settings` VALUES ('about.vision_title','Our Vision');
INSERT INTO `settings` VALUES ('about.why_eyebrow','Our Strengths');
INSERT INTO `settings` VALUES ('about.why_title','What sets us apart');
INSERT INTO `settings` VALUES ('address','No. 41, Yagodamulla, Kotugoda, Sri Lanka');
INSERT INTO `settings` VALUES ('color_accent','#FF6D00');
INSERT INTO `settings` VALUES ('color_accent_d','#E65100');
INSERT INTO `settings` VALUES ('color_navy','#0B1A2E');
INSERT INTO `settings` VALUES ('color_primary','#1E88E5');
INSERT INTO `settings` VALUES ('color_primary_d','#1565C0');
INSERT INTO `settings` VALUES ('contact.banner_image','assets/img/green-home.jpg');
INSERT INTO `settings` VALUES ('contact.banner_text','Call, WhatsApp, email or visit us — we usually reply within a few hours.');
INSERT INTO `settings` VALUES ('contact.banner_title','Contact Us');
INSERT INTO `settings` VALUES ('contact.eyebrow','Get in Touch');
INSERT INTO `settings` VALUES ('contact.form_title','Send us a message');
INSERT INTO `settings` VALUES ('contact.success','Thank you! Your message has been sent. We’ll contact you soon.');
INSERT INTO `settings` VALUES ('contact.text','Have a question about a model, a rental or a custom design? Reach us any way you like.');
INSERT INTO `settings` VALUES ('contact.title','Let’s build together');
INSERT INTO `settings` VALUES ('copyright','© {year} Hasthi Containers. All rights reserved.');
INSERT INTO `settings` VALUES ('cta_btn1','Request a Quote');
INSERT INTO `settings` VALUES ('cta_btn1_link','quote.php');
INSERT INTO `settings` VALUES ('cta_btn2','WhatsApp Us');
INSERT INTO `settings` VALUES ('cta_text','Tell us what you need — office, café, home or villa — and get a free quotation within 24 hours.');
INSERT INTO `settings` VALUES ('cta_title','Let’s build together.');
INSERT INTO `settings` VALUES ('email','hasthicontainers@gmail.com');
INSERT INTO `settings` VALUES ('faq.banner_image','assets/img/garden-units.jpg');
INSERT INTO `settings` VALUES ('faq.banner_text','Quick answers about building, renting and installing container spaces.');
INSERT INTO `settings` VALUES ('faq.banner_title','Frequently Asked Questions');
INSERT INTO `settings` VALUES ('favicon','assets/img/favicon.png');
INSERT INTO `settings` VALUES ('footer_about','Sri Lanka–based container conversion and fabrication company turning shipping containers into modern, durable and affordable spaces.');
INSERT INTO `settings` VALUES ('footer_contact_title','Contact');
INSERT INTO `settings` VALUES ('footer_links_title','Company');
INSERT INTO `settings` VALUES ('footer_products_title','Products');
INSERT INTO `settings` VALUES ('footer_right','Smart Container Solutions for Modern Businesses');
INSERT INTO `settings` VALUES ('footer_tags','Affordable • Durable • Eco-Friendly • Customizable');
INSERT INTO `settings` VALUES ('header_btn','Get a Quote');
INSERT INTO `settings` VALUES ('header_btn_link','quote.php');
INSERT INTO `settings` VALUES ('home.about_badge_num','13+');
INSERT INTO `settings` VALUES ('home.about_badge_text','Years of experience');
INSERT INTO `settings` VALUES ('home.about_btn','More About Us');
INSERT INTO `settings` VALUES ('home.about_chips','Offices\nCafés & Restaurants\nContainer Homes\nSite Offices\nShops & Kiosks\nTourism Villas');
INSERT INTO `settings` VALUES ('home.about_eyebrow','About Hasthi Containers');
INSERT INTO `settings` VALUES ('home.about_image','assets/img/green-home.jpg');
INSERT INTO `settings` VALUES ('home.about_text','Hasthi Containers is a Sri Lanka–based container conversion and fabrication company. We transform shipping containers into functional, modern and cost-effective structures for businesses and individuals.\n\nContainer builds are faster than brick-and-mortar, can be moved when your needs change, and give a strong steel shell that stands up to Sri Lanka’s tropical weather.');
INSERT INTO `settings` VALUES ('home.about_title','Modern, cost-effective structures from shipping containers');
INSERT INTO `settings` VALUES ('home.audience_eyebrow','Who We Serve');
INSERT INTO `settings` VALUES ('home.audience_title','Built for businesses, investors and homeowners');
INSERT INTO `settings` VALUES ('home.badge1_num','13+');
INSERT INTO `settings` VALUES ('home.badge1_text','Years industrial experience');
INSERT INTO `settings` VALUES ('home.badge2_num','Island-wide');
INSERT INTO `settings` VALUES ('home.badge2_text','Delivery & installation');
INSERT INTO `settings` VALUES ('home.hero_btn1','Get a Free Quote');
INSERT INTO `settings` VALUES ('home.hero_btn1_link','quote.php');
INSERT INTO `settings` VALUES ('home.hero_btn2','View Our Models');
INSERT INTO `settings` VALUES ('home.hero_btn2_link','products.php');
INSERT INTO `settings` VALUES ('home.hero_eyebrow','Container Conversion · Fabrication · Modern Spaces');
INSERT INTO `settings` VALUES ('home.hero_image','assets/img/stack-colour.jpg');
INSERT INTO `settings` VALUES ('home.hero_pills','Affordable\nDurable\nEco-Friendly\nCustomizable');
INSERT INTO `settings` VALUES ('home.hero_text','From site offices and cafés to container homes and tourism villas — Hasthi Containers turns steel shipping containers into modern, affordable spaces, delivered and installed anywhere in Sri Lanka.');
INSERT INTO `settings` VALUES ('home.hero_thumb','assets/img/container-cafe.jpg');
INSERT INTO `settings` VALUES ('home.hero_title','Building the future with **smart container** solutions');
INSERT INTO `settings` VALUES ('home.products_eyebrow','Our Products');
INSERT INTO `settings` VALUES ('home.products_text','Ready-made designs you can order as they are, or customise to suit your site and budget.');
INSERT INTO `settings` VALUES ('home.products_title','Standard models — choose faster and easier');
INSERT INTO `settings` VALUES ('home.services_eyebrow','What We Offer');
INSERT INTO `settings` VALUES ('home.services_text','Design, fabrication, finishing, delivery and installation — handled by one team.');
INSERT INTO `settings` VALUES ('home.services_title','Complete container solutions, start to finish');
INSERT INTO `settings` VALUES ('home.show_about','1');
INSERT INTO `settings` VALUES ('home.show_audience','1');
INSERT INTO `settings` VALUES ('home.show_products','1');
INSERT INTO `settings` VALUES ('home.show_services','1');
INSERT INTO `settings` VALUES ('home.show_stats','1');
INSERT INTO `settings` VALUES ('home.show_steps','1');
INSERT INTO `settings` VALUES ('home.show_why','1');
INSERT INTO `settings` VALUES ('home.show_work','1');
INSERT INTO `settings` VALUES ('home.steps_eyebrow','How It Works');
INSERT INTO `settings` VALUES ('home.steps_title','From idea to installation in 4 steps');
INSERT INTO `settings` VALUES ('home.why_eyebrow','Our Strengths');
INSERT INTO `settings` VALUES ('home.why_quote','We deliver **practical results** — not just ideas.');
INSERT INTO `settings` VALUES ('home.why_text','Industrial experience and practical engineering, at a price that makes sense.');
INSERT INTO `settings` VALUES ('home.why_title','Why clients trust us');
INSERT INTO `settings` VALUES ('home.work_btn','View All Projects');
INSERT INTO `settings` VALUES ('home.work_eyebrow','Projects & Inspiration');
INSERT INTO `settings` VALUES ('home.work_title','See what containers can become');
INSERT INTO `settings` VALUES ('hours','Mon – Sat: 8.00 AM – 6.00 PM');
INSERT INTO `settings` VALUES ('logo','assets/img/logo.png');
INSERT INTO `settings` VALUES ('logo_light','assets/img/logo-light.png');
INSERT INTO `settings` VALUES ('map_embed','https://www.google.com/maps?q=Yagodamulla,+Kotugoda,+Sri+Lanka&output=embed');
INSERT INTO `settings` VALUES ('map_link','https://maps.google.com/?q=Yagodamulla,+Kotugoda,+Sri+Lanka');
INSERT INTO `settings` VALUES ('meta_description','Hasthi Containers – Sri Lanka container conversion & fabrication: container offices, cafés, homes, tourism villas and security cabins. Island-wide delivery & installation.');
INSERT INTO `settings` VALUES ('meta_title','Hasthi Containers – Container Conversion & Fabrication in Sri Lanka');
INSERT INTO `settings` VALUES ('notfound.text','The page you’re looking for doesn’t exist or has moved.');
INSERT INTO `settings` VALUES ('notfound.title','This page has been shipped elsewhere');
INSERT INTO `settings` VALUES ('notify_email','hasthicontainers@gmail.com');
INSERT INTO `settings` VALUES ('phone','077 274 4742');
INSERT INTO `settings` VALUES ('phone_int','+94772744742');
INSERT INTO `settings` VALUES ('phone2','');
INSERT INTO `settings` VALUES ('products.banner_image','assets/img/container-home-black.jpg');
INSERT INTO `settings` VALUES ('products.banner_text','Standardised models help you choose faster and easier — every one can be customised.');
INSERT INTO `settings` VALUES ('products.banner_title','Our Products');
INSERT INTO `settings` VALUES ('products.compare_eyebrow','Quick Compare');
INSERT INTO `settings` VALUES ('products.compare_title','Which model suits you?');
INSERT INTO `settings` VALUES ('products.custom_badge','Made to order');
INSERT INTO `settings` VALUES ('products.custom_image','assets/img/multi-storey.jpg');
INSERT INTO `settings` VALUES ('products.custom_link','Start your project');
INSERT INTO `settings` VALUES ('products.custom_text','Multi-unit villas, two-storey offices, showrooms — tell us your idea and we’ll design it.');
INSERT INTO `settings` VALUES ('products.custom_title','Custom Design');
INSERT INTO `settings` VALUES ('products.delivery_text','Island-wide, with crane handling');
INSERT INTO `settings` VALUES ('products.features_title','Standard features');
INSERT INTO `settings` VALUES ('products.price_text','Contact us for the latest price');
INSERT INTO `settings` VALUES ('products.related_title','You may also like');
INSERT INTO `settings` VALUES ('products.show_compare','1');
INSERT INTO `settings` VALUES ('products.show_custom','1');
INSERT INTO `settings` VALUES ('quote.banner_image','assets/img/stack-colour.jpg');
INSERT INTO `settings` VALUES ('quote.banner_text','Tell us a little about your project and we’ll send a clear, itemised quotation.');
INSERT INTO `settings` VALUES ('quote.banner_title','Request a Free Quote');
INSERT INTO `settings` VALUES ('quote.extra_models','Tourism Villa\nShop / Kiosk\nCustom design');
INSERT INTO `settings` VALUES ('quote.success','Thank you! Your quote request has been received. Our team will call you within 24 hours.');
INSERT INTO `settings` VALUES ('services.apps_eyebrow','Applications');
INSERT INTO `settings` VALUES ('services.apps_title','What we can build for you');
INSERT INTO `settings` VALUES ('services.banner_image','assets/img/stack-colour.jpg');
INSERT INTO `settings` VALUES ('services.banner_text','Everything you need to get a container space built, delivered and working.');
INSERT INTO `settings` VALUES ('services.banner_title','Our Services');
INSERT INTO `settings` VALUES ('services.btn','Get a Quote');
INSERT INTO `settings` VALUES ('show_cta','1');
INSERT INTO `settings` VALUES ('show_map','1');
INSERT INTO `settings` VALUES ('show_topbar','1');
INSERT INTO `settings` VALUES ('show_wa_float','1');
INSERT INTO `settings` VALUES ('site_name','Hasthi Containers');
INSERT INTO `settings` VALUES ('tagline','Building the Future with Smart Container Solutions');
INSERT INTO `settings` VALUES ('wa_message','Hi Hasthi Containers, I would like more information.');
INSERT INTO `settings` VALUES ('whatsapp','94772744742');
INSERT INTO `settings` VALUES ('work.all_label','All');
INSERT INTO `settings` VALUES ('work.banner_image','assets/img/container-cafe.jpg');
INSERT INTO `settings` VALUES ('work.banner_text','Our builds and design ideas — from cafés to container villas. Photos and videos of completed projects.');
INSERT INTO `settings` VALUES ('work.banner_title','Our Work');
INSERT INTO `settings` VALUES ('work.empty','New projects coming soon.');
INSERT INTO `settings` VALUES ('work.note','');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
DROP TABLE IF EXISTS `social_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `social_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `icon` varchar(80) NOT NULL DEFAULT '',
  `url` varchar(500) NOT NULL DEFAULT '#',
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `social_links` DISABLE KEYS */;
INSERT INTO `social_links` VALUES (1,'Facebook','fa-brands fa-facebook-f','#',1,1);
INSERT INTO `social_links` VALUES (2,'Instagram','fa-brands fa-instagram','#',2,1);
INSERT INTO `social_links` VALUES (3,'YouTube','fa-brands fa-youtube','#',3,1);
INSERT INTO `social_links` VALUES (4,'TikTok','fa-brands fa-tiktok','#',4,1);
INSERT INTO `social_links` VALUES (5,'WhatsApp','fa-brands fa-whatsapp','https://wa.me/94772744742',5,1);
/*!40000 ALTER TABLE `social_links` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

