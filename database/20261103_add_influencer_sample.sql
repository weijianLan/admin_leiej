CREATE TABLE `eb_influencer_sample_product` (
  `sample_product_id` int(12) unsigned NOT NULL AUTO_INCREMENT COMMENT '寄样商品配置ID',
  `product_id` int(11) NOT NULL COMMENT '商城商品ID',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：0关闭，1开启',
  `admin_id` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '操作管理员ID',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`sample_product_id`),
  UNIQUE KEY `uniq_sample_product` (`product_id`),
  KEY `idx_sample_product_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='达人寄样开放商品';

CREATE TABLE `eb_influencer_sample_request` (
  `application_id` int(12) unsigned NOT NULL AUTO_INCREMENT COMMENT '寄样申请ID',
  `influencer_id` int(11) NOT NULL COMMENT '达人ID',
  `user_id` int(11) NOT NULL COMMENT '达人关联商城用户ID',
  `product_id` int(11) NOT NULL COMMENT '商品ID',
  `sku_unique` varchar(64) NOT NULL DEFAULT '' COMMENT '审核选择的SKU唯一值',
  `sku_snapshot` text COMMENT '审核时SKU信息快照',
  `quantity` int(11) unsigned NOT NULL DEFAULT 1 COMMENT '申请数量',
  `address_id` int(11) NOT NULL COMMENT '用户收货地址ID',
  `address_snapshot` text NOT NULL COMMENT '申请时收货地址快照',
  `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '申请备注',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '状态：0待审核，1待发货，2已发货，3已拒绝，4已取消',
  `reject_reason` varchar(500) NOT NULL DEFAULT '' COMMENT '拒绝原因',
  `tracking_number` varchar(100) NOT NULL DEFAULT '' COMMENT 'iMile物流单号',
  `reviewed_by` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '审核管理员ID',
  `reviewed_at` datetime DEFAULT NULL COMMENT '审核时间',
  `shipped_at` datetime DEFAULT NULL COMMENT '发货时间',
  `create_time` datetime NOT NULL COMMENT '申请时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`application_id`),
  KEY `idx_sample_request_influencer_status_time` (`influencer_id`,`status`,`create_time`),
  KEY `idx_sample_request_status_time` (`status`,`create_time`),
  KEY `idx_sample_request_product` (`product_id`),
  KEY `idx_sample_request_tracking` (`tracking_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='达人寄样申请';
