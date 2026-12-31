ALTER TABLE `eb_influencer_order`
    ADD COLUMN `influencer_id` int(11) NOT NULL DEFAULT 0 COMMENT '达人ID' AFTER `influencer_link_id`,
    ADD COLUMN `attribution_type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '归因类型 1推广链接 2优惠码' AFTER `influencer_id`,
    ADD INDEX `idx_influencer_id` (`influencer_id`);

UPDATE `eb_influencer_order` AS io
INNER JOIN `eb_influencer_link` AS il
    ON il.`influencer_link_id` = io.`influencer_link_id`
SET io.`influencer_id` = il.`influencer_id`
WHERE io.`influencer_id` = 0;
