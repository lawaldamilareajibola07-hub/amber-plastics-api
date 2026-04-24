<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LanguageController extends Controller
{
    // Get available languages
    public function index()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                ['code' => 'en', 'name' => 'English',  'native' => 'English'],
                ['code' => 'ha', 'name' => 'Hausa',    'native' => 'Hausa'],
                ['code' => 'yo', 'name' => 'Yoruba',   'native' => 'Yorùbá'],
                ['code' => 'ig', 'name' => 'Igbo',     'native' => 'Igbo'],
            ],
        ]);
    }

    // Set user language
    public function setLanguage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'language' => 'required|in:en,ha,yo,ig',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid language. Supported: en, ha, yo, ig',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Save language preference to user profile
        $request->user()->update([
            'preferred_language' => $request->language,
        ]);

        return response()->json([
            'success'  => true,
            'message'  => 'Language updated successfully.',
            'language' => $request->language,
        ]);
    }

    // Get translations for a language
    public function getTranslations($language)
    {
        $supported = ['en', 'ha', 'yo', 'ig'];

        if (!in_array($language, $supported)) {
            return response()->json([
                'success' => false,
                'message' => 'Language not supported.',
            ], 400);
        }

        $translations = trans('messages', [], $language);

        return response()->json([
            'success'  => true,
            'language' => $language,
            'data'     => $translations,
        ]);
    }
}