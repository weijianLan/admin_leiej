ALTER TABLE `eb_user_visit`
    ADD COLUMN `influencer_link_id` int(12) UNSIGNED NOT NULL DEFAULT 0 COMMENT '达人推广链接ID' AFTER `content`,
    ADD INDEX `idx_user_visit_influencer_link_type_time` (`influencer_link_id`, `type`, `create_time`);

ALTER TABLE `eb_influencer_link`
    ADD INDEX `idx_influencer_link_owner_id` (`influencer_id`, `influencer_link_id`),
    ADD INDEX `idx_influencer_link_owner_channel` (`influencer_id`, `utm_source`),
    ADD INDEX `idx_influencer_link_code` (`link_code`);

ALTER TABLE `eb_influencer_order`
    ADD INDEX `idx_influencer_order_owner_type_link` (`influencer_id`, `attribution_type`, `influencer_link_id`),
    ADD INDEX `idx_influencer_order_link_time` (`influencer_link_id`, `create_time`);

ALTER TABLE `eb_store_cart`
    ADD INDEX `idx_store_cart_influencer_del_time` (`influencer`, `is_del`, `create_time`);

UPDATE `eb_user_visit` AS uv
INNER JOIN `eb_influencer_link` AS il
    ON (
        uv.`content` LIKE CONCAT('%influencer=', il.`link_code`, '&%')
        OR uv.`content` LIKE CONCAT('%influencer=', il.`link_code`)
    )
SET uv.`influencer_link_id` = il.`influencer_link_id`
WHERE uv.`type` = 'page'
  AND uv.`influencer_link_id` = 0;
