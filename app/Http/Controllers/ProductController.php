<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $products = Product::with('user:id,name,email')->get();
        return response()->json([
            'status' => 'success',
            'message' => 'Products retrieved successfully',
            'data' => $products
        ], 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        // Debug: Verificar qué datos están llegando
        \Log::info('Datos recibidos en ProductController::store', [
            'all_data' => $request->all(),
            'validated_data' => $request->validated(),
            'headers' => $request->headers->all(),
            'content_type' => $request->header('Content-Type')
        ]);
        //Obtener la data validadda
        $validated = $request->validated();

        //Asignar el user_id del usuario autenticado
        if(!isset($validated['user_id'])) {
            $validated['user_id'] = $request->input('auth_user_id');
        }
        
        $product = Product::create($validated);
        //Cargar la relacion con el usuario
        $product->load('user:id,name,email');

        return response()->json([
            'status' => 'success',
            'message' => 'Product created successfully',
            'data' => $product
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        //
    }
}
