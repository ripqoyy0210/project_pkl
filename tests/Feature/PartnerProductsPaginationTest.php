<?php

namespace Tests\Feature;

use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerProductsPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_products_groups_transactions_by_employee_and_product(): void
    {
        for ($number = 1; $number <= 26; $number++) {
            Transaction::query()->create([
                'external_id' => "partner-product-{$number}",
                'transaction_date' => date('Y-m-d', strtotime("2026-08-21 +{$number} days")),
                'channel' => 'O-Ranger',
                'sub_channel' => $number % 2 === 0 ? 'Marketplace' : 'Direct Engagement',
                'employee_name' => "Petugas Loket {$number}",
                'nama_mitra_loket' => 'Mitra Loket A',
                'partner_name' => 'PT Shopee International Indonesia',
                'product_name' => sprintf('Produk %03d', $number),
                'quantity' => 1,
                'net_amount' => 10000,
            ]);
        }

        $response = $this->get('/dashboard?section=partners');

        $response->assertOk()
            ->assertSee('data-sidebar-toggle', false)
            ->assertSee('data-sidebar-resizer', false)
            ->assertSee('dashboard-sidebar__link is-active', false)
            ->assertSee('Jenis Produk 1')
            ->assertSee('Tanggal Transaksi')
            ->assertSee('Jumlah Transaksi')
            ->assertDontSee('<th>Mitra</th>')
            ->assertSee('<td>Petugas Loket 26</td>', false)
            ->assertDontSee('<td>Petugas Loket 1</td>', false)
            ->assertDontSee('Jenis Produk 2')
            ->assertDontSee('Nama/Deskripsi Produk')
            ->assertDontSee('Produk 001');

        $this->assertStringNotContainsString('cursor=', $response->getContent());
        $this->assertStringContainsString('page=2', $response->getContent());

        $nextPageResponse = $this->get('/dashboard?section=partners&page=2');

        $nextPageResponse->assertOk()
            ->assertSee('<td>Petugas Loket 1</td>', false)
            ->assertDontSee('<td>Petugas Loket 26</td>', false);
    }

    public function test_partner_products_normalizes_other_channels_to_dll(): void
    {
        foreach ([
            [
                'external_id' => 'other-channel',
                'transaction_date' => '2026-08-21',
                'channel' => 'O-Ranger',
                'employee_name' => 'Petugas Loket',
                'quantity' => 1,
                'net_amount' => 10000,
            ],
        ] as $attributes) {
            Transaction::query()->create($attributes);
        }

        $response = $this->get('/dashboard?section=partners');

        $response->assertOk()
            ->assertSee('DLL')
            ->assertDontSee('<th>Mitra</th>');
    }

    public function test_monthly_partner_summary_groups_all_partners_into_supported_names(): void
    {
        foreach ([
            ['external_id' => 'shopee-partner', 'partner_name' => 'PT Shopee International Indonesia'],
            ['external_id' => 'tokopedia-partner', 'partner_name' => 'PT Tokopedia'],
            ['external_id' => 'other-partner', 'partner_name' => 'PT Auto Serba Digital'],
        ] as $partner) {
            Transaction::query()->create($partner + [
                'transaction_date' => '2026-08-21',
                'channel' => 'EC3',
                'employee_name' => 'Petugas Loket',
                'quantity' => 1,
                'net_amount' => 10000,
            ]);
        }

        $response = $this->get('/dashboard?section=monthly');

        $response->assertOk()
            ->assertSee('PT SHOPEE')
            ->assertSee('PT TOKOPEDIA')
            ->assertSee('DLL')
            ->assertDontSee('PT Auto Serba Digital');
    }
}
