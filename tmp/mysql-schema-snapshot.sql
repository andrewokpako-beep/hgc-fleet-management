/*M!999999\- enable the sandbox mode */ 
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action_type` varchar(80) NOT NULL,
  `entity_type` varchar(80) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`),
  KEY `idx_activity_entity` (`entity_type`,`entity_id`),
  KEY `fk_activity_user` (`user_id`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=186 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_reconciliation_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint(20) unsigned NOT NULL,
  `provider` varchar(40) NOT NULL DEFAULT 'OPENAI',
  `model_name` varchar(100) DEFAULT NULL,
  `prompt_version` varchar(40) DEFAULT NULL,
  `analysis_summary` text DEFAULT NULL,
  `recommendation` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`recommendation`)),
  `confidence` decimal(5,4) DEFAULT NULL,
  `risk_flags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`risk_flags`)),
  `response_metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response_metadata`)),
  `reviewed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ai_review_case` (`case_id`),
  CONSTRAINT `fk_ai_review_case` FOREIGN KEY (`case_id`) REFERENCES `reconciliation_cases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `head_asset_id` bigint(20) unsigned NOT NULL,
  `trailer_asset_id` bigint(20) unsigned NOT NULL,
  `attached_from` datetime NOT NULL,
  `attached_to` datetime DEFAULT NULL,
  `source_row_id` bigint(20) unsigned DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_attachment_head` (`head_asset_id`,`attached_from`),
  KEY `idx_attachment_trailer` (`trailer_asset_id`,`attached_from`),
  CONSTRAINT `fk_attachment_head` FOREIGN KEY (`head_asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_attachment_trailer` FOREIGN KEY (`trailer_asset_id`) REFERENCES `assets` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_change_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint(20) unsigned NOT NULL,
  `sync_run_id` bigint(20) unsigned DEFAULT NULL,
  `source_row_id` bigint(20) unsigned DEFAULT NULL,
  `reconciliation_case_id` bigint(20) unsigned DEFAULT NULL,
  `field_name` varchar(100) NOT NULL,
  `old_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_value`)),
  `new_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_value`)),
  `change_origin` enum('SHEET_SYNC','HUMAN_REVIEW','SYSTEM_CORRECTION','INITIAL_IMPORT') NOT NULL,
  `changed_at` datetime NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_asset_change_history` (`asset_id`,`changed_at`),
  KEY `idx_change_sync_run` (`sync_run_id`),
  KEY `fk_change_source_row` (`source_row_id`),
  KEY `fk_change_case` (`reconciliation_case_id`),
  CONSTRAINT `fk_change_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_change_case` FOREIGN KEY (`reconciliation_case_id`) REFERENCES `reconciliation_cases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_change_source_row` FOREIGN KEY (`source_row_id`) REFERENCES `spreadsheet_source_rows` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_change_sync` FOREIGN KEY (`sync_run_id`) REFERENCES `spreadsheet_sync_runs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2073 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_driver_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint(20) unsigned NOT NULL,
  `driver_id` bigint(20) unsigned NOT NULL,
  `assigned_from` datetime NOT NULL,
  `assigned_to` datetime DEFAULT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_driver_assignment_current` (`asset_id`,`assigned_to`,`assigned_from`),
  KEY `idx_driver_assignment_driver` (`driver_id`,`assigned_to`),
  KEY `fk_driver_assignment_user` (`assigned_by`),
  CONSTRAINT `fk_driver_assignment_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_driver_assignment_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`),
  CONSTRAINT `fk_driver_assignment_user` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_identifiers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint(20) unsigned NOT NULL,
  `identifier_type` varchar(50) NOT NULL,
  `raw_value` varchar(150) NOT NULL,
  `normalized_value` varchar(150) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `source_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_identifier_match` (`identifier_type`,`normalized_value`),
  KEY `idx_identifier_asset` (`asset_id`),
  CONSTRAINT `fk_identifier_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2092 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_statuses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `status_code` varchar(50) NOT NULL,
  `status_name` varchar(100) NOT NULL,
  `status_group` varchar(50) DEFAULT NULL,
  `is_operational` tinyint(1) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_asset_status_code` (`status_code`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_code` varchar(40) NOT NULL,
  `type_name` varchar(100) NOT NULL,
  `parent_type_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_asset_types_code` (`type_code`),
  KEY `fk_asset_type_parent` (`parent_type_id`),
  CONSTRAINT `fk_asset_type_parent` FOREIGN KEY (`parent_type_id`) REFERENCES `asset_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_yard_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint(20) unsigned NOT NULL,
  `yard_id` bigint(20) unsigned DEFAULT NULL,
  `valid_from` datetime NOT NULL,
  `valid_to` datetime DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `source_row_id` bigint(20) unsigned DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_yard_history_asset` (`asset_id`,`valid_from`),
  KEY `fk_yard_history_yard` (`yard_id`),
  CONSTRAINT `fk_yard_history_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_yard_history_yard` FOREIGN KEY (`yard_id`) REFERENCES `yards` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=715 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_type_id` bigint(20) unsigned NOT NULL,
  `primary_identifier` varchar(120) DEFAULT NULL,
  `make` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `manufacture_year` smallint(5) unsigned DEFAULT NULL,
  `current_yard_id` bigint(20) unsigned DEFAULT NULL,
  `current_status_id` bigint(20) unsigned DEFAULT NULL,
  `registration_status` enum('REGISTERED','UNREGISTERED','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `first_seen_at` datetime DEFAULT NULL,
  `last_seen_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_assets_type` (`asset_type_id`),
  KEY `idx_assets_yard` (`current_yard_id`),
  KEY `idx_assets_status` (`current_status_id`),
  KEY `idx_assets_primary_identifier` (`primary_identifier`),
  CONSTRAINT `fk_assets_status` FOREIGN KEY (`current_status_id`) REFERENCES `asset_statuses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_assets_type` FOREIGN KEY (`asset_type_id`) REFERENCES `asset_types` (`id`),
  CONSTRAINT `fk_assets_yard` FOREIGN KEY (`current_yard_id`) REFERENCES `yards` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2092 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_amendments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_submission_id` bigint(20) unsigned NOT NULL,
  `action` enum('UPDATE_EXPIRY','REMOVE_DOCUMENT') NOT NULL,
  `requested_expiry_date` date DEFAULT NULL,
  `request_reason` text DEFAULT NULL,
  `status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  `requested_by` bigint(20) unsigned NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `decline_reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_certificate_amendments_pending` (`status`,`requested_at`),
  KEY `idx_certificate_amendments_submission` (`certificate_submission_id`,`status`),
  KEY `fk_certificate_amendments_requester` (`requested_by`),
  KEY `fk_certificate_amendments_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_certificate_amendments_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_certificate_amendments_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_certificate_amendments_submission` FOREIGN KEY (`certificate_submission_id`) REFERENCES `certificate_submissions` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_catalog` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `catalog_code` varchar(80) NOT NULL,
  `display_name` varchar(150) NOT NULL,
  `sheet_column` varchar(80) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 100,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificate_catalog_code` (`catalog_code`),
  UNIQUE KEY `uq_certificate_catalog_sheet_column` (`sheet_column`),
  KEY `idx_certificate_catalog_active` (`is_active`,`sort_order`,`display_name`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_catalog_change_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_catalog_id` bigint(20) unsigned NOT NULL,
  `action` enum('DISABLE','ENABLE','ARCHIVE') NOT NULL DEFAULT 'ARCHIVE',
  `status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  `requested_by` bigint(20) unsigned NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `decline_reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_certificate_catalog_change_pending` (`status`,`requested_at`),
  KEY `idx_certificate_catalog_change_target` (`certificate_catalog_id`,`status`),
  KEY `fk_certificate_catalog_change_requester` (`requested_by`),
  KEY `fk_certificate_catalog_change_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_certificate_catalog_change_catalog` FOREIGN KEY (`certificate_catalog_id`) REFERENCES `certificate_catalog` (`id`),
  CONSTRAINT `fk_certificate_catalog_change_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_certificate_catalog_change_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_submission_id` bigint(20) unsigned NOT NULL,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `event_type` enum('SUBMITTED','APPROVED','DECLINED','SUPERSEDED','DOCUMENT_VIEWED','EXPIRY_CHANGE_REQUESTED','EXPIRY_UPDATED','DOCUMENT_REMOVAL_REQUESTED','DOCUMENT_REMOVAL_APPROVED','DOCUMENT_REMOVED','CHANGE_DECLINED','LEGACY_IMPORTED','SUBMISSION_RECALLED') NOT NULL,
  `previous_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `details_json` longtext DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_certificate_event` (`certificate_submission_id`,`created_at`),
  KEY `idx_certificate_actor` (`actor_user_id`,`created_at`),
  CONSTRAINT `fk_certificate_event_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_event_submission` FOREIGN KEY (`certificate_submission_id`) REFERENCES `certificate_submissions` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2129 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_sheet_register_values` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `spreadsheet_id` varchar(100) NOT NULL,
  `sheet_name` varchar(50) NOT NULL,
  `source_row_number` int(10) unsigned NOT NULL,
  `asset_scope` enum('HORSE','TANKER') NOT NULL,
  `asset_id` bigint(20) unsigned DEFAULT NULL,
  `asset_match_status` enum('MATCHED','UNMATCHED','AMBIGUOUS') NOT NULL,
  `registration_snapshot` varchar(150) NOT NULL,
  `certificate_column` varchar(80) NOT NULL,
  `certificate_catalog_id` bigint(20) unsigned DEFAULT NULL,
  `source_value` varchar(255) NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `value_status` enum('DATE','NIL','INVALID') NOT NULL,
  `review_status` enum('UNVERIFIED','APPROVED','REJECTED') NOT NULL DEFAULT 'UNVERIFIED',
  `review_source` enum('USER_REQUEST','FLEETDESK_REVIEW') DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` varchar(500) DEFAULT NULL,
  `origin` enum('SHEET_IMPORT','FLEETDESK_APPROVED') NOT NULL DEFAULT 'SHEET_IMPORT',
  `source_submission_id` bigint(20) unsigned DEFAULT NULL,
  `imported_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificate_register_cell` (`spreadsheet_id`,`sheet_name`,`source_row_number`,`certificate_column`),
  KEY `idx_certificate_register_asset` (`asset_scope`,`registration_snapshot`),
  KEY `idx_certificate_register_expiry` (`value_status`,`expiry_date`),
  KEY `fk_certificate_register_asset` (`asset_id`),
  KEY `fk_certificate_register_submission` (`source_submission_id`),
  KEY `idx_certificate_sheet_legacy_review` (`review_status`,`value_status`,`asset_match_status`),
  KEY `idx_certificate_sheet_legacy_catalog` (`certificate_catalog_id`),
  KEY `fk_certificate_sheet_legacy_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_certificate_register_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_register_submission` FOREIGN KEY (`source_submission_id`) REFERENCES `certificate_submissions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_sheet_legacy_catalog` FOREIGN KEY (`certificate_catalog_id`) REFERENCES `certificate_catalog` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_sheet_legacy_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4798 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_sheet_sync_queue` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_submission_id` bigint(20) unsigned NOT NULL,
  `status` enum('PENDING','SYNCED') NOT NULL DEFAULT 'PENDING',
  `attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `last_error` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `synced_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificate_sheet_sync_submission` (`certificate_submission_id`),
  KEY `idx_certificate_sheet_sync_pending` (`status`,`created_at`),
  CONSTRAINT `fk_certificate_sheet_sync_submission` FOREIGN KEY (`certificate_submission_id`) REFERENCES `certificate_submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_type_id` bigint(20) unsigned NOT NULL,
  `certificate_catalog_id` bigint(20) unsigned DEFAULT NULL,
  `record_source` enum('WORKFLOW','LEGACY_SHEET') NOT NULL DEFAULT 'WORKFLOW',
  `source_legacy_value_id` bigint(20) unsigned DEFAULT NULL,
  `certificate_name` varchar(150) DEFAULT NULL,
  `sheet_certificate_column` varchar(80) DEFAULT NULL,
  `asset_id` bigint(20) unsigned DEFAULT NULL,
  `asset_scope` enum('HORSE','TANKER','FLATBED','FLEET') NOT NULL,
  `registration_snapshot` varchar(150) NOT NULL DEFAULT '',
  `driver_name_snapshot` varchar(150) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date NOT NULL,
  `document_storage_name` varchar(100) DEFAULT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `file_sha256` char(64) DEFAULT NULL,
  `status` enum('PENDING','APPROVED','DECLINED','SUPERSEDED','WITHDRAWN') NOT NULL,
  `submitted_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `decline_reason` text DEFAULT NULL,
  `replaces_submission_id` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificate_submission_legacy_source` (`source_legacy_value_id`),
  KEY `idx_certificate_approval` (`status`,`submitted_at`),
  KEY `idx_certificate_asset_current` (`asset_id`,`certificate_type_id`,`status`,`expiry_date`),
  KEY `idx_certificate_expiry` (`status`,`expiry_date`),
  KEY `idx_certificate_scope` (`asset_scope`,`certificate_type_id`,`status`),
  KEY `fk_certificate_type` (`certificate_type_id`),
  KEY `fk_certificate_submitter` (`submitted_by`),
  KEY `fk_certificate_reviewer` (`reviewed_by`),
  KEY `fk_certificate_replaces` (`replaces_submission_id`),
  KEY `idx_certificate_catalog` (`certificate_catalog_id`),
  CONSTRAINT `fk_certificate_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_certificate_replaces` FOREIGN KEY (`replaces_submission_id`) REFERENCES `certificate_submissions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_submission_catalog` FOREIGN KEY (`certificate_catalog_id`) REFERENCES `certificate_catalog` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_submission_legacy_value` FOREIGN KEY (`source_legacy_value_id`) REFERENCES `certificate_sheet_register_values` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificate_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_certificate_type` FOREIGN KEY (`certificate_type_id`) REFERENCES `certificate_types` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2097 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_code` varchar(40) NOT NULL,
  `asset_scope` enum('HORSE','TANKER','FLATBED','FLEET') NOT NULL,
  `display_name` varchar(150) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificate_type_code` (`type_code`),
  KEY `idx_certificate_scope` (`asset_scope`,`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `combination_readiness_approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `horse_asset_id` bigint(20) unsigned NOT NULL,
  `trailer_asset_id` bigint(20) unsigned NOT NULL,
  `attachment_id` bigint(20) unsigned NOT NULL,
  `driver_assignment_id` bigint(20) unsigned NOT NULL,
  `driver_id` bigint(20) unsigned NOT NULL,
  `horse_inspection_id` bigint(20) unsigned NOT NULL,
  `trailer_inspection_id` bigint(20) unsigned DEFAULT NULL,
  `driver_fitness_check_id` bigint(20) unsigned NOT NULL,
  `status` enum('PENDING','APPROVED','DECLINED','SUPERSEDED') NOT NULL DEFAULT 'PENDING',
  `request_reason` varchar(500) DEFAULT NULL,
  `decision_reason` varchar(500) DEFAULT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_readiness_status` (`status`,`requested_at`),
  KEY `idx_readiness_combo` (`horse_asset_id`,`trailer_asset_id`,`driver_id`,`status`),
  KEY `fk_readiness_trailer` (`trailer_asset_id`),
  KEY `fk_readiness_driver` (`driver_id`),
  KEY `fk_readiness_attachment` (`attachment_id`),
  KEY `fk_readiness_assignment` (`driver_assignment_id`),
  KEY `fk_readiness_horse_check` (`horse_inspection_id`),
  KEY `fk_readiness_trailer_check` (`trailer_inspection_id`),
  KEY `fk_readiness_fitness` (`driver_fitness_check_id`),
  KEY `fk_readiness_requester` (`requested_by`),
  KEY `fk_readiness_decider` (`decided_by`),
  CONSTRAINT `fk_readiness_assignment` FOREIGN KEY (`driver_assignment_id`) REFERENCES `asset_driver_assignments` (`id`),
  CONSTRAINT `fk_readiness_attachment` FOREIGN KEY (`attachment_id`) REFERENCES `asset_attachments` (`id`),
  CONSTRAINT `fk_readiness_decider` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_readiness_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`),
  CONSTRAINT `fk_readiness_fitness` FOREIGN KEY (`driver_fitness_check_id`) REFERENCES `driver_fitness_checks` (`id`),
  CONSTRAINT `fk_readiness_horse` FOREIGN KEY (`horse_asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_readiness_horse_check` FOREIGN KEY (`horse_inspection_id`) REFERENCES `vehicle_inspections` (`id`),
  CONSTRAINT `fk_readiness_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_readiness_trailer` FOREIGN KEY (`trailer_asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_readiness_trailer_check` FOREIGN KEY (`trailer_inspection_id`) REFERENCES `vehicle_inspections` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `driver_fitness_checks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `trip_id` bigint(20) unsigned DEFAULT NULL,
  `driver_id` bigint(20) unsigned NOT NULL,
  `checked_by` bigint(20) unsigned NOT NULL,
  `checked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `licence_checked` tinyint(1) NOT NULL DEFAULT 0,
  `licence_expiry` date DEFAULT NULL,
  `rested` tinyint(1) NOT NULL DEFAULT 0,
  `fit_to_drive` tinyint(1) NOT NULL DEFAULT 0,
  `result` enum('PASS','FAIL') NOT NULL,
  `notes` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_driver_fitness_driver` (`driver_id`,`checked_at`),
  KEY `idx_driver_fitness_trip` (`trip_id`),
  KEY `fk_driver_fitness_user` (`checked_by`),
  CONSTRAINT `fk_driver_fitness_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`),
  CONSTRAINT `fk_driver_fitness_trip` FOREIGN KEY (`trip_id`) REFERENCES `fleet_trips` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_driver_fitness_user` FOREIGN KEY (`checked_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `drivers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_driver_active` (`is_active`,`full_name`),
  KEY `fk_drivers_created_by` (`created_by`),
  CONSTRAINT `fk_drivers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `field_source_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(50) NOT NULL,
  `field_name` varchar(100) NOT NULL,
  `source_id` bigint(20) unsigned NOT NULL,
  `sheet_id` bigint(20) unsigned DEFAULT NULL,
  `priority_order` smallint(5) unsigned NOT NULL DEFAULT 100,
  `rule_mode` enum('AUTHORITATIVE','SUPPLEMENTAL','OBSERVATION_ONLY') NOT NULL DEFAULT 'SUPPLEMENTAL',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_field_rule_lookup` (`entity_type`,`field_name`,`is_active`),
  KEY `fk_field_rule_source` (`source_id`),
  KEY `fk_field_rule_sheet` (`sheet_id`),
  CONSTRAINT `fk_field_rule_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `spreadsheet_sheets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_field_rule_source` FOREIGN KEY (`source_id`) REFERENCES `spreadsheet_sources` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fleet_business_profile` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `business_name` varchar(180) NOT NULL DEFAULT '',
  `business_address` varchar(500) DEFAULT NULL,
  `business_phone` varchar(80) DEFAULT NULL,
  `business_email` varchar(180) DEFAULT NULL,
  `tax_id` varchar(80) DEFAULT NULL,
  `payment_details` varchar(500) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_fleet_business_profile_singleton` CHECK (`id` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fleet_trips` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `trip_number` varchar(40) NOT NULL,
  `invoice_number` varchar(40) DEFAULT NULL,
  `status` enum('PENDING','APPROVED','DECLINED','IN_PROGRESS','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `horse_asset_id` bigint(20) unsigned NOT NULL,
  `trailer_asset_id` bigint(20) unsigned DEFAULT NULL,
  `driver_id` bigint(20) unsigned NOT NULL,
  `customer_name` varchar(180) NOT NULL,
  `customer_address` varchar(500) DEFAULT NULL,
  `customer_tax_id` varchar(80) DEFAULT NULL,
  `pickup_location` varchar(180) NOT NULL,
  `destination` varchar(180) NOT NULL,
  `cargo_description` varchar(500) NOT NULL,
  `cargo_quantity` decimal(12,3) DEFAULT NULL,
  `cargo_unit` varchar(30) DEFAULT NULL,
  `scheduled_departure` datetime NOT NULL,
  `expected_return` datetime DEFAULT NULL,
  `odometer_start` bigint(20) unsigned DEFAULT NULL,
  `odometer_end` bigint(20) unsigned DEFAULT NULL,
  `service_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `tax_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `payment_terms` varchar(255) DEFAULT NULL,
  `request_reason` varchar(500) DEFAULT NULL,
  `decision_reason` varchar(500) DEFAULT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `dispatched_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fleet_trip_number` (`trip_number`),
  UNIQUE KEY `uq_fleet_trip_invoice` (`invoice_number`),
  KEY `idx_fleet_trip_status` (`status`,`scheduled_departure`),
  KEY `idx_fleet_trip_assets` (`horse_asset_id`,`trailer_asset_id`),
  KEY `fk_fleet_trip_trailer` (`trailer_asset_id`),
  KEY `fk_fleet_trip_driver` (`driver_id`),
  KEY `fk_fleet_trip_requester` (`requested_by`),
  KEY `fk_fleet_trip_decider` (`decided_by`),
  KEY `idx_fleet_trip_dispatch` (`status`,`dispatched_at`),
  CONSTRAINT `fk_fleet_trip_decider` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_fleet_trip_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`),
  CONSTRAINT `fk_fleet_trip_horse` FOREIGN KEY (`horse_asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_fleet_trip_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_fleet_trip_trailer` FOREIGN KEY (`trailer_asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `chk_fleet_trip_tax` CHECK (`tax_percent` >= 0 and `tax_percent` <= 100),
  CONSTRAINT `chk_fleet_trip_amount` CHECK (`service_amount` >= 0),
  CONSTRAINT `chk_fleet_trip_quantity` CHECK (`cargo_quantity` is null or `cargo_quantity` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `geofences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `geofence_name` varchar(150) NOT NULL,
  `normalized_name` varchar(150) NOT NULL,
  `yard_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_geofence_normalized` (`normalized_name`),
  KEY `fk_geofence_yard` (`yard_id`),
  CONSTRAINT `fk_geofence_yard` FOREIGN KEY (`yard_id`) REFERENCES `yards` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_checklist_change_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint(20) unsigned DEFAULT NULL,
  `item_key` varchar(64) NOT NULL,
  `request_action` enum('ADD','DISABLE') NOT NULL,
  `proposed_label` varchar(120) NOT NULL,
  `applies_to` enum('ALL','HORSE','TRAILER') NOT NULL DEFAULT 'ALL',
  `is_critical` tinyint(1) NOT NULL DEFAULT 0,
  `request_status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  `requested_by` bigint(20) unsigned NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decision_note` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_maintenance_checklist_request_status` (`request_status`,`requested_at`),
  KEY `idx_maintenance_checklist_request_item` (`item_id`,`request_status`),
  KEY `fk_maintenance_checklist_requester` (`requested_by`),
  KEY `fk_maintenance_checklist_decider` (`decided_by`),
  CONSTRAINT `fk_maintenance_checklist_decider` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_maintenance_checklist_request_item` FOREIGN KEY (`item_id`) REFERENCES `maintenance_checklist_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_maintenance_checklist_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_checklist_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `item_key` varchar(64) NOT NULL,
  `label` varchar(120) NOT NULL,
  `applies_to` enum('ALL','HORSE','TRAILER') NOT NULL DEFAULT 'ALL',
  `is_critical` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 100,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_maintenance_checklist_key` (`item_key`),
  KEY `idx_maintenance_checklist_active` (`is_active`,`sort_order`),
  KEY `fk_maintenance_checklist_creator` (`created_by`),
  CONSTRAINT `fk_maintenance_checklist_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint(20) unsigned NOT NULL,
  `inspection_id` bigint(20) unsigned DEFAULT NULL,
  `reported_by` bigint(20) unsigned NOT NULL,
  `reported_at` datetime NOT NULL DEFAULT current_timestamp(),
  `defect_summary` varchar(1000) NOT NULL,
  `severity` enum('LOW','MEDIUM','HIGH','CRITICAL') NOT NULL DEFAULT 'MEDIUM',
  `corrective_action` varchar(1000) DEFAULT NULL,
  `resolved_by` bigint(20) unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `cost` decimal(14,2) DEFAULT NULL,
  `currency` char(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_maintenance_log_asset` (`asset_id`,`reported_at`),
  KEY `fk_maintenance_log_inspection` (`inspection_id`),
  KEY `fk_maintenance_log_reporter` (`reported_by`),
  KEY `fk_maintenance_log_resolver` (`resolved_by`),
  CONSTRAINT `fk_maintenance_log_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_maintenance_log_inspection` FOREIGN KEY (`inspection_id`) REFERENCES `vehicle_inspections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_maintenance_log_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_maintenance_log_resolver` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_work_order_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `work_order_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `details` text NOT NULL,
  `old_status` varchar(24) DEFAULT NULL,
  `new_status` varchar(24) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_work_order_events` (`work_order_id`,`created_at`),
  KEY `fk_work_order_event_actor` (`actor_id`),
  CONSTRAINT `fk_work_order_event_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_work_order_event_order` FOREIGN KEY (`work_order_id`) REFERENCES `maintenance_work_orders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_work_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `work_order_number` varchar(40) NOT NULL,
  `asset_id` bigint(20) unsigned NOT NULL,
  `reported_by` bigint(20) unsigned NOT NULL,
  `reported_at` datetime NOT NULL DEFAULT current_timestamp(),
  `issue_summary` varchar(500) NOT NULL,
  `issue_details` text NOT NULL,
  `priority` enum('LOW','NORMAL','HIGH','URGENT') NOT NULL DEFAULT 'NORMAL',
  `target_completion_date` date NOT NULL,
  `status` enum('OPEN','IN_PROGRESS','REPAIR_COMPLETE','CLOSED','CANCELLED') NOT NULL DEFAULT 'OPEN',
  `repair_completed_at` datetime DEFAULT NULL,
  `repair_notes` text DEFAULT NULL,
  `closed_by` bigint(20) unsigned DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `final_inspection_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_maintenance_work_order_number` (`work_order_number`),
  KEY `idx_maintenance_work_asset_status` (`asset_id`,`status`),
  KEY `idx_maintenance_work_due` (`status`,`target_completion_date`),
  KEY `fk_maintenance_work_reporter` (`reported_by`),
  KEY `fk_maintenance_work_closer` (`closed_by`),
  KEY `fk_maintenance_work_final_inspection` (`final_inspection_id`),
  CONSTRAINT `fk_maintenance_work_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_maintenance_work_closer` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_maintenance_work_final_inspection` FOREIGN KEY (`final_inspection_id`) REFERENCES `vehicle_inspections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_maintenance_work_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `operation_change_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_number` varchar(40) NOT NULL,
  `asset_id` bigint(20) unsigned DEFAULT NULL,
  `action_type` varchar(40) NOT NULL,
  `payload_json` longtext NOT NULL CHECK (json_valid(`payload_json`)),
  `previous_json` longtext NOT NULL CHECK (json_valid(`previous_json`)),
  `request_reason` varchar(500) DEFAULT NULL,
  `request_status` enum('PENDING','APPROVED','DECLINED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `requested_by` bigint(20) unsigned NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decision_reason` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_operation_request_number` (`request_number`),
  KEY `idx_operation_request_status` (`request_status`,`requested_at`),
  KEY `idx_operation_request_asset` (`asset_id`,`requested_at`),
  KEY `fk_operation_requester` (`requested_by`),
  KEY `fk_operation_decider` (`decided_by`),
  CONSTRAINT `fk_operation_decider` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_operation_request_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_operation_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reconciliation_cases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_number` varchar(40) NOT NULL,
  `asset_id` bigint(20) unsigned DEFAULT NULL,
  `sync_run_id` bigint(20) unsigned NOT NULL,
  `case_type` enum('FIELD_CONFLICT','POSSIBLE_DUPLICATE','IDENTITY_AMBIGUITY','SUSPICIOUS_CHANGE','RELATIONSHIP_CONFLICT','MISSING_DATA','OTHER') NOT NULL,
  `severity` enum('LOW','MEDIUM','HIGH','CRITICAL') NOT NULL DEFAULT 'MEDIUM',
  `case_status` enum('OPEN','IN_REVIEW','APPROVED','REJECTED','RESOLVED','DISMISSED') NOT NULL DEFAULT 'OPEN',
  `field_name` varchar(100) DEFAULT NULL,
  `description` text NOT NULL,
  `detected_at` datetime NOT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reconciliation_case_number` (`case_number`),
  KEY `idx_case_status_severity` (`case_status`,`severity`),
  KEY `idx_case_asset` (`asset_id`),
  KEY `fk_case_sync_run` (`sync_run_id`),
  CONSTRAINT `fk_case_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_case_sync_run` FOREIGN KEY (`sync_run_id`) REFERENCES `spreadsheet_sync_runs` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3332 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reconciliation_decisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint(20) unsigned NOT NULL,
  `decision` enum('USE_SOURCE_VALUE','KEEP_CURRENT_VALUE','SET_MANUAL_VALUE','MERGE_RECORDS','KEEP_SEPARATE','REJECT_CHANGE','NEEDS_INVESTIGATION') NOT NULL,
  `selected_source_row_id` bigint(20) unsigned DEFAULT NULL,
  `selected_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`selected_value`)),
  `decision_reason` text DEFAULT NULL,
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_decision_case` (`case_id`),
  KEY `fk_decision_source_row` (`selected_source_row_id`),
  CONSTRAINT `fk_decision_case` FOREIGN KEY (`case_id`) REFERENCES `reconciliation_cases` (`id`),
  CONSTRAINT `fk_decision_source_row` FOREIGN KEY (`selected_source_row_id`) REFERENCES `spreadsheet_source_rows` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reconciliation_evidence` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint(20) unsigned NOT NULL,
  `source_row_id` bigint(20) unsigned DEFAULT NULL,
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `sheet_id` bigint(20) unsigned DEFAULT NULL,
  `field_name` varchar(100) DEFAULT NULL,
  `observed_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`observed_value`)),
  `normalized_value` varchar(500) DEFAULT NULL,
  `source_priority` smallint(5) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_evidence_case` (`case_id`),
  KEY `fk_evidence_row` (`source_row_id`),
  KEY `fk_evidence_source` (`source_id`),
  KEY `fk_evidence_sheet` (`sheet_id`),
  CONSTRAINT `fk_evidence_case` FOREIGN KEY (`case_id`) REFERENCES `reconciliation_cases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_evidence_row` FOREIGN KEY (`source_row_id`) REFERENCES `spreadsheet_source_rows` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_evidence_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `spreadsheet_sheets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_evidence_source` FOREIGN KEY (`source_id`) REFERENCES `spreadsheet_sources` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2991 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_name` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `permissions_json` longtext DEFAULT NULL,
  `menu_order_json` longtext DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`role_name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `spreadsheet_sheets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_id` bigint(20) unsigned NOT NULL,
  `sheet_gid` varchar(40) NOT NULL,
  `sheet_name` varchar(150) NOT NULL,
  `data_role` varchar(80) DEFAULT NULL,
  `header_row_number` int(10) unsigned NOT NULL DEFAULT 1,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `mapping_config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`mapping_config`)),
  `last_schema_hash` char(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_source_sheet_gid` (`source_id`,`sheet_gid`),
  CONSTRAINT `fk_sheet_source` FOREIGN KEY (`source_id`) REFERENCES `spreadsheet_sources` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=541 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `spreadsheet_source_change_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_id` bigint(20) unsigned NOT NULL,
  `sheet_id` bigint(20) unsigned NOT NULL,
  `previous_sync_run_id` bigint(20) unsigned DEFAULT NULL,
  `sync_run_id` bigint(20) unsigned NOT NULL,
  `change_type` enum('ROW_ADDED','ROW_UPDATED','ROW_DELETED') NOT NULL,
  `previous_source_row_number` int(10) unsigned DEFAULT NULL,
  `source_row_number` int(10) unsigned DEFAULT NULL,
  `previous_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (`previous_data` is null or json_valid(`previous_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (`new_data` is null or json_valid(`new_data`)),
  `detected_at` datetime NOT NULL,
  `decision_status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  `prompted_at` datetime DEFAULT NULL,
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decision_note` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_source_change_time` (`detected_at`),
  KEY `idx_source_change_run` (`sync_run_id`,`change_type`),
  KEY `idx_source_change_sheet` (`sheet_id`,`detected_at`),
  KEY `fk_source_change_source` (`source_id`),
  KEY `fk_source_change_previous_run` (`previous_sync_run_id`),
  KEY `idx_source_change_pending_decision` (`decision_status`,`change_type`,`detected_at`),
  CONSTRAINT `fk_source_change_previous_run` FOREIGN KEY (`previous_sync_run_id`) REFERENCES `spreadsheet_sync_runs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_source_change_run` FOREIGN KEY (`sync_run_id`) REFERENCES `spreadsheet_sync_runs` (`id`),
  CONSTRAINT `fk_source_change_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `spreadsheet_sheets` (`id`),
  CONSTRAINT `fk_source_change_source` FOREIGN KEY (`source_id`) REFERENCES `spreadsheet_sources` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1252 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `spreadsheet_source_row_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sync_run_id` bigint(20) unsigned NOT NULL,
  `sheet_id` bigint(20) unsigned NOT NULL,
  `source_row_key` varchar(190) NOT NULL,
  `source_row_number` int(10) unsigned NOT NULL,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`raw_data`)),
  `row_hash` char(64) NOT NULL,
  `captured_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_source_row_version` (`sync_run_id`,`sheet_id`,`source_row_key`),
  KEY `idx_row_version_sheet_row` (`sheet_id`,`source_row_number`),
  KEY `idx_row_version_hash` (`row_hash`),
  CONSTRAINT `fk_row_version_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `spreadsheet_sheets` (`id`),
  CONSTRAINT `fk_row_version_sync_run` FOREIGN KEY (`sync_run_id`) REFERENCES `spreadsheet_sync_runs` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28408 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `spreadsheet_source_rows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sync_run_id` bigint(20) unsigned NOT NULL,
  `sheet_id` bigint(20) unsigned NOT NULL,
  `source_row_key` varchar(190) NOT NULL,
  `source_row_number` int(10) unsigned DEFAULT NULL,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`raw_data`)),
  `normalized_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`normalized_data`)),
  `row_hash` char(64) DEFAULT NULL,
  `linked_asset_id` bigint(20) unsigned DEFAULT NULL,
  `row_state` enum('NEW','UNCHANGED','CHANGED','INVALID','MISSING','AMBIGUOUS') NOT NULL DEFAULT 'NEW',
  `first_seen_at` datetime NOT NULL,
  `last_seen_at` datetime NOT NULL,
  `is_present` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sheet_source_row` (`sheet_id`,`source_row_key`),
  KEY `idx_source_row_asset` (`linked_asset_id`),
  KEY `idx_source_row_run` (`sync_run_id`),
  CONSTRAINT `fk_source_row_asset` FOREIGN KEY (`linked_asset_id`) REFERENCES `assets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_source_row_run` FOREIGN KEY (`sync_run_id`) REFERENCES `spreadsheet_sync_runs` (`id`),
  CONSTRAINT `fk_source_row_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `spreadsheet_sheets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `spreadsheet_sources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_code` varchar(50) NOT NULL,
  `source_name` varchar(150) NOT NULL,
  `spreadsheet_id` varchar(150) NOT NULL,
  `spreadsheet_url` varchar(500) DEFAULT NULL,
  `access_mode` enum('READ_ONLY') NOT NULL DEFAULT 'READ_ONLY',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_source_code` (`source_code`),
  KEY `idx_spreadsheet_id` (`spreadsheet_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `spreadsheet_sync_runs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_id` bigint(20) unsigned NOT NULL,
  `started_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `run_status` enum('RUNNING','SUCCESS','PARTIAL','FAILED','CANCELLED') NOT NULL DEFAULT 'RUNNING',
  `rows_read` int(10) unsigned NOT NULL DEFAULT 0,
  `rows_valid` int(10) unsigned NOT NULL DEFAULT 0,
  `rows_rejected` int(10) unsigned NOT NULL DEFAULT 0,
  `changes_applied` int(10) unsigned NOT NULL DEFAULT 0,
  `conflicts_created` int(10) unsigned NOT NULL DEFAULT 0,
  `error_summary` text DEFAULT NULL,
  `triggered_by` varchar(100) DEFAULT NULL,
  `snapshot_hash` char(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sync_source_date` (`source_id`,`started_at`),
  CONSTRAINT `fk_sync_run_source` FOREIGN KEY (`source_id`) REFERENCES `spreadsheet_sources` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=68 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sync_errors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sync_run_id` bigint(20) unsigned NOT NULL,
  `sheet_id` bigint(20) unsigned DEFAULT NULL,
  `source_row_number` int(10) unsigned DEFAULT NULL,
  `error_code` varchar(80) DEFAULT NULL,
  `error_message` text NOT NULL,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_data`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sync_error_run` (`sync_run_id`),
  KEY `fk_sync_error_sheet` (`sheet_id`),
  CONSTRAINT `fk_sync_error_run` FOREIGN KEY (`sync_run_id`) REFERENCES `spreadsheet_sync_runs` (`id`),
  CONSTRAINT `fk_sync_error_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `spreadsheet_sheets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(120) NOT NULL,
  `setting_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tracking_objects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint(20) unsigned DEFAULT NULL,
  `tracking_object_code` varchar(120) NOT NULL,
  `source_id` bigint(20) unsigned NOT NULL,
  `first_seen_at` datetime DEFAULT NULL,
  `last_seen_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tracking_object_source` (`source_id`,`tracking_object_code`),
  KEY `idx_tracking_object_asset` (`asset_id`),
  CONSTRAINT `fk_tracking_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tracking_source` FOREIGN KEY (`source_id`) REFERENCES `spreadsheet_sources` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tracking_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tracking_object_id` bigint(20) unsigned NOT NULL,
  `source_row_id` bigint(20) unsigned DEFAULT NULL,
  `status_text` varchar(255) DEFAULT NULL,
  `status_code` varchar(60) DEFAULT NULL,
  `geofence_id` bigint(20) unsigned DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `observed_at` datetime DEFAULT NULL,
  `imported_at` datetime NOT NULL,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_data`)),
  PRIMARY KEY (`id`),
  KEY `idx_tracking_snapshot_time` (`tracking_object_id`,`observed_at`),
  KEY `idx_tracking_snapshot_geofence` (`geofence_id`),
  KEY `fk_snapshot_source_row` (`source_row_id`),
  CONSTRAINT `fk_snapshot_geofence` FOREIGN KEY (`geofence_id`) REFERENCES `geofences` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_snapshot_object` FOREIGN KEY (`tracking_object_id`) REFERENCES `tracking_objects` (`id`),
  CONSTRAINT `fk_snapshot_source_row` FOREIGN KEY (`source_row_id`) REFERENCES `spreadsheet_source_rows` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_roles` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `fk_user_role_role` (`role_id`),
  CONSTRAINT `fk_user_role_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_role_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(80) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `google_sub` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `controller_otp_secret_enc` mediumtext DEFAULT NULL,
  `controller_otp_enabled_at` datetime DEFAULT NULL,
  `controller_otp_last_counter` bigint(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_google_sub` (`google_sub`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicle_inspections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `trip_id` bigint(20) unsigned DEFAULT NULL,
  `work_order_id` bigint(20) unsigned DEFAULT NULL,
  `asset_id` bigint(20) unsigned NOT NULL,
  `checked_by` bigint(20) unsigned NOT NULL,
  `checked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `odometer` bigint(20) unsigned DEFAULT NULL,
  `result` enum('PASS','DEFECT','OUT_OF_SERVICE') NOT NULL,
  `checklist_json` longtext NOT NULL CHECK (json_valid(`checklist_json`)),
  `critical_defects` smallint(5) unsigned NOT NULL DEFAULT 0,
  `notes` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vehicle_inspection_asset` (`asset_id`,`checked_at`),
  KEY `idx_vehicle_inspection_trip` (`trip_id`),
  KEY `fk_vehicle_inspection_user` (`checked_by`),
  KEY `idx_vehicle_inspection_work_order` (`work_order_id`),
  CONSTRAINT `fk_vehicle_inspection_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fk_vehicle_inspection_trip` FOREIGN KEY (`trip_id`) REFERENCES `fleet_trips` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vehicle_inspection_user` FOREIGN KEY (`checked_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_vehicle_inspection_work_order` FOREIGN KEY (`work_order_id`) REFERENCES `maintenance_work_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `yard_code` varchar(40) NOT NULL,
  `yard_name` varchar(120) NOT NULL,
  `location_description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_yards_code` (`yard_code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
