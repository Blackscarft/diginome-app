<?php

namespace App\Workflows;

use App\Models\Receipt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

/**
 * Whitelist tipe transaksi yang didukung TransactionWorkflow.
 *
 * Jangan pernah memakai nilai request mentah untuk menentukan class model.
 */
class TransactionTypeResolver
{
    /**
     * @var array<string, class-string<Model>>
     */
    private const TYPES = [
        'receipt' => Receipt::class,
    ];

    /**
     * @return array<string, class-string<Model>>
     */
    public static function types(): array
    {
        return self::TYPES;
    }

    /**
     * @return class-string<Model>
     */
    public function resolve(string $type): string
    {
        if (! array_key_exists($type, self::TYPES)) {
            throw new InvalidArgumentException("Tipe transaksi [{$type}] tidak dikenali.");
        }

        return self::TYPES[$type];
    }

    public function find(string $type, int|string $id): Model
    {
        $modelClass = $this->resolve($type);

        $id = filter_var($id, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            throw (new ModelNotFoundException())->setModel($modelClass);
        }

        return $modelClass::query()->findOrFail($id);
    }

    public function aliasFor(string $modelClass): ?string
    {
        $alias = array_search($modelClass, self::TYPES, true);

        return $alias === false ? null : $alias;
    }

    public function supports(Model $model): bool
    {
        return $this->aliasFor($model::class) !== null;
    }
}
