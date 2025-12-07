<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class SettingsController extends Controller
{
    /**
     * Récupérer tous les paramètres groupés
     */
    public function index()
    {
        $settings = Setting::all()->groupBy('group');

        return response()->json([
            'success' => true,
            'settings' => $settings
        ]);
    }

    /**
     * Récupérer les paramètres d'un groupe spécifique
     */
    public function getGroup(string $group)
    {
        $settings = Setting::where('group', $group)->get();

        return response()->json([
            'success' => true,
            'settings' => $settings
        ]);
    }

    /**
     * Mettre à jour un paramètre
     */
    public function update(Request $request, string $key)
    {
        $validator = Validator::make($request->all(), [
            'value' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation échouée',
                'errors' => $validator->errors()
            ], 422);
        }

        $setting = Setting::where('key', $key)->first();

        if (!$setting) {
            return response()->json([
                'success' => false,
                'message' => 'Paramètre introuvable'
            ], 404);
        }

        $setting->value = $request->value;
        $setting->save();

        return response()->json([
            'success' => true,
            'message' => 'Paramètre mis à jour avec succès',
            'setting' => $setting
        ]);
    }

    /**
     * Mettre à jour plusieurs paramètres à la fois
     */
    public function updateBatch(Request $request)
    {
        Log::info('Batch update request:', $request->all());

        $validator = Validator::make($request->all(), [
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable',  // Permet les valeurs vides
        ]);

        if ($validator->fails()) {
            Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Validation échouée',
                'errors' => $validator->errors()
            ], 422);
        }

        $updated = [];
        $notFound = [];

        foreach ($request->settings as $settingData) {
            $setting = Setting::where('key', $settingData['key'])->first();

            if ($setting) {
                $oldValue = $setting->value;
                $setting->value = $settingData['value'];
                $setting->save();
                $updated[] = $setting;
                Log::info("Updated {$settingData['key']}: {$oldValue} -> {$settingData['value']}");
            } else {
                $notFound[] = $settingData['key'];
                Log::warning("Setting not found: {$settingData['key']}");
            }
        }

        if (!empty($notFound)) {
            Log::warning('Settings not found:', $notFound);
        }

        return response()->json([
            'success' => true,
            'message' => count($updated) . ' paramètre(s) mis à jour',
            'settings' => $updated,
            'not_found' => $notFound
        ]);
    }

    /**
     * Créer un nouveau paramètre
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'key' => 'required|string|unique:settings,key',
            'value' => 'required',
            'type' => 'required|in:string,boolean,integer,json',
            'group' => 'required|string',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation échouée',
                'errors' => $validator->errors()
            ], 422);
        }

        $setting = Setting::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Paramètre créé avec succès',
            'setting' => $setting
        ], 201);
    }

    /**
     * Supprimer un paramètre
     */
    public function destroy(string $key)
    {
        $setting = Setting::where('key', $key)->first();

        if (!$setting) {
            return response()->json([
                'success' => false,
                'message' => 'Paramètre introuvable'
            ], 404);
        }

        $setting->delete();

        return response()->json([
            'success' => true,
            'message' => 'Paramètre supprimé avec succès'
        ]);
    }
}
