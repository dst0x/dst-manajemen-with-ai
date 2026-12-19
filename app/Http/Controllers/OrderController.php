<?php
namespace App\Http\Controllers;
use App\Data\Catalog;
use App\Domain\Operations;
use App\Models\{AuditLog, DivisionNotification, Order, Quote, RushRequest, Sensor, User, WorkOrder};
use Illuminate\Http\Request;
use InvalidArgumentException;
class OrderController extends Controller
{
    private function user(Request $r): User { return $r->attributes->get('divisionUser'); }
    private function run(callable $fn, string $ok)
    {
        try { $fn(); return back()->with('ok',$ok); }
        catch (InvalidArgumentException $e) { return back()->withErrors(['domain'=>$e->getMessage()]); }
    }
    public function dashboard(Request $request)
    {
        $user = $this->user($request);
        return view('dashboard',[
            'orders'=>Order::latest()->get(),
            'templates'=>Catalog::templates(),
            'notifications'=>DivisionNotification::where('role',$user->role)->latest()->limit(10)->get(),
            'audit'=>AuditLog::latest()->limit(15)->get(),
            'accounts'=>User::orderBy('role')->get(),
            'roles'=>Operations::ROLES,
        ]);
    }
    public function store(Request $request)
    {
        $input = $request->validate(['client'=>'required|string','site'=>'nullable|string',
            'family'=>'nullable|string','target_date'=>'nullable|date','template'=>'nullable|string',
            'custom'=>'nullable|string',
            // Sensor tambahan dari dropdown master sensor; hanya nama katalog yang sah.
            'sensor'=>['nullable','string',\Illuminate\Validation\Rule::in(array_column(Catalog::sensors(),0))]]);
        $template = collect(Catalog::templates())->firstWhere('id',$input['template'] ?? '');
        $components = $template['components'] ?? [];
        if (!empty($input['sensor'])) {
            $sensor = collect(Catalog::sensors())->firstWhere(0,$input['sensor']);
            if ($sensor) $components[] = [$sensor[0],$sensor[2]];
        }
        $input['spec'] = ['template'=>$template['name'] ?? null,
            'components'=>$components,'custom'=>$input['custom'] ?? ''];
        if ($template) $input['family'] = $template['family'];
        $order = Operations::createOrder($this->user($request),$input);
        return redirect()->route('orders.show',$order);
    }
    public function show(Request $request, Order $order)
    {
        $order->load(['quotes','workOrders','qcRecords','shipments','rushRequests']);
        return view('orders.show',['order'=>$order,
            'seesCommercial'=>Operations::seesCommercial($this->user($request)),
            'workStatuses'=>Operations::WORK_STATUSES,'quoteStatuses'=>Operations::QUOTE_STATUSES]);
    }
    public function addQuote(Request $request, Order $order)
    {
        $input = $request->validate(['price'=>'nullable|numeric','margin'=>'nullable|numeric','terms'=>'nullable|string']);
        return $this->run(fn () => Operations::addQuote($this->user($request),$order,$input),'Penawaran versi baru dibuat.');
    }
    public function quoteStatus(Request $request, Quote $quote)
    {
        return $this->run(fn () => Operations::setQuoteStatus($this->user($request),$quote,$request->input('status')),'Status penawaran diubah.');
    }
    public function confirm(Request $request, Order $order)
    {
        return $this->run(fn () => Operations::confirmOrder($this->user($request),$order),'Order terbagi ke Firmware dan Produksi.');
    }
    public function workOrder(Request $request, WorkOrder $workOrder)
    {
        return $this->run(fn () => Operations::updateWorkOrder($this->user($request),$workOrder,$request->all()),'Progres work order disimpan.');
    }
    public function qc(Request $request, Order $order)
    {
        return $this->run(fn () => Operations::recordQc($this->user($request),$order,$request->all()),'Hasil QC dicatat.');
    }
    public function shipment(Request $request, Order $order)
    {
        $input = $request->validate(['schedule'=>'nullable|date','document_note'=>'nullable|string',
            'handover'=>'nullable|string','warranty_until'=>'nullable|date','status'=>'nullable|string']);
        return $this->run(fn () => Operations::createShipment($this->user($request),$order,$input),'Pengiriman dicatat.');
    }
    public function rush(Request $request, Order $order)
    {
        $input = $request->validate(['reason'=>'required|string','requested_date'=>'nullable|date']);
        return $this->run(fn () => Operations::createRush($this->user($request),$order,$input),'Permintaan percepatan dibuat, estimasi terlampir.');
    }
    public function approveRush(Request $request, RushRequest $rush)
    {
        return $this->run(fn () => Operations::approveRush($this->user($request),$rush),'Persetujuan dicatat.');
    }
    public function sensors()
    {
        return view('sensors',['sensors'=>Sensor::orderBy('category')->orderBy('name')->get(),
            'integrations'=>Catalog::integrations()]);
    }
}
