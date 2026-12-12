<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminCustomerController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:all,active,inactive'],
            'sort' => ['nullable', 'string', 'in:latest,oldest,spent_desc,orders_desc,name_asc'],
        ])->validate();

        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? 'all';
        $sort = $filters['sort'] ?? 'latest';

        $baseQuery = User::query()->where('role', 'customer');

        $totalCustomers = (clone $baseQuery)->count();
        $activeCustomers = (clone $baseQuery)->where('is_active', true)->count();
        $inactiveCustomers = (clone $baseQuery)->where('is_active', false)->count();

        $customersQuery = (clone $baseQuery)
            ->withCount([
                'orders as completed_orders_count' => fn ($query) => $query->where('order_status', Order::STATUS_COMPLETED),
            ])
            ->withSum([
                'orders as total_spent' => fn ($query) => $query->where(function ($subQuery): void {
                    $subQuery
                        ->where('payment_status', Order::PAYMENT_STATUS_PAID)
                        ->orWhere('order_status', Order::STATUS_COMPLETED);
                }),
            ], 'total_amount');

        if ($status === 'active') {
            $customersQuery->where('is_active', true);
        } elseif ($status === 'inactive') {
            $customersQuery->where('is_active', false);
        }

        if ($search !== '') {
            $customersQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('whatsapp', 'like', "%{$search}%");
            });
        }

        match ($sort) {
            'oldest' => $customersQuery->oldest(),
            'spent_desc' => $customersQuery->orderByDesc('total_spent')->latest(),
            'orders_desc' => $customersQuery->orderByDesc('completed_orders_count')->latest(),
            'name_asc' => $customersQuery->orderBy('name'),
            default => $customersQuery->latest(),
        };

        $customers = $customersQuery->paginate(10)->withQueryString();

        $viewData = [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'totalCustomers' => $totalCustomers,
            'activeCustomers' => $activeCustomers,
            'inactiveCustomers' => $inactiveCustomers,
        ];

        if ($request->ajax() || $request->boolean('partial')) {
            return response()->json([
                'html' => view('admin.customers.partials.customer-list', $viewData)->render(),
                'status' => $status,
                'sort' => $sort,
            ]);
        }

        return view('admin.customers.index', $viewData);
    }

    public function show(User $user): View
    {
        $this->ensureCustomer($user);

        $activeOrder = Order::query()
            ->with('items')
            ->where('user_id', $user->id)
            ->whereIn('order_status', [
                Order::STATUS_AWAITING_PAYMENT,
                Order::STATUS_AWAITING_PROCESSING,
                Order::STATUS_PACKAGED,
                Order::STATUS_READY_FOR_PICKUP,
            ])
            ->where(function ($query): void {
                $query
                    ->where('order_status', '!=', Order::STATUS_AWAITING_PAYMENT)
                    ->orWhere(function ($query): void {
                        $query
                            ->where('payment_status', Order::PAYMENT_STATUS_PENDING)
                            ->where(function ($query): void {
                                $query
                                    ->whereNull('payment_expires_at')
                                    ->orWhere('payment_expires_at', '>', now());
                            });
                    });
            })
            ->latest()
            ->first();

        $completedOrdersCount = Order::query()
            ->where('user_id', $user->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->count();

        $totalSpent = (int) Order::query()
            ->where('user_id', $user->id)
            ->where(function ($query): void {
                $query
                    ->where('payment_status', Order::PAYMENT_STATUS_PAID)
                    ->orWhere('order_status', Order::STATUS_COMPLETED);
            })
            ->sum('total_amount');

        $orders = Order::query()
            ->with('items')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.customers.show', [
            'customer' => $user,
            'customerInitials' => $this->initials($user->name),
            'waMeNumber' => self::formatWhatsappForWaMe($user->whatsapp),
            'activeOrder' => $activeOrder,
            'completedOrdersCount' => $completedOrdersCount,
            'totalSpent' => $totalSpent,
            'orders' => $orders,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureCustomer($user);

        $normalized = [];

        foreach (['name', 'email', 'whatsapp'] as $field) {
            $value = $request->input($field);

            if (! is_string($value)) {
                continue;
            }

            $value = trim($value);

            if ($field === 'name') {
                $normalized[$field] = $value;
            } elseif ($field === 'email') {
                $normalized[$field] = mb_strtolower($value);
            } else {
                $phoneNumber = preg_replace('/[\s().-]+/', '', $value);

                if (is_string($phoneNumber)) {
                    if (str_starts_with($phoneNumber, '08')) {
                        $phoneNumber = '+62'.substr($phoneNumber, 1);
                    } elseif (str_starts_with($phoneNumber, '628')) {
                        $phoneNumber = '+'.$phoneNumber;
                    }

                    $normalized[$field] = $phoneNumber;
                }
            }
        }

        if ($normalized !== []) {
            $request->merge($normalized);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'whatsapp' => [
                'required',
                'string',
                'max:16',
                'regex:/^\+628(?:1[1-9]|2[1-3]|3[1-8]|5[1-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}$/D',
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Masukkan nomor ponsel Indonesia yang valid, seperti 081234567890.',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp' => $validated['whatsapp'],
        ]);

        return redirect()
            ->route('admin.customers.show', $user)
            ->with('status', 'Informasi dasar customer berhasil diperbarui.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $this->ensureCustomer($user);

        $user->is_active = ! $user->is_active;
        $user->save();

        $statusMessage = $user->is_active
            ? "Akun customer {$user->name} berhasil diaktifkan kembali."
            : "Akun customer {$user->name} telah dinonaktifkan.";

        return redirect()
            ->back(fallback: route('admin.customers.index'))
            ->with('status', $statusMessage);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureCustomer($user);

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'max:72',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Password tidak boleh lebih dari 72 byte.');
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal terdiri dari 8 karakter.',
            'password.max' => 'Password baru maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password_confirmation.required' => 'Konfirmasi password baru wajib diisi.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('admin.customers.show', $user)
            ->with('status', "Password akun customer {$user->name} berhasil diatur ulang.");
    }

    public static function formatWhatsappForWaMe(?string $whatsapp): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $whatsapp);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    private function ensureCustomer(User $user): void
    {
        abort_unless($user->role === 'customer', 404);
    }

    private function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : 'DU';
    }
}
