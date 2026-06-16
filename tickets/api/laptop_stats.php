<?php
header("Content-Type: application/json; charset=UTF-8");

// Mock API for E-commerce Laptop Statistics
// Cho phép lưu trữ ghi chú của Admin khi click giải thích biến động

// Đường dẫn file lưu trữ note
$notesFile = __DIR__ . '/../config/laptop_notes.json';

// Đảm bảo thư mục config tồn tại
if (!file_exists(__DIR__ . '/../config')) {
    mkdir(__DIR__ . '/../config', 0777, true);
}

// Khởi tạo note mặc định nếu chưa có
if (!file_exists($notesFile)) {
    $defaultNotes = [
        "2026-06-15" => "Chiến dịch Flash Sale hè & Back-to-school cho học sinh, sinh viên giảm giá 15%.",
        "2026-06-10" => "Cổng thanh toán ngân hàng đối tác bảo trì định kỳ từ 2h - 8h sáng, mất 22 đơn hàng.",
        "2026-06-03" => "KOL chạy quảng cáo review ASUS ROG Strix trên TikTok mang lại lượng traffic lớn đột biến."
    ];
    file_put_contents($notesFile, json_encode($defaultNotes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

// Đọc danh sách ghi chú hiện tại
$notes = json_decode(file_get_contents($notesFile), true);

// 1. XỬ LÝ YÊU CẦU LƯU NOTE (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nhận dữ liệu JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action']) && $input['action'] === 'save_note') {
        $day = $input['day'] ?? '';
        $noteText = $input['note'] ?? '';
        
        if (!empty($day)) {
            if (empty($noteText)) {
                unset($notes[$day]);
            } else {
                $notes[$day] = htmlspecialchars($noteText);
            }
            
            file_put_contents($notesFile, json_encode($notes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            echo json_encode(["status" => "success", "message" => "Đã lưu ghi chú giải thích thành công!"]);
            exit;
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Ngày không hợp lệ."]);
            exit;
        }
    }
}

// 2. XỬ LÝ YÊU CẦU LẤY THỐNG KÊ (GET)
// Nhận các bộ lọc
$filterDate = $_GET['filter_date'] ?? 'month'; // today, 7days, month, quarter, custom
$campaign = $_GET['campaign'] ?? 'all'; // all, google, flashsale, facebook, backtoschool, blackfriday
$segment = $_GET['segment'] ?? 'all'; // all, new, loyal, enterprise
$compare = $_GET['compare'] ?? 'mom'; // mom, yoy, none
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

// Hệ số nhân dữ liệu theo Bộ lọc để tạo hiệu ứng động thật nhất
$multiplier = 1.0;
if ($campaign === 'flashsale') $multiplier *= 1.35;
if ($campaign === 'google') $multiplier *= 1.12;
if ($campaign === 'backtoschool') $multiplier *= 1.25;
if ($campaign === 'blackfriday') $multiplier *= 1.6;

if ($segment === 'new') $multiplier *= 0.45;
if ($segment === 'loyal') $multiplier *= 0.35;
if ($segment === 'enterprise') $multiplier *= 0.25; // Doanh thu cao nhưng số lượng đơn ít hơn

// Tạo dữ liệu KPI theo mốc thời gian
$daysCount = 30;
if ($filterDate === 'today') $daysCount = 1;
elseif ($filterDate === '7days') $daysCount = 7;
elseif ($filterDate === 'quarter') $daysCount = 90;
elseif ($filterDate === 'custom') {
    if (!empty($startDate) && !empty($endDate)) {
        $diff = strtotime($endDate) - strtotime($startDate);
        $daysCount = max(1, round($diff / (60 * 60 * 24)));
        if ($daysCount > 120) $daysCount = 120; // Hạn chế quá tải
    }
}

// 1. TÍNH TOÁN CÁC CHỈ SỐ KPI TỔNG QUAN (BIG NUMBERS)
$baseRevenue = 42500000; // Doanh thu cơ bản mỗi ngày (đ)
$baseOrders = 3.2; // Số đơn cơ bản mỗi ngày

$totalRevenue = $baseRevenue * $daysCount * $multiplier;
$totalOrders = round($baseOrders * $daysCount * $multiplier);

// Thay đổi đặc thù nếu là khách doanh nghiệp
if ($segment === 'enterprise') {
    $aov = 32500000; // Giá trị đơn trung bình cực cao cho doanh nghiệp (mua sỉ)
    $totalRevenue = $totalOrders * $aov;
} else {
    $aov = $totalRevenue / max(1, $totalOrders);
}

// Tỷ lệ chuyển đổi
$convRate = 2.45; // base percent
if ($campaign === 'flashsale') $convRate = 4.85;
elseif ($campaign === 'blackfriday') $convRate = 5.2;
elseif ($segment === 'loyal') $convRate = 6.12;

// Thương hiệu bán chạy nhất
$topBrandName = "ASUS ROG";
$topBrandIcon = "⚡";
$topBrandPercent = 34.2;

if ($campaign === 'backtoschool') {
    $topBrandName = "Acer Predator";
    $topBrandIcon = "🐉";
    $topBrandPercent = 29.8;
} elseif ($segment === 'enterprise') {
    $topBrandName = "Dell Latitude";
    $topBrandIcon = "💼";
    $topBrandPercent = 45.5;
} elseif ($segment === 'loyal') {
    $topBrandName = "Apple MacBook";
    $topBrandIcon = "🍎";
    $topBrandPercent = 38.6;
}

// Tính toán so sánh % (YoY/MoM)
$revenueChange = 12.4;
$ordersChange = 8.2;
$aovChange = 3.9;
$convChange = 0.45;

if ($compare === 'yoy') {
    $revenueChange = 24.8;
    $ordersChange = 18.5;
    $aovChange = 5.3;
    $convChange = 0.85;
} elseif ($compare === 'none') {
    $revenueChange = 0;
    $ordersChange = 0;
    $aovChange = 0;
    $convChange = 0;
}

// Điều chỉnh tăng giảm ngẫu nhiên nhỏ theo tham số để tạo cảm giác sống động
$randFactor = (crc32($campaign . $segment . $filterDate) % 100) / 1000; // -0.05 đến +0.05
$totalRevenue *= (1 + $randFactor);
$totalOrders = round($totalOrders * (1 + $randFactor));
$aov = $totalRevenue / max(1, $totalOrders);
$convRate += ($randFactor * 10);

// 2. TẠO DỮ LIỆU BIỂU ĐỒ (DỰA TRÊN NGÀY LỌC)
$chartLabels = [];
$chartRevenue = [];
$chartGrowth = [];
$chartOrders = [];
$chartPriceUnder15 = [];
$chartPrice15To25 = [];
$chartPriceOver25 = [];

$anomaliesList = [];

// Thiết lập mốc thời gian chạy lùi từ ngày hiện tại
$currentTimestamp = time();

if ($filterDate === 'today') {
    // Biểu đồ theo giờ (24 giờ)
    for ($i = 0; $i < 24; $i++) {
        $chartLabels[] = $i . "h";
        
        // Tạo biến động theo khung giờ cao điểm
        $hourMultiplier = 0.2;
        if ($i >= 9 && $i <= 11) $hourMultiplier = 1.2; // Giờ hành chính sáng
        elseif ($i >= 12 && $i <= 13) $hourMultiplier = 1.5; // Giờ trưa rảnh (Giờ vàng đặt hàng)
        elseif ($i >= 14 && $i <= 17) $hourMultiplier = 1.0; // Chiều
        elseif ($i >= 20 && $i <= 22) $hourMultiplier = 1.8; // Tối mua sắm online nhiều nhất
        elseif ($i >= 23 || $i <= 6) $hourMultiplier = 0.1; // Đêm khuya
        
        $hRev = round($baseRevenue / 12 * $hourMultiplier * $multiplier * (1 + (rand(-15, 15) / 100)));
        $hOrders = round(($hRev / $aov) * 2) ?: (rand(0, 100) > 85 ? 1 : 0);
        
        $chartRevenue[] = $hRev;
        $chartOrders[] = $hOrders;
        $chartGrowth[] = round($hourMultiplier * 10 - 10 + rand(-5, 5), 1);
        
        // Phân bổ phân khúc
        $chartPriceUnder15[] = round($hRev * 0.3);
        $chartPrice15To25[] = round($hRev * 0.45);
        $chartPriceOver25[] = round($hRev * 0.25);
    }
} else {
    // Biểu đồ theo ngày
    for ($i = $daysCount - 1; $i >= 0; $i--) {
        $dateStr = date('Y-m-d', $currentTimestamp - ($i * 24 * 60 * 60));
        $labelStr = date('d/m', $currentTimestamp - ($i * 24 * 60 * 60));
        $chartLabels[] = $labelStr;
        
        // Tạo biến động ngẫu nhiên cơ sở
        $dayMultiplier = 1.0 + (sin($i / 2) * 0.25) + (rand(-10, 10) / 100);
        
        // Đánh dấu biến động bất thường cụ thể (Anomaly)
        $isAnomaly = false;
        $anomalyType = ''; // 'up' hoặc 'down'
        
        // Điểm dị thường ngày 15/6 (Tăng mạnh)
        if (date('m-d', $currentTimestamp - ($i * 24 * 60 * 60)) === '06-15') {
            $dayMultiplier = 2.45; // Doanh thu tăng vọt gấp 2.45 lần
            $isAnomaly = true;
            $anomalyType = 'up';
            $anomaliesList[] = [
                "date" => $dateStr,
                "label" => $labelStr,
                "type" => "up",
                "value" => round($baseRevenue * $dayMultiplier * $multiplier),
                "change" => "+145%",
                "reason" => $notes[$dateStr] ?? "Chiến dịch Flash Sale hè cực lớn."
            ];
        }
        // Điểm dị thường ngày 10/6 (Giảm mạnh)
        elseif (date('m-d', $currentTimestamp - ($i * 24 * 60 * 60)) === '06-10') {
            $dayMultiplier = 0.35; // Doanh thu giảm sâu chỉ còn 35%
            $isAnomaly = true;
            $anomalyType = 'down';
            $anomaliesList[] = [
                "date" => $dateStr,
                "label" => $labelStr,
                "type" => "down",
                "value" => round($baseRevenue * $dayMultiplier * $multiplier),
                "change" => "-65%",
                "reason" => $notes[$dateStr] ?? "Sự cố kỹ thuật nghẽn mạng."
            ];
        }
        // Điểm dị thường ngày 3/6 (Tăng mạnh)
        elseif (date('m-d', $currentTimestamp - ($i * 24 * 60 * 60)) === '06-03') {
            $dayMultiplier = 1.75;
            $isAnomaly = true;
            $anomalyType = 'up';
            $anomaliesList[] = [
                "date" => $dateStr,
                "label" => $labelStr,
                "type" => "up",
                "value" => round($baseRevenue * $dayMultiplier * $multiplier),
                "change" => "+75%",
                "reason" => $notes[$dateStr] ?? "Video Review KOL lên xu hướng."
            ];
        }
        
        $dayRev = round($baseRevenue * $dayMultiplier * $multiplier);
        $dayOrders = round($baseOrders * $dayMultiplier * $multiplier);
        
        $chartRevenue[] = $dayRev;
        $chartOrders[] = $dayOrders;
        
        // Tỷ lệ tăng trưởng so với ngày trước
        $growthVal = round(($dayMultiplier - 1.0) * 100, 1);
        $chartGrowth[] = $growthVal;
        
        // Phân bổ phân khúc giá (<15tr, 15-25tr, >25tr)
        // Dưới 15tr chiếm ~30%, 15-25tr chiếm ~45%, Trên 25tr chiếm ~25%
        $chartPriceUnder15[] = round($dayRev * 0.3 * (1 + (rand(-10, 10)/100)));
        $chartPrice15To25[] = round($dayRev * 0.45 * (1 + (rand(-10, 10)/100)));
        $chartPriceOver25[] = round($dayRev * 0.25 * (1 + (rand(-10, 10)/100)));
    }
}

// 3. TẠO DỮ LIỆU DRILL-DOWN CHI TIẾT (KHI CLICK VÀO MỘT NGÀY CỤ THỂ)
// Ta sẽ tạo sẵn dữ liệu drill-down theo giờ cho bất kỳ ngày nào được click
$drillDownData = [];
// Tạo mẫu 24 giờ cho drilldown
for ($h = 0; $h < 24; $h++) {
    $hourMultiplier = 0.2;
    if ($h >= 9 && $h <= 11) $hourMultiplier = 1.2;
    elseif ($h >= 12 && $h <= 13) $hourMultiplier = 1.6;
    elseif ($h >= 14 && $h <= 17) $hourMultiplier = 1.0;
    elseif ($h >= 20 && $h <= 22) $hourMultiplier = 2.0;
    elseif ($h >= 23 || $h <= 5) $hourMultiplier = 0.08;
    
    $drillDownData[] = [
        "hour" => $h . "h",
        "revenue" => round($baseRevenue / 12 * $hourMultiplier * $multiplier * (1 + (rand(-12, 12)/100))),
        "orders" => round(($baseOrders / 12 * $hourMultiplier * $multiplier) * 1.5) ?: (rand(0, 100) > 80 ? 1 : 0)
    ];
}

// 4. TOP 5 SẢN PHẨM/LAPTOP ĐÓNG GÓP DOANH THU NHIỀU NHẤT
$products = [
    [
        "name" => "ASUS ROG Strix G16 (2026)",
        "brand" => "ASUS",
        "image" => "https://images.unsplash.com/photo-1603302576837-37561b2e2302?auto=format&fit=crop&w=150&q=80",
        "price" => 34990000,
        "sold" => round(12 * $multiplier),
        "revenue" => 34990000 * round(12 * $multiplier),
        "contribution" => 32.5
    ],
    [
        "name" => "MacBook Air M3 13-inch",
        "brand" => "Apple",
        "image" => "https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=150&q=80",
        "price" => 27990000,
        "sold" => round(15 * $multiplier),
        "revenue" => 27990000 * round(15 * $multiplier),
        "contribution" => 26.8
    ],
    [
        "name" => "Acer Predator Helios 16",
        "brand" => "Acer",
        "image" => "https://images.unsplash.com/photo-1593642632823-8f785ba67e45?auto=format&fit=crop&w=150&q=80",
        "price" => 41990000,
        "sold" => round(7 * $multiplier),
        "revenue" => 41990000 * round(7 * $multiplier),
        "contribution" => 18.2
    ],
    [
        "name" => "HP Pavilion 15 (Ryzen 7)",
        "brand" => "HP",
        "image" => "https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=150&q=80",
        "price" => 14490000,
        "sold" => round(18 * $multiplier),
        "revenue" => 14490000 * round(18 * $multiplier),
        "contribution" => 12.5
    ],
    [
        "name" => "MSI Thin GF63 (RTX 4050)",
        "brand" => "MSI",
        "image" => "https://images.unsplash.com/photo-1541807084-5c52b6b3adef?auto=format&fit=crop&w=150&q=80",
        "price" => 18990000,
        "sold" => round(11 * $multiplier),
        "revenue" => 18990000 * round(11 * $multiplier),
        "contribution" => 10.0
    ]
];

// Sắp xếp sản phẩm theo doanh thu giảm dần
usort($products, function($a, $b) {
    return $b['revenue'] <=> $a['revenue'];
});

// Điều chỉnh lại % đóng góp cho khớp thực tế
$pSum = array_sum(array_column($products, 'revenue'));
foreach ($products as $idx => $p) {
    $products[$idx]['contribution'] = round(($p['revenue'] / $pSum) * 100, 1);
}

// 5. DANH SÁCH CÁC NGÀY BIẾN ĐỘNG > 30% (FLUCTUATIONS)
// Lấy các điểm dị thường làm danh sách biến động chính để admin giải thích
$fluctuations = [];
foreach ($anomaliesList as $a) {
    $fluctuations[] = [
        "date" => $a['date'],
        "label" => $a['label'],
        "change" => $a['change'],
        "type" => $a['type'],
        "value" => $a['value'],
        "note" => $notes[$a['date']] ?? ""
    ];
}

// 6. TÍNH TOÁN DỰ BÁO AI (FORECASTING)
// Dự báo doanh thu cuối tháng dựa vào tốc độ bán hiện tại
$targetMonthlyRevenue = 2000000000; // Mục tiêu 2 Tỷ
$currentProgress = round(($totalRevenue / $targetMonthlyRevenue) * 100, 1);

$expectedEndMonth = $totalRevenue * (30 / $daysCount);
$expectedPercent = round((($expectedEndMonth - $targetMonthlyRevenue) / $targetMonthlyRevenue) * 100, 1);

$expectedEndMonthText = number_format($expectedEndMonth / 1000000000, 2) . " tỷ";

if ($expectedPercent >= 0) {
    $aiText = "Dự báo cuối kỳ: Dựa vào tốc độ bán hiện tại, doanh thu cuối tháng dự kiến đạt <strong>{$expectedEndMonthText}</strong>, vượt <strong>{$expectedPercent}%</strong> so với mục tiêu đặt ra. Đây là tín hiệu rất tích cực, chủ yếu nhờ phân khúc Laptop cao cấp bán chạy.";
} else {
    $needMoreMoney = $targetMonthlyRevenue - $totalRevenue;
    $needMoreLaptops = ceil($needMoreMoney / $aov);
    $daysLeft = 30 - $daysCount;
    if ($daysLeft <= 0) $daysLeft = 5;
    $aiText = "Dự báo cuối kỳ: Doanh số hiện tại đang chậm hơn tiến độ. Dự kiến doanh thu cuối tháng đạt <strong>{$expectedEndMonthText}</strong>, đạt " . (100 + $expectedPercent) . "% chỉ tiêu. Hệ thống AI đề xuất bạn cần bán thêm tối thiểu <strong>{$needMoreLaptops} máy</strong> nữa trong <strong>{$daysLeft} ngày</strong> tới để hoàn thành chỉ tiêu.";
}

// Thêm cảnh báo AI đặc thù dựa trên dị thường
$aiAlert = "Phát hiện dị thường: Doanh thu ngày 15/06 tăng đột xuất gấp 2.5 lần nhờ Flash Sale. Gợi ý: Đẩy mạnh nhập hàng ASUS ROG Strix vì nhu cầu phân khúc này đang dẫn đầu.";
if ($campaign === 'flashsale') {
    $aiAlert = "Báo cáo chiến dịch: Flash Sale mang lại hiệu suất chuyển đổi lên tới " . $convRate . "% (tăng gấp đôi ngày thường). Khuyên nghị kéo dài thêm 2 ngày đối với phụ kiện đi kèm.";
}

// Trả về JSON kết quả
echo json_encode([
    "status" => "success",
    "data" => [
        "summary" => [
            "revenue" => round($totalRevenue),
            "orders_count" => $totalOrders,
            "aov" => round($aov),
            "conv_rate" => round($convRate, 2),
            "top_brand" => [
                "name" => $topBrandName,
                "icon" => $topBrandIcon,
                "percent" => $topBrandPercent
            ],
            "revenue_change" => $revenueChange,
            "orders_change" => $ordersChange,
            "aov_change" => $aovChange,
            "conv_change" => $convChange
        ],
        "chart_data" => [
            "labels" => $chartLabels,
            "revenue" => $chartRevenue,
            "orders" => $chartOrders,
            "growth" => $chartGrowth,
            "segments" => [
                "under15" => $chartPriceUnder15,
                "from15to25" => $chartPrice15To25,
                "over25" => $chartPriceOver25
            ],
            "anomalies" => $anomaliesList
        ],
        "drilldown_mock" => $drillDownData,
        "leaderboard" => $products,
        "fluctuations" => $fluctuations,
        "ai_forecast" => [
            "text" => $aiText,
            "progress" => min(100, $currentProgress),
            "alert" => $aiAlert
        ]
    ]
]);
?>
