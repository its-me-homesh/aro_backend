<?php

namespace App\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\Log;

trait FilesTrait
{
    public function saveImageWithVersions(UploadedFile $file, $path, $filename, $entitySlug, $thumbnail, $watermark, $watermarkPosition)
    {
        try {
            $path = $entitySlug . '/' . $path;
            // Define the disk storage (local or S3)
            $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
            // Generate a unique filename
            $originalFilename = $filename . '.' . $file->getClientOriginalExtension();

            // Use a separate instance of the ImageManager for the original image
            $manager = ImageManager::gd();
            $image = $manager->read($file);

            // Save the original image
            $originalFilePath = $path . '/' . sanitizeString($originalFilename);
            Storage::disk($disk)->put($originalFilePath, $image->encode());
            $files['files']['original'] = Storage::disk($disk)->url($originalFilePath);

            // If a watermark is needed, apply it to a copy of the original image
            if ($watermark) {
                $watermarkedImage = clone $image; // Clone the original image for watermarking
                $watermarkFile = $this->applyWatermark($watermark, $watermarkedImage, $watermarkPosition, $originalFilename, $path);
                if (isset($watermarkFile['watermark_file'])) {
                    $files['files']['watermark'] = $watermarkFile['watermark_file'];
                } else {
                    $files['files']['watermark'] = null;
                }
            }

            // If a thumbnail is needed, generate it from the original image (without watermark)
            if ($thumbnail) {
                $thumbnailImage = clone $image; // Clone the original image for the thumbnail
                $thumbnailImage->scale(width: 300);

                // Save the thumbnail version
                $thumbnailFilename = 'thumbnail_' . $originalFilename;
                $thumbnailFilePath = $path . '/' . sanitizeString($thumbnailFilename);
                Storage::disk($disk)->put($thumbnailFilePath, $thumbnailImage->encode());
                $files['files']['thumbnail'] = Storage::disk($disk)->url($thumbnailFilePath);
            }

            return $files;
        } catch (\Exception $exception) {
            $errors = [
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'file' => $exception->getFile(),
            ];
            return $errors;
        }
    }


    public function uploadDocument($file, string $path = "", $entitySlug = null)
    {
        try {
            $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
            $path = $entitySlug . "/" . $path;
            $urls = [];
            $extension = $file->getClientOriginalExtension();
            $timestamp = time() . date("YmdHis");
            $fileName = $timestamp . "." . $extension;
            $filePath = (!empty($path) ? str_replace(' ', '-', $path) . "/" : "") . $fileName;
            // Upload the document to the specified disk
            Storage::disk($disk)->put($filePath, file_get_contents($file));

            // Get the URL of the uploaded document
            $urls['files']['original'] = Storage::disk($disk)->url($filePath);

            return $urls;
        } catch (\Exception $exception) {
            // No need to `die()`; just rethrow the exception
            throw $exception;
        }
    }

    public function downloadImageFromS3($url)
    {
        // Get the image content from the S3 URL
        $response = Http::get($url);

        if ($response->successful()) {
            $imageName = time() . '.jpg';  // Change extension based on the actual image format
            $imagePath = 'pdf/images/' . $imageName;  // Save the image in the public/images folder

            // Save the image in the public directory
            Storage::disk('public')->put($imagePath, $response->body());

            // Get the public URL of the saved image
            //$publicUrl = Storage::url($imagePath);

            return $imagePath;
        }

        return response()->json(['message' => 'Failed to download image'], 500);
    }


    public function applyWatermark($watermark, $image, $watermarkPosition, $originalFilename, $path)
    {
        try {
            $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
            $imageFile = file_get_contents($watermark);
            $newManager =  ImageManager::gd();
            $watermarkImage = $newManager->read($imageFile);
            $watermarkImage->scale(width: 200);

            $image->place(
                $watermarkImage,
                $watermarkPosition,
                10,
                10,
            );
            // Save the watermarked version
            $watermarkedFilename = 'watermarked_' . $originalFilename;
            $watermarkedFilePath = $path . '/' . sanitizeString($watermarkedFilename);
            Storage::disk($disk)->put($watermarkedFilePath, $image->encode());

            $data['watermark_file'] = Storage::disk($disk)->url($watermarkedFilePath);
            return $data;
        } catch (\Exception $exception) {
            $errors = [
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'file' => $exception->getFile(),
            ];
            info($errors);
            return $errors;
        }
    }

    public function copyImageFromUrl($image_url, $path = 'unknown/path/')
    {
        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
        $imageName = time() . '.jpg';  // Change extension based on the actual image format
        $imagePath = $path . $imageName;  // Save the image in the public/images folder

        // Get the image content from the S3 URL
        $response = Http::get($image_url);
        $image = '';
        if ($response->successful()) {
            Storage::disk($disk)->put($imagePath, $response->body());
            $image = Storage::disk($disk)->url($imagePath);
        }
        $manager = ImageManager::gd();
        $image = $manager->read($response->body());

        // Save original image first
        $originalFilePath = $path . $imageName;
        Storage::disk($disk)->put($originalFilePath, $image->encode());
        $originalUrl = Storage::disk($disk)->url($originalFilePath);

        // Create and save thumbnail
        $thumbnailImage = clone $image;
        $thumbnailImage->scale(width: 300);
        $thumbnailFilename = 'thumbnail_' . $imageName;
        $thumbnailFilePath = $path . $thumbnailFilename;
        Storage::disk($disk)->put($thumbnailFilePath, $thumbnailImage->encode());
        $thumbnail = Storage::disk($disk)->url($thumbnailFilePath);

        // Store the URLs, not the Image objects
        $files['thumbnail'] = $thumbnail;
        $files['original'] = $originalUrl;


        return $files;
    }


}
