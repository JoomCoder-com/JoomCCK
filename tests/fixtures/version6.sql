-- The tables of JoomCCK 6.4 that the upgrade reads. #__ is the table prefix.
SET SESSION sql_mode='';
DROP TABLE IF EXISTS `#__js_res_sections`;
CREATE TABLE `#__js_res_sections` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int NOT NULL DEFAULT '0',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `alias` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` text COLLATE utf8mb4_unicode_ci,
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `ordering` int NOT NULL DEFAULT '0',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `image_position` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `params` text COLLATE utf8mb4_unicode_ci,
  `checked_out` int NOT NULL DEFAULT '0',
  `checked_out_time` datetime DEFAULT NULL,
  `access` int NOT NULL DEFAULT '0',
  `categories` int DEFAULT '0',
  `language` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '*',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
;
DROP TABLE IF EXISTS `#__js_res_types`;
CREATE TABLE `#__js_res_types` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `params` text COLLATE utf8mb4_unicode_ci,
  `checked_out` int NOT NULL DEFAULT '0',
  `checked_out_time` datetime DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `form` text COLLATE utf8mb4_unicode_ci,
  `user_id` int NOT NULL DEFAULT '0',
  `asset_id` int NOT NULL DEFAULT '0',
  `language` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '*',
  PRIMARY KEY (`id`),
  KEY `published` (`published`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
;
DROP TABLE IF EXISTS `#__js_res_fields`;
CREATE TABLE `#__js_res_fields` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `label` varchar(250) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `type_id` int NOT NULL DEFAULT '0',
  `field_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `params` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `checked_out` int NOT NULL DEFAULT '0',
  `checked_out_time` datetime DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `ordering` tinyint NOT NULL DEFAULT '0',
  `access` tinyint(1) NOT NULL DEFAULT '0',
  `group_id` int DEFAULT '0',
  `asset_id` int NOT NULL DEFAULT '0',
  `filter` tinyint(1) NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `alias` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type_id`),
  KEY `idx_access` (`access`),
  KEY `idx_publish` (`published`,`type_id`,`filter`,`key`),
  KEY `idx_group` (`group_id`),
  KEY `idx_filter` (`filter`),
  KEY `idx_alias` (`alias`,`type_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
;
DROP TABLE IF EXISTS `#__js_res_fields_group`;
CREATE TABLE `#__js_res_fields_group` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `type_id` int NOT NULL DEFAULT '0',
  `ordering` int NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `checked_out` int NOT NULL DEFAULT '0',
  `checked_out_time` datetime DEFAULT NULL,
  `icon` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
;
DROP TABLE IF EXISTS `#__js_res_record`;
CREATE TABLE `#__js_res_record` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `access` int NOT NULL DEFAULT '0',
  `params` text COLLATE utf8mb4_unicode_ci,
  `user_id` int NOT NULL DEFAULT '0',
  `section_id` int NOT NULL DEFAULT '0',
  `checked_out` int NOT NULL DEFAULT '0',
  `checked_out_time` datetime DEFAULT NULL,
  `ctime` datetime DEFAULT NULL,
  `extime` datetime DEFAULT NULL,
  `mtime` datetime DEFAULT NULL,
  `inittime` datetime DEFAULT NULL,
  `ftime` datetime DEFAULT NULL,
  `pubtime` datetime DEFAULT NULL,
  `type_id` int NOT NULL DEFAULT '0',
  `hits` int NOT NULL DEFAULT '0',
  `ordering` int NOT NULL DEFAULT '0',
  `meta_descr` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `meta_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `meta_index` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `alias` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `featured` tinyint(1) NOT NULL DEFAULT '0',
  `archive` tinyint(1) NOT NULL DEFAULT '0',
  `ucatid` int NOT NULL DEFAULT '0',
  `ucatname` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `langs` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `asset_id` int NOT NULL DEFAULT '0',
  `ip` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `votes` int NOT NULL DEFAULT '0',
  `favorite_num` int NOT NULL DEFAULT '0',
  `hidden` tinyint NOT NULL DEFAULT '0',
  `votes_result` int NOT NULL DEFAULT '0',
  `exalert` tinyint(1) NOT NULL DEFAULT '0',
  `access_key` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `categories` mediumtext COLLATE utf8mb4_unicode_ci,
  `fieldsdata` longtext COLLATE utf8mb4_unicode_ci,
  `fields` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `comments` int DEFAULT '0',
  `tags` text COLLATE utf8mb4_unicode_ci,
  `multirating` text COLLATE utf8mb4_unicode_ci,
  `subscriptions_num` int DEFAULT '0',
  `version` int NOT NULL DEFAULT '1',
  `parent_id` int NOT NULL DEFAULT '0',
  `parent` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'com_joomcck',
  `whorepost` tinyint(1) NOT NULL DEFAULT '0',
  `repostedby` text COLLATE utf8mb4_unicode_ci,
  `newTags` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type_id`),
  KEY `idx_section` (`section_id`),
  KEY `idx_published` (`published`),
  KEY `idx_user` (`user_id`),
  KEY `idx_access` (`access`),
  KEY `idx_ctime` (`ctime`),
  KEY `idx_extime` (`extime`),
  KEY `idx_featured` (`featured`),
  KEY `idx_ucat` (`ucatid`),
  KEY `idx_lang` (`langs`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_mtime` (`mtime`),
  KEY `idx_name` (`title`(250)),
  KEY `idx_comment` (`comments`),
  KEY `idx_vote` (`votes_result`),
  FULLTEXT KEY `full` (`fieldsdata`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
;
DROP TABLE IF EXISTS `#__js_res_moderators`;
CREATE TABLE `#__js_res_moderators` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT '0',
  `section_id` int NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `params` text COLLATE utf8mb4_unicode_ci,
  `ctime` datetime DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `checked_out` int DEFAULT '0',
  `checked_out_time` datetime DEFAULT '0000-00-00 00:00:00',
  `icon` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_moderator` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ind` (`user_id`,`section_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
;
DROP TABLE IF EXISTS `#__js_res_categories`;
CREATE TABLE `#__js_res_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int NOT NULL DEFAULT '0',
  `parent_id` int NOT NULL DEFAULT '0',
  `lft` int NOT NULL DEFAULT '0',
  `rgt` int NOT NULL DEFAULT '0',
  `level` int NOT NULL DEFAULT '0',
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `section_id` int NOT NULL DEFAULT '0',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `alias` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` varchar(5120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `checked_out` int NOT NULL DEFAULT '0',
  `checked_out_time` datetime DEFAULT NULL,
  `access` tinyint NOT NULL DEFAULT '0',
  `params` text COLLATE utf8mb4_unicode_ci,
  `metadesc` varchar(1024) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `metakey` varchar(1024) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `metadata` varchar(2048) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_user_id` int NOT NULL DEFAULT '0',
  `created_time` datetime DEFAULT NULL,
  `modified_user_id` int NOT NULL DEFAULT '0',
  `modified_time` datetime DEFAULT NULL,
  `hits` int NOT NULL DEFAULT '0',
  `language` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `num_current` int NOT NULL DEFAULT '0',
  `num_all` int NOT NULL DEFAULT '0',
  `relative_cats` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `#__js_res_record_category`;
CREATE TABLE `#__js_res_record_category` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `catid` int NOT NULL DEFAULT '0',
  `record_id` int NOT NULL DEFAULT '0',
  `ordering` int NOT NULL DEFAULT '0',
  `otime` datetime DEFAULT NULL,
  `section_id` int NOT NULL DEFAULT '0',
  `published` tinyint(1) NOT NULL DEFAULT '1',
  `access` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `#__js_res_files`;
CREATE TABLE `#__js_res_files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(55) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `realname` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ctime` datetime DEFAULT NULL,
  `saved` tinyint(1) NOT NULL DEFAULT '0',
  `section_id` int DEFAULT '0',
  `record_id` int DEFAULT '0',
  `type_id` int DEFAULT '0',
  `field_id` int DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `ext` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `fullpath` text COLLATE utf8mb4_unicode_ci,
  `hits` int NOT NULL DEFAULT '0',
  `size` int NOT NULL DEFAULT '0',
  `width` int DEFAULT '0',
  `height` int DEFAULT '0',
  `title` text COLLATE utf8mb4_unicode_ci,
  `description` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_name` (`filename`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_tags`;
CREATE TABLE `#__js_res_tags` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tag` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ctime` datetime DEFAULT NULL,
  `slug` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `language` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en-GB',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_tags_history`;
CREATE TABLE `#__js_res_tags_history` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int NOT NULL DEFAULT '0',
  `tag_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `ctime` datetime DEFAULT NULL,
  `section_id` int NOT NULL DEFAULT '0',
  `hits` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_vote`;
CREATE TABLE `#__js_res_vote` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT '0',
  `ref_id` int NOT NULL DEFAULT '0',
  `vote` smallint NOT NULL DEFAULT '0',
  `ctime` datetime DEFAULT NULL,
  `ip` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ref_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `section_id` int NOT NULL DEFAULT '0',
  `idx` smallint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_comments`;
CREATE TABLE `#__js_res_comments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `comment` text COLLATE utf8mb4_unicode_ci,
  `ctime` datetime DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `email` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `langs` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en-GB',
  `access` tinyint(1) NOT NULL DEFAULT '0',
  `rate` int NOT NULL DEFAULT '0',
  `parent_id` int NOT NULL DEFAULT '0',
  `root_id` int NOT NULL DEFAULT '0',
  `level` tinyint NOT NULL DEFAULT '0',
  `hide` tinyint(1) NOT NULL DEFAULT '0',
  `params` text COLLATE utf8mb4_unicode_ci,
  `attachment` text COLLATE utf8mb4_unicode_ci,
  `attach_hit` int NOT NULL DEFAULT '0',
  `ip` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `lft` int NOT NULL DEFAULT '0',
  `rgt` int NOT NULL DEFAULT '0',
  `section_id` int NOT NULL DEFAULT '0',
  `private` tinyint(1) NOT NULL DEFAULT '0',
  `rate_num` int NOT NULL DEFAULT '0',
  `type_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_publish` (`published`),
  KEY `idx_record` (`record_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_section` (`section_id`),
  KEY `idx_lr` (`lft`,`rgt`),
  KEY `idx_access` (`access`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_subscribe`;
CREATE TABLE `#__js_res_subscribe` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT '0',
  `ref_id` int NOT NULL DEFAULT '0',
  `ctime` datetime DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0',
  `params` text COLLATE utf8mb4_unicode_ci,
  `section_id` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_rf` (`ref_id`),
  KEY `idx_us` (`user_id`,`section_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_subscribe_cat`;
CREATE TABLE `#__js_res_subscribe_cat` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `cat_id` int NOT NULL DEFAULT '0',
  `section_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `exclude` tinyint(1) DEFAULT '0',
  `ctime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_u` (`cat_id`,`section_id`,`user_id`),
  KEY `idx_sec` (`section_id`),
  KEY `idx_cat` (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_subscribe_user`;
CREATE TABLE `#__js_res_subscribe_user` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `u_id` int NOT NULL DEFAULT '0',
  `section_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `exclude` tinyint(1) DEFAULT '0',
  `ctime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_u` (`u_id`,`section_id`,`user_id`),
  KEY `idx_sec` (`section_id`),
  KEY `idx_cat` (`u_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_user_options`;
CREATE TABLE `#__js_res_user_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT '0',
  `params` text COLLATE utf8mb4_unicode_ci,
  `lastsend` datetime DEFAULT NULL,
  `schedule` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_sch` (`schedule`),
  KEY `idx_sent` (`lastsend`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_user_options_autofollow`;
CREATE TABLE `#__js_res_user_options_autofollow` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT '0',
  `section_id` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_sec` (`section_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `#__js_res_notifications`;
CREATE TABLE `#__js_res_notifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `option` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ctime` datetime DEFAULT NULL,
  `notified` tinyint(1) NOT NULL DEFAULT '0',
  `alerted` tinyint(1) NOT NULL DEFAULT '0',
  `params` text COLLATE utf8mb4_unicode_ci,
  `user_id` int NOT NULL DEFAULT '0',
  `ref_1` int DEFAULT '0',
  `ref_2` int DEFAULT '0',
  `state_new` tinyint(1) NOT NULL DEFAULT '1',
  `eventer` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
