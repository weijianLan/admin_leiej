CREATE TABLE `eb_store_custom_spec_template` (
  `custom_spec_template_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '自定义规格模板ID',
  `mer_id` int(11) NOT NULL COMMENT '商户ID',
  `template_name` varchar(100) NOT NULL COMMENT '模板名称',
  `other_param_value` text NOT NULL COMMENT '自定义规格值',
  `other_param` text NOT NULL COMMENT '自定义规格',
  `other_param_english` text NOT NULL COMMENT '自定义规格_英文',
  `other_param_spanish` text NOT NULL COMMENT '自定义规格_西班牙语',
  `other_param_or_value` text NULL COMMENT '一般规格值',
  `other_param_or` text NULL COMMENT '一般规格',
  `other_param_or_english` text NULL COMMENT '一般规格_英文',
  `other_param_or_spanish` text NULL COMMENT '一般规格_西班牙语',
  PRIMARY KEY (`custom_spec_template_id`),
  KEY `idx_mer_id` (`mer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='商户自定义规格模板';
