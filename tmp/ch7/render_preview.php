<?php
// Standalone, read-only rendering of application templates with fictional records.
require __DIR__ . '/../../app/helpers.php';
$_SESSION = [];
function currentUser() { return ['id'=>1, 'full_name'=>'Demo Administrator', 'role'=>'administrator', 'assistant_id'=>null]; }
function hasRole($roles) { return in_array('administrator', $roles, true); }
class PreviewStatement {
    public function __construct(private array $rows) {}
    public function execute($params = []) { return true; }
    public function fetchAll() { return $this->rows; }
    public function fetchColumn() { return $this->rows[0] ?? 0; }
}
class PreviewData {
    public function query($sql) { return $this->prepare($sql); }
    public function prepare($sql) {
        if (str_contains($sql, 'COUNT(*)')) return new PreviewStatement([2]);
        if (str_contains($sql, 'FROM vehicles')) return new PreviewStatement([
            ['id'=>1,'registration_number'=>'DEMO-101','vehicle_type'=>'Van','model'=>'Toyota Hiace','current_mileage'=>28450,'status'=>'available'],
            ['id'=>2,'registration_number'=>'DEMO-102','vehicle_type'=>'Car','model'=>'Toyota Corolla','current_mileage'=>17620,'status'=>'maintenance']
        ]);
        if (str_contains($sql, 'FROM bookings')) return new PreviewStatement([
            ['id'=>101,'requester_name'=>'Demo User A','travel_start'=>'2026-12-22 09:00:00','expected_return'=>'2026-12-22 13:00:00','pickup_location'=>'Main Office','destination'=>'Training Centre','purpose'=>'Training session','passenger_count'=>4,'passenger_information'=>'','status'=>'submitted','decision_reason'=>''],
            ['id'=>102,'requester_name'=>'Demo User B','travel_start'=>'2026-12-23 08:30:00','expected_return'=>'2026-12-23 11:30:00','pickup_location'=>'Main Office','destination'=>'Depot','purpose'=>'Site visit','passenger_count'=>2,'passenger_information'=>'','status'=>'approved','decision_reason'=>'']
        ]);
        if (str_contains($sql, 'FROM maintenance_records')) return new PreviewStatement([
            ['registration_number'=>'DEMO-102','maintenance_date'=>'2026-12-18','maintenance_type'=>'Scheduled service','mileage'=>17620,'next_due_date'=>'2027-06-18','next_due_mileage'=>22620]
        ]);
        return new PreviewStatement([]);
    }
}
$pdo = new PreviewData();
$config = ['app_name'=>'Naval Transport Management System'];
$root = __DIR__ . '/preview';
@mkdir($root . '/assets', 0777, true);
copy(__DIR__ . '/../../public/assets/style.css', $root . '/assets/style.css');
copy(__DIR__ . '/../../public/assets/app.js', $root . '/assets/app.js');
foreach (['new-request'=>'new_request','requests'=>'requests','vehicles'=>'vehicles','maintenance'=>'maintenance'] as $page=>$view) {
    $title = pageTitle($page);
    ob_start();
    include __DIR__ . '/../../public/views/header.php';
    include __DIR__ . '/../../public/views/' . $view . '.php';
    include __DIR__ . '/../../public/views/footer.php';
    $html = ob_get_clean();
    $html = str_replace('Connected database', 'Sample interface preview', $html);
    $html = str_replace('<main class="content" id="main-content">', '<main class="content" id="main-content"><p style="font-size:12px;color:#677487;margin:0 0 8px">Interface preview · fictional sample data</p>', $html);
    $html = preg_replace_callback('/index\\.php\\?page=([a-z-]+)/', function($m) {
        return in_array($m[1], ['new-request','requests','vehicles','maintenance'], true) ? $m[1] . '.html' : '#';
    }, $html);
    file_put_contents($root . '/' . $page . '.html', $html);
}
