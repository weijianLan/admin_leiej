ALTER TABLE `eb_influencer_agreement`
    MODIFY COLUMN `version` varchar(40) NOT NULL DEFAULT '' COMMENT '兼容旧结构，不再用于协议版本',
    ADD COLUMN `content_spanish` longtext NULL COMMENT '西班牙语达人合作协议' AFTER `content`,
    ADD COLUMN `content_english` longtext NULL COMMENT '英语达人合作协议' AFTER `content_spanish`,
    ADD COLUMN `content_chinese` longtext NULL COMMENT '中文达人合作协议' AFTER `content_english`;

UPDATE `eb_influencer_agreement`
SET `content_chinese` = `content`
WHERE (`content_chinese` IS NULL OR `content_chinese` = '')
  AND `content` <> '';

ALTER TABLE `eb_influencer_agreement_acceptance`
    MODIFY COLUMN `agreement_version` varchar(40) NOT NULL DEFAULT '' COMMENT '兼容旧结构，不再用于协议版本',
    ADD COLUMN `language` varchar(20) NOT NULL DEFAULT 'spanish' COMMENT '达人确认的协议语言' AFTER `agreement_version`;
