<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $now = now();
        $today = $now->toDateString();
        $canViewRevenue = in_array($request->user()?->role, [
            User::ROLE_SUPERADMIN,
            User::ROLE_ADMIN,
        ], true);

        $monthlyRevenue = $canViewRevenue
            ? (int) Booking::query()
                ->where('status', Booking::STATUS_VERIFIED)
                ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
                ->sum('paid_amount')
            : null;

        $currentEnd = $now->copy()->endOfDay();
        $previousStart = $now->copy()->subDays(13)->startOfDay();

        $dailyBuckets = [];
        $recentBookings = Booking::query()
            ->where('status', '!=', Booking::STATUS_CANCELLED)
            ->whereBetween('created_at', [$previousStart, $currentEnd])
            ->get(['id', 'booking_code', 'treatments', 'paid_amount', 'status', 'created_at']);

        foreach ($recentBookings as $booking) {
            if (! $booking->created_at) {
                continue;
            }
            $dateKey = $booking->created_at->timezone(config('app.timezone'))->toDateString();
            if (! isset($dailyBuckets[$dateKey])) {
                $dailyBuckets[$dateKey] = [
                    'count' => 0,
                    'verifiedCount' => 0,
                    'pendingCount' => 0,
                    'verifiedRevenue' => 0,
                    'treatments' => [],
                    'codes' => [],
                ];
            }

            $dailyBuckets[$dateKey]['count']++;
            if ($booking->status === Booking::STATUS_VERIFIED) {
                $dailyBuckets[$dateKey]['verifiedCount']++;
                $dailyBuckets[$dateKey]['verifiedRevenue'] += (int) $booking->paid_amount;
            } elseif ($booking->status === Booking::STATUS_PENDING) {
                $dailyBuckets[$dateKey]['pendingCount']++;
            }

            $dailyBuckets[$dateKey]['codes'][] = $booking->booking_code;

            foreach (($booking->treatments ?? []) as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                if ($title !== '') {
                    $dailyBuckets[$dateKey]['treatments'][$title] = ($dailyBuckets[$dateKey]['treatments'][$title] ?? 0) + 1;
                }
            }
        }

        $chartPoints = [];
        $currentTotal = 0;
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $now->copy()->subDays($offset);
            $dateKey = $day->toDateString();
            $bucket = $dailyBuckets[$dateKey] ?? null;
            $count = (int) ($bucket['count'] ?? 0);
            $currentTotal += $count;

            $treatmentsSummary = '';
            if ($bucket && count($bucket['treatments']) > 0) {
                $parts = [];
                foreach ($bucket['treatments'] as $title => $qty) {
                    $parts[] = $qty > 1 ? "{$title} ({$qty}x)" : $title;
                }
                $shown = array_slice($parts, 0, 2);
                $extra = count($parts) - count($shown);
                $treatmentsSummary = implode(', ', $shown).($extra > 0 ? " +{$extra} lainnya" : '');
            }

            $chartPoints[] = [
                'date' => $dateKey,
                'label' => $day->copy()->locale('id')->translatedFormat('j M'),
                'fullDate' => $day->copy()->locale('id')->translatedFormat('d M Y'),
                'count' => $count,
                'verifiedCount' => (int) ($bucket['verifiedCount'] ?? 0),
                'pendingCount' => (int) ($bucket['pendingCount'] ?? 0),
                'revenue' => $canViewRevenue ? (int) ($bucket['verifiedRevenue'] ?? 0) : null,
                'treatmentsSummary' => $treatmentsSummary !== '' ? $treatmentsSummary : 'Belum ada pesanan masuk',
                'orderCodes' => $bucket ? array_slice($bucket['codes'], 0, 3) : [],
            ];
        }

        $previousTotal = 0;
        for ($offset = 13; $offset >= 7; $offset--) {
            $dateKey = $now->copy()->subDays($offset)->toDateString();
            $previousTotal += (int) ($dailyBuckets[$dateKey]['count'] ?? 0);
        }

        if ($previousTotal > 0) {
            $trendPercent = round((($currentTotal - $previousTotal) / $previousTotal) * 100, 2);
        } else {
            $trendPercent = $currentTotal > 0 ? 100.0 : 0.0;
        }

        $todaySchedule = Booking::query()
            ->with('user:id,name,child_name')
            ->where('status', '!=', Booking::STATUS_CANCELLED)
            ->whereDate('visit_date', $today)
            ->orderBy('visit_time')
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'visit_time' => substr((string) $booking->visit_time, 0, 5),
                'customer_name' => $booking->user?->name ?? 'Pelanggan',
                'child_name' => $booking->user?->child_name ?? '-',
                'treatment_label' => $this->extractTreatmentLabel($booking),
                'status' => $booking->status,
            ])
            ->values()
            ->all();

        $pendingOrders = Booking::query()
            ->with('user:id,name,child_name')
            ->where('status', Booking::STATUS_PENDING)
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(function (Booking $booking): array {
                $visitDateLabel = $booking->visit_date
                    ? $booking->visit_date->copy()->locale('id')->translatedFormat('d M Y')
                    : '-';

                return [
                    'id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'customer_name' => $booking->user?->name ?? 'Pelanggan',
                    'child_name' => $booking->user?->child_name ?? '-',
                    'treatment_label' => $this->extractTreatmentLabel($booking),
                    'schedule_label' => "{$visitDateLabel} · ".substr((string) $booking->visit_time, 0, 5),
                    'payment_type' => $booking->payment_type === 'dp' ? 'DP' : 'Lunas',
                    'created_ago' => $booking->created_at?->copy()->locale('id')->diffForHumans() ?? 'Baru saja',
                ];
            })
            ->values()
            ->all();

        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => [
                'monthlyRevenue' => $monthlyRevenue,
                'monthLabel' => $now->copy()->locale('id')->translatedFormat('F Y'),
                'totalUsers' => User::query()->where('role', User::ROLE_USER)->count(),
                'pendingBookings' => Booking::query()->where('status', Booking::STATUS_PENDING)->count(),
                'todayBookings' => Booking::query()
                    ->where('status', '!=', Booking::STATUS_CANCELLED)
                    ->whereDate('visit_date', $today)
                    ->count(),
            ],
            'dailyOrdersChart' => [
                'points' => $chartPoints,
                'currentTotal' => $currentTotal,
                'previousTotal' => $previousTotal,
                'trendPercent' => $trendPercent,
            ],
            'pendingOrders' => $pendingOrders,
            'todaySchedule' => $todaySchedule,
        ]);
    }

    private function extractTreatmentLabel(Booking $booking): string
    {
        $titles = collect($booking->treatments ?? [])
            ->pluck('title')
            ->filter()
            ->values()
            ->all();

        return count($titles) > 0 ? implode(', ', $titles) : 'Treatment Spa';
    }
}

