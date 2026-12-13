<?php

namespace App\Services\City;

use App\Models\State;
use App\Models\Country;
use App\Models\City;
use Exception;

class CityService
{

    public function createData($requestData)
    {
        try {
            $data = City::create($requestData);
            return $data;

        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to create city.$message");
        }
    }

    public function updateData($model, $requestData)
    {
        try {
            // if (isset($requestData['country_id']) && Country::where('uuid', $requestData['country_id'])->exists()) {
            //     $type = Country::where('uuid', $requestData['country_id'])->first();
            //     $requestData['country_id'] = $type->id;
            // }
            // if (isset($requestData['state_id']) && State::where('uuid', $requestData['state_id'])->exists()) {
            //     $state = State::where('uuid', $requestData['state_id'])->first();
            //     $requestData['state_id'] = $state->id;
            // }
            $model->update($requestData);
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to update city.$message");
        }
    }
}