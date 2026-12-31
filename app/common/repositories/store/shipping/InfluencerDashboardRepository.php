<?php

namespace app\common\repositories\store\shipping;

use think\facade\Db;

class InfluencerDashboardRepository
{
    private function orderQuery(array $filters)
    {
        $query = Db::name('influencer_order')
            ->alias('io')
            ->leftJoin('store_order so', 'so.order_id = io.order_id')
            ->leftJoin('influencer i', 'i.influencer_id = io.influencer_id')
            ->leftJoin('influencer_link l', 'l.influencer_link_id = io.influencer_link_id');

        if (!empty($filters['influencer_id'])) {
            $influencerId = (int)$filters['influencer_id'];
            $query->where(function ($attribution) use ($influencerId) {
                $attribution->where('io.influencer_id', $influencerId)
                    ->whereOr('l.influencer_id', $influencerId);
            });
        }
        if (!empty($filters['date'])) {
            getModelTime($query, (string)$filters['date'], 'io.create_time');
        }
        if (!empty($filters['link_id'])) {
            $query->where('io.influencer_link_id', (int)$filters['link_id']);
        }
        if (isset($filters['channel']) && $filters['channel'] !== '') {
            $query->whereRaw(
                "CASE WHEN io.attribution_type = 2 THEN COALESCE(NULLIF(i.channel, ''), '未设置渠道') ELSE COALESCE(NULLIF(l.utm_source, ''), '未设置渠道') END = ?",
                [$filters['channel']]
            );
        }
        if (isset($filters['settle_status']) && $filters['settle_status'] !== '') {
            $query->where('io.settle_status', (int)$filters['settle_status']);
        }
        if (isset($filters['order_status']) && $filters['order_status'] !== '') {
            $query->where('so.status', (int)$filters['order_status']);
        }
        if (!empty($filters['date_start']) || !empty($filters['date_end'])) {
            $timeField = ($filters['date_basis'] ?? 'order') === 'payment' ? 'so.pay_time' : 'io.create_time';
            if (!empty($filters['date_start'])) {
                $query->where($timeField, '>=', $filters['date_start'] . ' 00:00:00');
            }
            if (!empty($filters['date_end'])) {
                $query->where($timeField, '<=', $filters['date_end'] . ' 23:59:59');
            }
        }
        if (isset($filters['sales_min']) && $filters['sales_min'] !== '') {
            $query->where('io.pay_price', '>=', (float)$filters['sales_min']);
        }
        if (isset($filters['sales_max']) && $filters['sales_max'] !== '') {
            $query->where('io.pay_price', '<=', (float)$filters['sales_max']);
        }
        if (isset($filters['commission_min']) && $filters['commission_min'] !== '') {
            $query->where('io.commission_money', '>=', (float)$filters['commission_min']);
        }
        if (isset($filters['commission_max']) && $filters['commission_max'] !== '') {
            $query->where('io.commission_money', '<=', (float)$filters['commission_max']);
        }
        if (!empty($filters['product_id'])) {
            $productId = (int)$filters['product_id'];
            $query->whereRaw("FIND_IN_SET($productId, io.product_id)");
        }
        if (!empty($filters['category_id'])) {
            $categoryId = (int)$filters['category_id'];
            $productTable = Db::name('store_product')->getTable();
            $query->whereRaw("EXISTS (SELECT 1 FROM `$productTable` dp WHERE dp.cate_id = $categoryId AND FIND_IN_SET(dp.product_id, io.product_id))");
        }

        return $query;
    }

    private function clickQuery(array $filters)
    {
        $query = Db::name('user_visit')
            ->alias('uv')
            ->join('influencer_link l', "uv.content LIKE CONCAT('%', l.link_code, '%')")
            ->leftJoin('influencer i', 'i.influencer_id = l.influencer_id')
            ->where('l.influencer_link_id', '>', 0);

        if (!empty($filters['influencer_id'])) {
            $query->where('l.influencer_id', (int)$filters['influencer_id']);
        }
        if (!empty($filters['link_id'])) {
            $query->where('l.influencer_link_id', (int)$filters['link_id']);
        }
        if (isset($filters['channel']) && $filters['channel'] !== '') {
            $query->whereRaw("COALESCE(NULLIF(l.utm_source, ''), '未设置渠道') = ?", [$filters['channel']]);
        }
        if (!empty($filters['date_start'])) {
            $query->where('uv.create_time', '>=', $filters['date_start'] . ' 00:00:00');
        }
        if (!empty($filters['date_end'])) {
            $query->where('uv.create_time', '<=', $filters['date_end'] . ' 23:59:59');
        }
        if (!empty($filters['date'])) {
            getModelTime($query, (string)$filters['date'], 'uv.create_time');
        }

        return $query;
    }

    public function dashboard(array $filters, int $page = 1, int $limit = 20): array
    {
        $reportLimit = max(1, min((int)($filters['report_limit'] ?? 20), 5000));
        $orderBase = $this->orderQuery($filters);
        $summary = $orderBase
            ->field("
                COUNT(*) AS order_total_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN 1 ELSE 0 END) AS paid_order_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price ELSE 0 END) AS gmv,
                SUM(io.pay_price) AS order_amount,
                SUM(io.commission_money) AS commission_total,
                SUM(CASE WHEN io.settle_status = 1 THEN io.commission_money ELSE 0 END) AS settled_commission,
                SUM(CASE WHEN io.settle_status = 2 THEN io.commission_money ELSE 0 END) AS pending_commission,
                SUM(CASE WHEN io.settle_status = 3 THEN 1 ELSE 0 END) AS refund_order_count
            ")
            ->find();

        $clickQuery = $this->clickQuery($filters);
        $clicks = $clickQuery
            ->field("COUNT(*) AS click_pv, COUNT(DISTINCT CONCAT_WS('_', uv.ip, uv.user_agent)) AS click_uv")
            ->find();

        $refundQuery = $this->orderQuery($filters)
            ->join('store_refund_order r', 'r.order_id = io.order_id')
            ->where('r.status', 3);
        $refund = $refundQuery->sum('r.refund_price');
        $summary['click_pv'] = (int)($clicks['click_pv'] ?? 0);
        $summary['click_uv'] = (int)($clicks['click_uv'] ?? 0);
        $summary['refund_amount'] = (float)$refund;
        $summary['conversion_rate'] = (int)$summary['click_pv'] > 0
            ? round((int)$summary['order_total_count'] / (int)$summary['click_pv'] * 100, 2)
            : 0;

        $dateExpression = ($filters['date_basis'] ?? 'order') === 'payment'
            ? "DATE_FORMAT(so.pay_time, '%Y-%m-%d')"
            : "DATE_FORMAT(io.create_time, '%Y-%m-%d')";
        $trendRows = $this->orderQuery($filters)
            ->field("
                $dateExpression AS report_date,
                COUNT(*) AS order_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN 1 ELSE 0 END) AS paid_order_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price ELSE 0 END) AS gmv,
                SUM(io.commission_money) AS commission,
                0 AS refund_amount
            ")
            ->whereNotNull(($filters['date_basis'] ?? 'order') === 'payment' ? 'so.pay_time' : 'io.create_time')
            ->group($dateExpression)
            ->order('report_date ASC')
            ->select()
            ->toArray();
        $refundTrendRows = $this->orderQuery($filters)
            ->join('store_refund_order r', 'r.order_id = io.order_id')
            ->where('r.status', 3)
            ->field("$dateExpression AS report_date, SUM(r.refund_price) AS refund_amount")
            ->group($dateExpression)
            ->select()
            ->toArray();
        $refundByDate = [];
        foreach ($refundTrendRows as $row) {
            $refundByDate[$row['report_date']] = (float)$row['refund_amount'];
        }
        $clickTrendRows = $this->clickQuery($filters)
            ->field("DATE_FORMAT(uv.create_time, '%Y-%m-%d') AS report_date, COUNT(*) AS click_pv, COUNT(DISTINCT CONCAT_WS('_', uv.ip, uv.user_agent)) AS click_uv")
            ->group('report_date')
            ->order('report_date ASC')
            ->select()
            ->toArray();
        $clickTrend = [];
        foreach ($clickTrendRows as $row) {
            $clickTrend[$row['report_date']] = $row;
        }
        $trendByDate = [];
        foreach ($trendRows as $row) {
            $date = $row['report_date'];
            $trendByDate[$date] = [
                'date' => $date,
                'order_count' => (int)$row['order_count'],
                'paid_order_count' => (int)$row['paid_order_count'],
                'gmv' => (float)$row['gmv'],
                'commission' => (float)$row['commission'],
                'refund_amount' => $refundByDate[$date] ?? 0
            ];
        }

        foreach ($clickTrend as $date => $click) {
            if (!isset($trendByDate[$date])) {
                $trendByDate[$date] = [
                    'date' => $date,
                    'order_count' => 0,
                    'paid_order_count' => 0,
                    'gmv' => 0,
                    'commission' => 0,
                    'refund_amount' => $refundByDate[$date] ?? 0
                ];
            }
            $trendByDate[$date]['click_pv'] = (int)$click['click_pv'];
            $trendByDate[$date]['click_uv'] = (int)$click['click_uv'];
        }
        if (!empty($filters['date_start']) && !empty($filters['date_end'])) {
            $date = new \DateTimeImmutable($filters['date_start']);
            $endDate = new \DateTimeImmutable($filters['date_end']);
            while ($date <= $endDate) {
                $key = $date->format('Y-m-d');
                if (!isset($trendByDate[$key])) {
                    $trendByDate[$key] = [
                        'date' => $key,
                        'order_count' => 0,
                        'paid_order_count' => 0,
                        'gmv' => 0,
                        'commission' => 0,
                        'refund_amount' => $refundByDate[$key] ?? 0,
                        'click_pv' => 0,
                        'click_uv' => 0
                    ];
                }
                $date = $date->modify('+1 day');
            }
        }
        foreach ($trendByDate as &$trend) {
            $trend['click_pv'] = (int)($trend['click_pv'] ?? 0);
            $trend['click_uv'] = (int)($trend['click_uv'] ?? 0);
            $trend['conversion_rate'] = $trend['click_pv'] > 0
                ? round($trend['order_count'] / max(1, $trend['click_pv']) * 100, 2)
                : 0;
        }
        unset($trend);
        ksort($trendByDate);
        $trends = array_values($trendByDate);

        $channelExpr = "CASE WHEN io.attribution_type = 2 THEN COALESCE(NULLIF(i.channel, ''), '未设置渠道') ELSE COALESCE(NULLIF(l.utm_source, ''), '未设置渠道') END";
        $channelRows = $this->orderQuery($filters)
            ->field("
                $channelExpr AS channel,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN 1 ELSE 0 END) AS paid_order_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price ELSE 0 END) AS gmv,
                SUM(io.commission_money) AS commission,
                SUM(CASE WHEN io.settle_status = 3 THEN 1 ELSE 0 END) AS refund_order_count,
                COUNT(*) AS order_count
            ")
            ->group($channelExpr)
            ->select()
            ->toArray();
        $channelClicks = $this->clickQuery($filters)
            ->field("COALESCE(NULLIF(l.utm_source, ''), '未设置渠道') AS channel, COUNT(*) AS click_pv, COUNT(DISTINCT CONCAT_WS('_', uv.ip, uv.user_agent)) AS click_uv")
            ->group('channel')
            ->select()
            ->toArray();
        $clicksByChannel = [];
        foreach ($channelClicks as $row) {
            $clicksByChannel[$row['channel']] = $row;
        }
        $gmvTotal = array_sum(array_map(function ($row) { return (float)$row['gmv']; }, $channelRows));
        $commissionTotal = array_sum(array_map(function ($row) { return (float)$row['commission']; }, $channelRows));
        $channelsByName = [];
        foreach ($channelRows as $row) {
            $channelsByName[$row['channel']] = $row;
        }
        foreach ($clicksByChannel as $channel => $click) {
            if (!isset($channelsByName[$channel])) {
                $channelsByName[$channel] = [
                    'channel' => $channel,
                    'paid_order_count' => 0,
                    'gmv' => 0,
                    'commission' => 0,
                    'refund_order_count' => 0,
                    'order_count' => 0
                ];
            }
        }
        $allChannels = array_unique(array_filter(array_merge(
            Db::name('influencer_link')->distinct(true)->column('utm_source'),
            Db::name('influencer')->distinct(true)->column('channel')
        )));
        foreach ($allChannels as $channel) {
            if (isset($filters['channel']) && $filters['channel'] !== '' && $filters['channel'] !== $channel) {
                continue;
            }
            if (!isset($channelsByName[$channel])) {
                $channelsByName[$channel] = [
                    'channel' => $channel,
                    'paid_order_count' => 0,
                    'gmv' => 0,
                    'commission' => 0,
                    'refund_order_count' => 0,
                    'order_count' => 0
                ];
            }
        }
        $channels = [];
        foreach ($channelsByName as $channel => $row) {
            $click = $clicksByChannel[$channel] ?? [];
            $channels[] = array_merge($row, [
                'click_pv' => (int)($click['click_pv'] ?? 0),
                'click_uv' => (int)($click['click_uv'] ?? 0),
                'conversion_rate' => (int)($click['click_pv'] ?? 0) > 0
                    ? round((int)$row['order_count'] / (int)$click['click_pv'] * 100, 2)
                    : 0,
                'gmv_share' => $gmvTotal > 0 ? round((float)$row['gmv'] / $gmvTotal * 100, 2) : 0,
                'commission_share' => $commissionTotal > 0 ? round((float)$row['commission'] / $commissionTotal * 100, 2) : 0,
                'refund_rate' => (int)$row['order_count'] > 0 ? round((int)$row['refund_order_count'] / (int)$row['order_count'] * 100, 2) : 0
            ]);
        }

        $rankingPage = max(1, (int)($filters['ranking_page'] ?? 1));
        $rankingLimit = $reportLimit > 20 ? $reportLimit : 10;
        $rankingQuery = $this->orderQuery($filters)
            ->field("
                io.influencer_id,
                i.name,
                $channelExpr AS channel,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price ELSE 0 END) AS gmv,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN 1 ELSE 0 END) AS paid_order_count,
                SUM(io.commission_money) AS commission,
                SUM(CASE WHEN io.settle_status = 2 THEN io.commission_money ELSE 0 END) AS pending_commission,
                SUM(CASE WHEN io.settle_status = 3 THEN 1 ELSE 0 END) AS refund_order_count,
                COUNT(*) AS order_count
            ")
            ->group('io.influencer_id, i.name, channel');
        $rankingCount = (clone $rankingQuery)->count();
        $ranking = $rankingQuery
            ->order($this->sortField($filters) . ' ' . $this->sortDirection($filters))
            ->page($reportLimit > 20 ? 1 : $rankingPage, $rankingLimit)
            ->select()
            ->toArray();
        $clicksByInfluencer = $this->clickQuery($filters)
            ->field("l.influencer_id, COUNT(*) AS click_pv, COUNT(DISTINCT CONCAT_WS('_', uv.ip, uv.user_agent)) AS click_uv")
            ->group('l.influencer_id')
            ->select()
            ->toArray();
        $influencerClicks = [];
        foreach ($clicksByInfluencer as $row) {
            $influencerClicks[(int)$row['influencer_id']] = $row;
        }
        foreach ($ranking as &$row) {
            $influencerClick = $influencerClicks[(int)$row['influencer_id']] ?? [];
            $row['click_pv'] = (int)($influencerClick['click_pv'] ?? 0);
            $row['click_uv'] = (int)($influencerClick['click_uv'] ?? 0);
            $row['conversion_rate'] = (int)$row['click_pv'] > 0 ? round((int)$row['order_count'] / $row['click_pv'] * 100, 2) : 0;
            $row['refund_rate'] = (int)$row['order_count'] > 0 ? round((int)$row['refund_order_count'] / (int)$row['order_count'] * 100, 2) : 0;
        }
        unset($row);

        $linkPage = max(1, (int)($filters['link_page'] ?? 1));
        $linkLimit = $reportLimit > 20 ? $reportLimit : 10;
        $linksQuery = $this->orderQuery($filters)
            ->field("
                io.influencer_link_id,
                l.link_code,
                l.ref_url,
                i.name,
                $channelExpr AS channel,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN 1 ELSE 0 END) AS paid_order_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price ELSE 0 END) AS gmv,
                SUM(io.commission_money) AS commission,
                COUNT(*) AS order_count
            ")
            ->where('io.influencer_link_id', '>', 0)
            ->group('io.influencer_link_id, l.link_code, l.ref_url, i.name, channel');
        $linksCount = (clone $linksQuery)->count();
        $links = $linksQuery
            ->order($this->sortField($filters) . ' ' . $this->sortDirection($filters))
            ->page($reportLimit > 20 ? 1 : $linkPage, $linkLimit)
            ->select()
            ->toArray();
        $linkClicks = $this->clickQuery($filters)
            ->field("l.influencer_link_id, COUNT(*) AS click_pv, COUNT(DISTINCT CONCAT_WS('_', uv.ip, uv.user_agent)) AS click_uv")
            ->group('l.influencer_link_id')
            ->select()
            ->toArray();
        $linkClickMap = [];
        foreach ($linkClicks as $row) {
            $linkClickMap[(int)$row['influencer_link_id']] = $row;
        }
        foreach ($links as &$row) {
            $click = $linkClickMap[(int)$row['influencer_link_id']] ?? [];
            $row['click_pv'] = (int)($click['click_pv'] ?? 0);
            $row['click_uv'] = (int)($click['click_uv'] ?? 0);
            $row['conversion_rate'] = $row['click_pv'] > 0 ? round((int)$row['order_count'] / $row['click_pv'] * 100, 2) : 0;
        }
        unset($row);

        $productRows = $this->orderQuery($filters)
            ->join('store_order_product op', 'op.order_id = io.order_id')
            ->join('store_product p', 'p.product_id = op.product_id')
            ->field("
                op.product_id,
                p.store_name AS product_name,
                p.cate_id AS category_id,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price * op.product_price * op.product_num / NULLIF(IFNULL(io.commission_base, io.pay_price), 0) ELSE 0 END) AS gmv,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.commission_money * op.product_price * op.product_num / NULLIF(IFNULL(io.commission_base, io.pay_price), 0) ELSE 0 END) AS commission,
                COUNT(DISTINCT CASE WHEN io.settle_status IN (1, 2) THEN io.order_id END) AS paid_order_count,
                COUNT(DISTINCT CASE WHEN io.settle_status = 3 THEN io.order_id END) AS refund_order_count,
                COUNT(DISTINCT io.order_id) AS order_count
            ")
            ->group('op.product_id, p.store_name, p.cate_id')
            ->order('gmv DESC')
            ->limit($reportLimit)
            ->select()
            ->toArray();
        foreach ($productRows as &$row) {
            $row['refund_rate'] = (int)$row['order_count'] > 0
                ? round((int)$row['refund_order_count'] / (int)$row['order_count'] * 100, 2)
                : 0;
        }
        unset($row);

        $categoryRows = $this->orderQuery($filters)
            ->join('store_order_product op', 'op.order_id = io.order_id')
            ->join('store_product p', 'p.product_id = op.product_id')
            ->leftJoin('store_category c', 'c.store_category_id = p.cate_id')
            ->field("
                p.cate_id AS category_id,
                c.cate_name AS category_name,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price * op.product_price * op.product_num / NULLIF(IFNULL(io.commission_base, io.pay_price), 0) ELSE 0 END) AS gmv,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.commission_money * op.product_price * op.product_num / NULLIF(IFNULL(io.commission_base, io.pay_price), 0) ELSE 0 END) AS commission,
                COUNT(DISTINCT CASE WHEN io.settle_status IN (1, 2) THEN io.order_id END) AS paid_order_count,
                COUNT(DISTINCT CASE WHEN io.settle_status = 3 THEN io.order_id END) AS refund_order_count,
                COUNT(DISTINCT io.order_id) AS order_count
            ")
            ->group('p.cate_id, c.cate_name')
            ->order('gmv DESC')
            ->limit($reportLimit)
            ->select()
            ->toArray();
        foreach ($categoryRows as &$row) {
            $row['refund_rate'] = (int)$row['order_count'] > 0
                ? round((int)$row['refund_order_count'] / (int)$row['order_count'] * 100, 2)
                : 0;
        }
        unset($row);

        $orderQuery = $this->orderQuery($filters)
            ->field("io.order_id, io.order_sn, io.create_time, so.pay_time, io.influencer_id, i.name, i.ref_code, io.attribution_type, io.influencer_link_id, l.link_code, l.ref_url, $channelExpr AS channel, io.product_id, io.pay_price, io.commission_rate, io.commission_money, io.settle_status, so.status AS order_status")
            ->order('io.influencer_order_id DESC');
        $orderCount = (clone $orderQuery)->count();
        $orders = $orderQuery->page($page, $limit)->select()->toArray();
        $orderIds = array_map('intval', array_column($orders, 'order_id'));
        $refundsByOrder = [];
        $productNames = [];
        if ($orderIds) {
            $refundRows = Db::name('store_refund_order')
                ->whereIn('order_id', $orderIds)
                ->where('status', 3)
                ->field('order_id, SUM(refund_price) AS refund_amount')
                ->group('order_id')
                ->select()
                ->toArray();
            foreach ($refundRows as $row) {
                $refundsByOrder[(int)$row['order_id']] = (float)$row['refund_amount'];
            }
            $productIds = [];
            foreach ($orders as $order) {
                $productIds = array_merge($productIds, array_map('intval', explode(',', (string)$order['product_id'])));
            }
            $productIds = array_values(array_unique(array_filter($productIds)));
            if ($productIds) {
                $productNames = Db::name('store_product')
                    ->whereIn('product_id', $productIds)
                    ->column('store_name', 'product_id');
            }
        }
        foreach ($orders as &$order) {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string)$order['product_id']))));
            $order['product_name'] = implode(', ', array_filter(array_map(function ($id) use ($productNames) {
                return $productNames[$id] ?? '';
            }, $ids)));
            $order['refund_amount'] = $refundsByOrder[(int)$order['order_id']] ?? 0;
        }
        unset($order);

        $influencers = Db::name('influencer')->field('influencer_id, name')->order('name ASC')->select()->toArray();
        $channelOptions = $allChannels;
        $settlementAmounts = $this->orderQuery($filters)
            ->field("
                SUM(CASE WHEN io.settle_status = 0 THEN io.commission_money ELSE 0 END) AS unpaid_commission,
                SUM(CASE WHEN io.settle_status = 2 THEN io.commission_money ELSE 0 END) AS pending_settlement_commission,
                SUM(CASE WHEN io.settle_status = 1 THEN io.commission_money ELSE 0 END) AS pending_withdrawal_commission
            ")
            ->find();
        $refundedCommission = $this->orderQuery($filters)
            ->join('influencer_bill b', 'b.link_id = io.order_id AND b.type = 3')
            ->sum('b.amount');
        $withdrawalAmounts = Db::name('influencer_financial')
            ->where('status', 1)
            ->when(!empty($filters['influencer_id']), function ($query) use ($filters) {
                $query->where('influencer_id', (int)$filters['influencer_id']);
            })
            ->when(!empty($filters['date_start']), function ($query) use ($filters) {
                $query->where('create_time', '>=', $filters['date_start'] . ' 00:00:00');
            })
            ->when(!empty($filters['date_end']), function ($query) use ($filters) {
                $query->where('create_time', '<=', $filters['date_end'] . ' 23:59:59');
            })
            ->field("
                SUM(CASE WHEN financial_status = 0 THEN money ELSE 0 END) AS pending_payment_amount,
                SUM(CASE WHEN financial_status = 1 THEN money ELSE 0 END) AS paid_amount
            ")
            ->find();
        $settlements = [
            'unpaid_commission' => (float)($settlementAmounts['unpaid_commission'] ?? 0),
            'pending_settlement_commission' => (float)($settlementAmounts['pending_settlement_commission'] ?? 0),
            'pending_withdrawal_commission' => (float)($settlementAmounts['pending_withdrawal_commission'] ?? 0),
            'refunded_commission' => (float)$refundedCommission,
            'pending_payment_amount' => (float)($withdrawalAmounts['pending_payment_amount'] ?? 0),
            'paid_amount' => (float)($withdrawalAmounts['paid_amount'] ?? 0)
        ];
        $commissionBills = Db::name('influencer_bill')
            ->alias('b')
            ->leftJoin('influencer i', 'i.influencer_id = b.influencer_id')
            ->field('b.influencer_bill_id, b.influencer_id, i.name, b.type, b.amount, b.balance, b.link_id, b.create_time')
            ->when(!empty($filters['date_start']), function ($query) use ($filters) {
                $query->where('b.create_time', '>=', $filters['date_start'] . ' 00:00:00');
            })
            ->when(!empty($filters['date_end']), function ($query) use ($filters) {
                $query->where('b.create_time', '<=', $filters['date_end'] . ' 23:59:59');
            })
            ->order('b.influencer_bill_id DESC')
            ->limit($reportLimit)
            ->select()
            ->toArray();
        $withdrawalRows = Db::name('influencer_financial')
            ->alias('f')
            ->leftJoin('influencer i', 'i.influencer_id = f.influencer_id')
            ->field('f.influencer_financial_id, f.influencer_id, i.name, f.money, f.status, f.financial_status, f.create_time, f.audit_time')
            ->when(!empty($filters['influencer_id']), function ($query) use ($filters) {
                $query->where('f.influencer_id', (int)$filters['influencer_id']);
            })
            ->when(!empty($filters['date_start']), function ($query) use ($filters) {
                $query->where('f.create_time', '>=', $filters['date_start'] . ' 00:00:00');
            })
            ->when(!empty($filters['date_end']), function ($query) use ($filters) {
                $query->where('f.create_time', '<=', $filters['date_end'] . ' 23:59:59');
            })
            ->order('f.influencer_financial_id DESC')
            ->limit($reportLimit)
            ->select()
            ->toArray();
        $withdrawals = Db::name('influencer_financial')
            ->field("
                SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN status = 0 THEN money ELSE 0 END) AS pending_amount,
                SUM(CASE WHEN status = 1 AND financial_status = 1 THEN 1 ELSE 0 END) AS paid_count,
                SUM(CASE WHEN status = 1 AND financial_status = 1 THEN money ELSE 0 END) AS paid_amount,
                SUM(CASE WHEN status = -1 THEN 1 ELSE 0 END) AS rejected_count
            ")
            ->when(!empty($filters['influencer_id']), function ($query) use ($filters) {
                $query->where('influencer_id', (int)$filters['influencer_id']);
            })
            ->when(!empty($filters['date_start']), function ($query) use ($filters) {
                $query->where('create_time', '>=', $filters['date_start'] . ' 00:00:00');
            })
            ->when(!empty($filters['date_end']), function ($query) use ($filters) {
                $query->where('create_time', '<=', $filters['date_end'] . ' 23:59:59');
            })
            ->find();

        return [
            'summary' => $summary,
            'trends' => $trends,
            'channels' => $channels,
            'ranking' => ['list' => $ranking, 'count' => (int)$rankingCount, 'page' => $rankingPage, 'limit' => $rankingLimit],
            'links' => ['list' => $links, 'count' => (int)$linksCount, 'page' => $linkPage, 'limit' => $linkLimit],
            'products' => $productRows,
            'categories' => $categoryRows,
            'funnel' => [
                'click_uv' => (int)$summary['click_uv'],
                'orders' => (int)$summary['order_total_count'],
                'paid_orders' => (int)$summary['paid_order_count']
            ],
            'orders' => ['list' => $orders, 'count' => (int)$orderCount],
            'commission_bills' => $commissionBills,
            'withdrawal_rows' => $withdrawalRows,
            'settlements' => $settlements,
            'withdrawals' => $withdrawals,
            'options' => [
                'influencers' => $influencers,
                'channels' => array_values(array_filter($channelOptions))
            ]
        ];
    }

    public function influencerSummary(array $filters): array
    {
        $summary = $this->orderQuery($filters)
            ->field("
                COUNT(DISTINCT CASE WHEN io.settle_status IN (1, 2) THEN io.order_id END) AS paid_order_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN IFNULL(io.commission_base, io.pay_price) ELSE 0 END) AS paid_amount,
                SUM(CASE WHEN io.settle_status = 1 THEN io.commission_money ELSE 0 END) AS released_commission,
                SUM(CASE WHEN io.settle_status = 2 THEN io.commission_money ELSE 0 END) AS pending_settlement_commission,
                COUNT(DISTINCT CASE WHEN io.settle_status = 3 THEN io.order_id END) AS refund_order_count
            ")
            ->find();
        $visitSummary = $this->clickQuery($filters)
            ->field("COUNT(DISTINCT CONCAT_WS('_', uv.ip, uv.user_agent)) AS visitor_count")
            ->find();
        $visitors = (int)($visitSummary['visitor_count'] ?? 0);
        $linkPaidSummary = $this->orderQuery($filters)
            ->whereIn('io.attribution_type', [0, 1])
            ->whereIn('io.settle_status', [1, 2])
            ->field('COUNT(DISTINCT io.order_id) AS paid_order_count')
            ->find();
        $linkPaidOrders = (int)($linkPaidSummary['paid_order_count'] ?? 0);
        $refundAmount = (float)$this->orderQuery($filters)
            ->join('store_refund_order r', 'r.order_id = io.order_id')
            ->where('r.status', 3)
            ->sum('r.refund_price');
        $paidOrderCount = (int)($summary['paid_order_count'] ?? 0);
        $releasedCommission = (float)($summary['released_commission'] ?? 0);
        $pendingSettlementCommission = (float)($summary['pending_settlement_commission'] ?? 0);
        return [
            'paid_order_count' => $paidOrderCount,
            'paid_amount' => (float)($summary['paid_amount'] ?? 0),
            'visitor_count' => $visitors,
            'conversion_rate' => $visitors > 0 ? round($linkPaidOrders / $visitors * 100, 2) : 0,
            'refund_order_count' => (int)($summary['refund_order_count'] ?? 0),
            'refund_amount' => $refundAmount,
            'pending_settlement_commission' => $pendingSettlementCommission,
            'released_commission' => $releasedCommission,
            'commission_amount' => round($pendingSettlementCommission + $releasedCommission, 2)
        ];
    }

    private function sortField(array $filters): string
    {
        $allowed = ['gmv', 'commission', 'paid_order_count'];
        $field = $filters['sort_by'] ?? 'gmv';
        return in_array($field, $allowed, true) ? $field : 'gmv';
    }

    private function sortDirection(array $filters): string
    {
        return ($filters['sort_order'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
    }
}
