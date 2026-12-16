<?php

/**
 * Safi ERP - Clean & Seed Sample Data for Today's Report
 * Access via browser: https://safi.example.com/seed_today_sample.php
 */
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Enums\TransactionStatus;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\PurchaseInvoice;
use App\Models\Sale;
use App\Models\TreasuryTransaction;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

echo "<!DOCTYPE html><html lang='ar' dir='rtl'><head><meta charset='UTF-8'><title>تصفير وإعادة تعيين بيانات اليوم التجريبية</title>";
echo '<style>
    body { font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #f8fafc; padding: 25px; line-height: 1.6; }
    .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
    h1 { color: #38bdf8; font-size: 22px; margin-top: 0; }
    h2 { color: #94a3b8; font-size: 16px; border-bottom: 1px solid #334155; padding-bottom: 8px; }
    .badge { display: inline-block; padding: 4px 10px; border-radius: 6px; font-weight: bold; font-size: 12px; }
    .badge-ok { background: #065f46; color: #6ee7b7; border: 1px solid #059669; }
    .badge-info { background: #1e3a8a; color: #93c5fd; border: 1px solid #2563eb; }
    .btn { display: inline-block; background: #0284c7; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: bold; margin-left: 8px; margin-top: 10px; }
    .btn-green { background: #059669; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    td, th { padding: 8px 12px; text-align: right; border-bottom: 1px solid #334155; font-size: 13px; }
    th { color: #94a3b8; }
</style></head><body>';

echo '<h1>⚡ Safi ERP - تصفير المشتريات والمبيعات وإنشاء بيانات تجريبية لليوم</h1>';

$action = $_GET['action'] ?? '';

if ($action !== 'run') {
    echo "<div class='card'>";
    echo '<h2>تأكيد الإجراء</h2>';
    echo "<p style='color: #fca5a5;'>تحذير: هذا الإجراء سيقوم بحذف جميع سجلات المشتريات والمبيعات والمصاريف والإيرادات وحركات الصندوق المرتبطة بها، ثم ينشئ عينة نموذجية متناسقة بتاريخ اليوم (مشتريات، مبيعات بربح، مصاريف، إيرادات) لتفحص التقرير وتصدير الـ PDF بكل وضوح.</p>";
    echo "<a href='?action=run' class='btn btn-green' onclick=\"return confirm('هل أنت متأكد من رغبتك في حذف البيانات القديمة وإنشاء عينة اليوم؟');\">نعم، ابدأ التصفير والإنشاء الآن</a>";
    echo '</div>';
    echo '</body></html>';
    exit;
}

try {
    DB::beginTransaction();

    // 1. Delete all existing sales, purchases, purchase invoices, expenses, incomes, and their treasury transactions
    $deletedSales = DB::table('sales')->count();
    DB::table('sales')->delete();

    $deletedPurchases = DB::table('purchases')->count();
    DB::table('purchases')->delete();

    $deletedInvoices = DB::table('purchase_invoices')->count();
    DB::table('purchase_invoices')->delete();

    $deletedExpenses = DB::table('expenses')->count();
    DB::table('expenses')->delete();

    $deletedIncomes = DB::table('incomes')->count();
    DB::table('incomes')->delete();

    // Clean up all treasury transactions so the treasury starts completely clean for this test
    $deletedTreasury = DB::table('treasury_transactions')->count();
    DB::table('treasury_transactions')->delete();

    // 2. Ensure Sample Parties (Suppliers & Customers) exist
    $supplier1 = Party::firstOrCreate(
        ['name' => 'شركة النسر للتكنولوجيا'],
        ['type' => 'supplier', 'phone' => '0791111111']
    );

    $supplier2 = Party::firstOrCreate(
        ['name' => 'مؤسسة الأفق للحلول الرقمية'],
        ['type' => 'supplier', 'phone' => '0792222222']
    );

    $customer1 = Party::firstOrCreate(
        ['name' => 'علي أبو صلاح'],
        ['type' => 'customer', 'phone' => '0793333333']
    );

    $customer2 = Party::firstOrCreate(
        ['name' => 'مستشفى الشفاء التخصصي'],
        ['type' => 'customer', 'phone' => '0794444444']
    );

    $today = Carbon::today('Asia/Amman')->toDateString();

    // 3. Create Sample Purchases (Today)
    // Invoice 1
    $invoice1 = PurchaseInvoice::create([
        'invoice_no' => 'INV-'.date('ymd').'-0001',
        'from_party_id' => $supplier1->id,
        'representative' => 'محمد رامي',
        'date' => $today,
        'payment_method' => 'cash',
        'subtotal' => 600.000,
        'discount_total' => 0.000,
        'tax_total' => 0.000,
        'grand_total' => 600.000,
        'notes' => 'شراء خوادم وأجهزة مراقبة نقدًا من الصندوق',
    ]);

    // Piece 1: NVR Network Recorder (Cost: 200, Will be Sold for 280 -> Profit 80)
    $p1 = Purchase::create([
        'purchase_invoice_id' => $invoice1->id,
        'item' => 'NVR 16 Channel Hikvision',
        'price' => 200.000,
        'unit_price' => 200.000,
        'from_party_id' => $supplier1->id,
        'representative' => 'محمد رامي',
        'status' => TransactionStatus::DONE,
        'date' => $today,
        'notes' => 'مسجل شبكي بحالة ممتازة',
    ]);

    // Piece 2: Gaming Laptop Asus (Cost: 400, In Stock)
    $p2 = Purchase::create([
        'purchase_invoice_id' => $invoice1->id,
        'item' => 'Asus ROG Gaming Laptop',
        'price' => 400.000,
        'unit_price' => 400.000,
        'from_party_id' => $supplier1->id,
        'representative' => 'محمد رامي',
        'status' => TransactionStatus::DONE,
        'date' => $today,
        'notes' => 'في المخزن وجاهز للعرض',
    ]);

    // Treasury Out for Invoice 1
    TreasuryTransaction::create([
        'type' => 'out',
        'amount' => 600.000,
        'payment_method' => 'cash',
        'status' => TransactionStatus::DONE,
        'category' => 'purchase',
        'related_id' => $p1->id,
        'title' => 'شراء فاتورة رقم '.$invoice1->invoice_no,
        'date' => $today,
        'notes' => 'دفع قيمة فاتورة المشتريات من الصندوق نقدًا',
    ]);

    // Invoice 2
    $invoice2 = PurchaseInvoice::create([
        'invoice_no' => 'INV-'.date('ymd').'-0002',
        'from_party_id' => $supplier2->id,
        'representative' => 'أحمد سمير',
        'date' => $today,
        'payment_method' => 'cash',
        'subtotal' => 150.000,
        'discount_total' => 0.000,
        'tax_total' => 0.000,
        'grand_total' => 150.000,
        'notes' => 'طابعات ليزر ملونة',
    ]);

    // Piece 3: HP LaserJet Pro (Cost: 150, Will be Sold for 220 -> Profit 70)
    $p3 = Purchase::create([
        'purchase_invoice_id' => $invoice2->id,
        'item' => 'HP Color LaserJet Pro',
        'price' => 150.000,
        'unit_price' => 150.000,
        'from_party_id' => $supplier2->id,
        'representative' => 'أحمد سمير',
        'status' => TransactionStatus::DONE,
        'date' => $today,
        'notes' => 'طابعة ليزر للمستشفيات والشركات',
    ]);

    TreasuryTransaction::create([
        'type' => 'out',
        'amount' => 150.000,
        'payment_method' => 'cash',
        'status' => TransactionStatus::DONE,
        'category' => 'purchase',
        'related_id' => $p3->id,
        'title' => 'شراء فاتورة رقم '.$invoice2->invoice_no,
        'date' => $today,
        'notes' => 'دفع قيمة فاتورة مشتريات نقدًا',
    ]);

    // 4. Create Sample Sales (Today)
    // Sale 1: Selling p1 (NVR) to customer1 for 280 (Profit = 80)
    $sale1 = Sale::create([
        'invoice_no' => 'SALE-'.date('ymd').'-0001',
        'purchase_id' => $p1->id,
        'price' => 280.000,
        'to_party_id' => $customer1->id,
        'status' => TransactionStatus::DONE,
        'date' => $today,
        'notes' => 'تم البيع والتسليم للعميل نقدًا',
    ]);

    TreasuryTransaction::create([
        'type' => 'in',
        'amount' => 280.000,
        'payment_method' => 'cash',
        'status' => TransactionStatus::DONE,
        'category' => 'sale',
        'related_id' => $sale1->id,
        'title' => 'مبيعات نقدية فاتورة '.$sale1->invoice_no,
        'date' => $today,
        'notes' => 'قبض ثمن بيع جهاز NVR',
    ]);

    // Sale 2: Selling p3 (HP Printer) to customer2 for 220 (Profit = 70)
    $sale2 = Sale::create([
        'invoice_no' => 'SALE-'.date('ymd').'-0002',
        'purchase_id' => $p3->id,
        'price' => 220.000,
        'to_party_id' => $customer2->id,
        'status' => TransactionStatus::DONE,
        'date' => $today,
        'notes' => 'توريد وتركيب في مقر العميل',
    ]);

    TreasuryTransaction::create([
        'type' => 'in',
        'amount' => 220.000,
        'payment_method' => 'cash',
        'status' => TransactionStatus::DONE,
        'category' => 'sale',
        'related_id' => $sale2->id,
        'title' => 'مبيعات نقدية فاتورة '.$sale2->invoice_no,
        'date' => $today,
        'notes' => 'قبض ثمن بيع طابعة HP',
    ]);

    // 5. Create Sample Expenses (Today)
    Expense::create([
        'title' => 'مصاريف ضيافة وبوفيه للمكتب',
        'amount' => 15.000,
        'date' => $today,
        'notes' => 'شراء قهوة وشاي ومستلزمات مكتبية',
    ]);

    Expense::create([
        'title' => 'أجور نقل وشحن بضائع',
        'amount' => 25.000,
        'date' => $today,
        'notes' => 'توصيل البضاعة من المستودع',
    ]);

    TreasuryTransaction::create([
        'type' => 'out',
        'amount' => 40.000,
        'payment_method' => 'cash',
        'status' => TransactionStatus::DONE,
        'category' => 'expense',
        'related_id' => 1,
        'title' => 'مصاريف تشغيلية يومية',
        'date' => $today,
        'notes' => 'صرف مصاريف اليوم من الصندوق',
    ]);

    // 6. Create Sample Other Incomes (Today)
    Income::create([
        'title' => 'خدمات استشارات وصيانة برمجيات',
        'amount' => 50.000,
        'date' => $today,
        'notes' => 'صيانة شبكات وتثبيت أنظمة لعميل خارجي',
    ]);

    TreasuryTransaction::create([
        'type' => 'in',
        'amount' => 50.000,
        'payment_method' => 'cash',
        'status' => TransactionStatus::DONE,
        'category' => 'income',
        'related_id' => 1,
        'title' => 'إيراد خدمات استشارات وصيانة',
        'date' => $today,
        'notes' => 'قبض إيراد خدمات صيانة',
    ]);

    DB::commit();

    echo "<div class='card'>";
    echo "<h2>✓ تم بنجاح تصفير البيانات القديمة وإنشاء العينة التجريبية لليوم ($today)</h2>";
    echo '<table>';
    echo "<tr><th>السجلات المحذوفة</th><td>$deletedPurchases مشتريات، $deletedSales مبيعات، $deletedExpenses مصاريف، $deletedIncomes إيرادات، $deletedTreasury حركات صندوق</td></tr>";
    echo '<tr><th>المشتريات الجديدة المضافة</th><td><strong>فاتورتان (3 قطع)</strong> بقيمة إجمالية <strong>750.000 JOD</strong></td></tr>';
    echo '<tr><th>المبيعات الجديدة المضافة</th><td><strong>حركتا بيع</strong> بقيمة إجمالية <strong>500.000 JOD</strong> (تكلفة الشراء: 350.000 JOD / مجمل الربح: <strong>+150.000 JOD</strong>)</td></tr>';
    echo '<tr><th>المصاريف المضافة</th><td><strong>حركتان</strong> بقيمة إجمالية <strong>40.000 JOD</strong></td></tr>';
    echo '<tr><th>الإيرادات الأخرى المضافة</th><td><strong>حركة واحدة</strong> بقيمة <strong>50.000 JOD</strong></td></tr>';
    echo "<tr><th>صافي الأرباح المتوقع في التقرير</th><td>مجمل ربح (150) + إيرادات (50) - مصاريف (40) = <strong style='color: #4ade80;'>+160.000 JOD</strong></td></tr>";
    echo '<tr><th>القطع المتبقية في المخزن</th><td>قطعة واحدة (Asus ROG Gaming Laptop) بتكلفة <strong>400.000 JOD</strong></td></tr>';
    echo '</table>';

    echo "<div style='margin-top: 20px;'>";
    echo "<a href='/reports/daily?date=$today' class='btn btn-green'>عرض التقرير اليومي للشاشة</a>";
    echo "<a href='/reports/export/pdf?type=daily&date=$today&preview=1' target='_blank' class='btn'>معاينة تقرير الـ PDF المطبوع</a>";
    echo "<a href='/reports/export/pdf?type=daily&date=$today' class='btn' style='background: #7c3aed;'>تحميل الـ PDF مباشرة</a>";
    echo "<a href='/purchases' class='btn' style='background: #334155;'>الانتقال لسجل المشتريات</a>";
    echo '</div>';
    echo '</div>';

} catch (Throwable $e) {
    DB::rollBack();
    echo "<div class='card' style='border-color: #e11d48;'>";
    echo "<h2 style='color: #f87171;'>حدث خطأ أثناء التنفيذ</h2>";
    echo '<p>'.htmlspecialchars($e->getMessage()).'</p>';
    echo '<pre>'.htmlspecialchars($e->getTraceAsString()).'</pre>';
    echo '</div>';
}

echo '</body></html>';
