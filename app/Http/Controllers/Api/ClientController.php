<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $clients = Client::where('is_active', true)
            ->orderBy('email')
            ->get(['id', 'email', 'name']);

        return response()->json([
            'success' => true,
            'data' => $clients
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Not needed for API
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email|unique:clients',
            'name' => 'nullable|string|max:255',
        ]);

        $client = Client::create([
            'email' => $request->email,
            'name' => $request->name,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $client,
            'message' => 'Client created successfully'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $client = Client::with('activeWebsites')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $client
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // Not needed for API
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $client = Client::findOrFail($id);
        
        $request->validate([
            'email' => 'required|email|unique:clients,email,' . $id,
            'name' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $client->update($request->only(['email', 'name', 'is_active']));

        return response()->json([
            'success' => true,
            'data' => $client,
            'message' => 'Client updated successfully'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $client = Client::findOrFail($id);
        $client->delete();

        return response()->json([
            'success' => true,
            'message' => 'Client deleted successfully'
        ]);
    }

    /**
     * Get websites for a specific client.
     */
    public function websites(string $clientId): JsonResponse
    {
        $client = Client::findOrFail($clientId);
        $websites = $client->activeWebsites()
            ->orderBy('url')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'client' => $client,
                'websites' => $websites
            ]
        ]);
    }
}
