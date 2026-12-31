CREATE TABLE IF NOT EXISTS `eb_influencer_profile` (
  `influencer_id` int(11) NOT NULL,
  `channels_json` text NULL COMMENT '达人推广平台JSON数组',
  `account_holder` varchar(120) NOT NULL DEFAULT '' COMMENT '收款账户持有人',
  `clabe` char(18) NOT NULL DEFAULT '' COMMENT '墨西哥CLABE',
  `rfc` varchar(20) NOT NULL DEFAULT '' COMMENT 'RFC税号',
  `bank_name` varchar(120) NOT NULL DEFAULT '' COMMENT '银行名称',
  `sample_recipient_name` varchar(120) NOT NULL DEFAULT '' COMMENT '寄样收件人',
  `sample_phone` varchar(40) NOT NULL DEFAULT '' COMMENT '寄样联系电话',
  `sample_street` varchar(255) NOT NULL DEFAULT '' COMMENT '街道及门牌',
  `sample_neighborhood` varchar(120) NOT NULL DEFAULT '' COMMENT '街区',
  `sample_city` varchar(120) NOT NULL DEFAULT '' COMMENT '城市',
  `sample_state` varchar(120) NOT NULL DEFAULT '' COMMENT '州/省',
  `sample_postal_code` varchar(20) NOT NULL DEFAULT '' COMMENT '邮编',
  `sample_country` varchar(80) NOT NULL DEFAULT '' COMMENT '国家',
  `create_time` datetime NULL,
  `update_time` datetime NULL,
  PRIMARY KEY (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='达人扩展资料';

CREATE TABLE IF NOT EXISTS `eb_influencer_social_account` (
  `social_account_id` int(12) unsigned NOT NULL AUTO_INCREMENT,
  `influencer_id` int(11) NOT NULL,
  `platform` varchar(30) NOT NULL COMMENT 'TikTok/Facebook/Kol/Affiliate/Youtube/Instagram',
  `profile_url` varchar(500) NOT NULL,
  `follower_count` int(11) unsigned NOT NULL DEFAULT 0,
  `create_time` datetime NULL,
  `update_time` datetime NULL,
  PRIMARY KEY (`social_account_id`),
  KEY `idx_influencer_social` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='达人社媒账号';

CREATE TABLE IF NOT EXISTS `eb_influencer_agreement` (
  `agreement_id` tinyint(3) unsigned NOT NULL,
  `version` varchar(40) NOT NULL DEFAULT '' COMMENT '兼容旧结构，不再用于协议版本',
  `content` longtext NOT NULL,
  `content_spanish` longtext NULL COMMENT '西班牙语达人合作协议',
  `content_english` longtext NULL COMMENT '英语达人合作协议',
  `content_chinese` longtext NULL COMMENT '中文达人合作协议',
  `update_time` datetime NULL,
  PRIMARY KEY (`agreement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='达人合作协议配置';

INSERT INTO `eb_influencer_agreement` (`agreement_id`, `version`, `content`, `update_time`)
VALUES (1, '', '', NOW())
ON DUPLICATE KEY UPDATE `agreement_id` = VALUES(`agreement_id`);

CREATE TABLE IF NOT EXISTS `eb_influencer_agreement_acceptance` (
  `acceptance_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `influencer_id` int(11) NOT NULL,
  `agreement_version` varchar(40) NOT NULL DEFAULT '' COMMENT '兼容旧结构，不再用于协议版本',
  `language` varchar(20) NOT NULL DEFAULT 'spanish' COMMENT '达人确认的协议语言',
  `accepted_at` datetime NOT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  PRIMARY KEY (`acceptance_id`),
  UNIQUE KEY `uniq_influencer_agreement` (`influencer_id`, `agreement_version`),
  KEY `idx_agreement_version` (`agreement_version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='达人协议接受记录';
