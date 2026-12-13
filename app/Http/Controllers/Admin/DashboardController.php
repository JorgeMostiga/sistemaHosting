<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Enums\ServiceStatus;
use App\Enums\WebdevRequestStatus;
use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\SystemDelivery;
use App\Models\WebdevRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'revenue_month' => (float) Order::query()
                ->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Provisioning->value, OrderStatus::Active->value])
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total'),
            'pending_orders' => Order::status(OrderStatus::Pending)->count(),
            'active_services' => Service::active()->count(),
            'provisioning_services' => Service::where('status', ServiceStatus::Provisioning->value)->count(),
            'new_requests' => WebdevRequest::status(WebdevRequestStatus::New)->count(),
            'pending_deliveries' => SystemDelivery::status(DeliveryStatus::Pending)->count(),
            'pending_reviews' => Review::status(ReviewStatus::Pending)->count(),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentOrders' => Order::with('user')->withCount('items')->latest()->limit(8)->get(),
            'expiring' => Service::with('user')->expiringWithin(30)->orderBy('expires_at')->limit(6)->get(),
            'latestRequests' => WebdevRequest::latest()->limit(5)->get(),
        ]);
    }
}
