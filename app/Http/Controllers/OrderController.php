<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // Create a new borrowing order (borrower only) and notify librarians.
    public function store(Request $request){

        if($request->user()->role !== 'borrower'){
            return response()->json([
                'message'=>'Forbidden. Only borrowers can place orders',
            ], 403);
        }

        $validated = $request->validate([
            'payment_method' => 'required|string',
            'account_name' => 'nullable|string|max:255',
            'payment_code' => 'nullable|string|max:100',
            'location' => 'required|string',
            'order_items' => 'required|array|min:1',
            'order_items.*.book_id' => 'required|integer|distinct|exists:books,id',
            'order_items.*.quantity' => 'required|integer|min:1',
            'order_items.*.return_date' => 'required|date_format:Y-m-d|after:today',
        ]);
    
    $itemsToCreate = [];
    $totalPrice = 0;

    foreach ($validated['order_items'] as $index => $item) {
        $book = Book::find($item['book_id']);

        if ($item['quantity'] > $book->available_quantity) {
            return response()->json([
                'message' => "Requested quantity for book '{$book->title}' exceeds available stock (Available: {$book->available_quantity}).",
            ], 409);
        }

        $maxReturnDate = Carbon::today()->addDays($book->borrow_days)->toDateString();

        if ($item['return_date'] > $maxReturnDate) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => [
                    "order_items.{$index}.return_date" => [
                        "The return date for '{$book->title}' cannot exceed {$book->borrow_days} days from today (max: {$maxReturnDate}).",
                    ],
                ],
            ], 422);
        }

        $unitPrice = (float) $book->price;
        $totalPrice += $unitPrice * $item['quantity'];

        $itemsToCreate[] = [
            'book_id'     => $book->id,
            'quantity'    => $item['quantity'],
            'unit_price'  => $unitPrice,
            'return_date' => $item['return_date'],
            'is_returned' => false,
            'returned_at' => null,
        ];
    }

    $order = DB::transaction(function () use ($request, $validated, $totalPrice, $itemsToCreate) {
        
        $order = Order::create([
            'user_id'        => $request->user()->id,
            'order_status'   => 'Preparing',
            'payment_status' => 'Unpaid',
            'payment_method' => $validated['payment_method'],
            'account_name'   => $validated['account_name'] ?? null,
            'payment_code'   => $validated['payment_code'] ?? null,
            'location'       => $validated['location'],
            'total_price'    => $totalPrice,
        ]);

        foreach ($itemsToCreate as $itemData) {
            $itemData['order_id'] = $order->id;
            OrderItem::create($itemData);
        }

        $librarians = User::where('role', 'librarian')->get();
        foreach ($librarians as $librarian) {
            Notification::create([
                'user_id'  => $librarian->id,
                'order_id' => $order->id,
                'type'     => 'new_order',
                'title'    => 'New Borrowing Request',
                'body'     => "Borrower {$request->user()->username} placed Order #{$order->id}.",
                'is_read'  => false,
            ]);
        }

        return $order;
    });

    $order->load('items.book');

    return response()->json([
        'message' => 'Order placed successfully.',
        'data' => [
            'id'             => $order->id,
            'user_id'        => $order->user_id,
            'order_status'   => $order->order_status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'account_name'   => $order->account_name,
            'payment_code'   => $order->payment_code,
            'location'       => $order->location,
            'total_price'    => (string) $order->total_price,
            'created_at'     => $order->created_at?->toIso8601String(),
            'items'          => $order->items->map(function ($item) use ($request) {
                return [
                    'id'          => $item->id,
                    'book_id'     => $item->book_id,
                    'book_title'  => $item->book->title,
                    'borrow_days' => $item->book->borrow_days,
                    'image_url'   => $item->book->image
                        ? $request->getSchemeAndHttpHost() . '/storage/' . ltrim($item->book->image, '/')
                        : null,
                    'quantity'    => $item->quantity,
                    'unit_price'  => (string) $item->unit_price,
                    'return_date' => $item->return_date->format('Y-m-d'),
                    'is_returned' => $item->is_returned,
                    'returned_at' => $item->returned_at?->toIso8601String(),
                ];
            })->values(),
        ],
    ], 201);

    }

    // List orders (own orders for borrowers, all orders with filters for librarians).
    public function index(Request $request){

        $validated = $request->validate([
            'order_status' => 'nullable|in:Preparing,Sent,Received',
            'payment_status' => 'nullable|in:Unpaid,Paid',
        ]);

        $user = $request->user();
        $query = Order::with(['user','items.book'])->latest();

        if($user->role === 'borrower'){
            $query->where('user_id' , $user->id);
        }

        if(!empty($validated['order_status'])){
            $query->where('order_status',$validated['order_status']);
        }

        if(!empty($validated['payment_status'])){
            $query->where('payment_status',$validated['payment_status']);
        }

        $orders = $query->get();

        $data = $orders->map(function ($order) use ($request){
            return $this->formatOrderResponse($order , $request);
        })->values();

        return response()->json([
            'message' => 'Orders retrived successfully.',
            'data' => $data,
        ], 200);
    }

    // Return details of a single order (owner borrower or librarian only).
    public function show(Request $request , $id){

        $order = Order::with(['user' , 'items.book'])->find($id);

        if(!$order){
            return response()->json([
                'message' => 'Order not found.',
            ], 404);
        }

        $user = $request->user();

        if($user->role === 'borrower' && $order->user_id !== $user->id){
            return response()->json([
                'message' => 'Forbidden. You do not have access to this order.',
            ], 403);
        }

        return response()->json([
            'message' => 'Order details retrived successfully.',
            'data' => $this->formatOrderResponse($order , $request),
        ], 200);
    }

    // Format an order model and its items.
    private function formatOrderResponse(Order $order, Request $request): array
    {
    return [
        'id' => $order->id,
        'borrower' => [
            'id'           => $order->user->id,
            'username'     => $order->user->username,
            'phone_number' => $order->user->phone_number,
        ],
        'order_status'   => $order->order_status,
        'payment_status' => $order->payment_status,
        'payment_method' => $order->payment_method,
        'account_name'   => $order->account_name,
        'payment_code'   => $order->payment_code,
        'location'       => $order->location,
        'total_price'    => (string) $order->total_price,
        'created_at'     => $order->created_at?->toIso8601String(),
        'items'          => $order->items->map(function ($item) use ($request) {
            return [
                'id'          => $item->id,
                'book_id'     => $item->book_id,
                'book_title'  => $item->book->title,
                'borrow_days' => $item->book->borrow_days,
                'image_url'   => $item->book->image
                    ? $request->getSchemeAndHttpHost() . '/storage/' . ltrim($item->book->image, '/')
                    : null,
                'quantity'    => $item->quantity,
                'unit_price'  => (string) $item->unit_price,
                'return_date' => $item->return_date->format('Y-m-d'),
                'is_returned' => $item->is_returned,
                'returned_at' => $item->returned_at?->toIso8601String(),
            ];
        })->values(),
        ];
    }

    // Update order/payment status (librarian only) and atomically decrement stock on Sent.
    public function updateStatus(Request $request, $id){
     if ($request->user()->role !== 'librarian') {
        return response()->json([
            'message' => 'Forbidden. Only librarians can update order or payment status.',
        ], 403);
     }

     $validated = $request->validate([
        'order_status'   => 'nullable|in:Preparing,Sent,Received|required_without:payment_status',
        'payment_status' => 'nullable|in:Unpaid,Paid|required_without:order_status',
     ]);

     DB::beginTransaction();

     try {
        $order = Order::with('items')->lockForUpdate()->find($id);

        if (!$order) {
            DB::rollBack();

            return response()->json([
                'message' => 'Order not found.',
            ], 404);
        }

        $currentOrderStatus = $order->order_status;
        $newOrderStatus = $validated['order_status'] ?? $currentOrderStatus;
        $newPaymentStatus = $validated['payment_status'] ?? $order->payment_status;

        $allowedTransitions = [
            'Preparing' => ['Sent'],
            'Sent'      => ['Received'],
            'Received'  => [],
        ];

        $isStatusChanging = $newOrderStatus !== $currentOrderStatus;

        if ($isStatusChanging) {
            $nextAllowed = $allowedTransitions[$currentOrderStatus] ?? [];

            if (!in_array($newOrderStatus, $nextAllowed, true)) {
                DB::rollBack();

                return response()->json([
                    'message' => "Invalid status transition from '{$currentOrderStatus}' to '{$newOrderStatus}'.",
                ], 422);
            }
        }

        if ($isStatusChanging && $newOrderStatus === 'Sent' && $newPaymentStatus !== 'Paid') {
            DB::rollBack();

            return response()->json([
                'message' => 'Cannot mark order as Sent while payment status is Unpaid.',
            ], 422);
        }

        if ($currentOrderStatus === 'Preparing' && $newOrderStatus === 'Sent') {
            foreach ($order->items as $item) {
                $book = Book::lockForUpdate()->find($item->book_id);

                if (!$book || $book->available_quantity < $item->quantity) {
                    $title = $book ? $book->title : "ID #{$item->book_id}";
                    DB::rollBack();

                    return response()->json([
                        'message' => "Cannot dispatch order: insufficient stock for book '{$title}'.",
                    ], 409);
                }

                $book->decrement('available_quantity', $item->quantity);
            }
        }

        $order->order_status = $newOrderStatus;
        $order->payment_status = $newPaymentStatus;
        $order->save();

        DB::commit();

        return response()->json([
            'message' => 'Order updated successfully.',
            'data' => [
                'id'             => $order->id,
                'order_status'   => $order->order_status,
                'payment_status' => $order->payment_status,
                'updated_at'     => $order->updated_at?->toIso8601String(),
            ],
        ], 200);
     } catch (\Throwable $e) {
        DB::rollBack();
        throw $e;
      }
    }


}
