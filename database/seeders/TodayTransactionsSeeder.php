<?php

namespace Database\Seeders;

use App\Enums\TransactionStatus;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TodayTransactionsSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today('Asia/Amman');
        $todayStr = $today->toDateString();

        // 1. Counterparties (Suppliers & Customers)
        $supplier1 = Party::firstOrCreate(
            ['name' => 'شركة الأفق للاستيراد (أحمد التميمي)'],
            ['phone' => '+962 7 9123 4567', 'notes' => 'مورد إلكترونيات رئيسي']
        );

        $supplier2 = Party::firstOrCreate(
            ['name' => 'مؤسسة الشروق للتجارة (خالد المصري)'],
            ['phone' => '+962 7 8654 3210', 'notes' => 'مورد حواسيب وأجهزة ذكية']
        );

        $customer1 = Party::firstOrCreate(
            ['name' => 'محمود العبداللات'],
            ['phone' => '+962 7 9001 1122', 'notes' => 'عميل معتمد']
        );

        $customer2 = Party::firstOrCreate(
            ['name' => 'سامر الخطيب'],
            ['phone' => '+962 7 8889 9900', 'notes' => 'عميل شركة برمجيات']
        );

        $customer3 = Party::firstOrCreate(
            ['name' => 'يزن الحنيطي'],
            ['phone' => '+962 7 7776 6655', 'notes' => 'استوديو تصوير محترف']
        );

        // 2. Clear previous records for today (if any) to keep data fresh and exact
        Purchase::where('date', $todayStr)->forceDelete();
        Expense::where('date', $todayStr)->forceDelete();
        Income::where('date', $todayStr)->forceDelete();

        // -------------------------------------------------------------
        // ITEM 1: Classic Worked Example (Buy 200 JOD, Sell 400 JOD -> Profit 200 JOD)
        // -------------------------------------------------------------
        $p1 = Purchase::create([
            'item' => 'شاشة عرض سامسونج 27 بوصة 4K IPS',
            'price' => 200.000,
            'from_party_id' => $supplier1->id,
            'status' => TransactionStatus::DONE,
            'date' => $todayStr,
            'notes' => 'المثال العملي: شراء من أحمد التميمي بسعر 200 د.أ',
        ]);

        Sale::create([
            'purchase_id' => $p1->id,
            'price' => 400.000,
            'to_party_id' => $customer1->id,
            'status' => TransactionStatus::DONE,
            'date' => $todayStr,
            'notes' => 'المثال العملي: بيع لمحمود العبداللات بسعر 400 د.أ (ربح 200 د.أ)',
        ]);

        // -------------------------------------------------------------
        // ITEM 2: High Value Tech (Buy 850 JOD, Sell 1050 JOD -> Profit 200 JOD)
        // -------------------------------------------------------------
        $p2 = Purchase::create([
            'item' => 'iPhone 15 Pro Max 256GB تيتانيوم طبيعي',
            'price' => 850.000,
            'from_party_id' => $supplier1->id,
            'status' => TransactionStatus::DONE,
            'date' => $todayStr,
            'notes' => 'جهاز جديد بكرتونته الأصلية',
        ]);

        Sale::create([
            'purchase_id' => $p2->id,
            'price' => 1050.000,
            'to_party_id' => $customer2->id,
            'status' => TransactionStatus::DONE,
            'date' => $todayStr,
            'notes' => 'تسليم مباشر مع الفاتورة والضمان',
        ]);

        // -------------------------------------------------------------
        // ITEM 3: Premium Audio (Buy 160 JOD, Sell 210 JOD -> Profit 50 JOD)
        // -------------------------------------------------------------
        $p3 = Purchase::create([
            'item' => 'سماعات Apple AirPods Pro الجيل الثاني Type-C',
            'price' => 160.000,
            'from_party_id' => $supplier2->id,
            'status' => TransactionStatus::DONE,
            'date' => $todayStr,
            'notes' => 'شراء من مؤسسة الشروق',
        ]);

        Sale::create([
            'purchase_id' => $p3->id,
            'price' => 210.000,
            'to_party_id' => $customer3->id,
            'status' => TransactionStatus::DONE,
            'date' => $todayStr,
            'notes' => 'بيع فوري نقداً',
        ]);

        // -------------------------------------------------------------
        // ITEM 4: Item In Stock (Purchased today, not yet sold)
        // -------------------------------------------------------------
        Purchase::create([
            'item' => 'جهاز ألعاب Sony PlayStation 5 Slim Digital',
            'price' => 310.000,
            'from_party_id' => $supplier2->id,
            'status' => TransactionStatus::DONE,
            'date' => $todayStr,
            'notes' => 'متوفر في المخزن للبيع',
        ]);

        // -------------------------------------------------------------
        // ITEM 5: Pending Order (Purchase pending supplier fulfillment)
        // -------------------------------------------------------------
        Purchase::create([
            'item' => 'حاسوب محمول MacBook Air M2 16GB/512GB',
            'price' => 780.000,
            'from_party_id' => $supplier1->id,
            'status' => TransactionStatus::PENDING,
            'date' => $todayStr,
            'notes' => 'طلب قيد الوصول من المورد ولم يتم سداده بعد',
        ]);

        // -------------------------------------------------------------
        // EXPENSES FOR TODAY (Total: 45 JOD)
        // -------------------------------------------------------------
        Expense::create([
            'title' => 'خدمات توصيل وشحن سريع للزبائن',
            'amount' => 25.000,
            'date' => $todayStr,
            'notes' => 'رسوم شركة التوصيل لطلبات اليوم',
        ]);

        Expense::create([
            'title' => 'مستلزمات تغليف وحماية المنتجات',
            'amount' => 20.000,
            'date' => $todayStr,
            'notes' => 'كرتون وبابل رول للتغليف الفوري',
        ]);

        // -------------------------------------------------------------
        // OTHER INCOME FOR TODAY (Total: 70 JOD)
        // -------------------------------------------------------------
        Income::create([
            'title' => 'خدمة فحص وتهيئة فنية لجهاز عميل',
            'amount' => 70.000,
            'date' => $todayStr,
            'notes' => 'إيراد صيانة وإعداد برمجي إضافي',
        ]);
    }
}
