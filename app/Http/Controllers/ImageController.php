<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Cloudinary\Cloudinary;
use Exception;

class ImageController extends Controller
{
    public function upload(Request $request)
    {
        //Validar que se envie una imagen
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:10240' // max 10MB
        ]);

        try{
            //Configurrar Cloudinary
            $cloudinary = new Cloudinary([
                    'cloud' => [
                        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                        'api_key'    => env('CLOUDINARY_API_KEY'),
                        'api_secret' => env('CLOUDINARY_API_SECRET'),
                    ],
            ]);

            //Subir la imagen a Cloudinary
            $uploadedFile = $request->file('image');
            $result = $cloudinary->uploadApi()->upload($uploadedFile->getRealPath());

            return response()->json([
                'status' => 'success',
                'message' => 'Image uploaded successfully',
                'data' => $result
            ], 200);

        }catch(Exception $e){
            return response()->json([
                'status' => 'error',
                'message' => 'Image upload failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
