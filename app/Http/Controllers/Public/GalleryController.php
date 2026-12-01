<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Carbon\Carbon;

class GalleryController extends Controller
{
    public function index()
    {
        // 1. Obtener todas las imágenes ordenadas por fecha (más recientes primero)
        $allImages = Gallery::with('activity')
            ->orderBy('created_at', 'desc')
            ->get();

        // 2. Agrupar las imágenes por día
        // Esto creará una colección tipo: ['2026-11-30' => [img1, img2], '2026-12-01' => [img3]]
        $imagesByDate = $allImages->groupBy(function($item) {
            return Carbon::parse($item->created_at)->format('Y-m-d');
        });

        // 3. Crear un array estructurado para la vista con "Día 1", "Día 2", etc.
        $groupedGallery = [];
        $dayCounter = 1;

        // Ordenamos las fechas de forma ascendente para que el Día 1 sea el más antiguo
        $sortedDates = $imagesByDate->keys()->sort();

        foreach ($sortedDates as $date) {
            $groupedGallery[] = [
                'day_number' => $dayCounter,
                'date_formatted' => Carbon::parse($date)->translatedFormat('l, d \d\e F'), // Ej: Sábado, 30 de Noviembre
                'short_date' => Carbon::parse($date)->format('d M'),
                'images' => $imagesByDate[$date]
            ];
            $dayCounter++;
        }

        return view('public.gallery.index', compact('groupedGallery'));
    }
}