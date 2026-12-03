<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Tenancy;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if ($user->isOwner()) {
            $property = $user->properties()->first();
            $ownerTenancies = Tenancy::query()
                ->whereHas('room.property', fn ($query) => $query->where('owner_id', $user->id));
            $ownerInvoices = Invoice::query()
                ->whereHas('tenancy.room.property', fn ($query) => $query->where('owner_id', $user->id));
            $ownerTickets = MaintenanceTicket::query()
                ->whereHas('tenancy.room.property', fn ($query) => $query->where('owner_id', $user->id));

            $openTickets = (clone $ownerTickets)
                ->whereIn('status', ['open', 'in_progress'])
                ->with(['tenancy.user', 'tenancy.room'])
                ->orderByRaw("CASE urgency_level WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
                ->oldest()
                ->limit(12)
                ->get();

            $unpaidInvoices = (clone $ownerInvoices)
                ->whereIn('status', ['unpaid', 'partial'])
                ->with(['tenancy.user', 'tenancy.room', 'payments'])
                ->oldest('due_date')
                ->limit(12)
                ->get();

            $endingTenancies = (clone $ownerTenancies)
                ->where('status', 'active')
                ->whereBetween('end_date', [today(), today()->addDays(30)])
                ->with(['user', 'room'])
                ->orderBy('end_date')
                ->limit(8)
                ->get();

            $attentionItems = collect()
                ->concat($openTickets->map(function (MaintenanceTicket $ticket): array {
                    $priority = match ($ticket->urgency_level) {
                        'urgent' => 0,
                        'high' => 1,
                        'normal' => 2,
                        default => 3,
                    };

                    return [
                        'kind' => 'ticket',
                        'recordId' => $ticket->id,
                        'code' => 'COM-'.str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT),
                        'title' => $ticket->description,
                        'subtitle' => 'Kamar '.$ticket->tenancy->room->room_number.' · '.$ticket->tenancy->user->name,
                        'status' => $ticket->status,
                        'priority' => $ticket->urgency_level,
                        'createdAt' => $ticket->created_at->toIso8601String(),
                        'createdAtLabel' => $ticket->created_at->locale('id')->diffForHumans(),
                        'photoUrl' => $ticket->photo_path ? route('owner.maintenance-tickets.photo', $ticket) : null,
                        'resolutionNotes' => $ticket->resolution_notes,
                        'priorityRank' => $priority,
                        'sortAt' => $ticket->created_at->format('Y-m-d H:i:s'),
                    ];
                }))
                ->concat($unpaidInvoices->map(function (Invoice $invoice): array {
                    $paidAmount = (int) $invoice->payments->sum('amount');
                    $isOverdue = $invoice->due_date->isPast() && ! $invoice->due_date->isToday();

                    return [
                        'kind' => 'invoice',
                        'recordId' => $invoice->id,
                        'code' => 'TAG-'.str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT),
                        'title' => 'Tagihan '.$invoice->period_month->locale('id')->translatedFormat('F Y'),
                        'subtitle' => 'Kamar '.$invoice->tenancy->room->room_number.' · '.$invoice->tenancy->user->name,
                        'status' => $invoice->status,
                        'priority' => $isOverdue ? 'overdue' : 'normal',
                        'amount' => (int) $invoice->total_amount,
                        'paidAmount' => $paidAmount,
                        'remainingAmount' => max(0, (int) $invoice->total_amount - $paidAmount),
                        'roomFee' => (int) $invoice->room_fee,
                        'utilityFee' => (int) $invoice->utility_fee,
                        'periodMonth' => $invoice->period_month->format('Y-m'),
                        'dueDate' => $invoice->due_date->toDateString(),
                        'dueDateLabel' => $invoice->due_date->locale('id')->translatedFormat('d M Y'),
                        'payments' => $invoice->payments->take(3)->map(fn (Payment $payment): array => [
                            'id' => $payment->id,
                            'amount' => (int) $payment->amount,
                            'paidAt' => $payment->paid_at->toIso8601String(),
                            'methodLabel' => str_replace('_', ' ', $payment->payment_method),
                        ])->values(),
                        'createdAt' => $invoice->created_at->toIso8601String(),
                        'createdAtLabel' => $invoice->due_date->isToday()
                            ? 'Jatuh tempo hari ini'
                            : $invoice->due_date->locale('id')->diffForHumans(),
                        'priorityRank' => $isOverdue ? 1 : 4,
                        'sortAt' => $invoice->due_date->format('Y-m-d H:i:s'),
                    ];
                }))
                ->concat($endingTenancies->map(fn (Tenancy $tenancy): array => [
                    'kind' => 'tenancy',
                    'recordId' => $tenancy->id,
                    'code' => 'SEWA-'.str_pad((string) $tenancy->id, 4, '0', STR_PAD_LEFT),
                    'title' => 'Masa sewa segera berakhir',
                    'subtitle' => 'Kamar '.$tenancy->room->room_number.' · '.$tenancy->user->name,
                    'status' => 'ending_soon',
                    'priority' => 'normal',
                    'endDate' => $tenancy->end_date->toDateString(),
                    'endDateLabel' => $tenancy->end_date->locale('id')->translatedFormat('d M Y'),
                    'createdAt' => $tenancy->created_at->toIso8601String(),
                    'createdAtLabel' => $tenancy->end_date->locale('id')->diffForHumans(),
                    'priorityRank' => 5,
                    'sortAt' => $tenancy->end_date->format('Y-m-d H:i:s'),
                ]))
                ->sortBy(fn (array $item): string => sprintf('%d-%s', $item['priorityRank'], $item['sortAt']))
                ->take(16)
                ->values()
                ->map(fn (array $item): array => collect($item)->except(['priorityRank', 'sortAt'])->all());

            $recentPayments = Payment::query()
                ->whereHas('invoice.tenancy.room.property', fn ($query) => $query->where('owner_id', $user->id))
                ->with(['invoice.tenancy.user', 'invoice.tenancy.room'])
                ->latest('paid_at')
                ->limit(5)
                ->get()
                ->map(fn (Payment $payment): array => [
                    'kind' => 'payment',
                    'title' => 'Pembayaran diterima',
                    'subtitle' => $payment->invoice->tenancy->user->name.' · Kamar '.$payment->invoice->tenancy->room->room_number,
                    'amount' => (int) $payment->amount,
                    'status' => 'paid',
                    'occurredAt' => $payment->paid_at->toIso8601String(),
                    'occurredAtLabel' => $payment->paid_at->locale('id')->diffForHumans(),
                ]);

            $recentTickets = (clone $ownerTickets)
                ->with(['tenancy.user', 'tenancy.room'])
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (MaintenanceTicket $ticket): array => [
                    'kind' => 'ticket',
                    'title' => $ticket->status === 'resolved' ? 'Komplain diselesaikan' : 'Komplain diperbarui',
                    'subtitle' => $ticket->tenancy->user->name.' · Kamar '.$ticket->tenancy->room->room_number,
                    'status' => $ticket->status,
                    'occurredAt' => $ticket->updated_at->toIso8601String(),
                    'occurredAtLabel' => $ticket->updated_at->locale('id')->diffForHumans(),
                ]);

            $recentTenancies = (clone $ownerTenancies)
                ->with(['user', 'room'])
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (Tenancy $tenancy): array => [
                    'kind' => 'tenancy',
                    'title' => $tenancy->status === 'active' ? 'Penghuni masuk' : 'Masa sewa berakhir',
                    'subtitle' => $tenancy->user->name.' · Kamar '.$tenancy->room->room_number,
                    'status' => $tenancy->status,
                    'occurredAt' => $tenancy->updated_at->toIso8601String(),
                    'occurredAtLabel' => $tenancy->updated_at->locale('id')->diffForHumans(),
                ]);

            $recentActivity = $recentPayments
                ->concat($recentTickets)
                ->concat($recentTenancies)
                ->sortByDesc('occurredAt')
                ->take(8)
                ->values();

            $roomCount = $property?->rooms()->count() ?? 0;
            $occupiedRoomCount = $property?->rooms()->where('status', 'occupied')->count() ?? 0;
            $unpaidInvoiceTotal = (int) (clone $ownerInvoices)->whereIn('status', ['unpaid', 'partial'])->sum('total_amount');
            $unpaidInvoicePayments = (int) Payment::query()
                ->whereHas('invoice.tenancy.room.property', fn ($query) => $query->where('owner_id', $user->id))
                ->whereHas('invoice', fn ($query) => $query->whereIn('status', ['unpaid', 'partial']))
                ->sum('amount');
            $pendingBalance = max(0, $unpaidInvoiceTotal - $unpaidInvoicePayments);
            $collectedThisMonth = Payment::query()
                ->whereHas('invoice.tenancy.room.property', fn ($query) => $query->where('owner_id', $user->id))
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('amount');

            return Inertia::render('Dashboard', [
                'role' => 'owner',
                'property' => $property,
                'summary' => [
                    'rooms' => $roomCount,
                    'availableRooms' => $property?->rooms()->where('status', 'available')->count() ?? 0,
                    'occupiedRooms' => $occupiedRoomCount,
                    'occupancyRate' => $roomCount > 0 ? (int) round($occupiedRoomCount / $roomCount * 100) : 0,
                    'activeTenancies' => (clone $ownerTenancies)->where('status', 'active')->count(),
                    'unpaidInvoices' => (clone $ownerInvoices)->whereIn('status', ['unpaid', 'partial'])->count(),
                    'overdueInvoices' => (clone $ownerInvoices)->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today())->count(),
                    'pendingBalance' => (int) $pendingBalance,
                    'collectedThisMonth' => (int) $collectedThisMonth,
                    'openTickets' => (clone $ownerTickets)->whereIn('status', ['open', 'in_progress'])->count(),
                    'urgentTickets' => (clone $ownerTickets)->where('status', '!=', 'resolved')->whereIn('urgency_level', ['urgent', 'high'])->count(),
                ],
                'attentionItems' => $attentionItems,
                'recentActivity' => $recentActivity,
            ]);
        }

        $tenantTenancy = $user->tenancies()->where('status', 'active')->with('room.property.owner')->first();
        $tenantInvoices = Invoice::query()->whereHas('tenancy', fn ($query) => $query->where('user_id', $user->id))
            ->with(['payments', 'tenancy.room'])
            ->latest('period_month')
            ->limit(5)
            ->get();
        $tenantTickets = MaintenanceTicket::query()->whereHas('tenancy', fn ($query) => $query->where('user_id', $user->id))
            ->with('tenancy.room')
            ->latest()
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'role' => 'tenant',
            'summary' => [
                'tenancy' => $tenantTenancy,
                'ownerPhone' => $tenantTenancy?->room->property->phone ?? $tenantTenancy?->room->property->owner?->phone,
                'unpaidInvoices' => Invoice::query()->whereHas('tenancy', fn ($query) => $query->where('user_id', $user->id))->whereIn('status', ['unpaid', 'partial'])->count(),
                'openTickets' => MaintenanceTicket::query()->whereHas('tenancy', fn ($query) => $query->where('user_id', $user->id))->whereIn('status', ['open', 'in_progress'])->count(),
                'invoices' => $tenantInvoices,
                'tickets' => $tenantTickets,
            ],
        ]);
    }
}
