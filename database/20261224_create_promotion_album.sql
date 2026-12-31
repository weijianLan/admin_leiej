CREATE TABLE IF NOT EXISTS `eb_promotion_album` (
  `album_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '推广专辑ID',
  `title` varchar(120) NOT NULL COMMENT '专辑中文标题',
  `title_english` varchar(120) NOT NULL DEFAULT '' COMMENT '专辑英文标题',
  `title_spanish` varchar(120) NOT NULL DEFAULT '' COMMENT '专辑西语标题',
  `sort` int(10) NOT NULL DEFAULT 0 COMMENT '排序，数值越大越靠前',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否显示：0隐藏，1显示',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`album_id`),
  KEY `idx_status_sort` (`status`,`sort`,`album_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='推广专辑';

CREATE TABLE IF NOT EXISTS `eb_promotion_album_product` (
  `album_product_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '关联ID',
  `album_id` int(10) unsigned NOT NULL COMMENT '推广专辑ID',
  `product_id` int(10) unsigned NOT NULL COMMENT '商品ID',
  `sort` int(10) NOT NULL DEFAULT 0 COMMENT '专辑内商品排序，数值越小越靠前',
  PRIMARY KEY (`album_product_id`),
  UNIQUE KEY `uniq_album_product` (`album_id`,`product_id`),
  KEY `idx_album_sort` (`album_id`,`sort`,`album_product_id`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='推广专辑商品关联';

SET @promotion_pc_parent_id = (
  SELECT `menu_id`
  FROM `eb_system_menu`
  WHERE `menu_name` = 'PC端配置' AND `is_mer` = 0 AND `is_menu` = 1
  ORDER BY `menu_id`
  LIMIT 1
);

SET @promotion_album_parent_id = (
  SELECT `menu_id`
  FROM `eb_system_menu`
  WHERE `menu_name` = '页面配置'
    AND `pid` = @promotion_pc_parent_id
    AND `is_mer` = 0
    AND `is_menu` = 1
  ORDER BY `menu_id`
  LIMIT 1
);

INSERT INTO `eb_system_menu`
  (`pid`,`path`,`menu_name`,`menu_name_spanish`,`route`,`params`,`icon`,`sort`,`is_show`,`is_menu`,`is_mer`)
SELECT
  parent.`menu_id`,
  CONCAT(COALESCE(parent.`path`, '/'), parent.`menu_id`, '/'),
  '推广专辑',
  'Álbum promocional',
  '/admin/promoter/album',
  '[]',
  'el-icon-collection-tag',
  0,
  1,
  1,
  0
FROM `eb_system_menu` parent
WHERE parent.`menu_id` = @promotion_album_parent_id
  AND NOT EXISTS (
    SELECT 1
    FROM `eb_system_menu` existing
    WHERE existing.`route` = '/admin/promoter/album' AND existing.`is_mer` = 0
  );
