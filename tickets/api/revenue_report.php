<?php
header("Content-Type: application/json; charset=UTF-8");

// Mock API for ERP-style Revenue Report
// Hỗ trợ truy vấn báo cáo doanh thu chi tiết theo ngày/tuần/tháng và lấy danh sách hóa đơn theo ngày.

$action = $_GET['action'] ?? 'get_report';

// 1. API TRẢ VỀ CHI TIẾT HÓA ĐƠN TRONG NGÀY (DRILL-DOWN)
if ($action === 'get_day_details') {
    $day = $_GET['day'] ?? date('Y-m-d');
    $formattedDay = date('d/m/Y', strtotime($day));
    
    // Tạo danh sách đơn hàng giả lập cho ngày được chọn
    // Sử dụng mã hóa ngày để kết quả sinh ra là cố định cho ngày đó
    $seed = crc32($day);
    srand($seed);
    
    $numOrders = rand(4, 9);
    $orders = [];
    
    $customers = [
        "Nguyễn Đức Anh", "Trần Thị Mai", "Lê Hoàng Nam", "Phạm Minh Tuấn", 
        "Vũ Hoàng Yến", "Đặng Minh Trí", "Bùi Thanh Lâm", "Đỗ Hải Đăng", 
        "Ngô Quốc Bảo", "Phùng Mỹ Linh"
    ];
    
    $productsList = [
        ["name" => "ASUS ROG Strix G16", "price" => 34990000],
        ["name" => "MacBook Air M3 13\"", "price" => 27990000],
        ["name" => "Acer Predator Helios", "price" => 41990000],
        ["name" => "HP Pavilion 15 (R7)", "price" => 14490000],
        ["name" => "MSI Thin GF63 (4050)", "price" => 18990000],
        ["name" => "Dell XPS 13 Plus", "price" => 45990000],
        ["name" => "Lenovo Legion 5 Pro", "price" => 32990000]
    ];
    
    for ($i = 0; $i < $numOrders; $i++) {
        $customer = $customers[rand(0, count($customers) - 1)];
        $type = (rand(0, 10) > 8) ? "Bán sỉ" : "Bán lẻ"; // 80% bán lẻ, 20% bán sỉ
        
        $prodIndex = rand(0, count($productsList) - 1);
        $prod = $productsList[$prodIndex];
        $qty = ($type === "Bán sỉ") ? rand(5, 12) : rand(1, 2);
        
        $subtotal = $prod['price'] * $qty;
        $discount = ($type === "Bán sỉ") ? round($subtotal * 0.15) : (rand(0, 1) ? round($subtotal * 0.05) : 0);
        $points = rand(0, 1) ? rand(20000, 100000) : 0;
        
        $total = $subtotal - $discount - $points;
        $status = "Thành công";
        
        $orders[] = [
            "index" => $i + 1,
            "code" => "OD" . str_pad(rand(10000, 99999), 5, '0', STR_PAD_LEFT),
            "customer" => $customer,
            "type" => $type,
            "items" => $qty . " x " . $prod['name'],
            "discount" => $discount,
            "points" => $points,
            "total" => $total,
            "status" => $status
        ];
    }
    
    // Reset seed ngẫu nhiên
    srand();
    
    echo json_encode([
        "status" => "success",
        "day" => $formattedDay,
        "data" => $orders
    ]);
    exit;
}

// 2. API TRẢ VỀ DỮ LIỆU BÁO CÁO DOANH THU CHÍNH (GET_REPORT)
$groupBy = $_GET['group_by'] ?? 'day'; // day, week, month
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-24 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$brand = $_GET['brand'] ?? 'all';
$category = $_GET['category'] ?? 'all';

// Tạo danh sách các khoảng thời gian
$timePoints = [];
$start = strtotime($startDate);
$end = strtotime($endDate);

if ($groupBy === 'day') {
    for ($i = $start; $i <= $end; $i += 86400) {
        $timePoints[] = [
            "db_date" => date('Y-m-d', $i),
            "label" => date('d/m', $i)
        ];
    }
} elseif ($groupBy === 'week') {
    // Nhóm theo tuần
    $curr = $start;
    while ($curr <= $end) {
        $weekNum = date('W', $curr);
        $timePoints[] = [
            "db_date" => date('Y-m-d', $curr),
            "label" => "Tuần " . $weekNum . "/" . date('y', $curr)
        ];
        $curr = strtotime('+1 week', $curr);
    }
} else {
    // Nhóm theo tháng
    $curr = $start;
    while ($curr <= $end) {
        $timePoints[] = [
            "db_date" => date('Y-m-d', $curr),
            "label" => "T" . date('m/Y', $curr)
        ];
        $curr = strtotime('+1 month', $curr);
    }
}

// Giới hạn tối đa 60 mốc để tránh tràn giao diện
if (count($timePoints) > 60) {
    $timePoints = array_slice($timePoints, -60);
}

// Hệ số lọc
$filterMult = 1.0;
if ($brand !== 'all') $filterMult *= 0.6;
if ($category !== 'all') $filterMult *= 0.55;

$tableRows = [];
$chartLabels = [];
$chartWholesale = [];
$chartRetail = [];
$chartSuccessOrders = [];
$chartProfit = [];

foreach ($timePoints as $tp) {
    $daySeed = crc32($tp['db_date'] . $brand . $category . $groupBy);
    srand($daySeed);
    
    // Đơn thành công (số lượng đơn)
    $ordersCount = rand(5, 18);
    if ($groupBy === 'week') $ordersCount = rand(25, 80);
    if ($groupBy === 'month') $ordersCount = rand(95, 300);
    $ordersCount = round($ordersCount * $filterMult);
    
    // Bán lẻ và Bán sỉ doanh thu (đồng)
    $retailRev = rand(6000000, 20000000);
    if ($groupBy === 'week') $retailRev = rand(45000000, 120000000);
    if ($groupBy === 'month') $retailRev = rand(180000000, 480000000);
    $retailRev = round($retailRev * $filterMult);
    
    // Bán sỉ chiếm khoảng 10-30% doanh thu, thỉnh thoảng không có
    $wholesaleRev = (rand(0, 10) > 4) ? round($retailRev * rand(10, 30) / 100) : 0;
    
    // Phí trả hàng (thỉnh thoảng có hoàn hàng, chiếm ~2% doanh thu)
    $returnFee = (rand(0, 100) > 85) ? round(($retailRev + $wholesaleRev) * rand(2, 6) / 100) : 0;
    
    // Chiết khấu (giảm giá thẻ cào, mã voucher, chiếm ~3-6%)
    $discount = round(($retailRev + $wholesaleRev) * rand(3, 6) / 100);
    
    // Tiêu điểm (Loyalty points quy đổi, chiếm ~0.5%)
    $points = round(($retailRev + $wholesaleRev) * rand(1, 10) / 1000);
    
    // Công thức Doanh thu Net: Bán lẻ + Bán sỉ - Hoàn trả - Chiết khấu - Điểm
    $netRevenue = $retailRev + $wholesaleRev - $returnFee - $discount - $points;
    
    // Giá vốn hàng bán (COGS - chiếm ~70% - 78% doanh thu)
    $cogs = round($netRevenue * rand(70, 78) / 100);
    
    // Lợi nhuận gộp
    $profit = $netRevenue - $cogs;
    
    $row = [
        "db_date" => $tp['db_date'],
        "time_label" => $tp['label'],
        "success_orders" => $ordersCount,
        "retail" => $retailRev,
        "wholesale" => $wholesaleRev,
        "return_fee" => $returnFee,
        "discount" => $discount,
        "points" => $points,
        "revenue" => $netRevenue,
        "cogs" => $cogs,
        "profit" => $profit
    ];
    
    $tableRows[] = $row;
    
    // Thu thập cho biểu đồ
    $chartLabels[] = $tp['label'];
    $chartWholesale[] = $wholesaleRev;
    $chartRetail[] = $retailRev;
    $chartSuccessOrders[] = $ordersCount;
    $chartProfit[] = $profit;
}

// Reset seed ngẫu nhiên
srand();

// 3. TÍNH TOÁN CÁC HÀNG TỔNG / TRUNG BÌNH / TỶ LỆ Ở ĐẦU BẢNG (SUMMARIES)
$totalSuccessOrders = array_sum(array_column($tableRows, 'success_orders'));
$totalRetail = array_sum(array_column($tableRows, 'retail'));
$totalWholesale = array_sum(array_column($tableRows, 'wholesale'));
$totalReturnFee = array_sum(array_column($tableRows, 'return_fee'));
$totalDiscount = array_sum(array_column($tableRows, 'discount'));
$totalPoints = array_sum(array_column($tableRows, 'points'));
$totalRevenue = array_sum(array_column($tableRows, 'revenue'));
$totalCogs = array_sum(array_column($tableRows, 'cogs'));
$totalProfit = array_sum(array_column($tableRows, 'profit'));

$rowCount = count($tableRows) ?: 1;

// 3.1. Hàng Tổng
$summaryTotal = [
    "success_orders" => $totalSuccessOrders,
    "retail" => $totalRetail,
    "wholesale" => $totalWholesale,
    "return_fee" => $totalReturnFee,
    "discount" => $totalDiscount,
    "points" => $totalPoints,
    "revenue" => $totalRevenue,
    "cogs" => $totalCogs,
    "profit" => $totalProfit
];

// 3.2. Hàng Trung Bình
$summaryAverage = [
    "success_orders" => round($totalSuccessOrders / $rowCount, 1),
    "retail" => round($totalRetail / $rowCount),
    "wholesale" => round($totalWholesale / $rowCount),
    "return_fee" => round($totalReturnFee / $rowCount),
    "discount" => round($totalDiscount / $rowCount),
    "points" => round($totalPoints / $rowCount),
    "revenue" => round($totalRevenue / $rowCount),
    "cogs" => round($totalCogs / $rowCount),
    "profit" => round($totalProfit / $rowCount)
];

// 3.3. Hàng Tỷ Lệ / Tổng (%)
// Tính toán % dựa trên tổng Doanh thu kế toán gộp (Retail + Wholesale) làm mốc 100%
$grossTotal = ($totalRetail + $totalWholesale) ?: 1;

$summaryRatio = [
    "success_orders" => "", // Không tính tỷ lệ % trên đơn vị cái
    "retail" => round(($totalRetail / $grossTotal) * 100, 1) . "%",
    "wholesale" => round(($totalWholesale / $grossTotal) * 100, 1) . "%",
    "return_fee" => $totalReturnFee > 0 ? round(($totalReturnFee / $grossTotal) * 100, 1) . "%" : "",
    "discount" => round(($totalDiscount / $grossTotal) * 100, 1) . "%",
    "points" => $totalPoints > 0 ? round(($totalPoints / $grossTotal) * 100, 1) . "%" : "",
    "revenue" => round(($totalRevenue / $grossTotal) * 100, 1) . "%",
    "cogs" => round(($totalCogs / $grossTotal) * 100, 1) . "%",
    "profit" => round(($totalProfit / $grossTotal) * 100, 1) . "%"
];

echo json_encode([
    "status" => "success",
    "data" => [
        "chart_data" => [
            "labels" => $chartLabels,
            "wholesale" => $chartWholesale,
            "retail" => $chartRetail,
            "success_orders" => $chartSuccessOrders,
            "profit" => $chartProfit
        ],
        "table_data" => $tableRows,
        "summaries" => [
            "total" => $summaryTotal,
            "average" => $summaryAverage,
            "ratio" => $summaryRatio
        ]
    ]
]);
?>
