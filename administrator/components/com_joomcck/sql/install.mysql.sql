CREATE TABLE IF NOT EXISTS `#__joomcck_apps` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL DEFAULT '',
  `alias` varchar(191) NOT NULL DEFAULT '',
  `package` varchar(64) NOT NULL DEFAULT '',
  `description` mediumtext,
  `state` tinyint NOT NULL DEFAULT 1,
  `access` int unsigned NOT NULL DEFAULT 1,
  `ordering` int NOT NULL DEFAULT 0,
  `params` mediumtext,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NOT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_apps_alias` (`alias`),
  KEY `idx_joomcck_apps_state` (`state`, `ordering`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_types` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `alias` varchar(191) NOT NULL DEFAULT '',
  `description` mediumtext,
  `state` tinyint NOT NULL DEFAULT 1,
  `params` mediumtext,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NOT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_types_alias` (`alias`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_app_types` (
  `app_id` int unsigned NOT NULL,
  `type_id` int unsigned NOT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`app_id`, `type_id`),
  KEY `idx_joomcck_app_types_type` (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_fields` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type_id` int unsigned NOT NULL,
  `name` varchar(64) NOT NULL,
  `label` varchar(255) NOT NULL DEFAULT '',
  `description` text,
  `field_type` varchar(64) NOT NULL,
  `state` tinyint NOT NULL DEFAULT 1,
  `ordering` int NOT NULL DEFAULT 0,
  `required` tinyint NOT NULL DEFAULT 0,
  `show_list` tinyint NOT NULL DEFAULT 1,
  `show_record` tinyint NOT NULL DEFAULT 1,
  `searchable` tinyint NOT NULL DEFAULT 0,
  `filterable` tinyint NOT NULL DEFAULT 0,
  `sortable` tinyint NOT NULL DEFAULT 0,
  `access_view` int unsigned NOT NULL DEFAULT 1,
  `access_submit` int unsigned NOT NULL DEFAULT 1,
  `access_edit` int unsigned NOT NULL DEFAULT 1,
  `params` mediumtext,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_fields_name` (`type_id`, `name`),
  KEY `idx_joomcck_fields_order` (`type_id`, `state`, `ordering`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_arrangements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kind` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `subject_id` int unsigned NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `alias` varchar(64) NOT NULL DEFAULT '',
  `state` tinyint NOT NULL DEFAULT 1,
  `ordering` int NOT NULL DEFAULT 0,
  `layout` mediumtext,
  `params` mediumtext,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NOT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_arrangements_alias` (`kind`, `subject_id`, `alias`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_themes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `based_on` varchar(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'clean',
  `params` mediumtext,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NOT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_themes_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `app_id` int unsigned NOT NULL,
  `parent_id` int unsigned NOT NULL DEFAULT 0,
  `ordering` int NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL DEFAULT '',
  `alias` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
  `description` mediumtext,
  `image` varchar(1024) NOT NULL DEFAULT '',
  `state` tinyint NOT NULL DEFAULT 1,
  `access` int unsigned NOT NULL DEFAULT 1,
  `language` char(7) NOT NULL DEFAULT '*',
  `metadesc` varchar(320) NOT NULL DEFAULT '',
  `params` mediumtext,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NOT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_categories_alias` (`app_id`, `parent_id`, `alias`),
  KEY `idx_joomcck_categories_order` (`app_id`, `ordering`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_records` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `app_id` int unsigned NOT NULL,
  `type_id` int unsigned NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `alias` varchar(191) NOT NULL DEFAULT '',
  `state` tinyint NOT NULL DEFAULT 0,
  `featured` tinyint NOT NULL DEFAULT 0,
  `access` int unsigned NOT NULL DEFAULT 1,
  `language` char(7) NOT NULL DEFAULT '*',
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NOT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  `publish_up` datetime DEFAULT NULL,
  `publish_down` datetime DEFAULT NULL,
  `featured_down` datetime DEFAULT NULL,
  `next_date` datetime DEFAULT NULL,
  `announced` tinyint NOT NULL DEFAULT 0,
  `hits` int unsigned NOT NULL DEFAULT 0,
  `rating` decimal(5,2) NOT NULL DEFAULT 0,
  `votes` int unsigned NOT NULL DEFAULT 0,
  `comments` int unsigned NOT NULL DEFAULT 0,
  `comments_closed` tinyint NOT NULL DEFAULT 0,
  `version` int unsigned NOT NULL DEFAULT 1,
  `metadesc` varchar(320) NOT NULL DEFAULT '',
  `params` mediumtext,
  PRIMARY KEY (`id`),
  KEY `idx_joomcck_records_list` (`app_id`, `state`, `created`),
  KEY `idx_joomcck_records_featured` (`app_id`, `state`, `featured`, `created`),
  KEY `idx_joomcck_records_rating` (`app_id`, `state`, `rating`),
  KEY `idx_joomcck_records_comments` (`app_id`, `state`, `comments`),
  KEY `idx_joomcck_records_type` (`type_id`, `title`(50)),
  KEY `idx_joomcck_records_author` (`created_by`),
  KEY `idx_joomcck_records_featured_down` (`featured_down`, `featured`),
  KEY `idx_joomcck_records_next_date` (`next_date`),
  KEY `idx_joomcck_records_alias` (`alias`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_values` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int unsigned NOT NULL,
  `field_id` int unsigned NOT NULL,
  `ordering` int unsigned NOT NULL DEFAULT 0,
  `value_string` varchar(191) DEFAULT NULL,
  `value_text` longtext,
  `value_number` decimal(24,6) DEFAULT NULL,
  `value_date` datetime DEFAULT NULL,
  `value_data` mediumtext,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_values_slot` (`record_id`, `field_id`, `ordering`),
  KEY `idx_joomcck_values_string` (`field_id`, `value_string`),
  KEY `idx_joomcck_values_number` (`field_id`, `value_number`),
  KEY `idx_joomcck_values_date` (`field_id`, `value_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int unsigned NOT NULL DEFAULT 0,
  `field_id` int unsigned NOT NULL DEFAULT 0,
  `comment_id` int unsigned NOT NULL DEFAULT 0,
  `state` tinyint NOT NULL DEFAULT 0,
  `name` varchar(191) NOT NULL DEFAULT '',
  `ext` varchar(16) NOT NULL DEFAULT '',
  `size` bigint unsigned NOT NULL DEFAULT 0,
  `width` int unsigned NOT NULL DEFAULT 0,
  `height` int unsigned NOT NULL DEFAULT 0,
  `info` text,
  `path` varchar(191) NOT NULL DEFAULT '',
  `hits` int unsigned NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `draft_id` int unsigned NOT NULL DEFAULT 0,
  `guest` char(64) CHARACTER SET ascii NOT NULL DEFAULT '',
  `address` char(64) CHARACTER SET ascii NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_joomcck_files_record` (`record_id`, `field_id`),
  KEY `idx_joomcck_files_comment` (`comment_id`),
  KEY `idx_joomcck_files_state` (`state`, `created`),
  KEY `idx_joomcck_files_draft` (`draft_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_drafts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `record_id` int unsigned NOT NULL DEFAULT 0,
  `app_id` int unsigned NOT NULL,
  `type_id` int unsigned NOT NULL,
  `form` varchar(64) NOT NULL DEFAULT '',
  `version` int unsigned NOT NULL DEFAULT 0,
  `answers` mediumtext,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_drafts_subject` (`user_id`, `record_id`, `app_id`, `type_id`, `form`),
  KEY `idx_joomcck_drafts_modified` (`modified`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_record_categories` (
  `record_id` int unsigned NOT NULL,
  `category_id` int unsigned NOT NULL,
  `ordering` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`record_id`, `category_id`),
  KEY `idx_joomcck_record_categories_category` (`category_id`, `record_id`),
  KEY `idx_joomcck_record_categories_ordering` (`ordering`, `record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_votes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int unsigned NOT NULL,
  `line` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
  `value` tinyint unsigned NOT NULL,
  `user_id` int unsigned NOT NULL DEFAULT 0,
  `address` varchar(64) NOT NULL DEFAULT '',
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_votes_once` (`record_id`, `line`, `user_id`, `address`),
  KEY `idx_joomcck_votes_person` (`user_id`, `address`, `created`),
  KEY `idx_joomcck_votes_created` (`created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_comments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int unsigned NOT NULL,
  `parent_id` int unsigned NOT NULL DEFAULT 0,
  `root_id` int unsigned NOT NULL DEFAULT 0,
  `state` tinyint NOT NULL DEFAULT 1,
  `announced` tinyint NOT NULL DEFAULT 0,
  `access` int unsigned NOT NULL DEFAULT 1,
  `private` tinyint NOT NULL DEFAULT 0,
  `user_id` int unsigned NOT NULL DEFAULT 0,
  `name` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(255) NOT NULL DEFAULT '',
  `address` char(64) CHARACTER SET ascii NOT NULL DEFAULT '',
  `language` char(7) NOT NULL DEFAULT '*',
  `text` mediumtext,
  `likes` int unsigned NOT NULL DEFAULT 0,
  `dislikes` int unsigned NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_joomcck_comments_record` (`record_id`, `root_id`, `created`),
  KEY `idx_joomcck_comments_thread` (`root_id`),
  KEY `idx_joomcck_comments_parent` (`parent_id`),
  KEY `idx_joomcck_comments_state` (`state`, `created`),
  KEY `idx_joomcck_comments_person` (`user_id`, `address`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_comment_votes` (
  `comment_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL DEFAULT 0,
  `address` char(64) CHARACTER SET ascii NOT NULL DEFAULT '',
  `value` tinyint NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`comment_id`, `user_id`, `address`),
  KEY `idx_joomcck_comment_votes_person` (`user_id`, `address`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_follows` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `app_id` int unsigned NOT NULL,
  `kind` varchar(10) CHARACTER SET ascii NOT NULL,
  `target_id` int unsigned NOT NULL,
  `muted` tinyint NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_follows_person` (`user_id`, `kind`, `target_id`, `app_id`),
  KEY `idx_joomcck_follows_target` (`app_id`, `kind`, `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `app_id` int unsigned NOT NULL,
  `record_id` int unsigned NOT NULL,
  `comment_id` int unsigned NOT NULL DEFAULT 0,
  `event` varchar(30) CHARACTER SET ascii NOT NULL,
  `by_id` int unsigned NOT NULL DEFAULT 0,
  `by_name` varchar(100) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  `more` text NOT NULL,
  `mail` tinyint NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_joomcck_messages_person` (`user_id`, `read_at`, `created`),
  KEY `idx_joomcck_messages_record` (`record_id`, `user_id`),
  KEY `idx_joomcck_messages_mail` (`mail`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_message_choices` (
  `user_id` int unsigned NOT NULL,
  `schedule` varchar(10) CHARACTER SET ascii NOT NULL DEFAULT 'now',
  `language` varchar(10) NOT NULL DEFAULT '',
  `muted` text NOT NULL,
  `mailed` datetime DEFAULT NULL,
  `failures` tinyint NOT NULL DEFAULT 0,
  `retry_at` datetime DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_tags` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL DEFAULT '',
  `word` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `hits` int unsigned NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_joomcck_tags_word` (`word`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_record_tags` (
  `record_id` int unsigned NOT NULL,
  `tag_id` int unsigned NOT NULL,
  `ordering` int unsigned NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`record_id`, `tag_id`),
  KEY `idx_joomcck_record_tags_tag` (`tag_id`, `record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_migration` (
  `step` varchar(32) NOT NULL,
  `last_id` int unsigned NOT NULL DEFAULT 0,
  `done` int unsigned NOT NULL DEFAULT 0,
  `total` int unsigned NOT NULL DEFAULT 0,
  `started` datetime NOT NULL,
  `finished` datetime DEFAULT NULL,
  PRIMARY KEY (`step`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__joomcck_migration_notes` (
  `hash` char(32) NOT NULL,
  `code` varchar(40) NOT NULL,
  `item` varchar(255) NOT NULL DEFAULT '',
  `detail` text,
  `times` int unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
