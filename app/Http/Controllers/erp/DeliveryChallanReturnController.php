<?php

namespace App\Http\Controllers\erp;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\erp\DeliveryChallanReturn;
use App\Models\erp\DeliveryChallanReturnMeta;
use App\Models\erp\ProjectWiseStock;
use App\Models\erp\ProjectWiseStockHistory;
use App\Models\erp\Warehouse;
use App\Models\erp\WarehouseStock;
use App\Models\erp\WarehouseStockHistory;
use App\Models\ItemGroup;
use App\Models\Product;
use App\Models\SalesMaster;
use App\Models\Year;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;

class DeliveryChallanReturnController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:delivery-challan-return-list', ['only' => ['index', 'pdf', 'show']]);
        $this->middleware('permission:delivery-challan-return-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:delivery-challan-return-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delivery-challan-return-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        if (request()->ajax()) {
            $year_id = getSelectedYear();
            return DataTables::of(DeliveryChallanReturn::with('warehouse', 'project')->where('year_id',$year_id))
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $html = '';
                    $html .= '<a data-id="' . $row->id . '" href="javascript:void(0);" class="avatar bg-light-success p-50 m-0 view" data-bs-toggle="tooltip" data-placement="left" title="View"><i class="fa fa-eye"></i></a>';
                    if (Gate::check('delivery-challan-return-edit')) {
                        $html .= ' <a href="' . route('delivery-challan-return.edit', $row->id) . '" class="avatar bg-light-info p-50 m-0" data-bs-toggle="tooltip" data-placement="left" title="Edit"><i class="fa fa-edit"></i></a>';
                    }
                    if (Gate::check('delivery-challan-return-delete')) {
                        $html .= ' <a data-id="' . $row->id . '" href="javascript:void(0);" class="avatar bg-light-danger p-50 m-0 delete" data-bs-toggle="tooltip" data-placement="left" title="Delete"><i class="fa fa-trash"></i></a>';
                    }
                    $html .= '<a href="' . route('delivery-challan-return-pdf', $row->id) . '" role="button" class="avatar bg-light-warning p-50 m-0" data-bs-toggle="tooltip" data-placement="left" title="PDF"><i class="fa fa-download"></i></a>';

                    return $html;
                })
                ->editColumn('challan_date', function ($row) {
                    return date("d-m-Y", strtotime($row->challan_date));
                })
                ->editColumn('project_id', function ($row) {
                    if ($row->issue_type == "project") {
                        return $row->project->consumer_name;
                    } else {
                        return '(Ins) ' . $row->installer->name . ' ' . $row->installer->last_name;
                    }
                })
                ->escapeColumns([])
                ->make(true);
        } else {
            return view('erp.delivery-challan-return.index');
        }
    }

    public function pdf(Request $request, $id)
    {
        $data = DeliveryChallanReturn::with('warehouse', 'project', 'delivery_challan_return_meta')->where('id', $id)->first();
        if (!is_null($data)) {
            $data_array = [
                'title' => 'Delivery Challan',
                'data' => $data,
            ];
            $name = $data->challan_number;
            $pdf = Pdf::loadView('erp.delivery-challan-return.pdf', $data_array);
            return $pdf->download($name . '.pdf');
        } else {
            return abort(404);
        }
    }

    public function create()
    {
        $project = SalesMaster::where('dispach_pending_list', '1')->get();
        $warehouse = Warehouse::select('id', 'name')->get();
        $installer = CompanyProfile::with('user')->get();
        return view('erp.delivery-challan-return.create', compact('warehouse', 'project', 'installer'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required',
            'issue_type' => 'required|in:project,installer',
            'installer_id' => 'required_if:issue_type,installer',
            'project_id' => 'required_if:issue_type,project',
            'challan_date' => 'required|date',
            'invoice' => 'required|array|min:1',
            'invoice.*.type' => 'required|in:Item,ItemGroup',
            'invoice.*.quantity' => 'required|numeric|gt:0',
        ], [
            'warehouse_id.required' => 'Select Warehouse',
            'issue_type.required' => 'Select Issue Type.',
            'issue_type.in' => 'Select Issue Type.',
            'installer_id.required_if' => 'Select Installer.',
            'project_id.required_if' => 'Select Project.',
            'challan_date.required' => 'Select Date.',
            'challan_date.date' => 'Select valid Date.',
            'invoice.required' => 'Please add at least one item.',
            'invoice.min' => 'Please add at least one item.',
            'invoice.*.type.required' => 'Select item type.',
            'invoice.*.type.in' => 'Select valid item type.',
            'invoice.*.quantity.required' => 'Please enter quantity.',
            'invoice.*.quantity.numeric' => 'Quantity must be numeric.',
            'invoice.*.quantity.gt' => 'Quantity must be greater than zero.',
        ]);

        if ($validator->fails()) {
            $response = ['status_code' => 201, 'message' => 'Please input proper data.', 'errors' => $validator->errors()];
            return response()->json($response);
        }

        foreach ($request->invoice as $value) {
            if ($value['type'] == "Item" && empty($value['item_id'])) {
                return response()->json(['status_code' => 201, 'message' => 'Please select item.', 'errors' => ['invoice' => ['Please select item.']]]);
            }
            if ($value['type'] == "ItemGroup" && empty($value['item_group_id'])) {
                return response()->json(['status_code' => 201, 'message' => 'Please select item group.', 'errors' => ['invoice' => ['Please select item group.']]]);
            }
        }

        DB::beginTransaction();
        try {
            $id = $request->filled('id') ? (int) $request->id : null;
            if (!is_null($id)) {
                $qry = DeliveryChallanReturn::with('delivery_challan_return_meta')->where('id', $id)->lockForUpdate()->first();
                if (is_null($qry)) {
                    DB::rollback();
                    return response()->json(['status_code' => 403, 'message' => 'Delivery challan return not available.']);
                }
                $new_year_id = $qry->year_id ?: getSelectedYear();
                $response = array('status_code' => 200, 'data' => route('delivery-challan-return.index'), 'message' => 'Delivery Challan Return update successfully.');
                $this->reverseReturnStock($qry, 'Delivery Challan Return Edit');
            } else {
                $new_year_id = getSelectedYear();
                $qry = new DeliveryChallanReturn();
                $qry->challan_number = $this->getNumberOrder();
                $qry->year_id = $new_year_id;
                $response = array('status_code' => 200, 'data' => route('delivery-challan-return.index'), 'message' => 'Delivery Challan Return added successfully.');
            }

            $qry->user_id  = Auth::id();
            $qry->warehouse_id  = $request->warehouse_id;
            $qry->issue_type = $request->issue_type;
            $qry->challan_date = date('Y-m-d', strtotime($request->challan_date));
            if ($request->issue_type == "project") {
                $qry->sales_master_id = $request->project_id;
                $qry->installer_id = null;
            } else {
                $qry->sales_master_id = '';
                $qry->installer_id = $request->installer_id;
            }
            $qry->remark = $request->remark;
            $qry->save();

            $savedAny = false;
            foreach ($request->invoice as $value) {
                $this->applyReturnLine($qry, $value, $new_year_id);
                $savedAny = true;
            }

            if (!$savedAny) {
                DB::rollback();
                return response()->json(['status_code' => 403, 'message' => 'Please add at least one item.']);
            }

            DB::commit();
            return response()->json($response);
        } catch (\Exception $e) {
            DB::rollback();
            $status = $e->getCode() == 403 ? 403 : 500;
            $message = $status == 403 ? $e->getMessage() : 'Something went wrong. Please try again.';
            return response()->json(array('status_code' => $status, 'message' => $message));
        }
    }

    private function applyReturnLine(DeliveryChallanReturn $qry, $value, $new_year_id)
    {
        $quantity = (float) $value['quantity'];
        if ($quantity <= 0) {
            throw new \Exception('Quantity must be greater than zero.', 403);
        }

        $unit_id = $product_id = $item_group_id = 0;
        if ($value['type'] == "Item") {
            $product = Product::where('id', $value['item_id'])->first();
            if (is_null($product)) {
                throw new \Exception('Item not found.', 403);
            }
            $unit_id = $product->unit_id;
            $product_id = $product->id;
            $stockQuery = ProjectWiseStock::where('issue_type', $qry->issue_type)->where('item_id', $product_id);
            $warehouseStockQuery = WarehouseStock::where([['warehous_id', $qry->warehouse_id], ['item_id', $product_id]]);
        } else {
            $itemGroup = ItemGroup::where('id', $value['item_group_id'])->first();
            if (is_null($itemGroup)) {
                throw new \Exception('Item group not found.', 403);
            }
            $unit_id = $itemGroup->unit_id;
            $item_group_id = $itemGroup->id;
            $stockQuery = ProjectWiseStock::where('issue_type', $qry->issue_type)->where('item_group_id', $item_group_id);
            $warehouseStockQuery = WarehouseStock::where([['warehous_id', $qry->warehouse_id], ['item_group_id', $item_group_id]]);
        }

        if ($qry->issue_type == "project") {
            $stockQuery->where('sales_master_id', $qry->sales_master_id);
        } else {
            $stockQuery->where('installer_id', $qry->installer_id);
        }

        $outStock = (clone $stockQuery)->where('quantity', '>=', $quantity)->lockForUpdate()->first();
        if (is_null($outStock)) {
            throw new \Exception('Sorry, stock is insufficient.', 403);
        }

        $warehouseStock = (clone $warehouseStockQuery)->lockForUpdate()->first();
        if (is_null($warehouseStock)) {
            $warehouseStock = new WarehouseStock();
            $warehouseStock->warehous_id = $qry->warehouse_id;
            $warehouseStock->quantity = 0;
            $warehouseStock->year_id = $new_year_id;
            $warehouseStock->type = $value['type'];
            $warehouseStock->item_id = $product_id;
            $warehouseStock->item_group_id = $item_group_id;
            $warehouseStock->unit_id = $unit_id;
        }

        $meta = new DeliveryChallanReturnMeta();
        $meta->delivery_challan_return_id = $qry->id;
        $meta->quantity = $quantity;
        $meta->type = $value['type'];
        $meta->item_id = $product_id;
        $meta->item_group_id = $item_group_id;
        $meta->unit_id = $unit_id;
        $meta->year_id = $new_year_id;
        $meta->save();

        $outStock->quantity -= $quantity;
        $outStock->save();

        $warehouseStock->quantity += $quantity;
        $warehouseStock->save();

        $projectWiseStockHistory = new ProjectWiseStockHistory();
        $projectWiseStockHistory->delivery_challan_return_meta_id = $meta->id;
        $projectWiseStockHistory->project_wise_stock_id = $outStock->id;
        $projectWiseStockHistory->quantity = $quantity;
        $projectWiseStockHistory->type = 'Debit';
        $projectWiseStockHistory->remark = 'Delivery Challan Return from ' . $qry->challan_number . ' - ' . $qry->remark;
        $projectWiseStockHistory->save();

        $stockTransaction = new WarehouseStockHistory();
        $stockTransaction->year_id = $new_year_id;
        $stockTransaction->purchase_direct_meta_id = 0;
        $stockTransaction->delivery_challan_meta_id = 0;
        $stockTransaction->delivery_challan_return_meta_id = $meta->id;
        $stockTransaction->stock_type = 'Delivery Challan Return';
        $stockTransaction->warehous_stock_id = $warehouseStock->id;
        $stockTransaction->quantity = $quantity;
        $stockTransaction->type = 'Credit';
        $stockTransaction->remark = 'Delivery Challan Return from ' . $qry->challan_number . ' - ' . $qry->remark;
        $stockTransaction->save();
    }

    private function reverseReturnStock(DeliveryChallanReturn $qry, $stockType)
    {
        foreach ($qry->delivery_challan_return_meta as $item) {
            if ($item->item_group_id == 0) {
                $stockQuery = ProjectWiseStock::where('item_id', $item->item_id);
                $warehouseStockQuery = WarehouseStock::where([['warehous_id', $qry->warehouse_id], ['item_id', $item->item_id]]);
            } else {
                $stockQuery = ProjectWiseStock::where('item_group_id', $item->item_group_id);
                $warehouseStockQuery = WarehouseStock::where([['warehous_id', $qry->warehouse_id], ['item_group_id', $item->item_group_id]]);
            }

            $stockQuery->where('issue_type', $qry->issue_type);
            if ($qry->issue_type == "project") {
                $stockQuery->where('sales_master_id', $qry->sales_master_id);
            } else {
                $stockQuery->where('installer_id', $qry->installer_id);
            }

            $projectStock = $stockQuery->lockForUpdate()->first();
            if (is_null($projectStock)) {
                throw new \Exception('Project wise stock not found.', 403);
            }

            $warehouseStock = $warehouseStockQuery->lockForUpdate()->first();
            if (is_null($warehouseStock)) {
                throw new \Exception('Warehouse stock not found.', 403);
            }
            if ($warehouseStock->quantity < $item->quantity) {
                throw new \Exception('Warehouse stock is insufficient to reverse this return.', 403);
            }

            $projectStock->quantity += $item->quantity;
            $projectStock->save();

            $warehouseStock->quantity -= $item->quantity;
            $warehouseStock->save();

            $stockTransactionP = new ProjectWiseStockHistory();
            $stockTransactionP->delivery_challan_return_meta_id = $item->id;
            $stockTransactionP->project_wise_stock_id = $projectStock->id;
            $stockTransactionP->quantity = $item->quantity;
            $stockTransactionP->type = 'Credit';
            $stockTransactionP->remark = 'Delete time remove Delivery Challan Return than reverse stock';
            $stockTransactionP->save();

            $stockTransactionW = new WarehouseStockHistory();
            $stockTransactionW->year_id = $qry->year_id;
            $stockTransactionW->purchase_direct_meta_id = 0;
            $stockTransactionW->delivery_challan_return_meta_id = $item->id;
            $stockTransactionW->stock_type = $stockType;
            $stockTransactionW->warehous_stock_id = $warehouseStock->id;
            $stockTransactionW->quantity = $item->quantity;
            $stockTransactionW->type = 'Debit';
            $stockTransactionW->remark = 'Delete time remove Delivery Challan Return than reverse stock';
            $stockTransactionW->save();

            $item->delete();
        }
    }

    public function getNumberOrder()
    {
        $last = DeliveryChallanReturn::latest('id')->first();
        $currentYear = date('Y');
        if (!is_null($last)) {
            $item = $last->challan_number;
            $nwMsg = explode("/", $item);
            $lastYear = $nwMsg[1];
            if ($lastYear == $currentYear) {
                $inMsg = sprintf("%05d", ($nwMsg[2]) + 1);
                return $nwMsg[0] . '/' . $nwMsg[1] . '/' . $inMsg;
            } else {
                return 'DCR/' . $currentYear . '/00001';
            }
        } else {
            return 'DCR/' . $currentYear . '/00001';
        }
    }

    public function show($id)
    {
        $qry = DeliveryChallanReturn::with('delivery_challan_return_meta')->where('id', $id)->first();
        $data['html'] = view('erp.delivery-challan-return.model', compact('qry'))->render();
        return response()->json($data);
    }

    public function edit($id)
    {
        $data = DeliveryChallanReturn::with('delivery_challan_return_meta')->where('id', $id)->first();
        if (is_null($data)) {
            abort(404);
        }
        $project = SalesMaster::where('dispach_pending_list', '1')->get();
        $warehouse = Warehouse::select('id', 'name')->get();
        $installer = CompanyProfile::with('user')->get();
        $stockOwnerId = $data->issue_type == "project" ? $data->sales_master_id : $data->installer_id;
        [$warehouseStock, $warehouseStockItemGroup] = $this->getReturnStockOptions($data->issue_type, $stockOwnerId);
        return view('erp.delivery-challan-return.create', compact('warehouse', 'project', 'data', 'installer', 'warehouseStock', 'warehouseStockItemGroup'));
    }

    public function update(Request $request, $id)
    {
        $request->request->add(['id' => $id]);
        return $this->store($request);
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $query = DeliveryChallanReturn::with('delivery_challan_return_meta')->where('id', $id)->lockForUpdate()->first();
            if (is_null($query)) {
                DB::rollback();
                return response()->json(['status_code' => 403, 'message' => 'Delivery challan return not available.']);
            }
            if (count($query->delivery_challan_return_meta) == 0) {
                DB::rollback();
                return response()->json(['status_code' => 403, 'message' => 'Delivery challan return item not available.']);
            }

            $this->reverseReturnStock($query, 'Delivery Challan Return');
            $query->delete();
            DB::commit();
            return response()->json(['status_code' => 200, 'message' => 'Deleted successfully.']);
        } catch (\Exception $e) {
            DB::rollback();
            $status = $e->getCode() == 403 ? 403 : 500;
            $message = $status == 403 ? $e->getMessage() : 'Something went wrong. Please try again.';
            return response()->json(['status_code' => $status, 'message' => $message]);
        }
    }

    public function getReturnStock(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'id' => 'required',
        ], [
            'type.required' => 'Select Type',
            'id.required' => 'Select Id',
        ]);

        if ($validator->fails()) {
            $response = ['status_code' => 201, 'message' => 'Please input proper data.', 'errors' => $validator->errors()];
            return response()->json($response);
        }

        try {
            [$warehouseStock, $warehouseStockItemGroup] = $this->getReturnStockOptions($request->type, $request->id);

            if ((count($warehouseStock) + count($warehouseStockItemGroup)) > 0) {
                $data = [];
                $data['Item'] = $warehouseStock;
                $data['itemGroup'] = $warehouseStockItemGroup;
                $data['html'] = view('erp.delivery-challan-return.render', compact('warehouseStock', 'warehouseStockItemGroup'))->render();

                return response()->json($data);
            } else {
                return response()->json(['status_code' => 403, 'message' => 'Project wise stock not found.']);
            }
        } catch (\Exception $e) {
            return response()->json(['status_code' => 500, 'message' => 'Something went wrong. Please try again.']);
        }
    }

    private function getReturnStockOptions($type, $id)
    {
        $field = $type == "installer" ? 'installer_id' : 'sales_master_id';
        $projectWiseStock = ProjectWiseStock::with('item.unit', 'itemGroup')->where('issue_type', $type)->where($field, $id)->orderBy('id')->get();

        $warehouseStock = [];
        $warehouseStockItemGroup = [];
        foreach ($projectWiseStock as $pro) {
            if ($pro->type == "Item" && !is_null($pro->item)) {
                $warehouseStock[] = [
                    'id' => $pro->item->id,
                    'name' => $pro->item->name,
                    'unit' => $pro->item->unit->unit_name,
                    'stock' => $pro->quantity ?? 0,
                ];
            } elseif ($pro->type != "Item" && !is_null($pro->itemGroup)) {
                $warehouseStockItemGroup[] = [
                    'id' => $pro->itemGroup->id,
                    'name' => getItemGropName($pro, 1),
                    'unit' => $pro->itemGroup->unit->unit_name,
                    'stock' => $pro->quantity ?? 0,
                ];
            }
        }

        return [$warehouseStock, $warehouseStockItemGroup];
    }
}
