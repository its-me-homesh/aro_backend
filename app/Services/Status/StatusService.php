<?php

namespace App\Services\Status;

use App\Models\Status;
use Exception;

class StatusService
{

    public function createData($requestData)
    {
        try {
            // if (isset($requestData['parent_id']) && Status::where('uuid', $requestData['parent_id'])->exists()) {
            //     $parent = Status::where('uuid', $requestData['parent_id'])->first();
            //     $requestData['parent_id'] = $parent->id;
            // }
            $data = Status::create($requestData);
            return $data;

        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to create status. $message");
        }
    }

    public function updateData($model, $requestData)
    {
        try {
            // if (isset($requestData['parent_id']) && Status::where('uuid', $requestData['parent_id'])->exists()) {
            //     $parent = Status::where('uuid', $requestData['parent_id'])->first();
            //     $requestData['parent_id'] = $parent->id;
            // }
            $model->update($requestData);
            return $model;
        } catch (Exception $e) {
            throw new \RuntimeException('Unable to update status.');
        }
    }
}