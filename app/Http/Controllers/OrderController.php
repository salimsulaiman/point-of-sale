<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\AttributeOption;
use App\Models\Table;
use App\Services\XenditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OrderController extends Controller
{
    protected XenditService $xenditService;

    public function __construct(XenditService $xenditService)
    {
        $this->xenditService = $xenditService;
    }

    /**
     * Display a listing of orders.
     */
    public function index(Request $request)
    {
        $query = Order::with(['items.product', 'items.options.attributeOption', 'user', 'table']);

        if ($request->has('payment_status') && $request->payment_status !== '') {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->has('order_type') && $request->order_type !== '') {
            $query->where('order_type', $request->order_type);
        }

        if ($request->has('order_method') && $request->order_method !== '') {
            $query->where('order_method', $request->order_method);
        }

        $orders = $query->orderBy('created_at', 'desc')->get();

        $products = Product::with(['category', 'attributeOptions.attribute'])->get()->map(function ($product) {
            $groupedAttributes = [];
            foreach ($product->attributeOptions as $option) {
                $attributeName = $option->attribute->name;
                if (!isset($groupedAttributes[$attributeName])) {
                    $groupedAttributes[$attributeName] = [
                        'attribute_id' => $option->attribute_id,
                        'name' => $attributeName,
                        'options' => []
                    ];
                }
                $groupedAttributes[$attributeName]['options'][] = [
                    'id' => $option->id,
                    'value' => $option->option_value,
                    'additional_price' => floatval($option->additional_price)
                ];
            }

            return [
                'id' => $product->id,
                'category_id' => $product->category_id,
                'category_name' => $product->category->name ?? null,
                'name' => $product->name,
                'description' => $product->description,
                'base_price' => floatval($product->base_price),
                'image' => $product->image,
                'is_available' => (bool)$product->is_available,
                'variants' => array_values($groupedAttributes),
                'created_at' => $product->created_at,
            ];
        });

        if ($request->wantsJson()) {
            return response()->json($orders);
        }

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'products' => $products
        ]);
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order)
    {
        return response()->json($order->load(['items.product', 'items.options.attributeOption', 'user', 'table']));
    }

    /**
     * Store a newly created order.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_type' => ['required', Rule::in(['dine_in', 'takeaway'])],
            'order_method' => ['required', Rule::in(['cashier', 'self_order'])],
            'table_id' => 'required_if:order_type,dine_in|exists:tables,id|nullable',
            'customer_name' => 'nullable|string|max:255',
            'payment_method' => ['required', Rule::in(['cash', 'xendit_qris'])],
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string',
            'items.*.attribute_option_ids' => 'nullable|array',
            'items.*.attribute_option_ids.*' => 'exists:attribute_options,id',
        ]);

        // Validate table status if dine_in
        if ($validated['order_type'] === 'dine_in' && !empty($validated['table_id'])) {
            $table = Table::find($validated['table_id']);
            if ($table->status === 'occupied' && $validated['order_method'] === 'cashier') {
                // Allow cashier to append, but issue warning or handle it. Let's allow it but warn.
            }
        }

        // Cash payment can ONLY be processed via cashier method
        if ($validated['payment_method'] === 'cash' && $validated['order_method'] === 'self_order') {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Self-ordering customers must pay using QRIS.'
                ], 422);
            }
            return redirect()->back()->withErrors(['payment_method' => 'Self-ordering customers must pay using QRIS.']);
        }

        // Setup default variables
        $user = $request->user(); // Will be null if public self-order
        $userId = ($validated['order_method'] === 'cashier' && $user) ? $user->id : null;
        $orderReference = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

        DB::beginTransaction();

        try {
            $subtotalSum = 0.00;
            $orderItemsToCreate = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);

                if (!$product->is_available) {
                    throw new \Exception("Product '{$product->name}' is currently unavailable.");
                }

                $priceAtSale = floatval($product->base_price);
                $optionsToCreate = [];

                // Calculate additional price from options
                if (!empty($itemData['attribute_option_ids'])) {
                    // Check if selected options are actually mapped to the product
                    $mappedOptionIds = $product->attributeOptions()->pluck('attribute_options.id')->toArray();

                    foreach ($itemData['attribute_option_ids'] as $optId) {
                        if (!in_array($optId, $mappedOptionIds)) {
                            throw new \Exception("Option ID {$optId} is not available for product '{$product->name}'.");
                        }

                        $option = AttributeOption::findOrFail($optId);
                        $optionPrice = floatval($option->additional_price);
                        $priceAtSale += $optionPrice;

                        $optionsToCreate[] = [
                            'attribute_option_id' => $optId,
                            'option_price_at_sale' => $optionPrice
                        ];
                    }
                }

                $quantity = intval($itemData['quantity']);
                $subtotal = $priceAtSale * $quantity;
                $subtotalSum += $subtotal;

                $orderItemsToCreate[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price_at_sale' => $priceAtSale,
                    'subtotal' => $subtotal,
                    'notes' => $itemData['notes'] ?? null,
                    'options' => $optionsToCreate
                ];
            }

            // Calculate tax and round the bill
            $taxRateSetting = floatval(\App\Models\Setting::getVal('tax_rate', 10));
            $taxAmount = $subtotalSum * ($taxRateSetting / 100);
            $totalPrice = $this->roundBill($subtotalSum + $taxAmount);

            // Create Order
            $order = Order::create([
                'order_reference' => $orderReference,
                'user_id' => $userId,
                'table_id' => $validated['table_id'] ?? null,
                'customer_name' => $validated['customer_name'] ?? null,
                'order_type' => $validated['order_type'],
                'order_method' => $validated['order_method'],
                'subtotal' => $subtotalSum,
                'tax_rate' => $taxRateSetting,
                'tax_amount' => $taxAmount,
                'total_price' => $totalPrice,
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'pending',
            ]);

            // Create Order Items and their Options
            foreach ($orderItemsToCreate as $itemData) {
                $orderItem = $order->items()->create([
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price_at_sale' => $itemData['price_at_sale'],
                    'subtotal' => $itemData['subtotal'],
                    'notes' => $itemData['notes'],
                ]);

                foreach ($itemData['options'] as $optionData) {
                    $orderItem->options()->create([
                        'attribute_option_id' => $optionData['attribute_option_id'],
                        'option_price_at_sale' => $optionData['option_price_at_sale']
                    ]);
                }
            }

            // Handle Payment Gateways integration
            if ($validated['payment_method'] === 'xendit_qris') {
                // Generate QRIS using Xendit
                $qrisData = $this->xenditService->createQris($order->order_reference, $order->total_price);

                $order->update([
                    'xendit_external_id' => $qrisData['id'],
                    'xendit_qr_url' => $qrisData['qr_string'], // We store raw QRIS payload (qr_string) to render
                ]);
            } else {
                // Cash Payment via Cashier
                // A cashier can choose to mark the cash transaction as instantly paid on checkout
                if ($validated['order_method'] === 'cashier' && $request->input('mark_as_paid_immediately', false)) {
                    $order->update(['payment_status' => 'paid']);

                    // Occupy table
                    if ($order->order_type === 'dine_in' && !empty($order->table_id)) {
                        Table::where('id', $order->table_id)->update(['status' => 'occupied']);
                    }
                }
            }

            DB::commit();

            $loadedOrder = $order->load(['items.product', 'items.options.attributeOption', 'user', 'table']);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Order created successfully',
                    'order' => $loadedOrder
                ], 201);
            }

            return redirect()->back()->with('newOrder', $loadedOrder)->with('success', 'Order created successfully');

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Order checkout transaction failed: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Failed to process order.',
                    'error' => $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Failed to process order: ' . $e->getMessage());
        }
    }

    /**
     * Cashier marks a cash/pending order as paid.
     */
    public function markAsPaid(Request $request, Order $order)
    {
        if ($order->payment_status === 'paid') {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Order is already paid.'
                ], 422);
            }
            return redirect()->back()->with('error', 'Order is already paid.');
        }

        $order->update([
            'payment_status' => 'paid'
        ]);

        // Occupy table
        if ($order->order_type === 'dine_in' && !empty($order->table_id)) {
            Table::where('id', $order->table_id)->update(['status' => 'occupied']);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Order marked as paid successfully.',
                'order' => $order
            ]);
        }

        return redirect()->back()->with('success', 'Order marked as paid successfully.');
    }

    /**
     * Check order payment status publicly by reference.
     */
    public function checkStatus($orderReference)
    {
        $order = Order::where('order_reference', $orderReference)->first();

        if (!$order) {
            return response()->json([
                'message' => 'Order not found.'
            ], 404);
        }

        return response()->json([
            'order_reference' => $order->order_reference,
            'payment_status' => $order->payment_status,
            'total_price' => floatval($order->total_price),
            'xendit_qr_url' => $order->xendit_qr_url,
        ]);
    }

    /**
     * Cashier updates items for an unpaid cash order.
     */
    public function updateItems(Request $request, Order $order)
    {
        if ($order->payment_status !== 'pending' || $order->payment_method !== 'cash') {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Only unpaid cash orders can be edited.'
                ], 422);
            }
            return redirect()->back()->with('error', 'Only unpaid cash orders can be edited.');
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string',
            'items.*.attribute_option_ids' => 'nullable|array',
            'items.*.attribute_option_ids.*' => 'exists:attribute_options,id',
        ]);

        DB::beginTransaction();

        try {
            $subtotalSum = 0.00;
            $orderItemsToCreate = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);

                if (!$product->is_available) {
                    throw new \Exception("Product '{$product->name}' is currently unavailable.");
                }

                $priceAtSale = floatval($product->base_price);
                $optionsToCreate = [];

                // Calculate additional price from options
                if (!empty($itemData['attribute_option_ids'])) {
                    // Check if selected options are actually mapped to the product
                    $mappedOptionIds = $product->attributeOptions()->pluck('attribute_options.id')->toArray();

                    foreach ($itemData['attribute_option_ids'] as $optId) {
                        if (!in_array($optId, $mappedOptionIds)) {
                            throw new \Exception("Option ID {$optId} is not available for product '{$product->name}'.");
                        }

                        $option = AttributeOption::findOrFail($optId);
                        $optionPrice = floatval($option->additional_price);
                        $priceAtSale += $optionPrice;

                        $optionsToCreate[] = [
                            'attribute_option_id' => $optId,
                            'option_price_at_sale' => $optionPrice
                        ];
                    }
                }

                $quantity = intval($itemData['quantity']);
                $subtotal = $priceAtSale * $quantity;
                $subtotalSum += $subtotal;

                $orderItemsToCreate[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price_at_sale' => $priceAtSale,
                    'subtotal' => $subtotal,
                    'notes' => $itemData['notes'] ?? null,
                    'options' => $optionsToCreate
                ];
            }

            // Delete old items and options
            $order->items()->delete();

            // Create new order items and options
            foreach ($orderItemsToCreate as $itemData) {
                $orderItem = $order->items()->create([
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price_at_sale' => $itemData['price_at_sale'],
                    'subtotal' => $itemData['subtotal'],
                    'notes' => $itemData['notes'],
                ]);

                foreach ($itemData['options'] as $optionData) {
                    $orderItem->options()->create([
                        'attribute_option_id' => $optionData['attribute_option_id'],
                        'option_price_at_sale' => $optionData['option_price_at_sale']
                    ]);
                }
            }

            // Calculate tax and round the bill
            $taxRateSetting = floatval(\App\Models\Setting::getVal('tax_rate', 10));
            $taxAmount = $subtotalSum * ($taxRateSetting / 100);
            $totalPrice = $this->roundBill($subtotalSum + $taxAmount);

            // Update order total price
            $order->update([
                'subtotal' => $subtotalSum,
                'tax_rate' => $taxRateSetting,
                'tax_amount' => $taxAmount,
                'total_price' => $totalPrice
            ]);

            DB::commit();

            $loadedOrder = $order->load(['items.product', 'items.options.attributeOption', 'user', 'table']);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Order items updated successfully.',
                    'order' => $loadedOrder
                ]);
            }

            return redirect()->back()->with('success', 'Order items updated successfully.');

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Order items update transaction failed: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Failed to update order items.',
                    'error' => $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Failed to update order items.');
        }
    }

    /**
     * Custom rounding logic:
     * - If remainder % 1000 is 0: keep as is
     * - If remainder <= 500: round up to nearest 500
     * - If remainder > 500: round up to nearest 1000
     */
    private function roundBill(float $amount): float
    {
        $amt = round($amount);
        $remainder = $amt % 1000;
        if ($remainder == 0) {
            return $amt;
        }
        if ($remainder <= 500) {
            return $amt - $remainder + 500;
        }
        return $amt - $remainder + 1000;
    }
}
