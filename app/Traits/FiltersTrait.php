<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Ramsey\Uuid\Nonstandard\Uuid;

trait FiltersTrait
{
    // Filter the query based on the filters array and relations
    public function getFilteredQuery($query, $filter, $relations = [], $searchQuery = null, $searchFields = [], $relationField = 'name')
    {
        $field = $filter['field'] ?? '';
        $operator = $filter['operator'] ?? '';
        $val = $filter['value'] ?? '';

        $relation = null;

        foreach ($relations as $relationName => $relationField) {
            if ($field === $relationName) {
                $relation = $relationName;
                break;
            }
        }
        $query->when($val !== '' || $operator === '$null' || $operator === '$notNull', function ($query) use ($field, $operator, $val, $relation, $relationField) {
            if ($this->fieldExists($query, $field, $relation)) {
                switch ($operator) {
                    case '$eq':
                        if ($relation) {
                            return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                $query->where($relationField, $val);
                            });
                        } else {
                            return $query->where($field, $val);
                        }
                        break;

                    case '$eqc':
                        if ($relation) {
                            return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                $query->whereRaw("BINARY({$relationField}) = ?", $val);
                            });
                        } else {
                            return $query->whereRaw("BINARY `{$field}` = ?", [$val]);
                        }
                        break;

                    case '$neq':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, '!=', $val);
                                });
                            } else {
                                return $query->where($field, '!=', $val);
                            }
                        }
                        break;

                    case '$lt':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, '<', $val);
                                });
                            } else {
                                return $query->where($field, '<', $val);
                            }
                        }
                        break;

                    case '$lte':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, '<=', $val);
                                });
                            } else {
                                return $query->where($field, '<=', $val);
                            }
                        }
                        break;

                    case '$gt':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, '>', $val);
                                });
                            } else {
                                return $query->where($field, '>', $val);
                            }
                        }
                        break;

                    case '$gte':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, '>=', $val);
                                });
                            } else {
                                return $query->where($field, '>=', $val);
                            }
                        }
                        break;

                    case '$in':
                        if ($val !== '' && $val !== null) {
                            if (!is_array($val)) {
                                $val = array_values(explode(',', $val));
                            }
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereIn($relationField, $val);
                                });
                            } else {
                                return $query->whereIn($field, $val);
                            }
                        }
                        break;

                    case '$notIn':
                        if ($val !== '' && $val !== null) {
                            if (!is_array($val)) {
                                $val = array_values(explode(',', $val));
                            }
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereNotIn($relationField, $val);
                                });
                            } else {
                                return $query->whereNotIn($field, $val);
                            }
                        }
                        break;

                    case '$contains':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, 'ILIKE', "%{$val}%");
                                });
                            } else {
                                return $query->where($field, 'ILIKE', "%{$val}%");
                            }
                        }
                        break;

                    case '$notContains':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, 'not like', "%{$val}%");
                                });
                            } else {
                                return $query->where($field, 'not like', "%{$val}%");
                            }
                        }
                        break;

                    case '$containsc':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereRaw("BINARY({$relationField}) like ?", ["%{$val}%"]);
                                });
                            } else {
                                return $query->whereRaw("BINARY `{$field}` like ?", ["%{$val}%"]);
                            }
                        }
                        break;

                    case '$notContainsc':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereRaw("BINARY({$relationField}) not like ?", ["%{$val}%"]);
                                });
                            } else {
                                return $query->whereRaw("BINARY `{$field}` not like ?", ["%{$val}%"]);
                            }
                        }
                        break;

                    case '$null':
                        if ($relation) {
                            return $query->whereDoesntHave($relation);
                        } else {
                            return $query->whereNull($field);
                        }
                        break;

                    case '$notNull':
                        if ($relation) {
                            return $query->whereHas($relation, function ($query) use ($relationField) {
                                $query->whereNotNull($relationField);
                            });
                        } else {
                            return $query->whereNotNull($field);
                        }
                        break;

                    case '$between':
                        if ($val !== '' && $val !== null) {
                            if (!is_array($val)) {
                                $val = array_values(explode(',', $val));
                            }
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereBetween($relationField, $val);
                                });
                            } else {
                                return $query->whereBetween($field, $val);
                            }
                        }
                        break;
                    case '$notBetween':
                            if ($val !== '' && $val !== null) {
                                if (!is_array($val)) {
                                    $val = array_values(explode(',', $val));
                                }
                                if ($relation) {
                                    return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                        $query->whereNotBetween($relationField, $val);
                                    });
                                } else {
                                    return $query->whereNotBetween($field, $val);
                                }
                            }
                            break;
                    case '$eqDate':
                        if ($val !== '' && $val !== null) {
                            if (!is_array($val)) {
                                $val = array_values(explode('to', $val));
                            }
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereDate($relationField, $val);
                                });
                            } else {
                                return $query->whereDate($field, $val);
                            }
                        }
                        break;
                    case '$neqDate':
                        if ($val !== '' && $val !== null) {

                            if (!is_array($val)) {
                                $val = array_values(explode('to', $val));
                            }
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereDate($relationField, '<>', $val);
                                });
                            } else {
                                return $query->whereDate($field, '<>', $val);
                            }
                        }
                        break;
                    case '$startsWith':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, 'ILIKE', $val . '%');
                                });
                            } else {
                                return $query->where($field, 'ILIKE', $val . '%');
                            }
                        }
                        break;

                    case '$startsWithc':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereRaw("BINARY({$relationField}) like ?", $val . '%');
                                });
                            } else {
                                return $query->whereRaw("BINARY `{$field}` like ?", $val . '%');
                            }
                        }
                        break;

                    case '$endsWith':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->where($relationField, 'ILIKE', '%' . $val);
                                });
                            } else {
                                return $query->where($field, 'ILIKE', '%' . $val);
                            }
                        }
                        break;

                    case '$endsWithc':
                        if ($val !== '' && $val !== null) {
                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $val) {
                                    $query->whereRaw("BINARY({$relationField}) like ?", '%' . $val);
                                });
                            } else {
                                return $query->whereRaw("BINARY `{$field}` like ?", '%' . $val);
                            }
                        }
                        break;
                    case '$jsonContains':
                        if ($val !== '' && $val !== null) {
                            $tokens = preg_split('/\s+/', $val); // Tokenize by spaces

                            if ($relation) {
                                return $query->whereHas($relation, function ($query) use ($relationField, $tokens) {
                                    foreach ($tokens as $token) {
                                        // Use jsonb_array_elements_text to extract array elements and ILIKE for substring matching
                                        $query->orWhereRaw("EXISTS (
                                                SELECT 1 FROM jsonb_array_elements_text($relationField) AS elem
                                                WHERE elem ILIKE ?)", ["%$token%"]);
                                    }
                                });
                            } else {
                                return $query->where(function ($query) use ($field, $tokens) {
                                    foreach ($tokens as $token) {
                                        // Use jsonb_array_elements_text to extract array elements and ILIKE for substring matching
                                        $query->orWhereRaw("EXISTS (
                                                SELECT 1 FROM jsonb_array_elements_text($field) AS elem
                                                WHERE elem ILIKE ?)", ["%$token%"]);
                                    }
                                });
                            }
                        }
                        break;
                    default:
                        break;
                }
            }
        });
        if ($searchQuery && !empty($searchFields)) {
            $query->where(function ($query) use ($searchQuery, $searchFields) {
                foreach ($searchFields as $field) {
                    $query->orWhere($field, 'ILIKE', "%{$searchQuery}%");
                }
            });
        }
        return $query;
    }
    private function fieldExists($query, $field, $relation)
    {

        $model = $query->getModel();

        if ($relation) {
            // Check if the relation exists
            if (method_exists($model, $relation)) {
                return true;
            }
            return false;
        } else {
            // Check if the field exists in the model's table
            return $model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), $field);
        }
    }

    private function getModelByField($field)
    {
        if ($field == 'created_by_id' || $field == 'updated_by_id' || $field == 'deleted_by_id' || $field == 'head_user_id') {
            return \App\Models\User::class;
        }

        if ($field == 'country_id') {
            return \App\Models\Country::class;
        }

        if ($field == 'state_id') {
            return \App\Models\State::class;
        }
        if ($field == 'city_id') {
            return \App\Models\City::class;
        }
        return null;
    }

    private function checkIfValueIsUUID($value)
    {
        return Uuid::isValid($value);
    }

    public function replaceUuidWithIdFromFilters($filers)
    {
        $newFilters = [];
        foreach ($filers as $key => $filter) {
            $newFilters[$key] = $filter;
            if (is_array($filter['value'])){
                foreach ($filter['value'] ?? [] as $index => $value) {
                    if ($this->checkIfValueIsUUID($value)) {
                        $model = $this->getModelByField($filter['field']);
                        if ($model) {
                            $newFilters[$key]['value'][$index] = $model::where('uuid', $value)->first()->id ?? null;
                        }
                    }
                }
            }else{
                // if ($this->checkIfValueIsUUID($filter['value'])) {
                //     $model = $this->getModelByField($filter['field']);
                //     if ($model) {
                //         $newFilters[$key]['value'] = $model::where('uuid', $value)->first()->id ?? null;
                //     }
                // }
            }
        }
        return $newFilters;
    }
}
