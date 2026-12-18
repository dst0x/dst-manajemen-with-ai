<?php
namespace Tests\Feature;
use App\Domain\Operations;
use App\Models\{Order, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class OperationsFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name'=>ucfirst($role),'email'=>$role.'@mertani.local',
            'password'=>Hash::make('1234'),'role'=>$role]);
    }

    public function test_setup_creates_manajemen_and_login_works(): void
    {
        $this->post('/setup',['name'=>'Dani','pin'=>'1234'])->assertRedirect('/');
        $this->assertDatabaseHas('users',['name'=>'Dani','role'=>'manajemen']);
        $this->post('/logout');
        $this->post('/login',['name'=>'Dani','pin'=>'1234'])->assertRedirect('/');
    }

    public function test_login_page_and_email_login_with_division(): void
    {
        $this->user('sales');
        $this->get('/login')->assertOk()->assertSee('Masuk ke Akun');
        $this->post('/login',['email'=>'sales@mertani.local','pin'=>'1234','role'=>'firmware'])
            ->assertSessionHasErrors('email');
        $this->post('/login',['email'=>'sales@mertani.local','pin'=>'1234','role'=>'sales'])
            ->assertRedirect('/');
    }

    public function test_quote_needs_price_before_sent_and_commercial_is_hidden(): void
    {
        $sales = $this->user('sales'); $firmware = $this->user('firmware');
        $order = Operations::createOrder($sales,['client'=>'Klien A']);
        $quote = Operations::addQuote($sales,$order,[]);
        $this->expectException(InvalidArgumentException::class);
        try { Operations::setQuoteStatus($sales,$quote,'Terkirim'); }
        finally {
            $this->assertFalse(Operations::seesCommercial($firmware));
            $this->assertTrue(Operations::seesCommercial($sales));
        }
    }

    public function test_qc_locked_until_both_divisions_finish_then_ships(): void
    {
        $sales = $this->user('sales'); $fw = $this->user('firmware'); $prod = $this->user('produksi');
        $order = Operations::createOrder($sales,['client'=>'Klien B']);
        $quote = Operations::addQuote($sales,$order,['price'=>1000]);
        Operations::setQuoteStatus($sales,$quote,'Disetujui');
        Operations::confirmOrder($sales,$order);
        $this->assertSame(2,$order->workOrders()->count());
        try {
            Operations::recordQc($sales,$order,['result'=>'Lulus']);
            $this->fail('QC seharusnya terkunci');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        foreach ($order->workOrders as $work) {
            Operations::updateWorkOrder($work->division==='firmware' ? $fw : $prod,$work,['status'=>'Selesai']);
        }
        $this->assertSame('QC',$order->fresh()->status);
        Operations::recordQc($sales,$order,['result'=>'Lulus']);
        $this->assertSame('Siap Kirim',$order->fresh()->status);
        Operations::createShipment($sales,$order,['status'=>'Selesai']);
        $this->assertSame('Selesai',$order->fresh()->status);
    }

    public function test_work_order_status_validation(): void
    {
        $sales = $this->user('sales'); $prod = $this->user('produksi');
        $order = Operations::createOrder($sales,['client'=>'Klien C']);
        $quote = Operations::addQuote($sales,$order,['price'=>1]);
        Operations::setQuoteStatus($sales,$quote,'Disetujui');
        Operations::confirmOrder($sales,$order);
        $work = $order->workOrders()->where('division','produksi')->first();
        $this->expectException(InvalidArgumentException::class);
        Operations::updateWorkOrder($prod,$work,['status'=>'Menunggu Komponen']);
    }

    public function test_rush_needs_both_approvals(): void
    {
        $sales = $this->user('sales');
        $order = Operations::createOrder($sales,['client'=>'Klien D']);
        $quote = Operations::addQuote($sales,$order,['price'=>1]);
        Operations::setQuoteStatus($sales,$quote,'Disetujui');
        Operations::confirmOrder($sales,$order);
        // Service Rust tidak jalan di test, fallback lokal harus terlabel.
        $rush = Operations::createRush($sales,$order,['reason'=>'Klien minta maju']);
        $this->assertSame('fallback-lokal',$rush->estimate['source']);
        Operations::approveRush($this->user('atasan_sales'),$rush);
        $this->assertSame('Menunggu Persetujuan',$rush->fresh()->status);
        Operations::approveRush($this->user('kepala_teknis'),$rush);
        $this->assertSame('Disetujui',$rush->fresh()->status);
    }
}
