<?php

namespace Database\Seeders;

use App\Enums\TransactionStatus;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Admin User from .env
        $adminEmail = config('app.admin_email', env('ADMIN_EMAIL', 'admin@ammar.com'));
        $adminName = config('app.admin_name', env('ADMIN_NAME', 'Ammar Admin'));
        $adminPass = env('ADMIN_PASSWORD', 'noP@ssw0rd-123');

        User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => Hash::make($adminPass),
                'email_verified_at' => now(),
            ]
        );

        // 2. Realistic Arabic Parties (Suppliers & Customers)
        $suppliersData = [
            ['name' => 'شركة الأفق للاستيراد (أحمد التميمي)', 'phone' => '+962 7 9123 4567', 'notes' => 'مورد إلكترونيات رئيسي وأجهزة ذكية'],
            ['name' => 'مؤسسة الشروق للتجارة (خالد المصري)', 'phone' => '+962 7 8654 3210', 'notes' => 'مورد شاشات وحواسيب محمولة'],
            ['name' => 'شركة الرؤية الحديثة (طارق القواسمي)', 'phone' => '+962 7 7111 2233', 'notes' => 'ملحقات وإكسسوارات وسماعات'],
            ['name' => 'مؤسسة النجم الفضي (عمر النجار)', 'phone' => '+962 7 9555 4433', 'notes' => 'أجهزة ألعاب وكاميرات'],
        ];

        $customersData = [
            ['name' => 'محمود العبداللات', 'phone' => '+962 7 9001 1122', 'notes' => 'عميل دائم للأجهزة المحمولة'],
            ['name' => 'سامر الخطيب', 'phone' => '+962 7 8889 9900', 'notes' => 'عميل شركة برمجيات'],
            ['name' => 'يزن الحنيطي', 'phone' => '+962 7 7776 6655', 'notes' => 'استوديو تصوير محترف'],
            ['name' => 'فادي الشوابكة', 'phone' => '+962 7 9333 2211', 'notes' => 'مشتريات حواسيب شخصية'],
            ['name' => 'رائد الزعبي', 'phone' => '+962 7 8123 9876', 'notes' => 'عميل دوري'],
            ['name' => 'معاذ الكردي', 'phone' => '+962 7 7444 5566', 'notes' => 'شراء ملحقات بالجملة أحياناً'],
        ];

        $suppliers = collect($suppliersData)->map(fn ($d) => Party::create($d));
        $customers = collect($customersData)->map(fn ($d) => Party::create($d));

        // 3. Purchase & Sale catalog items
        $itemsCatalog = [
            ['item' => 'iPhone 15 Pro Max 256GB Natural Titanium', 'cost' => 880.000, 'sell' => 1020.000],
            ['item' => 'MacBook Pro 14" M3 Pro 18GB/512GB', 'cost' => 1350.000, 'sell' => 1580.000],
            ['item' => 'Sony PlayStation 5 Slim Digital Edition', 'cost' => 310.000, 'sell' => 380.000],
            ['item' => 'iPad Air 11" M2 WiFi 128GB Blue', 'cost' => 460.000, 'sell' => 540.000],
            ['item' => 'AirPods Pro 2nd Gen USB-C MagSafe', 'cost' => 165.000, 'sell' => 205.000],
            ['item' => 'Samsung Galaxy S24 Ultra 512GB Grey', 'cost' => 790.000, 'sell' => 920.000],
            ['item' => 'Dell XPS 13 9315 Core i7 16GB 512GB', 'cost' => 720.000, 'sell' => 850.000],
            ['item' => 'Sony WH-1000XM5 Wireless Headphones', 'cost' => 240.000, 'sell' => 295.000],
            ['item' => 'Canon EOS R50 Mirrorless Camera + 18-45mm', 'cost' => 490.000, 'sell' => 580.000],
            ['item' => 'Apple Watch Series 9 45mm Midnight', 'cost' => 280.000, 'sell' => 335.000],
        ];

        // 4. Spread 45+ purchases and ~28 sales across the past 14 months
        $currentDate = Carbon::today('Asia/Amman');
        $allPurchases = [];

        // Pre-create the exact canonical worked example:
        // Buy from Ahmad (supplier 0) at 200, sell to Mahmoud (customer 0) at 400
        $ahmad = $suppliers[0];
        $mahmoud = $customers[0];

        $examplePurchase = Purchase::create([
            'item' => 'Samsung 27" 4K IPS Monitor',
            'price' => 200.000,
            'from_party_id' => $ahmad->id,
            'status' => TransactionStatus::DONE,
            'date' => $currentDate->clone()->subDays(5)->toDateString(),
            'notes' => 'مثال عملي رئيسي: شراء من أحمد بسعر 200',
        ]);

        Sale::create([
            'purchase_id' => $examplePurchase->id,
            'price' => 400.000,
            'to_party_id' => $mahmoud->id,
            'status' => TransactionStatus::DONE,
            'date' => $currentDate->clone()->subDays(3)->toDateString(),
            'notes' => 'مثال عملي رئيسي: بيع لمحمود بسعر 400 (ربح 200)',
        ]);

        // Generate 45 transactions distributed over 14 months
        for ($i = 1; $i <= 45; $i++) {
            $monthOffset = ($i % 14); // 0 to 13 months ago
            $purchaseDate = $currentDate->clone()->subMonths($monthOffset)->subDays(($i * 7) % 25);
            $cat = $itemsCatalog[$i % count($itemsCatalog)];
            $supplier = $suppliers[$i % $suppliers->count()];

            // 85% done, 15% pending
            $pStatus = ($i % 7 === 0) ? TransactionStatus::PENDING : TransactionStatus::DONE;

            $purchase = Purchase::create([
                'item' => $cat['item'].' [#'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).']',
                'price' => $cat['cost'],
                'from_party_id' => $supplier->id,
                'status' => $pStatus,
                'date' => $purchaseDate->toDateString(),
                'notes' => "دفعة تجارية رقم $i من مورد $supplier->name",
            ]);

            $allPurchases[] = $purchase;

            // Sell ~60% of purchases (27 pieces sold, rest remaining in stock)
            if ($i % 3 !== 0) {
                $customer = $customers[$i % $customers->count()];
                $saleDate = $purchaseDate->clone()->addDays(($i % 15) + 1);
                if ($saleDate->gt($currentDate)) {
                    $saleDate = $currentDate->clone();
                }

                $sStatus = ($i % 6 === 0) ? TransactionStatus::PENDING : TransactionStatus::DONE;

                // Let 1 sale be an intentional slight loss to demonstrate loss warning (e.g. Clearance)
                $sellPrice = ($i === 8) ? ($cat['cost'] - 25.000) : $cat['sell'];

                Sale::create([
                    'purchase_id' => $purchase->id,
                    'price' => $sellPrice,
                    'to_party_id' => $customer->id,
                    'status' => $sStatus,
                    'date' => $saleDate->toDateString(),
                    'notes' => ($i === 8) ? 'تصفية سريعة بسعر خاص (أقل من التكلفة)' : "مبيعات للعميل $customer->name",
                ]);
            }
        }

        // 5. Seed recurring expenses across the 14 months
        $expenseTypes = [
            ['title' => 'إيجار المستودع والمكتب', 'amount' => 350.000],
            ['title' => 'خدمات الإنترنت والهاتف', 'amount' => 45.000],
            ['title' => 'مصاريف التوصيل والشحن المحلي', 'amount' => 65.000],
            ['title' => 'مستلزمات التغليف والكرتون', 'amount' => 30.000],
        ];

        for ($m = 0; $m <= 13; $m++) {
            $monthDate = $currentDate->clone()->subMonths($m);
            foreach ($expenseTypes as $et) {
                Expense::create([
                    'title' => $et['title'],
                    'amount' => $et['amount'],
                    'date' => $monthDate->clone()->setDay(min(5, $monthDate->daysInMonth))->toDateString(),
                    'notes' => 'مصروف تشغيلي شهري مسجل',
                ]);
            }
        }

        // 6. Seed occasional other incomes across the 14 months
        $incomeTypes = [
            ['title' => 'استشارة فنية وتجهيز شبكة', 'amount' => 150.000],
            ['title' => 'عمولة وساطة توريد شاشات', 'amount' => 85.000],
            ['title' => 'إيراد فحص وصيانة أجهزة خارجية', 'amount' => 120.000],
        ];

        for ($m = 0; $m <= 13; $m += 2) {
            $monthDate = $currentDate->clone()->subMonths($m);
            $inc = $incomeTypes[($m / 2) % count($incomeTypes)];
            Income::create([
                'title' => $inc['title'],
                'amount' => $inc['amount'],
                'date' => $monthDate->clone()->setDay(min(18, $monthDate->daysInMonth))->toDateString(),
                'notes' => 'إيراد تشغيلي إضافي غير مبيعات البضائع',
            ]);
        }
    }
}
