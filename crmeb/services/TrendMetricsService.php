<?php


namespace crmeb\services;

use think\facade\Db;

class TrendMetricsService
{
    public function getTrendData(string $startDateTime, string $endDateTime, string $groupBy, ?string $compareStart = null, ?string $compareEnd = null): array
    {
        $current = $this->getGroupedMetrics($startDateTime, $endDateTime, $groupBy);
        $currentSummary = $this->getPeriodSummary($startDateTime, $endDateTime);

        $compare = null;
        $compareSummary = null;
        if ($compareStart && $compareEnd) {
            preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $compareStart, $matches);
            $compareStart = $matches[0];
            preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $compareEnd, $matches);
            $compareEnd = $matches[0];
            $compare = $this->getGroupedMetrics($compareStart, $compareEnd, $groupBy);
            $compareSummary = $this->getPeriodSummary($compareStart, $compareEnd);
        }

        return [
            'current_period' => [
                'label'   => $this->formatPeriodLabel($startDateTime, $endDateTime, $groupBy),
                'data'    => $current,
                'summary' => $currentSummary,
            ],
            'compare_period' => $compare ? [
                'label'   => $this->formatPeriodLabel($compareStart, $compareEnd, $groupBy),
                'data'    => $compare,
                'summary' => $compareSummary,
            ] : null,
        ];
    }

    private function getAvgStaySeconds(string $start, string $end): int
    {
        $sql = "SELECT ip, user_agent,
                   MIN(create_time) as first_time,
                   MAX(create_time) as last_time
            FROM eb_user_visit
            WHERE create_time BETWEEN :start AND :end
              AND ip IS NOT NULL AND ip != ''
            GROUP BY ip, user_agent
            HAVING first_time < last_time";
        $sessions = Db::query($sql, ['start' => $start, 'end' => $end]);
        $total = 0;
        $count = 0;
        foreach ($sessions as $s) {
            $duration = strtotime($s['last_time']) - strtotime($s['first_time']);
            if ($duration > 0) {
                $total += $duration;
                $count++;
            }
        }
        return $count ? intval($total / $count) : 0;
    }

    private function getPeriodSummary(string $start, string $end): array
    {
        // 独立访客（按 uid 去重）
        $uniqueVisitors = Db::name('user_visit')
            ->whereBetweenTime('create_time', $start, $end)
            ->where('ip', '<>', '')
            ->group('ip')
            ->count();

        // 新客户（注册用户数）
        $newCustomers = Db::name('user')
            ->whereBetweenTime('create_time', $start, $end)
            ->where(function ($query) {
                $query->whereNotNull('email')->where('email', '<>', '')
                    ->whereOr(function ($q) {
                        $q->whereNotNull('phone')->where('phone', '<>', '');
                    });
            })
            ->count();

        // 支付订单数（已支付）
        $paidOrders = Db::name('store_order')
            ->where('paid', 2)
            ->whereBetweenTime('create_time', $start, $end)
            ->count();

        // 支付订单数（未支付）
        $unpaid_orders = Db::name('store_order')
            ->where('paid', 0)
            ->whereBetweenTime('create_time', $start, $end)
            ->count();

        // 支付金额
        $paidAmount = Db::name('store_order')
            ->where('paid', 2)
            ->whereBetweenTime('create_time', $start, $end)
            ->sum('pay_price');
        $paidAmount = round($paidAmount, 2);

        // 下单人数（去重）
        $orderUsers = Db::name('store_order')
            ->whereBetweenTime('create_time', $start, $end)
            ->group('uid')
            ->count();

        // 支付人数（去重）
        $paidUsers = Db::name('store_order')
            ->where('paid', 2)
            ->whereBetweenTime('create_time', $start, $end)
            ->group('uid')
            ->count();

        // 总加购次数（不去重）
        $totalAddCarts = Db::name('store_cart')
            ->whereBetweenTime('create_time', $start, $end)
            ->count();

        // 加购人数（去重）
        $addCartUsers = Db::name('store_cart')
            ->whereBetweenTime('create_time', $start, $end)
            ->group('uid')
            ->count();

        // 到达结账页次数（content like '%/order_confirm%'）
        $checkoutPageVisits = Db::name('user_visit')
            ->whereBetweenTime('create_time', $start, $end)
            ->where('content', 'like', '%/order_confirm%')
            ->count();

        // 到达结账页人数（去重）
        $checkoutPageUsers = Db::name('user_visit')
            ->whereBetweenTime('create_time', $start, $end)
            ->where('content', 'like', '%/order_confirm%')
            ->where('ip', '<>', '')
            ->group('ip')
            ->count();

        // 平均访问时长（复用已有计算逻辑）
        $avgStaySeconds = $this->getAvgStaySeconds($start, $end); // 假设 KeyMetricsService 中有此方法，可以复制过来

        // 访问次数（总 PV，不去重）
        $pageViews = Db::name('user_visit')
            ->whereBetweenTime('create_time', $start, $end)
            ->count();

        // 总访问页面数（所有记录数）
        $sessionSql = "SELECT COUNT(DISTINCT CONCAT(ip, '-', user_agent)) as sessions
                   FROM eb_user_visit
                   WHERE create_time BETWEEN '{$start}' AND '{$end}'";
        $sessionResult = Db::query($sessionSql);
        $totalSessions = $sessionResult[0]['sessions'] ?? 0;
        $pagePerVisit = $pageViews;
        $totalPageViews = $totalSessions > 0 ? round($pagePerVisit / $totalSessions, 2) : 0;
        //$totalPageViews = $pageViews > 0 ? round($pageViews / $uniqueVisitors, 2) : 0;

        return [
            'unique_visitors'     => $uniqueVisitors,
            'new_customers'       => $newCustomers,
            'paid_orders'         => $paidOrders,
            'unpaid_orders'       => $unpaid_orders,
            'paid_amount'         => $paidAmount,
            'order_users'         => $orderUsers,
            'paid_users'          => $paidUsers,
            'total_add_carts'     => $totalAddCarts,
            'add_cart_users'      => $addCartUsers,
            'checkout_page_visits'=> $checkoutPageVisits,
            'checkout_page_users' => $checkoutPageUsers,
            'avg_stay_seconds'    => $avgStaySeconds,
            'page_views'          => $pageViews,
            'totalPageViews'      => $totalPageViews,
            'start'      => $start,
            'end'      => $end,
        ];
    }

    private function getGroupedMetrics(string $start, string $end, string $groupBy): array
    {
        $dateFormat = $this->getDateFormat($groupBy);

        // 1. 已支付订单数
        $paidOrdersSql = "SELECT DATE_FORMAT(DATE_SUB(o.pay_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(*) as paid_orders
                      FROM eb_store_order o
                      WHERE o.paid = 2 AND o.pay_time BETWEEN '{$start}' AND '{$end}'
                      GROUP BY period";
        $paidOrdersRaw = Db::query($paidOrdersSql);
        $paidOrdersMap = array_column($paidOrdersRaw, 'paid_orders', 'period');

        // 2. 未支付订单数
        $unpaidOrdersSql = "SELECT DATE_FORMAT(DATE_SUB(o.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(*) as unpaid_orders
                        FROM eb_store_order o
                        WHERE o.paid = 0 AND o.create_time BETWEEN '{$start}' AND '{$end}'
                        GROUP BY period";
        $unpaidOrdersRaw = Db::query($unpaidOrdersSql);
        $unpaidOrdersMap = array_column($unpaidOrdersRaw, 'unpaid_orders', 'period');

        // 3. 新客户数（注册用户）
        $visitorsSql = "SELECT DATE_FORMAT(DATE_SUB(u.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(*) as visitors
                FROM eb_user u
                WHERE u.create_time BETWEEN '{$start}' AND '{$end}'
                  AND (u.email IS NOT NULL AND u.email != '' OR u.phone IS NOT NULL AND u.phone != '')
                GROUP BY period";
        $visitorsRaw = Db::query($visitorsSql);
        $visitorsMap = array_column($visitorsRaw, 'visitors', 'period');

        // 4. 每次访问页面数 (PV/会话)
        $pvSql = "SELECT DATE_FORMAT(DATE_SUB(uv.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period,
                     COUNT(*) as total_pv,
                     COUNT(DISTINCT CONCAT(uv.ip, '-', uv.user_agent)) as sessions
              FROM eb_user_visit uv
              WHERE uv.create_time BETWEEN '{$start}' AND '{$end}'
              GROUP BY period";
        $pvRaw = Db::query($pvSql);
        $pvMap = [];
        foreach ($pvRaw as $row) {
            $avg = $row['sessions'] > 0 ? round($row['total_pv'] / $row['sessions'], 2) : 0;
            $pvMap[$row['period']] = $avg;
        }

        // 5. 加购总次数
        $addCartSql = "SELECT DATE_FORMAT(DATE_SUB(c.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(*) as add_carts
                   FROM eb_store_cart c
                   INNER JOIN eb_user u ON c.uid = u.uid
                   WHERE c.create_time BETWEEN '{$start}' AND '{$end}'
                   GROUP BY period";
        $addCartRaw = Db::query($addCartSql);
        $addCartMap = array_column($addCartRaw, 'add_carts', 'period');

        // 6. 加购人数（按用户ID去重）
        $addCartPeopleSql = "SELECT DATE_FORMAT(DATE_SUB(c.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(DISTINCT u.uid) as add_cart_people
                         FROM eb_store_cart c
                         INNER JOIN eb_user u ON c.uid = u.uid
                         WHERE c.create_time BETWEEN '{$start}' AND '{$end}'
                         GROUP BY period";
        $addCartPeopleRaw = Db::query($addCartPeopleSql);
        $addCartPeopleMap = array_column($addCartPeopleRaw, 'add_cart_people', 'period');

        // 7. 到达结账页次数
        $checkoutPageSql = "SELECT DATE_FORMAT(DATE_SUB(uv.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(*) as checkout_page_visits
                        FROM eb_user_visit uv
                        WHERE uv.create_time BETWEEN '{$start}' AND '{$end}'
                          AND uv.content LIKE '%/order_confirm%'
                        GROUP BY period";
        $checkoutPageRaw = Db::query($checkoutPageSql);
        $checkoutPageMap = array_column($checkoutPageRaw, 'checkout_page_visits', 'period');

        // 8. 到达结账页人数（按IP去重）
        $checkoutPagePeopleSql = "SELECT DATE_FORMAT(DATE_SUB(uv.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(DISTINCT uv.ip) as checkout_page_people
                              FROM eb_user_visit uv
                              WHERE uv.create_time BETWEEN '{$start}' AND '{$end}'
                                AND uv.content LIKE '%/order_confirm%'
                                AND uv.ip IS NOT NULL AND uv.ip != ''
                              GROUP BY period";
        $checkoutPagePeopleRaw = Db::query($checkoutPagePeopleSql);
        $checkoutPagePeopleMap = array_column($checkoutPagePeopleRaw, 'checkout_page_people', 'period');

        // 9. 支付成功人数（按用户ID去重）
        $paidPeopleSql = "SELECT DATE_FORMAT(DATE_SUB(o.pay_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(DISTINCT u.uid) as paid_people
                      FROM eb_store_order o
                      INNER JOIN eb_user u ON o.uid = u.uid
                      WHERE o.paid = 2 AND o.pay_time BETWEEN '{$start}' AND '{$end}'
                      GROUP BY period";
        $paidPeopleRaw = Db::query($paidPeopleSql);
        $paidPeopleMap = array_column($paidPeopleRaw, 'paid_people', 'period');

        // 10. 平均访问持续时间
        $avgStaySql = "SELECT period, AVG(session_duration) as avg_stay
                   FROM (
                       SELECT DATE_FORMAT(DATE_SUB(uv.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period,
                              TIMESTAMPDIFF(SECOND, MIN(uv.create_time), MAX(uv.create_time)) as session_duration
                       FROM eb_user_visit uv
                       WHERE uv.create_time BETWEEN '{$start}' AND '{$end}'
                         AND uv.ip IS NOT NULL AND uv.ip != ''
                       GROUP BY period, uv.ip, uv.user_agent
                       HAVING session_duration > 0
                   ) AS sessions
                   GROUP BY period";
        $avgStayRaw = Db::query($avgStaySql);
        $avgStayMap = [];
        foreach ($avgStayRaw as $row) {
            $avgStayMap[$row['period']] = round($row['avg_stay'], 0);
        }

        // 11. 独立访客（按IP去重）
        $uniqueVisitorsSql = "SELECT DATE_FORMAT(DATE_SUB(uv.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(DISTINCT uv.ip) as unique_visitors
                          FROM eb_user_visit uv
                          WHERE uv.create_time BETWEEN '{$start}' AND '{$end}'
                            AND uv.ip IS NOT NULL AND uv.ip != ''
                          GROUP BY period";
        $uniqueVisitorsRaw = Db::query($uniqueVisitorsSql);
        $uniqueVisitorsMap = array_column($uniqueVisitorsRaw, 'unique_visitors', 'period');

        // 12. 访问次数（总PV）
        $pageViewsSql = "SELECT DATE_FORMAT(DATE_SUB(uv.create_time, INTERVAL 14 HOUR), '{$dateFormat}') as period, COUNT(*) as page_views
                     FROM eb_user_visit uv
                     WHERE uv.create_time BETWEEN '{$start}' AND '{$end}'
                     GROUP BY period";
        $pageViewsRaw = Db::query($pageViewsSql);
        $pageViewsMap = array_column($pageViewsRaw, 'page_views', 'period');

        // 收集所有 period
        $allPeriods = array_unique(array_merge(
            array_keys($paidOrdersMap),
            array_keys($unpaidOrdersMap),
            array_keys($visitorsMap),
            array_keys($pvMap),
            array_keys($addCartMap),
            array_keys($addCartPeopleMap),
            array_keys($checkoutPageMap),
            array_keys($checkoutPagePeopleMap),
            array_keys($paidPeopleMap),
            array_keys($avgStayMap),
            array_keys($uniqueVisitorsMap),
            array_keys($pageViewsMap)
        ));
        sort($allPeriods);

        $result = [];
        foreach ($allPeriods as $period) {
            $visitors = $visitorsMap[$period] ?? 0;
            $addCartPeople = $addCartPeopleMap[$period] ?? 0;
            $checkoutPagePeople = $checkoutPagePeopleMap[$period] ?? 0;
            $paidOrders = $paidOrdersMap[$period] ?? 0;
            $checkoutPageVisits = $checkoutPageMap[$period] ?? 0;
            $uniqueVisitors = $uniqueVisitorsMap[$period] ?? 0;

            $addCartRate = $uniqueVisitors > 0 ? round(($addCartPeople / $uniqueVisitors) * 100, 2) : 0;
            $checkoutPageRate = $uniqueVisitors > 0 ? round(($checkoutPagePeople / $uniqueVisitors) * 100, 2) : 0;
            $completedRate = $checkoutPagePeople > 0 ? round(($paidOrders / $checkoutPagePeople) * 100, 2) : 0;

            $result[] = [
                'date'                     => $period,
                'visitors'                 => $visitors,
                'unpaid_orders'            => $unpaidOrdersMap[$period] ?? 0,
                'paid_orders'              => $paidOrders,
                'page_per_visit'           => $pvMap[$period] ?? 0,
                'add_cart_people'          => $addCartPeople,
                'add_carts'                => $addCartMap[$period] ?? 0,
                'add_cart_rate'            => $addCartRate,
                'checkout_page_people'     => $checkoutPagePeople,
                'checkout_page_visits'     => $checkoutPageVisits,
                'checkout_page_rate'       => $checkoutPageRate,
                'completed_checkout_people'=> $paidPeopleMap[$period] ?? 0,
                'completed_checkout_count' => $paidOrders,
                'completed_checkout_rate'  => $completedRate,
                'avg_stay_duration'        => $avgStayMap[$period] ?? 0,
                'unique_visitors'          => $uniqueVisitorsMap[$period] ?? 0,
                'page_views'               => $pageViewsMap[$period] ?? 0,
            ];
        }
        return $result;
    }

    private function getDateFormat(string $groupBy): string
    {
        switch ($groupBy) {
            case 'hour': return '%Y-%m-%d %H:00:00';
            case 'day': return '%Y-%m-%d';
            case 'week': return '%Y-%u';
            case 'month': return '%Y-%m';
            case 'year': return '%Y';   // 新增年份格式
            default: return '%Y-%m-%d';
        }
    }

    private function formatPeriodLabel(string $startDateTime, string $endDateTime, string $groupBy): string
    {
        $startDate = substr($startDateTime, 0, 10);
        $endDate = substr($endDateTime, 0, 10);
        if ($groupBy === 'day') {
            return $startDate . ' - ' . $endDate;
        }
        if ($groupBy === 'week') {
            $startWeek = (int)date('W', strtotime($startDate));
            $endWeek = (int)date('W', strtotime($endDate));
            if ($startWeek === $endWeek) {
                return "第{$startWeek}周 ({$startDate} 至 {$endDate})";
            } else {
                return "{$startDate} 至 {$endDate}";
            }
        }
        if ($groupBy === 'month') {
            return date('Y年m月', strtotime($startDate));
        }
        if ($groupBy === 'hour') {
            return substr($startDateTime, 0, 16) . ' - ' . substr($endDateTime, 0, 16);
        }
        if ($groupBy === 'year') {
            return $startDate . ' 至 ' . $endDate;
        }
        return $startDate . ' 至 ' . $endDate;
    }
}