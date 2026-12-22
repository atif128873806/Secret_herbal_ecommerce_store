<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ActivityController extends Controller
{
    private const LABELS = [
        'product.created' => 'Product added',
        'product.updated' => 'Product updated',
        'product.deleted' => 'Product deleted',
        'product.image_updated' => 'Product image text updated',
        'product.image_removed' => 'Product image removed',
        'category.created' => 'Category added',
        'category.updated' => 'Category updated',
        'category.deleted' => 'Category deleted',
        'ingredient.created' => 'Ingredient added',
        'ingredient.updated' => 'Ingredient updated',
        'ingredient.deleted' => 'Ingredient deleted',
        'quiz_question.created' => 'Quiz question added',
        'quiz_question.updated' => 'Quiz question updated',
        'quiz_question.deleted' => 'Quiz question deleted',
        'settings.updated' => 'Store settings updated',
        'customer.anonymized' => 'Customer data removed',
    ];

    public function index(Request $request): View
    {
        $validator = Validator::make($request->query(), [
            'action' => ['nullable', 'string', 'max:80'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo(route('admin.activity.index'));
        }
        $filters = $validator->validated();

        $logs = AuditLog::query()->with('user')
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest()->latest('id')
            ->paginate(25)->withQueryString();

        $actions = AuditLog::query()->distinct()->pluck('action')
            ->mapWithKeys(fn (string $action): array => [$action => self::label($action)])
            ->sort();

        return view('admin.activity.index', compact('logs', 'actions', 'filters'));
    }

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? Str::ucfirst(str_replace(['.', '_', '-'], ' ', $action));
    }

    /**
     * Audit details as plain sentences for the log table.
     *
     * @param  array<string, mixed>|null  $changes
     * @return array<string, string> heading => text
     */
    public static function details(?array $changes): array
    {
        return collect($changes ?? [])->mapWithKeys(fn (mixed $value, string $key): array => [
            Str::ucfirst(str_replace('_', ' ', $key)) => match (true) {
                $key === 'items' => collect($value)->map(fn (array $item): string => $item['product'].', quantity '.$item['from'].' to '.$item['to'])->implode('; '),
                $key === 'total' => 'Rs. '.number_format($value['from']).' to Rs. '.number_format($value['to']),
                $key === 'stock' => ($value[0] ?? 'not tracked').' to '.($value[1] ?? 'not tracked'),
                $key === 'filters' => collect($value)->map(fn (mixed $item, string $name): string => str_replace('_', ' ', "{$name} {$item}"))->implode(', ') ?: 'none',
                is_bool($value) => $value ? 'yes' : 'no',
                is_array($value) => str_replace('_', ' ', implode(', ', array_filter($value, is_scalar(...)))),
                in_array($key, ['from', 'to'], true) => str_replace('_', ' ', (string) $value),
                default => (string) ($value ?? 'none'),
            },
        ])->all();
    }
}
