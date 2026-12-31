<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MedicalRecordController extends Controller
{
    public const MAX_STAMPS = 10;

    public function __invoke(): Response
    {
        $customers = User::query()
            ->where('role', User::ROLE_USER)
            ->with(['bookings' => fn ($query) => $query
                ->where('status', Booking::STATUS_VERIFIED)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->select(['id', 'user_id', 'treatments', 'status'])])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'phone', 'child_name', 'child_birth_date', 'child_gender', 'baby_stamps', 'mom_stamps', 'created_at'])
            ->values()
            ->map(function (User $customer, int $index) {
                $year = ($customer->created_at ?? now())->format('Y');
                $verifiedBookings = $customer->bookings;
                $serviceCounts = [];

                foreach ($verifiedBookings as $booking) {
                    foreach ($booking->treatments ?? [] as $treatment) {
                        $title = is_array($treatment) ? trim((string) ($treatment['title'] ?? '')) : '';
                        if ($title === '') {
                            continue;
                        }

                        $serviceCounts[$title] = ($serviceCounts[$title] ?? 0) + 1;
                    }
                }

                $orderedServices = collect($serviceCounts)
                    ->map(fn (int $count, string $title) => [
                        'title' => $title,
                        'count' => $count,
                    ])
                    ->values()
                    ->all();

                $verifiedCount = $verifiedBookings->count();

                return [
                    'id' => $customer->id,
                    'rm_id' => sprintf('%03d/%s', $index + 1, $year),
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone ?? '-',
                    'child_name' => $customer->child_name,
                    'child_birth_date' => $customer->child_birth_date?->format('Y-m-d'),
                    'child_gender' => $customer->child_gender,
                    'orders_count' => $verifiedCount,
                    'verified_orders_count' => $verifiedCount,
                    'ordered_services' => $orderedServices,
                    'baby_stamps' => min(self::MAX_STAMPS, max(0, (int) $customer->baby_stamps)),
                    'mom_stamps' => min(self::MAX_STAMPS, max(0, (int) $customer->mom_stamps)),
                ];
            })
            ->sortBy([
                ['verified_orders_count', 'desc'],
                ['orders_count', 'desc'],
                ['name', 'asc'],
            ])
            ->values();

        return Inertia::render('SuperAdmin/RekamMedis', [
            'customers' => $customers,
        ]);
    }

    /**
     * Send (+1), reduce (-1), or reset digital loyalty stamp(s) on a customer's card.
     */
    public function updateStamp(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->role === User::ROLE_USER, 404);

        $validated = $request->validate([
            'card_type' => ['required', 'string', Rule::in(['baby', 'mom', 'both'])],
            'mode' => ['nullable', 'string', Rule::in(['add', 'subtract', 'reset'])],
        ]);

        $mode = $validated['mode'] ?? 'add';
        $cardType = $validated['card_type'];
        $columns = $cardType === 'both'
            ? ['Baby' => 'baby_stamps', 'Mom' => 'mom_stamps']
            : [$cardType === 'mom' ? 'Mom' : 'Baby' => $cardType === 'mom' ? 'mom_stamps' : 'baby_stamps'];

        if ($mode === 'reset') {
            foreach ($columns as $column) {
                $customer->{$column} = 0;
            }
            $customer->save();

            $label = $cardType === 'both' ? 'Baby & Mom' : ($cardType === 'mom' ? 'Mom' : 'Baby');

            return back()->with('success', "Cap {$label} {$customer->name} dihapus ke 0/10.");
        }

        if ($mode === 'subtract') {
            $primaryLabel = array_key_first($columns);
            $primaryColumn = $columns[$primaryLabel];
            $current = min(self::MAX_STAMPS, max(0, (int) $customer->{$primaryColumn}));
            $next = max(0, $current - 1);
            $customer->{$primaryColumn} = $next;
            $customer->save();

            return back()->with('success', "Cap {$primaryLabel} {$customer->name} dikurangi ke {$next}/10.");
        }

        $primaryLabel = $cardType === 'mom' ? 'Mom' : 'Baby';
        $primaryColumn = $cardType === 'mom' ? 'mom_stamps' : 'baby_stamps';
        $current = min(self::MAX_STAMPS, max(0, (int) $customer->{$primaryColumn}));

        if ($current >= self::MAX_STAMPS) {
            $customer->{$primaryColumn} = 0;
            $customer->save();

            return back()->with('success', "Cap {$primaryLabel} {$customer->name} sudah mencapai 10/10 dan otomatis direset ke 0/10.");
        }

        $next = $current + 1;
        $customer->{$primaryColumn} = $next;
        $customer->save();

        return back()->with('success', "Cap {$primaryLabel} dikirim ke {$customer->name} ({$next}/10).");
    }

    /**
     * Batch send (+1), reduce (-1), or reset digital loyalty stamps for selected customers.
     */
    public function bulkUpdateStamp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'card_type' => ['required', 'string', Rule::in(['baby', 'mom', 'both'])],
            'mode' => ['nullable', 'string', Rule::in(['add', 'subtract', 'reset'])],
        ]);

        $mode = $validated['mode'] ?? 'add';
        $cardType = $validated['card_type'];
        $cardLabel = $cardType === 'both' ? 'Baby & Mom' : ($cardType === 'mom' ? 'Mom' : 'Baby');
        $targetColumns = $cardType === 'both'
            ? ['baby_stamps', 'mom_stamps']
            : [$cardType === 'mom' ? 'mom_stamps' : 'baby_stamps'];

        $customers = User::query()
            ->where('role', User::ROLE_USER)
            ->whereIn('id', $validated['ids'])
            ->get();

        if ($mode === 'reset') {
            $affected = 0;
            foreach ($customers as $customer) {
                foreach ($targetColumns as $column) {
                    $customer->{$column} = 0;
                }
                $customer->save();
                $affected++;
            }

            return back()->with('success', "Cap {$cardLabel} {$affected} user dihapus ke 0/10.");
        }

        if ($mode === 'subtract') {
            $column = $targetColumns[0];
            $affected = 0;
            foreach ($customers as $customer) {
                $current = min(self::MAX_STAMPS, max(0, (int) $customer->{$column}));
                $customer->{$column} = max(0, $current - 1);
                $customer->save();
                $affected++;
            }

            return back()->with('success', "Cap {$cardLabel} (-1) dikurangi untuk {$affected} user.");
        }

        $column = $targetColumns[0];
        $updatedCount = 0;
        $resetCount = 0;

        foreach ($customers as $customer) {
            $current = min(self::MAX_STAMPS, max(0, (int) $customer->{$column}));
            if ($current >= self::MAX_STAMPS) {
                $customer->{$column} = 0;
                $customer->save();
                $resetCount++;
                continue;
            }

            $customer->{$column} = $current + 1;
            $customer->save();
            $updatedCount++;
        }

        if ($updatedCount > 0 && $resetCount > 0) {
            $message = "Cap {$cardLabel} (+1) dikirim ke {$updatedCount} user dan {$resetCount} user otomatis direset ke 0/10.";
        } elseif ($resetCount > 0) {
            $message = "Cap {$cardLabel} {$resetCount} user sudah mencapai 10/10 dan otomatis direset ke 0/10.";
        } else {
            $message = "Cap {$cardLabel} (+1) dikirim ke {$updatedCount} user.";
        }

        return back()->with('success', $message);
    }
}

