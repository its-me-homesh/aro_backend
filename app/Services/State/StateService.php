<?php

namespace App\Services\State;

use App\Models\State;
use App\Models\Country;
use Exception;

class StateService
{

    public function createData($requestData)
    {
        try {
            // if (isset($requestData['country_id']) && Country::where('uuid', $requestData['country_id'])->exists()) {
            //     $country = Country::where('uuid', $requestData['country_id'])->first();
            //     $requestData['country_id'] = $country->id;
            // }
            $data = State::create($requestData);
            return $data;

        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to create state.$message");
        }
    }

    public function updateData($model, $requestData)
    {
        try {
            // if (isset($requestData['country_id']) && Country::where('uuid', $requestData['country_id'])->exists()) {
            //     $type = Country::where('uuid', $requestData['country_id'])->first();
            //     $requestData['country_id'] = $type->id;
            // }
            $model->update($requestData);
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to update state.$message");
        }
    }
}