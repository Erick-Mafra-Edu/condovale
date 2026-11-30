<?php

namespace App\Http\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

class HandlePaginationAction
{
    /**
     * Oracle rejects IN lists longer than this many entries (ORA-01795).
     */
    private const ORACLE_IN_CLAUSE_LIMIT = 999;

    /**
     * How long the table column listing stays cached.
     */
    private const COLUMN_CACHE_TTL_SECONDS = 86400;

    /**
     * Deepest relation chain a client may request through `relations`.
     */
    private const MAX_RELATION_DEPTH = 3;

    public static function execute(Request $request, Model $model, array $searchColumns = []): Builder
    {
        $tableName = $model->getTable();

        // Cached because the schema only changes on migrations.
        $tableColumns = Cache::remember(
            "table-columns:{$tableName}",
            self::COLUMN_CACHE_TTL_SECONDS,
            fn () => Schema::getColumnListing($tableName)
        );

        $safeColumns = array_diff($tableColumns, $model->getHidden());

        $attributes = $request->get('attributes') ?? '*';
        $selectColumns = $safeColumns;

        if ($attributes !== '*') {
            $requested = array_intersect(array_map('trim', explode(',', $attributes)), $safeColumns);

            if (! empty($requested)) {
                $selectColumns = $requested;
            }
        }

        $response = $model::select($selectColumns);

        $isSafeColumn = fn ($col) => in_array($col, $safeColumns);

        if ($id = $request->get('id')) {
            $response->where('id', $id);
        }

        if ($search = $request->get('search')) {
            $searchUpper = strtoupper($search);

            $response->where(function ($query) use ($searchColumns, $searchUpper, $isSafeColumn) {
                foreach ($searchColumns as $column) {
                    if ($isSafeColumn($column)) {
                        $query->orWhereRaw("UPPER({$column}) LIKE ?", ["%{$searchUpper}%"]);
                    }
                }
            });
        }

        if ($filters = $request->get('filters')) {
            foreach (explode(';', $filters) as $filter) {
                if (trim($filter) === '') {
                    continue;
                }

                $conditions = explode(':', $filter);

                if (count($conditions) === 3) {
                    [$column, $operator, $value] = array_map('trim', $conditions);

                    if ($value !== '' && $isSafeColumn($column)) {
                        $response->where($column, $operator, $value);
                    }
                }
            }
        }

        if ($filtersOr = $request->get('filtersOr')) {
            $allowedOperators = ['=', '<', '>', '<=', '>=', '<>', '!=', 'LIKE'];

            // The whole OR block is wrapped, otherwise it would leak out and
            // cancel the scope where() the controller adds afterwards.
            $response->where(function ($query) use ($filtersOr, $allowedOperators, $isSafeColumn) {
                foreach (explode(';', $filtersOr) as $filter) {
                    $conditions = explode(':', $filter);

                    if (count($conditions) === 3) {
                        $column = trim($conditions[0]);
                        $operator = strtoupper(trim($conditions[1]));
                        $value = trim($conditions[2]);

                        if ($isSafeColumn($column) && in_array($operator, $allowedOperators)) {
                            $query->orWhereRaw("UPPER({$column}) {$operator} ?", [strtoupper($value)]);
                        }
                    }
                }
            });
        }

        if ($filtersIn = $request->get('filtersIn')) {
            foreach (explode(';', $filtersIn) as $filter) {
                $conditions = explode(':', $filter);

                if (count($conditions) >= 2) {
                    $column = trim($conditions[0]);

                    if ($isSafeColumn($column)) {
                        // Split into OR'ed chunks so a long list cannot break the query.
                        $chunks = array_chunk(explode(',', $conditions[1]), self::ORACLE_IN_CLAUSE_LIMIT);

                        $response->where(function ($query) use ($column, $chunks) {
                            foreach ($chunks as $chunk) {
                                $query->orWhereIn($column, $chunk);
                            }
                        });
                    }
                }
            }
        }

        $direction = strtolower($request->get('direction') ?? 'asc');
        $direction = in_array($direction, ['asc', 'desc']) ? $direction : 'asc';

        $sort = $request->get('sort');
        $primaryKey = $model->getKeyName();

        if ($sort && $isSafeColumn($sort)) {
            $response->orderBy($sort, $direction);
        }

        // A chave primária entra sempre: sozinha quando ninguém pediu ordem, e
        // como desempate quando pediram.
        //
        // Sem ela a consulta não tem ORDER BY, e aí a ordem das linhas é o que
        // o banco achar mais conveniente — o que muda conforme o índice que
        // ele escolher para o filtro. Paginar sobre isso devolve linha
        // repetida numa página e linha nenhuma noutra, sem erro em lugar
        // algum. Ordenar por coluna não única, como o nome, tem o mesmo
        // problema entre os empatados.
        if ($sort !== $primaryKey) {
            $response->orderBy($primaryKey, $direction);
        }

        // Only relations declared on the model are accepted, and nesting is capped
        // so a single request cannot cascade through the whole domain.
        if ($relations = $request->get('relations')) {
            foreach (explode(';', $relations) as $relation) {
                $relation = trim($relation);

                if ($relation === '' || count(explode('.', $relation)) > self::MAX_RELATION_DEPTH) {
                    continue;
                }

                if (self::isRelationChain($model, $relation)) {
                    $response->with($relation);
                }
            }
        }

        return $response;
    }

    /**
     * Every step of `unit.occupancies:id,started_at` must be a relation of the
     * model reached by the step before it.
     */
    private static function isRelationChain(Model $model, string $relation): bool
    {
        $current = $model;

        foreach (explode('.', $relation) as $segment) {
            $requested = explode(':', $segment)[0];
            $declared = self::relationMethods($current);
            $index = array_search($requested, $declared, true);

            if ($index === false) {
                return false;
            }

            // The name comes from the model's own list, never from the
            // request. Calling a relation method builds the relation object;
            // it runs no query and changes nothing.
            $name = $declared[$index];
            $current = $current->{$name}()->getRelated();
        }

        return true;
    }

    /**
     * The public methods of the model that declare a relation as their return
     * type. method_exists() alone accepted any public method: `relations=delete`
     * reached the eager loader, which called it and answered 500.
     *
     * The list is read from the class, with no input from the request, so a
     * requested name is only ever compared with it.
     *
     * @var array<class-string, list<string>>
     */
    private static array $relationMethods = [];

    /**
     * @return list<string>
     */
    private static function relationMethods(Model $model): array
    {
        return self::$relationMethods[$model::class] ??= array_values(array_map(
            static fn (ReflectionMethod $method) => $method->getName(),
            array_filter(
                (new ReflectionClass($model))->getMethods(ReflectionMethod::IS_PUBLIC),
                static function (ReflectionMethod $method): bool {
                    $type = $method->getReturnType();

                    return ! $method->isStatic()
                        && $method->getNumberOfRequiredParameters() === 0
                        && $type instanceof ReflectionNamedType
                        && ! $type->isBuiltin()
                        && is_a($type->getName(), Relation::class, true);
                },
            ),
        ));
    }
}
