<?php

use Illuminate\Support\Facades\File;

if (!function_exists('getAvailableModels')) {
    function getAvailableModels(): array
    {
        $models = [];
        $modelsPath = app_path('Models');
        $modelFiles = File::allFiles($modelsPath);
        foreach ($modelFiles as $modelFile) {
            $models[] = [
                "value" => "App\\Models\\" . $modelFile->getFilenameWithoutExtension(),
                "name" => $modelFile->getFilenameWithoutExtension()
            ];
        }
        return $models;
    }
}
