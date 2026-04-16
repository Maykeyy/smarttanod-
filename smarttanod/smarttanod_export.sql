-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: smarttanod
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Table structure for table `approval_requests`
--

DROP TABLE IF EXISTS `approval_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(50) NOT NULL DEFAULT 'patrol_outcome',
  `entity_id` int(11) DEFAULT NULL,
  `action` varchar(20) NOT NULL DEFAULT 'create',
  `requested_by` int(11) NOT NULL,
  `request_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`request_data`)),
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `barangay_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_entity` (`entity_type`,`entity_id`),
  KEY `idx_barangay` (`barangay_id`),
  KEY `idx_requested_by` (`requested_by`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_requests`
--

LOCK TABLES `approval_requests` WRITE;
/*!40000 ALTER TABLE `approval_requests` DISABLE KEYS */;
INSERT INTO `approval_requests` VALUES (1,'patrol_outcome',1,'create',2,'{\"patrol_id\":1,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',4,'2026-03-29 12:24:58',1,'2026-03-28 16:02:32'),(2,'patrol_outcome',2,'create',2,'{\"patrol_id\":2,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',4,'2026-03-29 12:24:55',1,'2026-03-28 16:02:35'),(3,'patrol_outcome',3,'create',2,'{\"patrol_id\":3,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',4,'2026-03-29 12:24:50',1,'2026-03-28 16:02:39'),(4,'patrol_outcome',4,'create',2,'{\"patrol_id\":4,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',4,'2026-03-29 12:24:44',1,'2026-03-28 16:02:42'),(5,'patrol_outcome',263,'create',2,'{\"patrol_id\":263,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-03-29 16:15:42',1,'2026-03-29 08:15:03'),(6,'patrol_outcome',3,'update',2,'{\"patrol_id\":3,\"outcome\":\"near_miss\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','rejected',4,'2026-03-29 16:31:16',1,'2026-03-29 08:30:51'),(7,'password_reset',5,'create',5,'{\"user_id\":5,\"user_name\":\"aiziel\",\"user_email\":\"aiziel@gmail.com\",\"reason\":\"User requested password reset via forgot password form.\"}','pending',NULL,NULL,2,'2026-03-29 10:38:59'),(8,'patrol_outcome',264,'create',2,'{\"patrol_id\":264,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-05 20:55:16',1,'2026-03-31 08:31:09'),(9,'patrol_outcome',265,'create',2,'{\"patrol_id\":265,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-05 20:55:13',1,'2026-03-31 08:31:17'),(10,'patrol_outcome',266,'create',2,'{\"patrol_id\":266,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-05 20:53:40',1,'2026-03-31 08:31:25'),(11,'patrol_outcome',275,'create',2,'{\"patrol_id\":275,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-05 20:53:34',1,'2026-04-05 11:26:25'),(12,'patrol_outcome',271,'update',2,'{\"patrol_id\":271,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','pending',NULL,NULL,1,'2026-04-05 13:24:45'),(13,'patrol_outcome',505,'create',2,'{\"patrol_id\":505,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','pending',NULL,NULL,1,'2026-04-05 13:32:41'),(14,'patrol_outcome',504,'create',2,'{\"patrol_id\":504,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','rejected',3,'2026-04-05 23:25:08',1,'2026-04-05 13:32:46'),(15,'evidence',3,'delete',2,'{\"file_path\":\"ev_1775544388_37717abf.jpg\",\"file_type\":\"image\\/jpeg\",\"incident_id\":\"INC-2026-005\"}','approved',3,'2026-04-07 14:47:29',1,'2026-04-07 06:46:41'),(16,'incident',7,'delete',2,'{\"incident_id\":\"INC-2026-006\",\"category\":\"Complaint\",\"description\":\"ako si fshfhdjh\"}','approved',3,'2026-04-08 16:08:03',1,'2026-04-07 07:02:56'),(17,'patrol_outcome',992,'create',2,'{\"patrol_id\":992,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','rejected',3,'2026-04-08 16:07:54',1,'2026-04-08 06:26:47'),(18,'patrol_outcome',1305,'create',2,'{\"patrol_id\":1305,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','pending',NULL,NULL,1,'2026-04-09 12:32:56'),(19,'patrol_outcome',1816,'create',2,'{\"patrol_id\":1816,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-11 22:34:17',1,'2026-04-10 11:26:01'),(20,'patrol_outcome',1817,'create',2,'{\"patrol_id\":1817,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-10 19:27:47',1,'2026-04-10 11:26:05'),(21,'patrol_outcome',1818,'create',2,'{\"patrol_id\":1818,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-10 19:27:45',1,'2026-04-10 11:26:08'),(22,'patrol_outcome',2058,'create',2,'{\"patrol_id\":2058,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-11 22:34:15',1,'2026-04-11 03:06:01'),(23,'patrol_outcome',2104,'create',2,'{\"patrol_id\":2104,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','pending',NULL,NULL,1,'2026-04-12 03:00:45'),(24,'patrol_outcome',2106,'create',2,'{\"patrol_id\":2106,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','pending',NULL,NULL,1,'2026-04-13 03:39:03'),(25,'patrol_outcome',2107,'create',2,'{\"patrol_id\":2107,\"outcome\":\"clear\",\"description\":\"\",\"notes\":\"\",\"reported_by\":2}','approved',3,'2026-04-13 13:35:26',1,'2026-04-13 04:00:41');
/*!40000 ALTER TABLE `approval_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `barangays`
--

DROP TABLE IF EXISTS `barangays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barangays` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `boundary_geojson` longtext DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `report_template_path` varchar(255) DEFAULT NULL,
  `captain_name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barangays`
--

LOCK TABLES `barangays` WRITE;
/*!40000 ALTER TABLE `barangays` DISABLE KEYS */;
INSERT INTO `barangays` VALUES (1,'Malabanban Norte','{\"type\":\"Polygon\",\"coordinates\":[[[121.44754028320324,13.947699546813908],[121.44625854492199,13.947480201721248],[121.4435272216798,13.945150375366325],[121.44307708740234,13.939949989318848],[121.44283294677734,13.935500144958496],[121.44297027587902,13.933500289917106],[121.44310760498047,13.931699752807617],[121.4402770996096,13.931409835815543],[121.43623352050781,13.931039810180664],[121.4330520629884,13.930470466613713],[121.42903137207043,13.930230140686035],[121.42894744873047,13.931409835815543],[121.4333267211914,13.935130119323787],[121.43517303466808,13.936129570007438],[121.43482971191406,13.938059806823674],[121.43569946289085,13.939640045166016],[121.43537902832043,13.941439628601188],[121.43489074707031,13.943539619445858],[121.43392181396484,13.945429801940975],[121.43329620361328,13.947719573974666],[121.4334182739259,13.950070381164664],[121.432373046875,13.95186996459961],[121.4333267211914,13.95125961303711],[121.43782806396496,13.950980186462402],[121.4422607421875,13.949460029602108],[121.44566345214855,13.948929786682129],[121.44754028320324,13.947699546813908]]]}','logo_brgy_1_1774713371.jpg','2026-03-28 15:48:13','tpl_brgy_1_1775636014.png','kapitan karding'),(2,'Malabanban Sur','{\"type\":\"Polygon\",\"coordinates\":[[[121.44310760498047,13.931699752807617],[121.444580078125,13.929289817810115],[121.44788360595703,13.926650047302303],[121.45002746582043,13.925189971923885],[121.45115661621105,13.924300193786621],[121.44505310058605,13.92088985443121],[121.44420623779297,13.918439865112418],[121.44386291503906,13.916819572448787],[121.44304656982422,13.914620399475098],[121.442138671875,13.913319587707463],[121.44161224365257,13.911780357360954],[121.44135284423828,13.9106702804566],[121.44064331054688,13.909230232238826],[121.4401321411134,13.907489776611385],[121.43924713134766,13.905890464782829],[121.43887329101562,13.904780387878475],[121.43871307373047,13.903779983520565],[121.43636322021484,13.904549598693904],[121.43213653564464,13.904999732971305],[121.42868041992199,13.905929565429801],[121.4251708984375,13.905349731445426],[121.42466735839855,13.909350395202694],[121.42440032958984,13.912859916687125],[121.42429351806652,13.915390014648494],[121.42439270019531,13.915390014648494],[121.42507934570324,13.916729927063102],[121.42704772949219,13.918210029602108],[121.42790985107433,13.919919967651424],[121.4280014038086,13.923390388488883],[121.4279022216798,13.92728042602539],[121.42868041992199,13.928549766540584],[121.42903137207043,13.930230140686035],[121.4330520629884,13.930470466613713],[121.43623352050781,13.931039810180664],[121.4402770996096,13.931409835815543],[121.44310760498047,13.931699752807617]]]}','logo_brgy_2_1774758010.jpg','2026-03-28 15:48:13',NULL,NULL),(3,'Bukal Norte',NULL,NULL,'2026-03-29 09:10:09',NULL,NULL),(4,'Bukal Sur',NULL,NULL,'2026-03-29 09:10:13',NULL,NULL),(5,'Buenavista West',NULL,NULL,'2026-03-29 09:10:20',NULL,NULL),(6,'Buenavista East',NULL,NULL,'2026-03-29 09:11:04',NULL,NULL),(7,'Kinatihan I',NULL,NULL,'2026-03-29 09:11:10',NULL,NULL),(8,'Kinatihan II',NULL,NULL,'2026-03-29 09:11:10',NULL,NULL),(9,'Mangilag Norte',NULL,NULL,'2026-03-29 09:11:16',NULL,NULL),(10,'Mangilag Sur','{\"type\":\"Polygon\",\"coordinates\":[[[121.47453308105469,13.947389602661076],[121.47354888916016,13.943829536437931],[121.47380065917969,13.940779685974235],[121.47205352783203,13.938489913940543],[121.47052001953125,13.937089920043888],[121.46842193603516,13.93566989898693],[121.46721649169933,13.93185043334961],[121.4669189453125,13.92959022521984],[121.46505737304688,13.926560401916447],[121.4632568359375,13.924590110778922],[121.46163177490257,13.923150062561035],[121.45648956298851,13.923430442810172],[121.45115661621105,13.924300193786621],[121.45002746582043,13.925189971923885],[121.44788360595703,13.926650047302303],[121.444580078125,13.929289817810115],[121.44310760498047,13.931699752807617],[121.44297027587902,13.933500289917106],[121.44283294677734,13.935500144958496],[121.44307708740234,13.939949989318848],[121.4435272216798,13.945150375366325],[121.44625854492199,13.947480201721248],[121.44754028320324,13.947699546813908],[121.4505386352539,13.94729995727539],[121.45585632324219,13.947489738464412],[121.46095275878906,13.947750091552791],[121.46652221679688,13.9476900100708],[121.47453308105469,13.947389602661076]]]}','logo_brgy_10_1775873237.jpg','2026-03-29 09:11:18',NULL,NULL),(11,'Masalukot I',NULL,NULL,'2026-03-29 09:11:19',NULL,NULL),(12,'Masalukot II',NULL,NULL,'2026-03-29 09:11:19',NULL,NULL),(13,'Masalukot III',NULL,NULL,'2026-03-29 09:11:19',NULL,NULL),(14,'Masalukot IV',NULL,NULL,'2026-03-29 09:11:19',NULL,NULL),(15,'Masalukot V',NULL,NULL,'2026-03-29 09:11:30',NULL,NULL),(16,'Masin Norte',NULL,NULL,'2026-03-29 09:11:32',NULL,NULL),(17,'Masin Sur',NULL,NULL,'2026-03-29 09:11:35',NULL,NULL),(18,'Mayabobo','{\"type\":\"Polygon\",\"coordinates\":[[[121.47247314453125,13.98871040344244],[121.47444152832043,13.978930473327637],[121.47662353515625,13.97128009796154],[121.47756958007812,13.96520042419445],[121.4781723022461,13.964170455932674],[121.46550750732433,13.969799995422363],[121.46086120605469,13.972299575805721],[121.4541015625,13.975440025329647],[121.4457015991211,13.976019859314022],[121.44563293457043,13.976019859314022],[121.44632720947266,13.977919578552303],[121.44629669189453,13.979229927063045],[121.44796752929699,13.981900215148983],[121.44918823242188,13.984580039978084],[121.44946289062511,13.98676967620861],[121.44814300537121,13.988969802856388],[121.44793701171886,13.989439964294547],[121.46360778808605,13.9891996383667],[121.47247314453125,13.98871040344244]]]}','logo_brgy_18_1774775863.png','2026-03-29 09:11:36',NULL,NULL),(19,'Pahinga Norte','{\"type\":\"Polygon\",\"coordinates\":[[[121.4279022216798,13.92728042602539],[121.4280014038086,13.923390388488883],[121.42790985107433,13.919919967651424],[121.42704772949219,13.918210029602108],[121.42507934570324,13.916729927063102],[121.42439270019531,13.915390014648494],[121.42429351806652,13.915390014648494],[121.41513061523449,13.915780067443904],[121.41149902343761,13.915880203247184],[121.41114807128918,13.916150093078727],[121.41232299804688,13.91674995422369],[121.4139862060548,13.917409896850586],[121.41502380371094,13.919150352478027],[121.41731262207031,13.920720100402946],[121.418701171875,13.922410011291504],[121.42022705078125,13.923580169677678],[121.42223358154297,13.925350189208984],[121.4232177734375,13.927240371704158],[121.4249267578125,13.926850318908748],[121.42780303955078,13.927020072937012],[121.4279022216798,13.92728042602539]]]}','logo_brgy_19_1774778338.png','2026-03-29 09:11:39',NULL,NULL),(20,'Pahinga Sur',NULL,NULL,'2026-03-29 09:11:40',NULL,NULL),(21,'Poblacion',NULL,NULL,'2026-03-29 09:11:52',NULL,NULL),(22,'San Andres',NULL,NULL,'2026-03-29 09:11:54',NULL,NULL),(23,'San Isidro',NULL,NULL,'2026-03-29 09:11:55',NULL,NULL),(24,'Santa Catalina Norte',NULL,NULL,'2026-03-29 09:11:56',NULL,NULL),(25,'Santa Catalina Sur',NULL,NULL,'2026-03-29 09:32:16',NULL,NULL);
/*!40000 ALTER TABLE `barangays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evidence`
--

DROP TABLE IF EXISTS `evidence`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evidence` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `incident_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(20) NOT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deletion_requested` tinyint(1) DEFAULT 0,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evidence`
--

LOCK TABLES `evidence` WRITE;
/*!40000 ALTER TABLE `evidence` DISABLE KEYS */;
INSERT INTO `evidence` VALUES (4,11,'ev_1775918413_01284e4e.jpg','image/jpeg',3,'2026-04-11 14:40:13',0,NULL);
/*!40000 ALTER TABLE `evidence` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `incidents`
--

DROP TABLE IF EXISTS `incidents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `incidents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `incident_id` varchar(50) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `report_type` varchar(20) NOT NULL DEFAULT 'incident',
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `zone_id` int(11) DEFAULT NULL,
  `street` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `priority` enum('Low','Moderate','High','Urgent') DEFAULT 'Low',
  `status` enum('Pending','In Progress','Resolved') DEFAULT 'Pending',
  `assigned_tanod_id` int(11) DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `weather_condition` varchar(50) DEFAULT 'clear',
  `day_of_week` tinyint(4) DEFAULT NULL,
  `deletion_requested` tinyint(1) DEFAULT 0,
  `incident_date` date DEFAULT NULL,
  `incident_time` time DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `complainant_name` varchar(255) DEFAULT NULL,
  `respondent_name` varchar(255) DEFAULT NULL,
  `settlement_details` text DEFAULT NULL,
  `conversion_history` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`conversion_history`)),
  `blotter_type` varchar(50) DEFAULT NULL,
  `complainant_address` varchar(255) DEFAULT NULL,
  `respondent_address` varchar(255) DEFAULT NULL,
  `responding_unit` varchar(255) DEFAULT NULL,
  `num_victims` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `incidents`
--

LOCK TABLES `incidents` WRITE;
/*!40000 ALTER TABLE `incidents` DISABLE KEYS */;
INSERT INTO `incidents` VALUES (1,'INC-2026-001',NULL,'incident','Assault','fhghvgh',3,'fdsgdsg',13.94526866,121.43566020,'High','Pending',NULL,NULL,'clear',NULL,0,'2026-03-29','2026-03-29 05:18:55',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(2,'INC-2026-002',NULL,'incident','Assault','zczcz',3,'czc',13.94761425,121.43669260,'High','Pending',NULL,NULL,'clear',NULL,0,'2026-03-29','2026-03-29 08:10:04',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(3,'INC-2026-003',NULL,'incident','Assault','czxcXxz',3,'zXCzCXz',13.94494863,121.43463166,'High','Resolved',NULL,'2026-03-29 10:13:06','clear',NULL,0,'2026-03-29','2026-03-29 08:10:21',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(4,'INC-2026-004',NULL,'incident','Assault','nagkshdheefehfherheerbehkh',3,'',13.94373036,121.43566132,'High','Resolved',NULL,'2026-04-07 08:51:38','clear',NULL,0,'2026-03-29','2026-03-29 11:20:19',NULL,NULL,NULL,'[{\"from_type\":\"incident\",\"to_type\":\"blotter\",\"from_id\":\"INC-2026-004\",\"to_id\":\"BLT-2026-001\",\"converted_by\":3,\"converted_at\":\"2026-04-09 07:56:59\"},{\"from_type\":\"blotter\",\"to_type\":\"incident\",\"from_id\":\"BLT-2026-001\",\"to_id\":\"INC-2026-004\",\"converted_by\":2,\"converted_at\":\"2026-04-09 08:00:03\"},{\"from_type\":\"incident\",\"to_type\":\"blotter\",\"from_id\":\"INC-2026-004\",\"to_id\":\"BLT-2026-001\",\"converted_by\":2,\"converted_at\":\"2026-04-09 08:03:00\"},{\"from_type\":\"blotter\",\"to_type\":\"incident\",\"from_id\":\"BLT-2026-001\",\"to_id\":\"INC-2026-004\",\"converted_by\":2,\"converted_at\":\"2026-04-09 08:03:07\"}]',NULL,NULL,NULL,NULL,NULL),(8,'BLT-2026-001','gdsg','blotter','Flood','dfsafsa',3,'dfsfsaf',13.94831190,121.43669128,'Low','Pending',NULL,NULL,'clear',NULL,0,'2026-04-09','2026-04-09 12:55:42','sdafasf','asfdasfsa','asdfsafsafsafsaf',NULL,NULL,NULL,NULL,NULL,NULL),(9,'BLT-2026-002','dcsfsa','blotter','Flood','asdfsaf',3,'sdfsaf',13.94689579,121.43686295,'High','Pending',NULL,NULL,'clear',NULL,0,'2026-04-09','2026-04-09 13:46:26','dsfafasf','sdafasfa','sdfasddfasfsa',NULL,NULL,NULL,NULL,NULL,NULL),(10,'BLT-2026-003','dsafasfsa','blotter','Traffic','sdafasdf',3,'asdfasfda',13.94639599,121.43583298,'Medium','Pending',NULL,NULL,'clear',NULL,0,'2026-04-09','2026-04-09 13:46:47','asdfasf','asfdasf','asfasfsa',NULL,NULL,NULL,NULL,NULL,NULL),(11,'INC-2026-005','kineme','incident','Robbery','mayk',3,'fsafdas',13.94689579,121.43634796,'High','Pending',NULL,NULL,'clear',NULL,0,'2026-04-11','2026-04-11 03:59:25',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'dasfa',5),(12,'INC-2026-006','sample','incident','Theft','sample',3,'sample',13.93223447,121.60972595,'Medium','Pending',3,NULL,'clear',NULL,0,'2026-04-13','2026-04-13 03:59:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'sample',9),(13,'INC-2026-007','sample','incident','Assault','sample',3,'masalukot',13.94797870,121.43583298,'High','Pending',NULL,NULL,'clear',NULL,0,'2026-04-13','2026-04-13 05:24:37',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'sample',6);
/*!40000 ALTER TABLE `incidents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_token` (`token`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patrol_outcomes`
--

DROP TABLE IF EXISTS `patrol_outcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patrol_outcomes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patrol_id` int(11) NOT NULL,
  `outcome` enum('incident','near_miss','clear') NOT NULL DEFAULT 'clear',
  `description` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `reported_by` int(11) DEFAULT NULL,
  `approval_status` varchar(20) DEFAULT 'approved',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_patrol` (`patrol_id`),
  KEY `idx_outcome` (`outcome`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patrol_outcomes`
--

LOCK TABLES `patrol_outcomes` WRITE;
/*!40000 ALTER TABLE `patrol_outcomes` DISABLE KEYS */;
INSERT INTO `patrol_outcomes` VALUES (1,1,'clear','','',2,'approved',4,'2026-03-29 12:24:58','2026-03-28 16:02:32'),(2,2,'clear','','',2,'approved',4,'2026-03-29 12:24:55','2026-03-28 16:02:35'),(3,3,'clear','','',2,'approved',4,'2026-03-29 12:24:50','2026-03-28 16:02:39'),(4,4,'clear','','',2,'approved',4,'2026-03-29 12:24:44','2026-03-28 16:02:42'),(5,263,'clear','','',2,'approved',3,'2026-03-29 16:15:42','2026-03-29 08:15:03'),(6,264,'clear','','',2,'approved',3,'2026-04-05 20:55:16','2026-03-31 08:31:09'),(7,265,'clear','','',2,'approved',3,'2026-04-05 20:55:13','2026-03-31 08:31:17'),(8,266,'clear','','',2,'approved',3,'2026-04-05 20:53:40','2026-03-31 08:31:25'),(9,275,'clear','','',2,'approved',3,'2026-04-05 20:53:34','2026-04-05 11:26:25'),(10,271,'clear','','',4,'pending',4,'2026-04-05 19:36:33','2026-04-05 11:30:52'),(11,269,'clear','','',4,'approved',4,'2026-04-05 19:30:58','2026-04-05 11:30:58'),(12,268,'clear','','',4,'approved',4,'2026-04-05 19:31:05','2026-04-05 11:31:05'),(13,270,'clear','','',4,'approved',4,'2026-04-05 19:36:29','2026-04-05 11:31:08'),(14,372,'clear','','',3,'approved',3,'2026-04-05 20:54:08','2026-04-05 12:54:08'),(15,371,'clear','','',3,'approved',3,'2026-04-05 20:55:29','2026-04-05 12:54:12'),(16,505,'clear','','',2,'pending',NULL,NULL,'2026-04-05 13:32:41'),(19,992,'clear','','',3,'approved',3,'2026-04-08 16:21:19','2026-04-08 08:21:19'),(20,991,'clear','','',3,'approved',3,'2026-04-08 16:21:25','2026-04-08 08:21:25'),(21,1306,'clear','','',3,'approved',3,'2026-04-09 13:41:15','2026-04-09 05:41:15'),(22,1305,'clear','','',2,'pending',NULL,NULL,'2026-04-09 12:32:56'),(23,1816,'clear','','',2,'approved',3,'2026-04-11 22:34:17','2026-04-10 11:26:01'),(24,1817,'clear','','',2,'approved',3,'2026-04-10 19:27:47','2026-04-10 11:26:05'),(25,1818,'clear','','',2,'approved',3,'2026-04-10 19:27:45','2026-04-10 11:26:08'),(26,2058,'clear','','',2,'approved',3,'2026-04-11 22:34:15','2026-04-11 03:06:01'),(27,2057,'clear','','',3,'approved',3,'2026-04-11 22:34:04','2026-04-11 14:34:04'),(28,2104,'clear','','',2,'pending',NULL,NULL,'2026-04-12 03:00:45'),(29,2106,'clear','','',2,'pending',NULL,NULL,'2026-04-13 03:39:03'),(30,2107,'clear','','',2,'approved',3,'2026-04-13 13:35:26','2026-04-13 04:00:41');
/*!40000 ALTER TABLE `patrol_outcomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patrols`
--

DROP TABLE IF EXISTS `patrols`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patrols` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `zone_id` int(11) NOT NULL,
  `tanod_id` int(11) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `date` date NOT NULL,
  `auto_generated` tinyint(1) DEFAULT 0,
  `status` varchar(20) DEFAULT 'Scheduled',
  `barangay_id` int(11) DEFAULT NULL,
  `finalized` tinyint(1) DEFAULT 0,
  `risk_level` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2336 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patrols`
--

LOCK TABLES `patrols` WRITE;
/*!40000 ALTER TABLE `patrols` DISABLE KEYS */;
INSERT INTO `patrols` VALUES (1,1,1,'20:00:00','00:00:00','2026-03-28',1,'Scheduled',NULL,1,'low'),(2,2,1,'20:00:00','00:00:00','2026-03-28',1,'Scheduled',NULL,1,'low'),(3,3,1,'20:00:00','00:00:00','2026-03-28',1,'Scheduled',NULL,1,'low'),(4,4,1,'20:00:00','00:00:00','2026-03-28',1,'Scheduled',NULL,1,'low'),(263,3,3,'20:00:00','00:00:00','2026-03-29',1,'Scheduled',NULL,1,'low'),(264,1,1,'20:00:00','00:00:00','2026-03-31',1,'Scheduled',NULL,1,'low'),(265,2,4,'20:00:00','00:00:00','2026-03-31',1,'Scheduled',NULL,1,'low'),(266,3,3,'20:00:00','00:00:00','2026-03-31',1,'Scheduled',NULL,1,'low'),(268,2,3,'20:00:00','00:00:00','2026-04-01',1,'Scheduled',NULL,0,'low'),(269,1,1,'20:00:00','00:00:00','2026-04-01',1,'Scheduled',NULL,0,'low'),(270,3,4,'20:00:00','00:00:00','2026-04-01',1,'Scheduled',NULL,0,'low'),(271,3,4,'20:00:00','00:00:00','2026-04-03',1,'Scheduled',NULL,0,'low'),(272,4,1,'20:00:00','00:00:00','2026-04-04',1,'Scheduled',NULL,0,'low'),(273,2,3,'20:00:00','00:00:00','2026-04-04',1,'Scheduled',NULL,0,'low'),(274,1,4,'20:00:00','00:00:00','2026-04-04',1,'Scheduled',NULL,0,'low'),(991,3,3,'12:00:00','17:00:00','2026-04-08',1,'Scheduled',NULL,0,'low'),(992,3,4,'17:00:00','00:00:00','2026-04-08',1,'Scheduled',NULL,0,'low'),(1305,3,4,'12:00:00','17:00:00','2026-04-09',1,'Scheduled',NULL,0,'low'),(1306,3,4,'17:00:00','00:00:00','2026-04-09',1,'Scheduled',NULL,0,'low'),(1816,3,3,'12:00:00','17:00:00','2026-04-10',1,'Scheduled',1,0,'high'),(1817,3,4,'17:00:00','00:00:00','2026-04-10',1,'Scheduled',1,0,'high'),(1818,1,3,'17:00:00','00:00:00','2026-04-10',1,'Scheduled',1,0,'low'),(2057,3,4,'12:00:00','17:00:00','2026-04-11',1,'Scheduled',1,0,'high'),(2058,3,3,'17:00:00','00:00:00','2026-04-11',1,'Scheduled',1,0,'high'),(2103,3,3,'12:00:00','17:00:00','2026-04-12',1,'Scheduled',1,0,'high'),(2104,3,4,'17:00:00','00:00:00','2026-04-12',1,'Scheduled',1,0,'high'),(2105,3,3,'12:00:00','17:00:00','2026-04-13',1,'Scheduled',1,0,'high'),(2106,3,4,'17:00:00','00:00:00','2026-04-13',1,'Scheduled',1,0,'high'),(2107,1,3,'17:00:00','00:00:00','2026-04-13',1,'Scheduled',1,0,'low'),(2275,1,3,'17:00:00','00:00:00','2026-05-01',1,'Scheduled',1,0,'low'),(2276,2,4,'17:00:00','00:00:00','2026-05-01',1,'Scheduled',1,0,'low'),(2277,1,3,'17:00:00','00:00:00','2026-05-04',1,'Scheduled',1,0,'low'),(2278,2,4,'17:00:00','00:00:00','2026-05-04',1,'Scheduled',1,0,'low'),(2279,1,3,'17:00:00','00:00:00','2026-05-07',1,'Scheduled',1,0,'low'),(2280,2,4,'17:00:00','00:00:00','2026-05-07',1,'Scheduled',1,0,'low'),(2281,1,3,'17:00:00','00:00:00','2026-05-10',1,'Scheduled',1,0,'low'),(2282,2,4,'17:00:00','00:00:00','2026-05-10',1,'Scheduled',1,0,'low'),(2283,1,3,'17:00:00','00:00:00','2026-05-13',1,'Scheduled',1,0,'low'),(2284,2,4,'17:00:00','00:00:00','2026-05-13',1,'Scheduled',1,0,'low'),(2285,1,3,'17:00:00','00:00:00','2026-05-16',1,'Scheduled',1,0,'low'),(2286,2,4,'17:00:00','00:00:00','2026-05-16',1,'Scheduled',1,0,'low'),(2287,1,3,'17:00:00','00:00:00','2026-05-19',1,'Scheduled',1,0,'low'),(2288,2,4,'17:00:00','00:00:00','2026-05-19',1,'Scheduled',1,0,'low'),(2289,1,3,'17:00:00','00:00:00','2026-05-22',1,'Scheduled',1,0,'low'),(2290,2,4,'17:00:00','00:00:00','2026-05-22',1,'Scheduled',1,0,'low'),(2291,1,3,'17:00:00','00:00:00','2026-05-25',1,'Scheduled',1,0,'low'),(2292,2,4,'17:00:00','00:00:00','2026-05-25',1,'Scheduled',1,0,'low'),(2293,1,3,'17:00:00','00:00:00','2026-05-28',1,'Scheduled',1,0,'low'),(2294,2,4,'17:00:00','00:00:00','2026-05-28',1,'Scheduled',1,0,'low'),(2295,1,3,'17:00:00','00:00:00','2026-05-31',1,'Scheduled',1,0,'low'),(2296,2,4,'17:00:00','00:00:00','2026-05-31',1,'Scheduled',1,0,'low'),(2297,3,4,'12:00:00','17:00:00','2026-04-14',1,'Scheduled',1,0,'high'),(2298,3,4,'17:00:00','00:00:00','2026-04-14',1,'Scheduled',1,0,'high'),(2299,3,3,'12:00:00','17:00:00','2026-04-15',1,'Scheduled',1,0,'high'),(2300,3,4,'17:00:00','00:00:00','2026-04-15',1,'Scheduled',1,0,'high'),(2301,3,3,'12:00:00','17:00:00','2026-04-16',1,'Scheduled',1,0,'high'),(2302,3,4,'17:00:00','00:00:00','2026-04-16',1,'Scheduled',1,0,'high'),(2303,1,3,'17:00:00','00:00:00','2026-04-16',1,'Scheduled',1,0,'low'),(2304,3,4,'12:00:00','17:00:00','2026-04-17',1,'Scheduled',1,0,'high'),(2305,3,3,'17:00:00','00:00:00','2026-04-17',1,'Scheduled',1,0,'high'),(2306,3,4,'12:00:00','17:00:00','2026-04-18',1,'Scheduled',1,0,'high'),(2307,3,3,'17:00:00','00:00:00','2026-04-18',1,'Scheduled',1,0,'high'),(2308,3,4,'12:00:00','17:00:00','2026-04-19',1,'Scheduled',1,0,'high'),(2309,3,3,'17:00:00','00:00:00','2026-04-19',1,'Scheduled',1,0,'high'),(2310,1,4,'17:00:00','00:00:00','2026-04-19',1,'Scheduled',1,0,'low'),(2311,3,3,'12:00:00','17:00:00','2026-04-20',1,'Scheduled',1,0,'high'),(2312,3,4,'17:00:00','00:00:00','2026-04-20',1,'Scheduled',1,0,'high'),(2313,3,3,'12:00:00','17:00:00','2026-04-21',1,'Scheduled',1,0,'high'),(2314,3,4,'17:00:00','00:00:00','2026-04-21',1,'Scheduled',1,0,'high'),(2315,3,3,'12:00:00','17:00:00','2026-04-22',1,'Scheduled',1,0,'high'),(2316,3,4,'17:00:00','00:00:00','2026-04-22',1,'Scheduled',1,0,'high'),(2317,1,3,'17:00:00','00:00:00','2026-04-22',1,'Scheduled',1,0,'low'),(2318,3,4,'12:00:00','17:00:00','2026-04-23',1,'Scheduled',1,0,'high'),(2319,3,3,'17:00:00','00:00:00','2026-04-23',1,'Scheduled',1,0,'high'),(2320,3,4,'12:00:00','17:00:00','2026-04-24',1,'Scheduled',1,0,'high'),(2321,3,3,'17:00:00','00:00:00','2026-04-24',1,'Scheduled',1,0,'high'),(2322,3,4,'12:00:00','17:00:00','2026-04-25',1,'Scheduled',1,0,'high'),(2323,3,3,'17:00:00','00:00:00','2026-04-25',1,'Scheduled',1,0,'high'),(2324,1,4,'17:00:00','00:00:00','2026-04-25',1,'Scheduled',1,0,'low'),(2325,3,3,'12:00:00','17:00:00','2026-04-26',1,'Scheduled',1,0,'high'),(2326,3,4,'17:00:00','00:00:00','2026-04-26',1,'Scheduled',1,0,'high'),(2327,3,3,'12:00:00','17:00:00','2026-04-27',1,'Scheduled',1,0,'high'),(2328,3,4,'17:00:00','00:00:00','2026-04-27',1,'Scheduled',1,0,'high'),(2329,3,3,'12:00:00','17:00:00','2026-04-28',1,'Scheduled',1,0,'high'),(2330,3,4,'17:00:00','00:00:00','2026-04-28',1,'Scheduled',1,0,'high'),(2331,1,3,'17:00:00','00:00:00','2026-04-28',1,'Scheduled',1,0,'low'),(2332,3,4,'12:00:00','17:00:00','2026-04-29',1,'Scheduled',1,0,'high'),(2333,3,3,'17:00:00','00:00:00','2026-04-29',1,'Scheduled',1,0,'high'),(2334,3,4,'12:00:00','17:00:00','2026-04-30',1,'Scheduled',1,0,'high'),(2335,3,3,'17:00:00','00:00:00','2026-04-30',1,'Scheduled',1,0,'high');
/*!40000 ALTER TABLE `patrols` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tanods`
--

DROP TABLE IF EXISTS `tanods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tanods` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `zone_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `barangay_id` int(11) DEFAULT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tanods`
--

LOCK TABLES `tanods` WRITE;
/*!40000 ALTER TABLE `tanods` DISABLE KEYS */;
INSERT INTO `tanods` VALUES (2,'aiziel',NULL,'Active',2,'094236262452','fgdssdgsf'),(3,'mayk',NULL,'Active',1,'09071034280','Sitio Maligaya, Purok 1'),(4,'tanod3',NULL,'Active',1,'098573828752','dfsaf'),(5,'Dante Ayala',NULL,'Active',10,NULL,NULL),(6,'Rodil Gonzales',NULL,'Active',10,NULL,NULL),(7,'Romeo Ramos',NULL,'Active',10,NULL,NULL),(8,'Apolinario Laroza',NULL,'Active',10,NULL,NULL),(9,'Sulpicio Tubo',NULL,'Active',10,NULL,NULL),(10,'Jonathan Yupacina',NULL,'Active',10,NULL,NULL),(11,'Roy Sanchez',NULL,'Active',10,NULL,NULL),(12,'Antonio Samadan',NULL,'Active',10,NULL,NULL),(13,'Ramon Dequito',NULL,'Active',10,NULL,NULL),(14,'Pablito Atienza',NULL,'Active',10,NULL,NULL),(15,'Rolando Rowillo Jr.',NULL,'Active',10,NULL,NULL),(16,'Hector Bruce',NULL,'Active',10,NULL,NULL),(17,'Fernando Capina',NULL,'Active',10,NULL,NULL),(18,'Geramel Balmes',NULL,'Active',10,NULL,NULL);
/*!40000 ALTER TABLE `tanods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','barangay_admin','clerk') NOT NULL DEFAULT 'clerk',
  `barangay_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','active','rejected') NOT NULL DEFAULT 'active',
  `must_change_password` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (2,'nica','nica@gmail.com','$2y$10$6yooLofj163mPfZjNABhuegw..db8qay01ZPp1XFJ/npyNmQZPVEq','clerk',1,'2026-03-28 15:48:32','active',0),(3,'malabanbannorte','brgyadmin@gmail.com','$2y$10$c.6Go.sULlFubIgmvod0cOJXBNVN60jPohXVPOb6.T5NepC4A.oaG','barangay_admin',1,'2026-03-28 15:56:11','active',0),(4,'Super Admin','superadmin@gmail.com','$2y$10$56WAjAfZ8Ez2axRcPqdJX.IroityEILtqnji3Zmo9AEYV3dg0hx5W','super_admin',NULL,'2026-03-28 16:49:19','active',0),(5,'aiziel','aiziel@gmail.com','$2y$10$wPW9OHqVLDyuLz1m8grpqummWdALFGiMRqEoor3YGlOtQvbyhhDoS','clerk',2,'2026-03-29 04:20:11','active',0),(7,'maya','mayabobo@gmail.com','$2y$10$ZpTkd4Pr0gQ8uFPirb4LzO2hc/kuthgAwAkPBw5Nxmn3hTD9LwANG','clerk',18,'2026-03-29 09:17:43','active',0),(8,'pahinga','pahinganorte@gmail.com','$2y$10$UjSdr0aOLlUQOg5oDj4KJOOPO/zLHXltqdJvskmQsPj76Fx/zRvYe','clerk',19,'2026-03-29 09:58:58','active',0),(9,'mangilag','mangilagsur@gmail.com','$2y$10$vPu6TcPUJwsgXYPznBKACuv/QqsNgoRw0LVSpoQJb2UC2130sBhxq','clerk',10,'2026-04-07 06:35:03','active',0),(12,'nica','leni@gmail.com','$2y$10$niK17aIkEIdLpjQ9H.dGlOBxQkdUAb4FOI1TymWmHogLyyBjiDYri','barangay_admin',10,'2026-04-11 02:07:17','active',0);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zones`
--

DROP TABLE IF EXISTS `zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `zones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `direction` varchar(50) DEFAULT NULL,
  `barangay_id` int(11) DEFAULT NULL,
  `geojson` text DEFAULT NULL,
  `risk_level` varchar(20) DEFAULT NULL,
  `risk_override` varchar(20) DEFAULT NULL,
  `incident_score` int(11) DEFAULT 0,
  `weighted_score` decimal(8,2) DEFAULT 0.00,
  `risk_trend` varchar(20) DEFAULT 'stable',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zones`
--

LOCK TABLES `zones` WRITE;
/*!40000 ALTER TABLE `zones` DISABLE KEYS */;
INSERT INTO `zones` VALUES (1,'Zone South-West','South-Western',1,'{\"type\":\"Polygon\",\"coordinates\":[[[121.42894744873047,13.930230140686035],[121.43824386596685,13.930230140686035],[121.43824386596685,13.941050052642822],[121.42894744873047,13.941050052642822],[121.42894744873047,13.930230140686035]]]}','low',NULL,0,0.00,'stable'),(2,'Zone South-East','South-Eastern',1,'{\"type\":\"Polygon\",\"coordinates\":[[[121.43824386596685,13.930230140686035],[121.44754028320324,13.930230140686035],[121.44754028320324,13.941050052642822],[121.43824386596685,13.941050052642822],[121.43824386596685,13.930230140686035]]]}','low',NULL,0,0.00,'stable'),(3,'Zone North-West','North-Western',1,'{\"type\":\"Polygon\",\"coordinates\":[[[121.42894744873047,13.941050052642822],[121.43824386596685,13.941050052642822],[121.43824386596685,13.95186996459961],[121.42894744873047,13.95186996459961],[121.42894744873047,13.941050052642822]]]}','moderate',NULL,0,34.50,'decreasing'),(4,'Zone North-East','North-Eastern',1,'{\"type\":\"Polygon\",\"coordinates\":[[[121.43824386596685,13.941050052642822],[121.44754028320324,13.941050052642822],[121.44754028320324,13.95186996459961],[121.43824386596685,13.95186996459961],[121.43824386596685,13.941050052642822]]]}','low',NULL,0,0.00,'stable'),(5,'Zone South-West','South-Western',2,'{\"type\":\"Polygon\",\"coordinates\":[[[121.42429351806652,13.903779983520565],[121.43772506713879,13.903779983520565],[121.43772506713879,13.917739868164091],[121.42429351806652,13.917739868164091],[121.42429351806652,13.903779983520565]]]}','low',NULL,0,0.00,'stable'),(6,'Zone South-East','South-Eastern',2,'{\"type\":\"Polygon\",\"coordinates\":[[[121.43772506713879,13.903779983520565],[121.45115661621105,13.903779983520565],[121.45115661621105,13.917739868164091],[121.43772506713879,13.917739868164091],[121.43772506713879,13.903779983520565]]]}','low',NULL,0,0.00,'stable'),(7,'Zone North-West','North-Western',2,'{\"type\":\"Polygon\",\"coordinates\":[[[121.42429351806652,13.917739868164091],[121.43772506713879,13.917739868164091],[121.43772506713879,13.931699752807617],[121.42429351806652,13.931699752807617],[121.42429351806652,13.917739868164091]]]}','low',NULL,0,0.00,'stable'),(8,'Zone North-East','North-Eastern',2,'{\"type\":\"Polygon\",\"coordinates\":[[[121.43772506713879,13.917739868164091],[121.45115661621105,13.917739868164091],[121.45115661621105,13.931699752807617],[121.43772506713879,13.931699752807617],[121.43772506713879,13.917739868164091]]]}','low',NULL,0,0.00,'stable'),(9,'Zone South-West','South-Western',18,'{\"type\":\"Polygon\",\"coordinates\":[[[121.44563293457043,13.964170455932674],[121.46190261840826,13.964170455932674],[121.46190261840826,13.97680521011361],[121.44563293457043,13.97680521011361],[121.44563293457043,13.964170455932674]]]}','low',NULL,0,0.00,'stable'),(10,'Zone South-East','South-Eastern',18,'{\"type\":\"Polygon\",\"coordinates\":[[[121.46190261840826,13.964170455932674],[121.4781723022461,13.964170455932674],[121.4781723022461,13.97680521011361],[121.46190261840826,13.97680521011361],[121.46190261840826,13.964170455932674]]]}','low',NULL,0,0.00,'stable'),(11,'Zone North-West','North-Western',18,'{\"type\":\"Polygon\",\"coordinates\":[[[121.44563293457043,13.97680521011361],[121.46190261840826,13.97680521011361],[121.46190261840826,13.989439964294547],[121.44563293457043,13.989439964294547],[121.44563293457043,13.97680521011361]]]}','low',NULL,0,0.00,'stable'),(12,'Zone North-East','North-Eastern',18,'{\"type\":\"Polygon\",\"coordinates\":[[[121.46190261840826,13.97680521011361],[121.4781723022461,13.97680521011361],[121.4781723022461,13.989439964294547],[121.46190261840826,13.989439964294547],[121.46190261840826,13.97680521011361]]]}','low',NULL,0,0.00,'stable'),(13,'Zone South-West','South-Western',19,'{\"type\":\"Polygon\",\"coordinates\":[[[121.41114807128918,13.915390014648494],[121.41957473754888,13.915390014648494],[121.41957473754888,13.921335220336942],[121.41114807128918,13.921335220336942],[121.41114807128918,13.915390014648494]]]}','low',NULL,0,0.00,'stable'),(14,'Zone South-East','South-Eastern',19,'{\"type\":\"Polygon\",\"coordinates\":[[[121.41957473754888,13.915390014648494],[121.4280014038086,13.915390014648494],[121.4280014038086,13.921335220336942],[121.41957473754888,13.921335220336942],[121.41957473754888,13.915390014648494]]]}','low',NULL,0,0.00,'stable'),(15,'Zone North-West','North-Western',19,'{\"type\":\"Polygon\",\"coordinates\":[[[121.41114807128918,13.921335220336942],[121.41957473754888,13.921335220336942],[121.41957473754888,13.92728042602539],[121.41114807128918,13.92728042602539],[121.41114807128918,13.921335220336942]]]}','low',NULL,0,0.00,'stable'),(16,'Zone North-East','North-Eastern',19,'{\"type\":\"Polygon\",\"coordinates\":[[[121.41957473754888,13.921335220336942],[121.4280014038086,13.921335220336942],[121.4280014038086,13.92728042602539],[121.41957473754888,13.92728042602539],[121.41957473754888,13.921335220336942]]]}','low',NULL,0,0.00,'stable'),(17,'Zone South-West','South-Western',10,'{\"type\":\"Polygon\",\"coordinates\":[[[121.44283294677734,13.923150062561035],[121.45868301391602,13.923150062561035],[121.45868301391602,13.935450077056913],[121.44283294677734,13.935450077056913],[121.44283294677734,13.923150062561035]]]}','low',NULL,0,0.00,'stable'),(18,'Zone South-East','South-Eastern',10,'{\"type\":\"Polygon\",\"coordinates\":[[[121.45868301391602,13.923150062561035],[121.47453308105469,13.923150062561035],[121.47453308105469,13.935450077056913],[121.45868301391602,13.935450077056913],[121.45868301391602,13.923150062561035]]]}','low',NULL,0,0.00,'stable'),(19,'Zone North-West','North-Western',10,'{\"type\":\"Polygon\",\"coordinates\":[[[121.44283294677734,13.935450077056913],[121.45868301391602,13.935450077056913],[121.45868301391602,13.947750091552791],[121.44283294677734,13.947750091552791],[121.44283294677734,13.935450077056913]]]}','low',NULL,0,0.00,'stable'),(20,'Zone North-East','North-Eastern',10,'{\"type\":\"Polygon\",\"coordinates\":[[[121.45868301391602,13.935450077056913],[121.47453308105469,13.935450077056913],[121.47453308105469,13.947750091552791],[121.45868301391602,13.947750091552791],[121.45868301391602,13.935450077056913]]]}','low',NULL,0,0.00,'stable');
/*!40000 ALTER TABLE `zones` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-14  0:07:47
