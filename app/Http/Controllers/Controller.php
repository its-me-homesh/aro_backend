<?php

namespace App\Http\Controllers;

use App\Traits\TelegramTrait;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

abstract class Controller
{
    use TelegramTrait;

    public function sendPaginationResponse($data, $message = null, $page = 1, $perPage = 10, $title = null, $totalRecords = null)
    {

        // $page = $page ?? (method_exists($data, 'currentPage') ? $data->currentPage() : 1);
        // $perPage = $perPage ?? (method_exists($data, 'perPage') ? $data->perPage() : 10);

        $response = [
            'status' => Response::HTTP_OK,
            'title' => $title ?? 'Success!',
            'data'    => $data,
            'message' => $message ?? trans('messages.Retrieved Successfully'),
            'page' => $page,
            'itemsPerPage' => $perPage,
            'totalRecords' => $totalRecords ?? $data->total(),
        ];

        return response()->json($response, Response::HTTP_OK);
    }
    public function sendDataResponse($data, $message = null, $title = null, $status = Response::HTTP_OK)
    {
        $response = [
            'status' => $status,
            'title' => $title ?? 'Success!',
            'message' => $message ?? trans('messages.Retrieved Successfully'),
            'data'    => $data,
        ];

        return response()->json($response, $status);
    }
    public function sendPermissionDenied($title = null, $message = null)
    {
        $response = [
            'status' => Response::HTTP_FORBIDDEN,
            'title'    => $title ?? 'Unauthorized',
            'message' => $message ?? 'You are not authorized to perform this action'
        ];
        return response()->json($response, Response::HTTP_FORBIDDEN);
    }

    public function sendSuccessResponse($title = null, $message = null)
    {
        $response = [
            'status' => Response::HTTP_OK,
            'title'    => $title ?? 'Success!',
            'message' => $message ?? trans('messages.Action Performed Successfully')
        ];

        return response()->json($response, Response::HTTP_OK);
    }

    public function sendException($title = null, $message = null, $error = null, $status = 500, $line = null, $file = null, $sendMessage = true)
    {
        $response = [
            'status' => $status,
            'title'    => $title ?? trans('errors.Error'),
            'message' => $message ?? trans('errors.Something Went Wrong'),
            'error' => $error,
            'line' => $line,
            'file' => $file
        ];
        if($sendMessage) {
            $this->sendExceptionMessage($response);
        }

        return response()->json($response, $status);
    }
    public function sendPreConditionFailResponse($title = null, $message = null)
    {
        return response()->json([
            'status' => Response::HTTP_PRECONDITION_FAILED,
            'title' => $title ?? 'errors.PreconditionFailed',
            'message' => $message ?? 'You cannot perform this action due to precondition fail.'
        ], 412);
    }
    

}
