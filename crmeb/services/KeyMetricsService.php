<?php


namespace crmeb\services;

use think\facade\Db;

class KeyMetricsService
{
    /**
     * 获取关键指标（暂时去掉环比，只返回当前周期汇总）
     */
    public function getMetrics(string $startDateTime, string $endDateTime, ?string $compareStartDateTime = null, ?string $compareEndDateTime = null): array
    {
        $current = $this->calcMetrics($startDateTime, $endDateTime);
        // 环比数据暂时全部置为0，不计算真实环比
        $ratio = [];
        foreach ($current as $key => $value) {
            if (in_array($key, ['avg_stay_formatted', 'start_date', 'end_date'])) {
                continue;
            }
            $ratio[$key] = 0;
        }
        return [
            'current'   => $current,
            'previous'  => [],   // 不返回对比数据
            'ratio'     => $ratio,
        ];
    }

    /**
     * 计算一个时间段内的所有指标（汇总数据）
     */
    protected function calcMetrics(string $start, string $end): array
    {
        $uniqueVisitor = $this->getUniqueVisitor($start, $end);
        $avgStaySeconds = $this->getAvgStaySeconds($start, $end);
        $addCartUniqueVisitor = $this->getAddCartUniqueVisitor($start, $end);
        $initCheckoutUsers = $this->getInitCheckoutUniqueVisitor($start, $end);
        $paidUniqueVisitor = $this->getPaidUniqueVisitor($start, $end);
        $totalPaidOrders = $this->getTotalPaidOrders($start, $end);
        [$newUserOrders, $oldUserOrders] = $this->getNewOldUserPaidOrders($start, $end);

        $addCartConversion = $uniqueVisitor ? round(($addCartUniqueVisitor / $uniqueVisitor) * 100, 2) : 0;
        $visitorConversion = $uniqueVisitor ? round(($paidUniqueVisitor / $uniqueVisitor) * 100, 2) : 0;
        $checkoutLossRate = $initCheckoutUsers ? round((($initCheckoutUsers - $paidUniqueVisitor) / $initCheckoutUsers) * 100, 2) : 0;

        $startDate = substr($start, 0, 10);
        $endDate = substr($end, 0, 10);

        return [
            'start_date'            => $startDate,
            'end_date'              => $endDate,
            'unique_visitor'        => $uniqueVisitor,
            'avg_stay_seconds'      => $avgStaySeconds,
            'avg_stay_formatted'    => $this->secondsToTime($avgStaySeconds),
            'add_cart_conversion'   => $addCartConversion,
            'checkout_loss_rate'    => $checkoutLossRate,
            'visitor_conversion'    => $visitorConversion,
            'new_user_paid_orders'  => $newUserOrders,
            'old_user_paid_orders'  => $oldUserOrders,
            'unique_paid_users'     => $paidUniqueVisitor,
            'total_paid_orders'     => $totalPaidOrders,
        ];
    }

    // ---------- 私有查询方法（无时区转换）----------
    private function getUniqueVisitor(string $start, string $end): int
    {
        $sql = "SELECT COUNT(DISTINCT ip) as cnt
            FROM eb_user_visit
            WHERE create_time BETWEEN :start AND :end
              AND ip IS NOT NULL AND ip != ''";
        $result = Db::query($sql, ['start' => $start, 'end' => $end]);
        return (int)($result[0]['cnt'] ?? 0);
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

    private function getAddCartUniqueVisitor(string $start, string $end): int
    {
        $sql = "SELECT COUNT(DISTINCT u.last_ip) as cnt
                FROM eb_store_cart c
                INNER JOIN eb_user u ON c.uid = u.uid
                WHERE c.create_time BETWEEN :start AND :end
                  AND u.last_ip IS NOT NULL AND u.last_ip != ''";
        $result = Db::query($sql, ['start' => $start, 'end' => $end]);
        return (int)($result[0]['cnt'] ?? 0);
    }

    private function getInitCheckoutUniqueVisitor(string $start, string $end): int
    {
        // 订单表中的创建时间字段为 create_time
        $sql = "SELECT COUNT(DISTINCT u.last_ip) as cnt
                FROM eb_store_order o
                INNER JOIN eb_user u ON o.uid = u.uid
                WHERE o.create_time BETWEEN :start AND :end
                  AND u.last_ip IS NOT NULL AND u.last_ip != ''";
        $result = Db::query($sql, ['start' => $start, 'end' => $end]);
        return (int)($result[0]['cnt'] ?? 0);
    }

    private function getPaidUniqueVisitor(string $start, string $end): int
    {
        $sql = "SELECT COUNT(DISTINCT u.last_ip) as cnt
                FROM eb_store_order o
                INNER JOIN eb_user u ON o.uid = u.uid
                WHERE o.paid = 2
                  AND o.pay_time BETWEEN :start AND :end
                  AND u.last_ip IS NOT NULL AND u.last_ip != ''";
        $result = Db::query($sql, ['start' => $start, 'end' => $end]);
        return (int)($result[0]['cnt'] ?? 0);
    }

    private function getTotalPaidOrders(string $start, string $end): int
    {
        return Db::name('store_order')
            ->where('paid', 2)
            ->whereBetweenTime('pay_time', $start, $end)
            ->count();
    }

    private function getNewOldUserPaidOrders(string $start, string $end): array
    {
        $orders = Db::name('store_order')
            ->where('paid', 2)
            ->whereBetweenTime('pay_time', $start, $end)
            ->field('uid, pay_time')
            ->select()
            ->toArray();

        if (empty($orders)) {
            return [0, 0];
        }

        $uids = array_unique(array_column($orders, 'uid'));
        $firstPayMap = Db::name('store_order')
            ->where('paid', 2)
            ->whereIn('uid', $uids)
            ->field('uid, MIN(pay_time) as first_pay')
            ->group('uid')
            ->select()
            ->column('first_pay', 'uid');

        $newCount = 0;
        $oldCount = 0;
        $rangeStart = strtotime($start);
        $rangeEnd   = strtotime($end);
        foreach ($orders as $order) {
            $firstPay = $firstPayMap[$order['uid']] ?? null;
            if ($firstPay) {
                $firstPayTime = strtotime($firstPay);
                if ($firstPayTime >= $rangeStart && $firstPayTime <= $rangeEnd) {
                    $newCount++;
                } else {
                    $oldCount++;
                }
            } else {
                $newCount++;
            }
        }
        return [$newCount, $oldCount];
    }

    // ---------- 辅助方法 ----------
    private function secondsToTime(int $seconds): string
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }
}
