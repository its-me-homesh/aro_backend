<?php

namespace App\Services\Category;

use App\Models\Category;
use App\Models\Type;
use Exception;

class CategoryService
{
    public function createData($requestData)
    {
        try {
            if (isset($requestData['type_id']) && Type::where('uuid', $requestData['type_id'])->exists()) {
                $type = Type::where('uuid', $requestData['type_id'])->first();
                $requestData['type_id'] = $type->id;
            }
            $data = Category::create($requestData);
            return $data;

        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to create category $message");
        }
    }

    public function updateData($model, $requestData)
    {
        try {
            if (isset($requestData['type_id']) && Type::where('uuid', $requestData['type_id'])->exists()) {
                $type = Type::where('uuid', $requestData['type_id'])->first();
                $requestData['type_id'] = $type->id;
            }
            $model->update($requestData);
            return $model;
        } catch (Exception $e) {
            throw new \RuntimeException('Unable to update category.');
        }
    }
}