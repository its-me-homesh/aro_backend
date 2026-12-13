<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeParameter extends Command
{
    protected $signature = 'make:parameter {name} {--fields=}';
    protected $description = 'Generate a full module (Model, Migration, Controller, Resource, etc)';

    public function handle()
    {
        $name = Str::studly($this->argument('name'));
        $fields = $this->option('fields') ?? '';
        // === 1. Create Model ===
        $modelPath = app_path("Models/{$name}.php");
        $modelStub = $this->getStub('Model');
        File::ensureDirectoryExists(app_path('Models'));
        File::put($modelPath, str_replace('{{model}}', $name, $modelStub));
        $this->info("✅ Model created: $modelPath");

        // === 2. Create Migration ===
        $timestamp = now()->format('Y_m_d_His');
        $tableName = Str::snake(Str::pluralStudly($name));
        $filename = "{$timestamp}_create_{$tableName}_table.php";
        $migrationPath = database_path("migrations/{$filename}");

        $fieldLines = collect(explode(',', $fields))
            ->map(function ($field) {
                $field = trim($field);
                if (str_contains($field, ':')) {
                    [$name, $type] = explode(':', $field, 2);

                    // Automatically set default decimal precision and scale
                    if (strtolower($type) === 'decimal') {
                        $type = 'decimal(8,2)'; // Default to decimal(8,2) if no precision/scale is provided
                    }

                    // Handle decimal fields (if explicitly defined, it will be handled here)
                    if (preg_match('/^decimal\((\d+),(\d+)\)$/', $type, $matches)) {
                        $precision = $matches[1];
                        $scale = $matches[2];
                        return "\$table->decimal('$name', $precision, $scale);";
                    }

                    // Handle other fields with additional parameters (like string(255))
                    if (preg_match('/^(\w+)\((.*)\)$/', $type, $matches)) {
                        $method = $matches[1];
                        $args = implode(', ', array_map('trim', explode(',', $matches[2])));
                        return "\$table->{$method}('$name', $args);";
                    }

                    // Default handling for fields like string, integer, text, etc.
                    return "\$table->{$type}('$name');";
                } else {
                    throw new \InvalidArgumentException("❌ Invalid field definition: '$field'. Use format field:type, e.g. title:string");
                }
            })
            ->implode("\n            ");

        $migrationStub = $this->getStub('Migration');
        $migrationStub = str_replace(
            ['{{table}}', '{{fields}}'],
            [$tableName, $fieldLines],
            $migrationStub
        );
        File::put($migrationPath, $migrationStub);
        $this->info("✅ Migration created: $migrationPath");

        // === 3. Create Controller ===
        $controllerPath = app_path("Http/Controllers/{$name}Controller.php");
        $controllerStub = $this->getStub('Controller');
        File::put($controllerPath, str_replace('{{model}}', $name, $controllerStub));
        $this->info("✅ Controller created: $controllerPath");

        // === 4. Create Resource ===
        $resourcePath = app_path("Http/Resources/{$name}Resource.php");
        $resourceStub = $this->getStub('Resource');
        File::ensureDirectoryExists(app_path("Http/Resources"));
        File::put($resourcePath, str_replace('{{model}}', $name, $resourceStub));
        $this->info("✅ Resource created: $resourcePath");

        // === 4. Create Resource ===
        $storeRequestPath = app_path("Http/Request/Store{$name}Request.php");
        $editRequestPath = app_path("Http/Request/Edit{$name}Request.php");
        $storeResourceStub = $this->getStub('StoreRequest');
        $updateResourceStub = $this->getStub('UpdateRequest');
        File::ensureDirectoryExists(app_path("Http/Request"));
        File::put($storeRequestPath, str_replace('{{model}}', $name, $storeResourceStub));
        File::put($editRequestPath, str_replace('{{model}}', $name, $updateResourceStub));
        $this->info("✅ Requests created: $storeRequestPath");

        $this->info("🎉 Module {$name} created successfully!");
    }

    protected function getStub(string $type)
    {
        $path = base_path("stubs/module/{$type}.stub");

        if (!File::exists($path)) {
            $this->error("❌ Stub file not found: $path");
            exit(1);
        }

        return File::get($path);
    }
}
