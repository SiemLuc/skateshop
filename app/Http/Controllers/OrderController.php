<?php

namespace App\Http\Controllers;

use App\Actions\SyncPayment;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderController extends Controller
{
    /** The page customers land on after ordering, and after Mollie sends them back. */
    public function show(Order $order, SyncPayment $sync): View
    {
        return view('orders.show', ['order' => $sync->handle($order)->load('items')]);
    }

    /** Mollie posts only the payment id; we ask Mollie for the status ourselves, so it can't be faked. */
    public function mollieWebhook(Request $request, SyncPayment $sync): Response
    {
        $order = Order::where('payment_id', $request->input('id'))->first();

        if ($order) {
            $sync->handle($order);
        }

        return response()->noContent(200);
    }
}
