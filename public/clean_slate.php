<?php

/**
 * Safi ERP - Clean Slate / Reset All Transactions to Zero
 * Deletes all purchases, sales, expenses, incomes, treasury transactions, and invoices.
 */
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

echo "<!DOCTYPE html><html lang='ar' dir='rtl'><head><meta charset='UTF-8'><title>تصفير النظام من الصفر</title>";
echo "<style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0f172a; color: #f8fafc; padding: 30px; text-align: center; }
    .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 25px; max-width: 650px; margin: 40px auto; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.3); }
    h1 { color: #38bdf8; font-size: 24px; margin-bottom: 20px; }
    .btn { display: inline-block; padding: 12px 24px; border-radius: 8px; font-weight: bold; text-decoration: none; margin: 10px; font-size: 14px; }
    .btn-red { background: #dc2626; color: white; }
    .btn-blue { background: #0284c7; color: white; }
    .success { color: #4ade80; font-size: 18px; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; text-align: right; }
    td, th { padding: 8px 12px; border-bottom: 1px solid #334155; }
</style></head><body>";

$action = $_GET['action'] ?? '';

if ($action === 'wipe_everything') {
    try {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $deletedSales = DB::table('sales')->count();
        DB::table('sales')->truncate();

        $deletedPurchases = DB::table('purchases')->count();
        DB::table('purchases')->truncate();

        $deletedInvoices = DB::table('purchase_invoices')->count();
        DB::table('purchase_invoices')->truncate();

        $deletedExpenses = DB::table('expenses')->count();
        DB::table('expenses')->truncate();

        $deletedIncomes = DB::table('incomes')->count();
        DB::table('incomes')->truncate();

        $deletedTreasury = DB::table('treasury_transactions')->count();
        DB::table('treasury_transactions')->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        echo "<div class='card'>";
        echo "<h2 class='success'>✓ تم تصفير ومسح كل شيء في النظام بنجاح من الصفر!</h2>";
        echo '<table>';
        echo "<tr><th>فواتير المشتريات المحذوفة:</th><td>$deletedInvoices</td></tr>";
        echo "<tr><th>قطع المشتريات المحذوفة:</th><td>$deletedPurchases</td></tr>";
        echo "<tr><th>المبيعات المحذوفة:</th><td>$deletedSales</td></tr>";
        echo "<tr><th>المصاريف المحذوفة:</th><td>$deletedExpenses</td></tr>";
        echo "<tr><th>الإيرادات الأخرى المحذوفة:</th><td>$deletedIncomes</td></tr>";
        echo "<tr><th>حركات الصندوق والخزينة المحذوفة:</th><td>$deletedTreasury (تم حذف الـ 500,000 وكل شيء)</td></tr>";
        echo '</table>';
        echo "<div style='margin-top: 25px;'>";
        echo "<a href='/purchases' class='btn btn-blue'>الذهاب إلى سجل المشتريات (فارغ 100%)</a>";
        echo "<a href='/reports/daily' class='btn btn-blue'>الذهاب إلى التقرير اليومي (0.000 JOD)</a>";
        echo '</div>';
        echo '</div>';
    } catch (Throwable $e) {
        echo "<div class='card' style='border-color: #ef4444;'>";
        echo "<h2 style='color:#ef4444;'>حدث خطأ أثناء التصفير</h2>";
        echo '<p>'.$e->getMessage().'</p>';
        echo '</div>';
    }
} else {
    echo "<div class='card'>";
    echo '<h1>تأكيد تصفير النظام بالكامل من الصفر</h1>';
    echo "<p style='color: #fca5a5; line-height: 1.8;'>سيقوم هذا الإجراء بمسح جميع فواتير المشتريات، المبيعات، المصاريف، الإيرادات، وجميع حركات الصندوق والخزينة (بما فيها حركة الـ 500,000 القديمة) ليصبح النظام نظيفاً وجديداً بنسبة 100%.</p>";
    echo "<div style='margin-top: 20px;'>";
    echo "<a href='?action=wipe_everything' class='btn btn-red' onclick=\"return confirm('هل أنت متأكد تماماً من تصفير النظام وحذف كل الفواتير والحركات؟');\">نعم، امسح كل شيء من الصفر الآن</a>";
    echo "<a href='/purchases' class='btn' style='background: #475569; color: white;'>إلغاء والعودة</a>";
    echo '</div>';
    echo '</div>';
}

echo '</body></html>';
