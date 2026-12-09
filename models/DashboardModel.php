<?php

class DashboardModel extends BaseModel
{
    protected $table = 'orders';

    /**
     * Includes return requests only while still recorded as paid; completed returns are marked returned/refunded.
     */
    private function paidSalesOrderFilter(array &$params)
    {
        $statuses = [
            'pending',
            'processing',
            'shipping',
            'completed',
            'return_request',
            'return_accepted',
            'return_rejected',
        ];
        $placeholders = [];

        foreach ($statuses as $index => $status) {
            $placeholder = ':eligible_status_' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $status;
        }

        return "o.payment_status = 'paid' AND o.order_status IN (" . implode(', ', $placeholders) . ')';
    }

    public function countOrders()
    {
        try {
            $statement = $this->pdo->query('SELECT COUNT(*) FROM ' . $this->table);

            return (int) $statement->fetchColumn();
        } catch (Throwable $e) {
            throw new RuntimeException('Không thể tải tổng số đơn hàng cho Dashboard.', 0, $e);
        }
    }

    public function getPaidSalesSummary()
    {
        $params = [];
        $salesFilter = $this->paidSalesOrderFilter($params);

        $sql = 'SELECT '
             . 'COALESCE(SUM(items.quantity), 0) AS total_quantity, '
             . 'COALESCE(SUM(o.total_amount), 0) AS total_revenue '
             . 'FROM ' . $this->table . ' o '
             . 'INNER JOIN (SELECT order_id, SUM(quantity) AS quantity FROM order_items GROUP BY order_id) items '
             . 'ON items.order_id = o.order_id '
             . 'WHERE ' . $salesFilter;

        try {
            $statement = $this->pdo->prepare($sql);
            foreach ($params as $placeholder => $value) {
                $statement->bindValue($placeholder, $value);
            }
            $statement->execute();
            $summary = $statement->fetch(PDO::FETCH_ASSOC);

            if (!is_array($summary)) {
                throw new RuntimeException('Truy vấn không trả về dữ liệu thống kê.');
            }

            return [
                'total_quantity' => (int) $summary['total_quantity'],
                'total_revenue' => (float) $summary['total_revenue'],
            ];
        } catch (Throwable $e) {
            throw new RuntimeException('Không thể tải thống kê sản phẩm đã bán và doanh thu.', 0, $e);
        }
    }
}
