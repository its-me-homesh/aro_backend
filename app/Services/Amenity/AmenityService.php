<?php

namespace App\Services\Amenity;

use App\Models\Amenity;
use App\Models\Type;
use Exception;

class AmenityService
{

    public function createData($requestData)
    {
        try {

            $data = Amenity::create($requestData);
            return $data;

        } catch (Exception $e) {
            throw new \RuntimeException('Unable to create amenity.');
        }
    }

    public function updateData($model, $requestData)
    {
        try {
            $model->update($requestData);
            return $model;
        } catch (Exception $e) {
            throw new \RuntimeException('Unable to update amenity.');
        }
    }
}